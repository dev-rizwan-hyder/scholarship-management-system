<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\Scholarship;
use App\Models\ScholarshipCategory;
use App\Models\User;
use App\Models\Application;
use App\Models\Panel;
use App\Models\TeacherPanel;
use App\Models\TeacherStudent;
use App\Models\TeacherStudentMark;
use App\Models\StudentQuery;
use App\Services\ScholarshipEligibilityService;
use App\Http\Controllers\ScholarshipController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\StudentProfileController;
use App\Http\Controllers\ApprovedStudentController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\InterviewMarkController;
use App\Http\Controllers\TeacherPanelController;
use App\Http\Controllers\TeacherStudentController;
use App\Http\Controllers\TeacherStudentMarkController;
use App\Http\Controllers\UniversityController;
use App\Http\Controllers\UniversityAdministratorController;
use App\Http\Controllers\AcademicSessionController;
use App\Http\Controllers\StudentAffiliationController;
use App\Http\Controllers\UnassignedScholarshipController;
use App\Http\Controllers\DependentSelectController;

Route::get('/', function () {
    $query = Scholarship::with(['category', 'university', 'universities'])->currentlyOpen();

    // University assignment authorization: authenticated students see only
    // scholarships assigned to their university. Per business rules, unassigned
    // scholarships (NULL university_id) are hidden from all students.
    if (auth()->user()?->isStudent()) {
        $query->forStudent(auth()->user());
    }

    $query->when(request('university_id'), fn($q, $id) => $q->assignedTo((int) $id))
        ->when(request('q'), fn($q, $term) => $q->where(function ($w) use ($term) {
            $w->where('name', 'like', "%{$term}%")
                ->orWhere('scholarship_code', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%");
        }))
        ->when(request('category_id'), fn($q, $id) => $q->where('category_id', $id))
        ->when(request('funding_type'), fn($q, $f) => $q->where('funding_type', $f));

    if (request('sort') === 'closing') {
        $query->orderByRaw('application_closing_date IS NULL')->orderBy('application_closing_date');
    } elseif (request('sort') === 'amount_desc') {
        $query->orderByDesc('scholarship_amount');
    } elseif (request('sort') === 'name') {
        $query->orderBy('name');
    } else {
        $query->orderByDesc('id');
    }

    $scholarships = $query->paginate(9)->withQueryString();
    $categories = ScholarshipCategory::orderBy('name')->get();
    $universities = \App\Models\University::where('status', 'active')->orderBy('name')->get();

    $eligibility = [];
    if (auth()->user()?->isStudent()) {
        $service = app(ScholarshipEligibilityService::class);
        foreach ($scholarships as $s) {
            $result = $service->evaluate(auth()->user(), $s);
            $eligibility[$s->id] = [
                'eligible' => $result['eligible'],
                'missing_profile' => $result['missing_profile'],
                'reasons' => $result['reasons'],
            ];
        }
    }

    return view('index', compact('scholarships', 'categories', 'universities', 'eligibility'));
});

// Auth routes
Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::post('/login', function (\Illuminate\Http\Request $request) {
    $credentials = $request->validate([
        'email' => 'required|email',
        'password' => 'required',
    ]);

    if (Auth::attempt($credentials, $request->boolean('remember'))) {
        $request->session()->regenerate();
        $user = Auth::user();

        if (!$user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'This account has been deactivated. Please contact the administrator.',
            ])->onlyInput('email');
        }
        
        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'university_admin' => redirect()->route('university_admin.dashboard'),
            'teacher' => redirect()->route('teacher.dashboard'),
            'student' => redirect()->route('student.dashboard'),
            default => redirect('/'),
        };
    }

    return back()->withErrors([
        'email' => 'The provided credentials do not match our records.',
    ])->onlyInput('email');
})->name('login.store')->middleware('throttle:10,1');

Route::get('/signup', function () {
    $universities = \App\Models\University::where('status', 'active')->orderBy('name')->get(['id', 'name']);
    return view('auth.signup', compact('universities'));
})->name('signup');

