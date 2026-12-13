<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Scholarship access gate for students (web + API).
 *
 * A student may browse scholarships, open scholarship details or submit an
 * application only after their university profile is approved by their
 * university admin. Other roles and guests pass through unchanged (their
 * own visibility rules apply in the controllers).
 */
class EnsureStudentVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isStudent() && !$user->hasVerifiedUniversityProfile()) {
            $message = self::messageFor($user);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => $message,
                    'verification_status' => $user->studentProfile?->verification_status ?? 'not_submitted',
                ], 403);
            }

            return redirect()->route('student.dashboard')->with('warning', $message);
        }

        return $next($request);
    }

    public static function messageFor($user): string
    {
        $profile = $user->studentProfile;

        return match ($profile?->verification_status) {
            'pending' => 'Your university profile is awaiting verification by your university. Scholarships become available once it is approved.',
            'rejected' => 'Your university profile was not verified. Please correct your profile and resubmit it for verification before browsing scholarships.',
            default => 'Please complete your profile and select your university. Scholarships become available after your university verifies your profile.',
        };
    }
}
