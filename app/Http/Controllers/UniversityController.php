<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UniversityScope;
use App\Models\Scholarship;
use App\Models\StudentProfile;
use App\Models\University;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UniversityController extends Controller
{
    use UniversityScope;

    public function index(Request $request)
    {
        $this->ensureCentralAdmin($request);

        $query = University::query()
            ->withCount(['scholarships', 'universityAdmins', 'academicSessions'])
            ->when($request->input('q'), fn($q, $term) => $q->where(function ($w) use ($term) {
                $w->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%");
            }))
            ->when($request->input('status'), fn($q, $s) => $q->where('status', $s))
            ->when($request->input('type'), fn($q, $t) => $q->where('type', $t))
            ->orderBy('name');

        $perPage = $this->validatedPerPage($request);

        if ($request->expectsJson()) {
            return response()->json($query->paginate($perPage));
        }

        $universities = $query->paginate(15)->withQueryString();

        return view('universities.index', compact('universities'));
    }

    public function create(Request $request)
    {
        $this->ensureCentralAdmin($request);

        return view('universities.create');
    }

    public function store(Request $request)
    {
        $this->ensureCentralAdmin($request);

        $validated = $this->validateUniversity($request);
        if ($request->hasFile('logo')) {
            $validated['logo'] = $request->file('logo')->store('university-logos', 'public');
        }

        $university = University::create($validated);

        if ($request->expectsJson()) {
            return response()->json($university, 201);
        }

        return redirect()->route('admin.universities.index')->with('success', 'University created successfully!');
    }

    public function show(Request $request, University $university)
    {
        $this->ensureCentralAdmin($request);

        $university->loadCount(['academicSessions', 'scholarships', 'universityAdmins', 'studentProfiles']);

        if ($request->expectsJson()) {
            return response()->json($university);
        }

        $university->load(['academicSessions', 'universityAdmins']);
        $scholarships = $university->scholarships()->with('category')->latest('scholarships.id')->paginate(10);

        // Onboarding completeness: each step is satisfied by at least one record.
        $onboardingSteps = [
            ['key' => 'academic_sessions', 'label' => 'At least one academic session', 'done' => $university->academic_sessions_count > 0, 'route' => route('admin.sessions.create', ['university_id' => $university->id])],
            ['key' => 'university_admins', 'label' => 'University administrator assigned', 'done' => $university->university_admins_count > 0, 'route' => route('admin.university-admins.create', ['university_id' => $university->id])],
        ];
        $onboarding = [
            'steps' => $onboardingSteps,
            'completed' => collect($onboardingSteps)->where('done', true)->count(),
            'total' => count($onboardingSteps),
            'missing' => collect($onboardingSteps)->where('done', false)->pluck('label')->values()->all(),
        ];

        return view('universities.show', compact('university', 'scholarships', 'onboarding'));
    }

    public function edit(Request $request, University $university)
    {
        $this->ensureCentralAdmin($request);

        return view('universities.edit', compact('university'));
    }

    public function update(Request $request, University $university)
    {
        $this->ensureCentralAdmin($request);

        $validated = $this->validateUniversity($request, $university);
        if ($request->hasFile('logo')) {
            if ($university->logo) {
                Storage::disk('public')->delete($university->logo);
            }
            $validated['logo'] = $request->file('logo')->store('university-logos', 'public');
        }

        $university->update($validated);

        if ($request->expectsJson()) {
            return response()->json($university->fresh());
        }

        return redirect()->route('admin.universities.index')->with('success', 'University updated successfully!');
    }

    public function destroy(Request $request, University $university)
    {
        $this->ensureCentralAdmin($request);

        // Deleting a university removes its links everywhere:
        //  - scholarships stay, but are unassigned from this university (a
        //    scholarship shared with other universities keeps those);
        //  - users belonging to this university (its university admins and
        //    staff) are deleted; Super Admins and the acting admin never are;
        //  - students keep their accounts, but their profile is unlinked and
        //    its verification reset, so they pick a university again;
        //  - applications, merit lists and audits keep their history with the
        //    university cleared; its sessions and budget allocations are
        //    removed (database foreign keys).
        $logo = $university->logo;
        $counts = DB::transaction(function () use ($university) {
            $scholarships = $university->scholarships()->get();
            foreach ($scholarships as $scholarship) {
                $remaining = $scholarship->universities()
                    ->where('universities.id', '!=', $university->id)
                    ->get()
                    ->mapWithKeys(fn ($u) => [$u->id => $u->pivot->available_seats])
                    ->all();
                $scholarship->syncUniversities($remaining);
            }
            // Legacy summary-mirror rows missing from the assignment table.
            Scholarship::where('university_id', $university->id)->update(['university_id' => null]);

            $users = User::where('university_id', $university->id)
                ->where('role', '!=', 'admin')
                ->where('id', '!=', auth()->id())
                ->get();
            $users->each->delete();
            // Anyone left (a Super Admin) is only unlinked.
            User::where('university_id', $university->id)->update(['university_id' => null]);

            $profiles = StudentProfile::where('university_id', $university->id)->update([
                'university_id' => null,
                'academic_session_id' => null,
                'verification_status' => null,
                'verification_submitted_at' => null,
                'verified_by' => null,
                'verified_at' => null,
                'verification_rejection_reason' => null,
            ]);

            $university->delete();

            return ['scholarships' => $scholarships->count(), 'users' => $users->count(), 'profiles' => $profiles];
        });

        if ($logo) {
            Storage::disk('public')->delete($logo);
        }

        if ($request->expectsJson()) {
            return response()->json(null, 204);
        }

        return redirect()->route('admin.universities.index')->with('success', sprintf(
            'University deleted. %d scholarship(s) unassigned, %d user account(s) deleted, %d student profile(s) unlinked.',
            $counts['scholarships'], $counts['users'], $counts['profiles']
        ));
    }

    public function activate(Request $request, University $university)
    {
        return $this->transitionStatus($request, $university, 'active');
    }

    public function deactivate(Request $request, University $university)
    {
        return $this->transitionStatus($request, $university, 'inactive');
    }

    private function transitionStatus(Request $request, University $university, string $status)
    {
        $this->ensureCentralAdmin($request);
        $university->update(['status' => $status]);

        if ($request->expectsJson()) {
            return response()->json($university->fresh());
        }

        $message = 'University ' . ($status === 'active' ? 'activated' : 'deactivated') . ' successfully!';

        if ($status === 'active') {
            // Activation is not blocked, but incomplete onboarding is surfaced
            // clearly so the central admin knows what setup is still missing.
            $university->loadCount(['academicSessions', 'universityAdmins']);
            $missing = collect([
                'academic session' => $university->academic_sessions_count,
                'university administrator' => $university->university_admins_count,
            ])->filter(fn($count) => $count === 0)->keys()->all();

            if ($missing) {
                $message .= ' Warning: onboarding is incomplete — missing ' . implode(', ', $missing) . '. Complete setup from the university page.';
            }
        }

        return redirect()->back()->with('success', $message);
    }

    private function validateUniversity(Request $request, ?University $university = null): array
    {
        $isUpdate = $university !== null;

        return $request->validate([
            'name' => ($isUpdate ? 'sometimes|' : '') . 'required|string|max:200',
            'code' => [
                $isUpdate ? 'sometimes' : 'required', 'string', 'max:50',
                Rule::unique('universities', 'code')->ignore($university?->id),
            ],
            'logo' => 'nullable|file|mimes:jpg,jpeg,png,svg,webp|max:2048',
            'type' => 'nullable|in:public,private',
            'description' => 'nullable|string',
            'website' => 'nullable|url|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'country' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'established_year' => 'nullable|integer|min:1800|max:' . now()->year,
            'accreditation' => 'nullable|string|max:255',
            'status' => 'nullable|in:active,inactive',
        ]);
    }
}