Route::post('/signup', function (\Illuminate\Http\Request $request) {
    $validated = $request->validate([
        'name' => 'required|string|max:100',
        'email' => 'required|email|max:100|unique:users,email',
        'password' => 'required|string|min:8|confirmed',
        // University onboarding: the student selects their university and
        // gives the core academic profile used for eligibility; the profile
        // then waits for that university's verification.
        'university_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('universities', 'id')->where('status', 'active')],
        'cgpa' => 'required|numeric|between:0,4.00',
        'semester' => 'required|integer|min:1|max:20',
        'age' => 'nullable|integer|min:1|max:120',
        'father_income' => 'nullable|integer|min:0',
        'academic_year' => 'nullable|string|max:50',
    ], [
        'university_id.required' => 'Please select your university.',
        'university_id.exists' => 'Please select an active university from the list.',
    ]);

    $user = \Illuminate\Support\Facades\DB::transaction(function () use ($validated) {
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'student',
        ]);
        app(\App\Services\StudentVerificationService::class)->saveStudentChanges($user, array_intersect_key(
            $validated,
            array_flip(['university_id', 'cgpa', 'semester', 'age', 'father_income', 'academic_year'])
        ));

        return $user;
    });

    Auth::login($user);
    $request->session()->regenerate();

    // Phase 5.2: registration confirmation (portal + queued email, deduped
    // per user). NotificationService isolates email failures, so signup
    // is never blocked by mail delivery problems.
    app(\App\Services\NotificationService::class)->sendOnce(
        $user,
        'registration:' . $user->id,
        'Welcome to the Scholarship Portal',
        'Your student account has been registered successfully. Your university profile has been sent to your university for verification; scholarship browsing and applications open once it is approved.',
        'registration',
        route('student.dashboard'),
        ['email_template' => 'emails.registration-confirmation', 'student_name' => $user->name],
        $user
    );

    return redirect()->route('student.dashboard');
})->name('signup.store')->middleware('throttle:10,1');

// Password reset (Phase 5.1, Laravel password broker)
Route::get('/forgot-password', [\App\Http\Controllers\PasswordResetController::class, 'requestForm'])->name('password.request');
Route::post('/forgot-password', [\App\Http\Controllers\PasswordResetController::class, 'sendResetLink'])->name('password.email')->middleware('throttle:5,1');
Route::get('/reset-password/{token}', [\App\Http\Controllers\PasswordResetController::class, 'resetForm'])->name('password.reset');
Route::post('/reset-password', [\App\Http\Controllers\PasswordResetController::class, 'reset'])->name('password.update')->middleware('throttle:10,1');

Route::post('/logout', function (\Illuminate\Http\Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect('/');
})->name('logout');

