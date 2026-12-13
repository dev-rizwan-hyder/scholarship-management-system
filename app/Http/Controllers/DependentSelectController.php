<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UniversityScope;
use App\Models\AcademicSession;
use App\Models\University;
use Illuminate\Http\Request;

/**
 * JSON endpoints feeding dependent affiliation dropdowns.
 *
 * Access: central admin (any university) and university admins (own
 * university only, 404 otherwise). Teachers and students are rejected —
 * dropdown data for management forms is not public information.
 * Responses contain only the fields the dropdowns need.
 *
 * After the academic-structure simplification (University -> Student),
 * the only remaining dependent dropdown is academic sessions by
 * university.
 */
class DependentSelectController extends Controller
{
    use UniversityScope;

    public function sessionsByUniversity(Request $request, University $university)
    {
        $this->ensureDependentAccess($request);
        $this->ensureUniversityAccess((int) $university->id);

        $data = AcademicSession::where('university_id', $university->id)
            ->where('session_status', '!=', 'archived')
            ->orderByDesc('id')
            ->get(['id', 'name', 'academic_year', 'university_id', 'session_status']);

        return response()->json(['data' => $data]);
    }

    private function ensureDependentAccess(Request $request): void
    {
        $user = auth()->user();

        $allowed = $user
            && $user->isActive()
            && $user->canManageScholarships()
            && (!$user->isUniversityAdmin() || $user->university_id);

        if (!$allowed) {
            if ($request->expectsJson()) {
                abort(response()->json(['message' => 'Unauthorized'], 403));
            }
            abort(403, 'Unauthorized');
        }
    }
}
