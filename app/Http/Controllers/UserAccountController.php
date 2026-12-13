<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UniversityScope;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Activate/deactivate student and teacher accounts (Phase 5.1).
 * Mirrors the university-admin pattern: records are preserved, only
 * is_active flips and Sanctum tokens are revoked on deactivation.
 * Users are never hard-deleted here.
 */
class UserAccountController extends Controller
{
    use UniversityScope;

    public function activate(Request $request, User $user)
    {
        $this->ensureManageableAccount($user);
        $user->update(['is_active' => true]);

        return $this->respond($request, $user, 'Account activated successfully!');
    }

    public function deactivate(Request $request, User $user)
    {
        $this->ensureManageableAccount($user);

        if ((int) $user->id === (int) Auth::id()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'You cannot deactivate your own account.'], 422)
                : back()->withErrors(['account' => 'You cannot deactivate your own account.']);
        }

        $user->update(['is_active' => false]);
        // Revoke API tokens so a deactivated account cannot keep using the API.
        $user->tokens()->delete();

        return $this->respond($request, $user, 'Account deactivated successfully!');
    }

    private function ensureManageableAccount(User $user): void
    {
        $actor = Auth::user();

        if ($user->isAdmin() || $user->isUniversityAdmin()) {
            abort(403, 'This endpoint manages student and teacher accounts only.');
        }

        if ($actor->isAdmin()) {
            return;
        }

        if ($actor->isUniversityAdmin() && $user->isStudent()) {
            $universityId = StudentProfile::where('user_id', $user->id)->value('university_id');
            if ($universityId !== null && (int) $universityId === (int) $actor->university_id) {
                return;
            }
            abort(404);
        }

        abort(403, 'Unauthorized');
    }

    private function respond(Request $request, User $user, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json($user->fresh());
        }
        return redirect()->back()->with('success', $message);
    }
}