// Admin Routes
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', function () {
        $stats = [
            'scholarships' => Scholarship::count(),
            'applications' => Application::count(),
            'pending' => Application::where('status', 'Pending')->count(),
            'approved' => Application::where('status', 'Approved')->count(),
            'rejected' => Application::where('status', 'Rejected')->count(),
            // Seat-consuming final selections (not approvals — ApprovedStudent rows are approved applications).
            'selected' => \App\Models\ScholarshipSelectionDecision::where('is_current', true)
                ->where('committee_approval_status', 'final')->where('decision', 'selected')->count(),
            'published_scholarships' => Scholarship::where('status', 'published')->count(),
            'students' => User::where('role', 'student')->count(),
            'teachers' => User::where('role', 'teacher')->count(),
            'panels' => Panel::count(),
            'universities' => \App\Models\University::count(),
            'universities_active' => \App\Models\University::where('status', 'active')->count(),
            'universities_inactive' => \App\Models\University::where('status', 'inactive')->count(),
            'university_admins' => User::where('role', 'university_admin')->count(),
            'unassigned_scholarships' => Scholarship::unassigned()->count(),
        ];
        $universitiesBreakdown = \App\Models\University::query()
            ->withCount(['scholarships', 'studentProfiles', 'universityAdmins', 'applications'])
            ->orderBy('name')
            ->get();
        // Sessions that need attention: still marked open/active but past
        // their end date or application close date.
        $attentionSessions = \App\Models\AcademicSession::query()
            ->with('university')
            ->where(function ($q) {
                $q->where(fn($w) => $w->where('application_status', 'open')
                    ->where(function ($x) {
                        $x->whereDate('application_close_date', '<', now()->toDateString())
                          ->orWhereDate('end_date', '<', now()->toDateString());
                    }))
                  ->orWhere(fn($w) => $w->where('session_status', 'active')
                    ->whereDate('end_date', '<', now()->toDateString()));
            })
            ->orderByDesc('id')
            ->limit(10)
            ->get();
        // Scholarships closing within 14 days (Phase 5.1).
        $closingSoon = Scholarship::query()
            ->with('university')
            ->where('status', 'published')
            ->whereNotNull('application_closing_date')
            ->whereDate('application_closing_date', '>=', now()->toDateString())
            ->whereDate('application_closing_date', '<=', now()->addDays(14)->toDateString())
            ->orderBy('application_closing_date')
            ->limit(10)
            ->get();
        $budgetSummary = app(\App\Services\ScholarshipBudgetService::class)->summaryForCurrent();

        // Workflow queue for the Super Admin, in lifecycle order. Each item
        // counts real records and links to the page where it is handled.
        $assignedStudentIds = \App\Models\TeacherStudent::pluck('student_id')->unique();
        $completeMarkPairs = \App\Models\TeacherStudentMark::whereNotNull('q1')->whereNotNull('q2')->whereNotNull('q3')
            ->get(['teacher_id', 'student_id'])->map(fn ($m) => $m->teacher_id . ':' . $m->student_id)->flip();
        $incompleteAssessments = \App\Models\TeacherStudent::get(['teacher_id', 'student_id'])
            ->reject(fn ($ts) => $completeMarkPairs->has($ts->teacher_id . ':' . $ts->student_id))->count();
        $workflow = [
            ['Unassigned scholarships (not visible to students)', $stats['unassigned_scholarships'], route('admin.unassigned-scholarships.index'), 'fa-link-slash'],
            ['Student profiles awaiting university verification', \App\Models\StudentProfile::where('verification_status', 'pending')->count(), route('admin.student-verifications.index'), 'fa-user-check'],
            ['Applications awaiting review', $stats['pending'], route('admin.applications.index', ['status' => 'Pending']), 'fa-file-circle-question'],
            ['Approved students awaiting interview assignment', Application::where('status', 'Approved')->whereNotIn('student_id', $assignedStudentIds->all() ?: [0])->count(), route('admin.teacher-panels.create'), 'fa-user-clock'],
            ['Interview assessments not yet complete', $incompleteAssessments, route('admin.teacher-panels.create'), 'fa-clipboard-list'],
            ['Merit lists under university review', \App\Models\ScholarshipMeritList::where('status', 'under_review')->whereNull('recommendations_submitted_at')->count(), route('admin.merit-lists.index', ['status' => 'under_review']), 'fa-ranking-star'],
            ['Recommendations submitted — final decision needed', \App\Models\ScholarshipMeritList::where('status', 'under_review')->whereNotNull('recommendations_submitted_at')->count(), route('admin.merit-lists.index', ['status' => 'under_review']), 'fa-gavel'],
            ['Approved merit lists awaiting publication', \App\Models\ScholarshipMeritList::where('status', 'approved')->count(), route('admin.merit-lists.index', ['status' => 'approved']), 'fa-bullhorn'],
            ['Open student queries', \App\Models\StudentQuery::where('status', 'open')->count(), route('admin.queries.index'), 'fa-circle-question'],
        ];
        return view('admin.dashboard', compact('stats', 'universitiesBreakdown', 'attentionSessions', 'closingSoon', 'budgetSummary', 'workflow'));
    })->name('dashboard');

    // Scholarships
    Route::get('/scholarships', [ScholarshipController::class, 'index'])->name('scholarships.index');
    Route::get('/scholarships/create', [ScholarshipController::class, 'create'])->name('scholarships.create');
    Route::post('/scholarships', [ScholarshipController::class, 'store'])->name('scholarships.store');
    Route::get('/scholarships/{scholarship}', [ScholarshipController::class, 'show'])->name('scholarships.show');
    Route::get('/scholarships/{scholarship}/edit', [ScholarshipController::class, 'edit'])->name('scholarships.edit');
    Route::put('/scholarships/{scholarship}', [ScholarshipController::class, 'update'])->name('scholarships.update');
    Route::delete('/scholarships/{scholarship}', [ScholarshipController::class, 'destroy'])->name('scholarships.destroy');
    Route::post('/scholarships/{scholarship}/publish', [ScholarshipController::class, 'publish'])->name('scholarships.publish');
    Route::post('/scholarships/{scholarship}/unpublish', [ScholarshipController::class, 'unpublish'])->name('scholarships.unpublish');
    Route::post('/scholarships/{scholarship}/archive', [ScholarshipController::class, 'archive'])->name('scholarships.archive');

    // Scholarship Categories
    Route::get('/categories', [\App\Http\Controllers\ScholarshipCategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/create', [\App\Http\Controllers\ScholarshipCategoryController::class, 'create'])->name('categories.create');
    Route::post('/categories', [\App\Http\Controllers\ScholarshipCategoryController::class, 'store'])->name('categories.store');
    Route::get('/categories/{category}/edit', [\App\Http\Controllers\ScholarshipCategoryController::class, 'edit'])->name('categories.edit');
    Route::put('/categories/{category}', [\App\Http\Controllers\ScholarshipCategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [\App\Http\Controllers\ScholarshipCategoryController::class, 'destroy'])->name('categories.destroy');

    // Applications
    Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
    Route::get('/applications/{application}', [ApplicationController::class, 'show'])->name('applications.show');
    Route::put('/applications/{application}', [ApplicationController::class, 'update'])->name('applications.update');
    Route::delete('/applications/{application}', [ApplicationController::class, 'destroy'])->name('applications.destroy');

    // Teachers
    Route::get('/teachers', [TeacherStudentController::class, 'teacherIndex'])->name('teachers.index');
    Route::get('/teachers/create', function () {
        return view('admin.add-teachers');
    })->name('teachers.create');
    Route::post('/teachers', [TeacherStudentController::class, 'teacherStore'])->name('teachers.store');
    Route::get('/teachers/{teacher}', [TeacherStudentController::class, 'teacherShow'])->name('teachers.show');
    Route::delete('/teachers/{teacher}', [TeacherStudentController::class, 'teacherDestroy'])->name('teachers.destroy');

    // Student/teacher account activation (Phase 5.1; records preserved)
    Route::post('/users/{user}/activate', [\App\Http\Controllers\UserAccountController::class, 'activate'])->name('users.activate');
    Route::post('/users/{user}/deactivate', [\App\Http\Controllers\UserAccountController::class, 'deactivate'])->name('users.deactivate');

    // CSV reports page (Phase 5.1)
    Route::get('/reports', [\App\Http\Controllers\ReportController::class, 'index'])->name('reports.index');

    // Scholarship budget management (Super Admin only)
    Route::get('/budgets', [\App\Http\Controllers\ScholarshipBudgetController::class, 'index'])->name('budgets.index');
    Route::get('/budgets/create', [\App\Http\Controllers\ScholarshipBudgetController::class, 'create'])->name('budgets.create');
    Route::post('/budgets', [\App\Http\Controllers\ScholarshipBudgetController::class, 'store'])->name('budgets.store');
    Route::get('/budgets/{budget}/edit', [\App\Http\Controllers\ScholarshipBudgetController::class, 'edit'])->name('budgets.edit');
    Route::put('/budgets/{budget}', [\App\Http\Controllers\ScholarshipBudgetController::class, 'update'])->name('budgets.update');

    // University-wise allocations of an annual budget (Super Admin only)
    Route::get('/budgets/{budget}/allocations', [\App\Http\Controllers\ScholarshipBudgetAllocationController::class, 'index'])->name('budgets.allocations.index');
    Route::get('/budgets/{budget}/allocations/create', [\App\Http\Controllers\ScholarshipBudgetAllocationController::class, 'create'])->name('budgets.allocations.create');
    Route::post('/budgets/{budget}/allocations', [\App\Http\Controllers\ScholarshipBudgetAllocationController::class, 'store'])->name('budgets.allocations.store');
    Route::get('/budgets/{budget}/allocations/{allocation}/edit', [\App\Http\Controllers\ScholarshipBudgetAllocationController::class, 'edit'])->name('budgets.allocations.edit');
    Route::put('/budgets/{budget}/allocations/{allocation}', [\App\Http\Controllers\ScholarshipBudgetAllocationController::class, 'update'])->name('budgets.allocations.update');

    // Student queries (Super Admin only)
    Route::get('/queries', [\App\Http\Controllers\StudentQueryController::class, 'adminIndex'])->name('queries.index');
    Route::get('/queries/{query}', [\App\Http\Controllers\StudentQueryController::class, 'adminShow'])->name('queries.show');
    Route::post('/queries/{query}/replies', [\App\Http\Controllers\StudentQueryController::class, 'adminReply'])->name('queries.reply');
    Route::post('/queries/{query}/resolve', [\App\Http\Controllers\StudentQueryController::class, 'resolve'])->name('queries.resolve');
    Route::post('/queries/{query}/reopen', [\App\Http\Controllers\StudentQueryController::class, 'reopen'])->name('queries.reopen');

    // Panels
    Route::get('/panels', [PanelController::class, 'index'])->name('panels.index');
    Route::get('/panels/create', [PanelController::class, 'create'])->name('panels.create');
    Route::post('/panels', [PanelController::class, 'store'])->name('panels.store');
    Route::get('/panels/{panel}/edit', [PanelController::class, 'edit'])->name('panels.edit');
    Route::put('/panels/{panel}', [PanelController::class, 'update'])->name('panels.update');
    Route::delete('/panels/{panel}', [PanelController::class, 'destroy'])->name('panels.destroy');

    // Assign Teacher to Panel (panelist link form on the same page)
    Route::get('/assign-teacher', [TeacherStudentController::class, 'interviewAssignmentPage'])->name('teacher-panels.create');
    Route::post('/assign-teacher', [TeacherPanelController::class, 'store'])->name('teacher-panels.store');

    // Interview assignments: approved student -> panel -> panelist (Super Admin only)
    Route::post('/assign-teacher/interview-assignments', [TeacherStudentController::class, 'storeInterviewAssignment'])->name('interview-assignments.store');
    Route::put('/assign-teacher/interview-assignments/{assignment}', [TeacherStudentController::class, 'updateInterviewAssignment'])->name('interview-assignments.update');
    Route::delete('/assign-teacher/interview-assignments/{assignment}', [TeacherStudentController::class, 'destroyInterviewAssignment'])->name('interview-assignments.destroy');


    // Communication audits (Phase 5, central admin)
    Route::get('/communication-audits', [\App\Http\Controllers\CommunicationAuditController::class, 'index'])->name('communication-audits.index');

    // Assign Student to Teacher (form posts teacher_id + student_id)
    Route::post('/teachers/{teacher}/assign-student', [TeacherStudentController::class, 'store'])->name('teachers.assign-student');

    // Universities (central administration)
    Route::get('/universities', [UniversityController::class, 'index'])->name('universities.index');
    Route::get('/universities/create', [UniversityController::class, 'create'])->name('universities.create');
    Route::post('/universities', [UniversityController::class, 'store'])->name('universities.store');
    Route::get('/universities/{university}', [UniversityController::class, 'show'])->name('universities.show');
    Route::get('/universities/{university}/edit', [UniversityController::class, 'edit'])->name('universities.edit');
    Route::put('/universities/{university}', [UniversityController::class, 'update'])->name('universities.update');
    Route::delete('/universities/{university}', [UniversityController::class, 'destroy'])->name('universities.destroy');
    Route::post('/universities/{university}/activate', [UniversityController::class, 'activate'])->name('universities.activate');
    Route::post('/universities/{university}/deactivate', [UniversityController::class, 'deactivate'])->name('universities.deactivate');

    // University administrators (central administration)
    Route::resource('university-admins', UniversityAdministratorController::class)->parameters([
        'university-admins' => 'universityAdmin',
    ]);
    Route::post('/university-admins/{universityAdmin}/activate', [UniversityAdministratorController::class, 'activate'])->name('university-admins.activate');
    Route::post('/university-admins/{universityAdmin}/deactivate', [UniversityAdministratorController::class, 'deactivate'])->name('university-admins.deactivate');
    Route::get('/university-admins/{universityAdmin}/reset-password', [UniversityAdministratorController::class, 'resetPasswordForm'])->name('university-admins.reset-password-form');
    Route::post('/university-admins/{universityAdmin}/reset-password', [UniversityAdministratorController::class, 'resetPassword'])->name('university-admins.reset-password');

    // Academic sessions (central portal; same controller serves university admins, scoped)
    Route::resource('sessions', AcademicSessionController::class);

    // Student affiliations (central: global)
    // Student profile verification (all universities)
    Route::get('/student-verifications', [\App\Http\Controllers\StudentVerificationController::class, 'index'])->name('student-verifications.index');
    Route::get('/student-verifications/{profile}', [\App\Http\Controllers\StudentVerificationController::class, 'show'])->name('student-verifications.show');
    Route::post('/student-verifications/{profile}/approve', [\App\Http\Controllers\StudentVerificationController::class, 'approve'])->name('student-verifications.approve');
    Route::post('/student-verifications/{profile}/reject', [\App\Http\Controllers\StudentVerificationController::class, 'reject'])->name('student-verifications.reject');
    Route::get('/students', [StudentAffiliationController::class, 'index'])->name('students.index');
    Route::get('/students/{profile}/affiliation/edit', [StudentAffiliationController::class, 'edit'])->name('students.affiliation.edit');
    Route::put('/students/{profile}/affiliation', [StudentAffiliationController::class, 'update'])->name('students.affiliation.update');

    // Unassigned scholarships (central admin only)
    Route::get('/unassigned-scholarships', [UnassignedScholarshipController::class, 'index'])->name('unassigned-scholarships.index');
    Route::get('/unassigned-scholarships/{scholarship}/assign', [UnassignedScholarshipController::class, 'assignForm'])->name('unassigned-scholarships.assign-form');
    Route::post('/unassigned-scholarships/{scholarship}/assign', [UnassignedScholarshipController::class, 'assign'])->name('unassigned-scholarships.assign');

    // Merit lists & selection (Phase 4)
    Route::get('/merit-lists', [\App\Http\Controllers\MeritListController::class, 'index'])->name('merit-lists.index');
    Route::post('/merit-lists/generate', [\App\Http\Controllers\MeritListController::class, 'generate'])->name('merit-lists.generate');
    Route::get('/merit-lists/{meritList}', [\App\Http\Controllers\MeritListController::class, 'show'])->name('merit-lists.show');
    Route::post('/merit-lists/{meritList}/submit-review', [\App\Http\Controllers\MeritListController::class, 'submitReview'])->name('merit-lists.submit-review');
    Route::post('/merit-lists/{meritList}/approve', [\App\Http\Controllers\MeritListController::class, 'approve'])->name('merit-lists.approve');
    Route::post('/merit-lists/{meritList}/publish', [\App\Http\Controllers\MeritListController::class, 'publish'])->name('merit-lists.publish');
    Route::post('/merit-entries/{entry}/decision', [\App\Http\Controllers\MeritListController::class, 'decision'])->name('merit-entries.decision');
    Route::post('/merit-entries/{entry}/disqualify', [\App\Http\Controllers\MeritListController::class, 'disqualify'])->name('merit-entries.disqualify');
    Route::post('/merit-entries/{entry}/promote', [\App\Http\Controllers\MeritListController::class, 'promote'])->name('merit-entries.promote');
});

// University Admin Routes (hard-scoped to the admin's own university)
Route::middleware(['auth', 'role:university_admin'])->prefix('university-admin')->name('university_admin.')->group(function () {
    Route::get('/dashboard', \App\Http\Controllers\UniversityAdminDashboardController::class)->name('dashboard');

    // Scholarships (scoped in controller)
    Route::get('/scholarships', [ScholarshipController::class, 'index'])->name('scholarships.index');
    Route::get('/scholarships/create', [ScholarshipController::class, 'create'])->name('scholarships.create');
    Route::post('/scholarships', [ScholarshipController::class, 'store'])->name('scholarships.store');
    Route::get('/scholarships/{scholarship}', [ScholarshipController::class, 'show'])->name('scholarships.show');
    Route::get('/scholarships/{scholarship}/edit', [ScholarshipController::class, 'edit'])->name('scholarships.edit');
    Route::put('/scholarships/{scholarship}', [ScholarshipController::class, 'update'])->name('scholarships.update');
    Route::delete('/scholarships/{scholarship}', [ScholarshipController::class, 'destroy'])->name('scholarships.destroy');
    Route::post('/scholarships/{scholarship}/publish', [ScholarshipController::class, 'publish'])->name('scholarships.publish');
    Route::post('/scholarships/{scholarship}/unpublish', [ScholarshipController::class, 'unpublish'])->name('scholarships.unpublish');
    Route::post('/scholarships/{scholarship}/archive', [ScholarshipController::class, 'archive'])->name('scholarships.archive');

    // Applications (scoped in controller; review only, no delete)
    Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
    Route::get('/applications/{application}', [ApplicationController::class, 'show'])->name('applications.show');
    Route::put('/applications/{application}', [ApplicationController::class, 'update'])->name('applications.update');


    // Own university budget allocation (read-only)
    Route::get('/budget-allocation', [\App\Http\Controllers\ScholarshipBudgetAllocationController::class, 'mine'])->name('budget.allocation');

    // Academic sessions (scoped in controller)
    Route::resource('sessions', AcademicSessionController::class);

    // Student affiliations (scoped: own university only)
    // Student profile verification (own university only)
    Route::get('/student-verifications', [\App\Http\Controllers\StudentVerificationController::class, 'index'])->name('student-verifications.index');
    Route::get('/student-verifications/{profile}', [\App\Http\Controllers\StudentVerificationController::class, 'show'])->name('student-verifications.show');
    Route::post('/student-verifications/{profile}/approve', [\App\Http\Controllers\StudentVerificationController::class, 'approve'])->name('student-verifications.approve');
    Route::post('/student-verifications/{profile}/reject', [\App\Http\Controllers\StudentVerificationController::class, 'reject'])->name('student-verifications.reject');
    Route::get('/students', [StudentAffiliationController::class, 'index'])->name('students.index');
    Route::get('/students/{profile}/affiliation/edit', [StudentAffiliationController::class, 'edit'])->name('students.affiliation.edit');
    Route::put('/students/{profile}/affiliation', [StudentAffiliationController::class, 'update'])->name('students.affiliation.update');

    // Student account activation (own university students only, Phase 5.1)
    Route::post('/users/{user}/activate', [\App\Http\Controllers\UserAccountController::class, 'activate'])->name('users.activate');
    Route::post('/users/{user}/deactivate', [\App\Http\Controllers\UserAccountController::class, 'deactivate'])->name('users.deactivate');

    // CSV reports page (Phase 5.1, own university only)
    Route::get('/reports', [\App\Http\Controllers\ReportController::class, 'index'])->name('reports.index');

    // Merit lists & selection (Phase 4; own university only)
    Route::get('/merit-lists', [\App\Http\Controllers\MeritListController::class, 'index'])->name('merit-lists.index');
    Route::post('/merit-lists/generate', [\App\Http\Controllers\MeritListController::class, 'generate'])->name('merit-lists.generate');
    Route::get('/merit-lists/{meritList}', [\App\Http\Controllers\MeritListController::class, 'show'])->name('merit-lists.show');
    Route::post('/merit-lists/{meritList}/submit-review', [\App\Http\Controllers\MeritListController::class, 'submitReview'])->name('merit-lists.submit-review');
    Route::post('/merit-lists/{meritList}/submit-recommendations', [\App\Http\Controllers\MeritListController::class, 'submitRecommendations'])->name('merit-lists.submit-recommendations');
    Route::post('/merit-lists/{meritList}/approve', [\App\Http\Controllers\MeritListController::class, 'approve'])->name('merit-lists.approve');
    Route::post('/merit-lists/{meritList}/publish', [\App\Http\Controllers\MeritListController::class, 'publish'])->name('merit-lists.publish');
    Route::post('/merit-entries/{entry}/decision', [\App\Http\Controllers\MeritListController::class, 'decision'])->name('merit-entries.decision');
    Route::post('/merit-entries/{entry}/disqualify', [\App\Http\Controllers\MeritListController::class, 'disqualify'])->name('merit-entries.disqualify');
    Route::post('/merit-entries/{entry}/promote', [\App\Http\Controllers\MeritListController::class, 'promote'])->name('merit-entries.promote');

    // Interview monitoring (read-only; scheduling stays with the Super Admin)
    Route::get('/interviews', [\App\Http\Controllers\InterviewMonitoringController::class, 'index'])->name('interviews.index');
});

// Teacher Routes
Route::middleware(['auth', 'role:teacher'])->prefix('teacher')->name('teacher.')->group(function () {
    Route::get('/dashboard', function () {
        $teacherId = auth()->id();
        $assignedStudentIds = \App\Models\TeacherStudent::where('teacher_id', $teacherId)->pluck('student_id');
        $completeStudentIds = \App\Models\TeacherStudentMark::where('teacher_id', $teacherId)
            ->whereNotNull('q1')->whereNotNull('q2')->whereNotNull('q3')
            ->pluck('student_id');
        $stats = [
            'assigned_students' => $assignedStudentIds->count(),
            'completed_assessments' => $assignedStudentIds->intersect($completeStudentIds)->count(),
            'incomplete_assessments' => $assignedStudentIds->diff($completeStudentIds)->count(),
            'upcoming_panels' => \App\Models\Panel::whereHas('teacherPanels', fn($q) => $q->where('teacher_id', $teacherId))
                ->where(fn($q) => $q->whereNull('panel_date')->orWhereDate('panel_date', '>=', now()->toDateString()))
                ->count(),
        ];
        $myMarks = \App\Models\TeacherStudentMark::where('teacher_id', $teacherId)->get()->keyBy('student_id');
        $assignedInterviewStudents = \App\Models\TeacherStudent::where('teacher_id', $teacherId)
            ->with(['student', 'panel', 'teacher.teacherPanels.panel'])
            ->orderByDesc('id')
            ->get()
            ->each(fn ($assignment) => $assignment->setAttribute('my_mark', $myMarks->get($assignment->student_id)));
        return view('teacher.dashboard', compact('stats', 'assignedInterviewStudents'));
    })->name('dashboard');

    // My Panels
    Route::get('/panels', [TeacherPanelController::class, 'teacherIndex'])->name('panels.index');
    Route::get('/panels/{panel}/students', [TeacherStudentController::class, 'panelStudents'])->name('students.index');

    // Student Marks
    Route::get('/marks', [TeacherStudentMarkController::class, 'index'])->name('marks.index');
    Route::get('/marks/create/{student}', [TeacherStudentMarkController::class, 'create'])->name('marks.create');
    Route::post('/marks', [TeacherStudentMarkController::class, 'store'])->name('marks.store');

    // Total Marks
    Route::get('/total-marks', [TeacherStudentMarkController::class, 'totalMarks'])->name('total-marks');

    // Upcoming Interviews
    Route::get('/upcoming-interviews', function () {
        $panels = Panel::whereHas('teacherPanels', fn($q) => $q->where('teacher_id', auth()->id()))
            ->orderBy('panel_start')
            ->get();
        return view('teacher.upcoming-interview', compact('panels'));
    })->name('upcoming-interviews');

});

// Student Routes
Route::middleware(['auth', 'role:student'])->prefix('student')->name('student.')->group(function () {
    Route::get('/dashboard', function () {
        $user = auth()->user();
        $unreadCount = StudentQuery::where('student_id', $user->id)->where('status', 'replied')->count();
        $applications = $user->applications()->with('scholarship')->get();
        $restriction = app(\App\Http\Controllers\ApplicationController::class)->restrictionContextFor($user);
        $progress = app(\App\Services\ScholarshipWorkflowService::class)->studentProgress($user);
        return view('student.dashboard', compact('unreadCount', 'applications', 'restriction', 'progress'));
    })->name('dashboard');

    // Apply
    Route::get('/apply', function () {
        $user = auth()->user();
        $userApplications = $user->applications()->get(['scholarship_id', 'status']);
        $appliedIds = $userApplications->pluck('scholarship_id');
        $rejectedIds = $userApplications->where('status', 'Rejected')->pluck('scholarship_id')->all();
        $excludeIds = $userApplications->where('status', '!=', 'Rejected')->pluck('scholarship_id')->all();
        // Only scholarships assigned to the student's own university are
        // listed (unassigned / other universities cannot be applied for).
        $scholarships = Scholarship::with('category')
            ->forStudent($user)
            ->currentlyOpen()
            ->whereNotIn('id', $excludeIds)
            ->orderByDesc('id')
            ->get();
        $restriction = app(\App\Http\Controllers\ApplicationController::class)->restrictionContextFor($user);
        $profile = $user->studentProfile;

        $service = app(ScholarshipEligibilityService::class);
        $eligibility = [];
        foreach ($scholarships as $s) {
            $result = $service->evaluate($user, $s);
            $eligibility[$s->id] = [
                'eligible' => $result['eligible'],
                'missing_profile' => $result['missing_profile'],
                'reasons' => $result['reasons'],
            ];
        }

        $universities = \App\Models\University::where('status', 'active')->orderBy('name')->get();
        $academicSessions = \App\Models\AcademicSession::with('university')->orderByDesc('id')->get();

        return view('student.apply-form', compact('scholarships', 'appliedIds', 'profile', 'eligibility', 'universities', 'academicSessions', 'rejectedIds', 'restriction'));
    })->name('apply.create')->middleware('student.verified');

    Route::post('/apply', [ApplicationController::class, 'store'])->name('apply.store')->middleware('student.verified');

    // My academic profile (create/edit)
    Route::post('/profile', [\App\Http\Controllers\StudentProfileController::class, 'upsertMine'])->name('profile.upsert');
    Route::post('/profile/resubmit', [\App\Http\Controllers\StudentProfileController::class, 'resubmitMine'])->name('profile.resubmit');

    // My application detail + document checklist, withdrawal (Phase 5.1)
    Route::get('/applications/{application}', [ApplicationController::class, 'showStudent'])->name('applications.show');
    Route::post('/applications/{application}/withdraw', [ApplicationController::class, 'withdraw'])->name('applications.withdraw');

    // My published merit/selection results (Phase 4; own records only)
    Route::get('/merit-list', [\App\Http\Controllers\StudentMeritResultController::class, 'index'])->name('merit.index');

    // Browse scholarships inside the student layout (sidebar retained)
    Route::get('/scholarships', [\App\Http\Controllers\ScholarshipController::class, 'index'])->name('scholarships.index')->middleware('student.verified');

    // Student queries to the Super Admin
    Route::get('/queries', [\App\Http\Controllers\StudentQueryController::class, 'index'])->name('queries.index');
    Route::get('/queries/create', [\App\Http\Controllers\StudentQueryController::class, 'create'])->name('queries.create');
    Route::post('/queries', [\App\Http\Controllers\StudentQueryController::class, 'store'])->name('queries.store');
    Route::get('/queries/{query}', [\App\Http\Controllers\StudentQueryController::class, 'show'])->name('queries.show');
    Route::post('/queries/{query}/replies', [\App\Http\Controllers\StudentQueryController::class, 'reply'])->name('queries.reply');
});

// Public routes
Route::get('/scholarships', [ScholarshipController::class, 'index'])->name('scholarships.index')->middleware('student.verified');
Route::get('/scholarships/{scholarship}', [ScholarshipController::class, 'show'])->name('scholarships.show')->middleware('student.verified');

// Authenticated document download (privately stored uploads; access enforced in controller)
Route::middleware('auth')->get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');

// My Profile (all roles; students also maintain their academic profile)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [\App\Http\Controllers\ProfileController::class, 'index'])->name('profile.index');
    Route::post('/profile', [\App\Http\Controllers\ProfileController::class, 'updateAccount'])->name('profile.update');
});

