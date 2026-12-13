<?php

use Illuminate\Support\Facades\Route;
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
use App\Http\Controllers\ScholarshipCategoryController;

Route::middleware('auth:sanctum')->group(function () {
    // Scholarships
    Route::get('/scholarships', [ScholarshipController::class, 'index'])->middleware('student.verified');
    Route::post('/scholarships', [ScholarshipController::class, 'store']);
    Route::get('/scholarships/{scholarship}', [ScholarshipController::class, 'show'])->middleware('student.verified');
    Route::put('/scholarships/{scholarship}', [ScholarshipController::class, 'update']);
    Route::delete('/scholarships/{scholarship}', [ScholarshipController::class, 'destroy']);
    Route::post('/scholarships/{scholarship}/publish', [ScholarshipController::class, 'publish']);
    Route::post('/scholarships/{scholarship}/unpublish', [ScholarshipController::class, 'unpublish']);
    Route::post('/scholarships/{scholarship}/archive', [ScholarshipController::class, 'archive']);

    // Scholarship Categories
    Route::get('/scholarship-categories', [ScholarshipCategoryController::class, 'index']);
    Route::post('/scholarship-categories', [ScholarshipCategoryController::class, 'store']);
    Route::get('/scholarship-categories/{category}', [ScholarshipCategoryController::class, 'show']);
    Route::put('/scholarship-categories/{category}', [ScholarshipCategoryController::class, 'update']);
    Route::delete('/scholarship-categories/{category}', [ScholarshipCategoryController::class, 'destroy']);
    
    // Applications
    Route::get('/applications', [ApplicationController::class, 'index']);
    Route::post('/applications', [ApplicationController::class, 'store'])->middleware('student.verified');
    Route::get('/applications/{application}', [ApplicationController::class, 'show']);
    Route::put('/applications/{application}', [ApplicationController::class, 'update']);
    Route::delete('/applications/{application}', [ApplicationController::class, 'destroy']);
    Route::post('/applications/{application}/withdraw', [ApplicationController::class, 'withdraw'])->name('api.applications.withdraw');
    
    // Panels
    Route::get('/panels', [PanelController::class, 'index']);
    Route::post('/panels', [PanelController::class, 'store']);
    Route::get('/panels/{panel}', [PanelController::class, 'show']);
    Route::put('/panels/{panel}', [PanelController::class, 'update']);
    Route::delete('/panels/{panel}', [PanelController::class, 'destroy']);
    
    // Student Profiles
    Route::get('/student-profiles', [StudentProfileController::class, 'index']);
    Route::post('/student-profiles', [StudentProfileController::class, 'store']);
    Route::get('/student-profiles/{studentProfile}', [StudentProfileController::class, 'show']);
    Route::put('/student-profiles/{studentProfile}', [StudentProfileController::class, 'update']);
    Route::delete('/student-profiles/{studentProfile}', [StudentProfileController::class, 'destroy']);
    
    // Approved Students
    Route::get('/approved-students', [ApprovedStudentController::class, 'index']);
    Route::post('/approved-students', [ApprovedStudentController::class, 'store']);
    Route::get('/approved-students/{approvedStudent}', [ApprovedStudentController::class, 'show']);
    Route::put('/approved-students/{approvedStudent}', [ApprovedStudentController::class, 'update']);
    Route::delete('/approved-students/{approvedStudent}', [ApprovedStudentController::class, 'destroy']);
    
    // Documents
    Route::get('/documents', [DocumentController::class, 'index']);
    Route::post('/documents', [DocumentController::class, 'store']);
    Route::get('/documents/{document}', [DocumentController::class, 'show']);
    Route::put('/documents/{document}', [DocumentController::class, 'update']);
    Route::get('/documents/{document}/download', [DocumentController::class, 'download']);
    Route::post('/documents/{document}/verify', [DocumentController::class, 'verify'])->name('api.documents.verify');
    Route::post('/documents/{document}/reject', [DocumentController::class, 'reject'])->name('api.documents.reject');
    Route::post('/documents/{document}/replace', [DocumentController::class, 'replace'])->name('api.documents.replace');
    Route::get('/documents/{document}/history', [DocumentController::class, 'history'])->name('api.documents.history');
    Route::delete('/documents/{document}', [DocumentController::class, 'destroy']);
    
    // Interview Marks
    Route::get('/interview-marks', [InterviewMarkController::class, 'index']);
    Route::post('/interview-marks', [InterviewMarkController::class, 'store']);
    Route::get('/interview-marks/{interviewMark}', [InterviewMarkController::class, 'show']);
    Route::put('/interview-marks/{interviewMark}', [InterviewMarkController::class, 'update']);
    Route::delete('/interview-marks/{interviewMark}', [InterviewMarkController::class, 'destroy']);
    
    // Notifications (Phase 5)
    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('api.notifications.index');
    Route::get('/notifications/unread-count', [\App\Http\Controllers\NotificationController::class, 'unreadCount'])->name('api.notifications.unread-count');
    Route::post('/notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'markAllRead'])->name('api.notifications.read-all');
    Route::post('/notifications/{notification}/read', [\App\Http\Controllers\NotificationController::class, 'markRead'])->name('api.notifications.read');

    // Communication audits (Phase 5, central admin)
    Route::get('/communication-audits', [\App\Http\Controllers\CommunicationAuditController::class, 'index'])->name('api.communication-audits.index');

    // CSV reports (Phase 5.1, managers only)
    Route::get('/reports/applications.csv', [\App\Http\Controllers\ReportController::class, 'applicationsCsv'])->name('api.reports.applications');
    Route::get('/reports/merit-lists/{meritList}/entries.csv', [\App\Http\Controllers\ReportController::class, 'meritEntriesCsv'])->name('api.reports.merit');
    Route::get('/reports/selections.csv', [\App\Http\Controllers\ReportController::class, 'selectionsCsv'])->name('api.reports.selections');

    // Student/teacher account activation (Phase 5.1)
    Route::post('/users/{user}/activate', [\App\Http\Controllers\UserAccountController::class, 'activate'])->name('api.users.activate');
    Route::post('/users/{user}/deactivate', [\App\Http\Controllers\UserAccountController::class, 'deactivate'])->name('api.users.deactivate');
    
    // Teacher Panels
    Route::get('/teacher-panels', [TeacherPanelController::class, 'index']);
    Route::post('/teacher-panels', [TeacherPanelController::class, 'store']);
    Route::get('/teacher-panels/{teacherPanel}', [TeacherPanelController::class, 'show']);
    Route::put('/teacher-panels/{teacherPanel}', [TeacherPanelController::class, 'update']);
    Route::delete('/teacher-panels/{teacherPanel}', [TeacherPanelController::class, 'destroy']);
    
    // Teacher Students
    Route::get('/teacher-students', [TeacherStudentController::class, 'index']);
    Route::post('/teacher-students', [TeacherStudentController::class, 'store']);
    Route::get('/teacher-students/{teacherStudent}', [TeacherStudentController::class, 'show']);
    Route::put('/teacher-students/{teacherStudent}', [TeacherStudentController::class, 'update']);
    Route::delete('/teacher-students/{teacherStudent}', [TeacherStudentController::class, 'destroy']);
    
    // Teacher Student Marks
    Route::get('/teacher-student-marks', [TeacherStudentMarkController::class, 'index']);
    Route::post('/teacher-student-marks', [TeacherStudentMarkController::class, 'store']);
    Route::get('/teacher-student-marks/{teacherStudentMark}', [TeacherStudentMarkController::class, 'show']);
    Route::put('/teacher-student-marks/{teacherStudentMark}', [TeacherStudentMarkController::class, 'update']);
    Route::delete('/teacher-student-marks/{teacherStudentMark}', [TeacherStudentMarkController::class, 'destroy']);

    // Universities (central admin only; enforced in controller)
    Route::get('/universities', [\App\Http\Controllers\UniversityController::class, 'index']);
    Route::post('/universities', [\App\Http\Controllers\UniversityController::class, 'store']);
    Route::get('/universities/{university}', [\App\Http\Controllers\UniversityController::class, 'show']);
    Route::put('/universities/{university}', [\App\Http\Controllers\UniversityController::class, 'update']);
    Route::delete('/universities/{university}', [\App\Http\Controllers\UniversityController::class, 'destroy']);
    Route::post('/universities/{university}/activate', [\App\Http\Controllers\UniversityController::class, 'activate']);
    Route::post('/universities/{university}/deactivate', [\App\Http\Controllers\UniversityController::class, 'deactivate']);

    // University administrators (central admin only)
    Route::get('/university-administrators', [\App\Http\Controllers\UniversityAdministratorController::class, 'index']);
    Route::post('/university-administrators', [\App\Http\Controllers\UniversityAdministratorController::class, 'store']);
    Route::get('/university-administrators/{universityAdmin}', [\App\Http\Controllers\UniversityAdministratorController::class, 'show']);
    Route::put('/university-administrators/{universityAdmin}', [\App\Http\Controllers\UniversityAdministratorController::class, 'update']);
    Route::delete('/university-administrators/{universityAdmin}', [\App\Http\Controllers\UniversityAdministratorController::class, 'destroy']);
    Route::post('/university-administrators/{universityAdmin}/activate', [\App\Http\Controllers\UniversityAdministratorController::class, 'activate']);
    Route::post('/university-administrators/{universityAdmin}/deactivate', [\App\Http\Controllers\UniversityAdministratorController::class, 'deactivate']);
    Route::post('/university-administrators/{universityAdmin}/reset-password', [\App\Http\Controllers\UniversityAdministratorController::class, 'resetPassword']);

    // University structure (central all; university_admin scoped)




    Route::get('/academic-sessions', [\App\Http\Controllers\AcademicSessionController::class, 'index']);
    Route::post('/academic-sessions', [\App\Http\Controllers\AcademicSessionController::class, 'store']);
    Route::get('/academic-sessions/{session}', [\App\Http\Controllers\AcademicSessionController::class, 'show']);
    Route::put('/academic-sessions/{session}', [\App\Http\Controllers\AcademicSessionController::class, 'update']);
    Route::delete('/academic-sessions/{session}', [\App\Http\Controllers\AcademicSessionController::class, 'destroy']);

    // Merit lists & selection (Phase 4)
    Route::get('/merit-lists', [\App\Http\Controllers\MeritListController::class, 'index'])->name('api.merit-lists.index');
    Route::get('/merit-lists/{meritList}', [\App\Http\Controllers\MeritListController::class, 'show'])->name('api.merit-lists.show');
    Route::get('/merit-lists/{meritList}/audits', [\App\Http\Controllers\MeritListController::class, 'audits'])->name('api.merit-lists.audits');
    Route::post('/merit-lists/{meritList}/submit-review', [\App\Http\Controllers\MeritListController::class, 'submitReview'])->name('api.merit-lists.submit-review');
    Route::post('/merit-lists/{meritList}/submit-recommendations', [\App\Http\Controllers\MeritListController::class, 'submitRecommendations'])->name('api.merit-lists.submit-recommendations');
    Route::post('/merit-lists/{meritList}/approve', [\App\Http\Controllers\MeritListController::class, 'approve'])->name('api.merit-lists.approve');
    Route::post('/merit-lists/{meritList}/publish', [\App\Http\Controllers\MeritListController::class, 'publish'])->name('api.merit-lists.publish');
    Route::get('/scholarships/{scholarship}/merit-lists', [\App\Http\Controllers\MeritListController::class, 'scholarshipLists'])->name('api.scholarships.merit-lists');
    Route::post('/scholarships/{scholarship}/merit-lists/generate', [\App\Http\Controllers\MeritListController::class, 'generateFromScholarship'])->name('api.scholarships.merit-lists.generate');
    Route::match(['get', 'put'], '/scholarships/{scholarship}/merit-settings', [\App\Http\Controllers\MeritListController::class, 'settings'])->name('api.scholarships.merit-settings');
    Route::post('/merit-entries/{entry}/decision', [\App\Http\Controllers\MeritListController::class, 'decision'])->name('api.merit-entries.decision');
    Route::post('/merit-entries/{entry}/disqualify', [\App\Http\Controllers\MeritListController::class, 'disqualify'])->name('api.merit-entries.disqualify');
    Route::post('/merit-entries/{entry}/promote', [\App\Http\Controllers\MeritListController::class, 'promote'])->name('api.merit-entries.promote');
    Route::get('/merit/my-results', [\App\Http\Controllers\StudentMeritResultController::class, 'index'])->name('api.merit.my-results');
});

// Dependent-select JSON endpoints for management forms.
// Accepts Sanctum tokens (API clients) or the web session cookie (Blade forms).
Route::middleware('auth:sanctum,web')->group(function () {
    Route::get('/universities/{university}/academic-sessions/options', [\App\Http\Controllers\DependentSelectController::class, 'sessionsByUniversity'])->name('api.dependent-selects.sessions');
});