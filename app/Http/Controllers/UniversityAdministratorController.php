<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UniversityScope;
use App\Models\University;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Central-admin management of university_admin accounts.
 * Each university admin is bound to exactly one university.
 */
class UniversityAdministratorController extends Controller
{
    use UniversityScope;

    public function index(Request $request)
    {
        $this->ensureCentralAdmin($request);

        $query = User::query()->where('role', 'university_admin')->with('university')
            ->when($request->input('university_id'), fn($q, $id) => $q->where('university_id', $id))
            ->when($request->input('q'), fn($q, $term) => $q->where(function ($w) use ($term) {
                $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%");
            }))
            ->orderByDesc('id');

        $perPage = $this->validatedPerPage($request);

        if ($request->expectsJson()) {
            return response()->json($query->paginate($perPage));
        }

        $administrators = $query->paginate(15)->withQueryString();
        $universities = University::orderBy('name')->get();

        return view('university-admins.index', compact('administrators', 'universities'));
    }

    public function create(Request $request)
    {
        $this->ensureCentralAdmin($request);

        $universities = University::orderBy('name')->get();

        return view('university-admins.create', compact('universities'));
    }

    public function store(Request $request)
    {
        $this->ensureCentralAdmin($request);

        $validated = $this->validateAdministrator($request);
        $validated['password'] = Hash::make($validated['password']);
        $validated['role'] = 'university_admin';

        $user = User::create($validated);

        if ($request->expectsJson()) {
            return response()->json($user->load('university'), 201);
        }

        return redirect()->route('admin.university-admins.index')->with('success', 'University administrator created successfully!');
    }

    public function show(Request $request, User $universityAdmin)
    {
        $this->ensureCentralAdmin($request);
        $this->ensureUniversityAdministrator($universityAdmin);

        return response()->json($universityAdmin->load('university'));
    }

    public function edit(Request $request, User $universityAdmin)
    {
        $this->ensureCentralAdmin($request);
        $this->ensureUniversityAdministrator($universityAdmin);

        $universities = University::orderBy('name')->get();

        return view('university-admins.edit', compact('universityAdmin', 'universities'));
    }

    public function update(Request $request, User $universityAdmin)
    {
        $this->ensureCentralAdmin($request);
        $this->ensureUniversityAdministrator($universityAdmin);

        $validated = $this->validateAdministrator($request, $universityAdmin);
        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $universityAdmin->update($validated);

        if ($request->expectsJson()) {
            return response()->json($universityAdmin->load('university'));
        }

        return redirect()->route('admin.university-admins.index')->with('success', 'University administrator updated successfully!');
    }

    public function activate(Request $request, User $universityAdmin)
    {
        $this->ensureCentralAdmin($request);
        $this->ensureUniversityAdministrator($universityAdmin);

        $universityAdmin->update(['is_active' => true]);

        if ($request->expectsJson()) {
            return response()->json($universityAdmin->load('university'));
        }

        return redirect()->back()->with('success', 'University administrator activated successfully!');
    }

    public function deactivate(Request $request, User $universityAdmin)
    {
        $this->ensureCentralAdmin($request);
        $this->ensureUniversityAdministrator($universityAdmin);

        $universityAdmin->update(['is_active' => false]);
        // Revoke API tokens so a deactivated account cannot keep using the API.
        $universityAdmin->tokens()->delete();

        if ($request->expectsJson()) {
            return response()->json($universityAdmin->load('university'));
        }

        return redirect()->back()->with('success', 'University administrator deactivated successfully!');
    }

    public function resetPasswordForm(Request $request, User $universityAdmin)
    {
        $this->ensureCentralAdmin($request);
        $this->ensureUniversityAdministrator($universityAdmin);

        return view('university-admins.reset-password', compact('universityAdmin'));
    }

    public function resetPassword(Request $request, User $universityAdmin)
    {
        $this->ensureCentralAdmin($request);
        $this->ensureUniversityAdministrator($universityAdmin);

        $validated = $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $universityAdmin->update(['password' => Hash::make($validated['password'])]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Password reset successfully.']);
        }

        return redirect()->route('admin.university-admins.index')
            ->with('success', 'Password reset successfully for ' . $universityAdmin->name . '.');
    }

    public function destroy(Request $request, User $universityAdmin)
    {
        $this->ensureCentralAdmin($request);
        $this->ensureUniversityAdministrator($universityAdmin);

        if ($universityAdmin->id === auth()->id()) {
            $message = 'You cannot delete your own account.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->withErrors(['university_admin' => $message]);
        }

        $universityAdmin->delete();

        if ($request->expectsJson()) {
            return response()->json(null, 204);
        }

        return redirect()->route('admin.university-admins.index')->with('success', 'University administrator deleted successfully!');
    }

    private function ensureUniversityAdministrator(User $user): void
    {
        if (!$user->isUniversityAdmin()) {
            abort(404);
        }
    }

    private function validateAdministrator(Request $request, ?User $user = null): array
    {
        $isUpdate = $user !== null;

        return $request->validate([
            'name' => ($isUpdate ? 'sometimes|' : '') . 'required|string|max:100',
            'email' => [
                $isUpdate ? 'sometimes' : 'required', 'email', 'max:100',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'password' => $isUpdate ? 'nullable|string|min:6|confirmed' : 'required|string|min:6|confirmed',
            'university_id' => ($isUpdate ? 'sometimes|' : '') . 'required|integer|exists:universities,id',
        ]);
    }
}