// Phase 5: documents (list per role, verification workflow, history)
Route::middleware('auth')->group(function () {
    Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::post('/documents/{document}/verify', [DocumentController::class, 'verify'])->name('documents.verify');
    Route::post('/documents/{document}/reject', [DocumentController::class, 'reject'])->name('documents.reject');
    Route::post('/documents/{document}/replace', [DocumentController::class, 'replace'])->name('documents.replace');
    Route::get('/documents/{document}/history', [DocumentController::class, 'history'])->name('documents.history');
});

// Phase 5: notifications (all authenticated roles)
Route::middleware('auth')->group(function () {
    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [\App\Http\Controllers\NotificationController::class, 'markRead'])->name('notifications.read');
});

// Phase 5.1: CSV report exports (managers only, enforced in controller)
Route::middleware('auth')->group(function () {
    Route::get('/reports/applications.csv', [\App\Http\Controllers\ReportController::class, 'applicationsCsv'])->name('reports.applications.export');
    Route::get('/reports/merit-lists/{meritList}/entries.csv', [\App\Http\Controllers\ReportController::class, 'meritEntriesCsv'])->name('reports.merit.export');
    Route::get('/reports/selections.csv', [\App\Http\Controllers\ReportController::class, 'selectionsCsv'])->name('reports.selections.export');
});

// Dependent-select JSON endpoints for Blade management forms (web session auth;
// the token-authenticated mirrors live in routes/api.php as api.dependent-selects.*)
Route::middleware(['auth', 'role:admin,university_admin'])->group(function () {
    Route::get('/dependent-selects/universities/{university}/academic-sessions/options', [\App\Http\Controllers\DependentSelectController::class, 'sessionsByUniversity'])->name('dependent-selects.sessions');
});

// NOTE: Sanctum-protected REST API routes live in routes/api.php
// (registered with the `api:` prefix in bootstrap/app.php).