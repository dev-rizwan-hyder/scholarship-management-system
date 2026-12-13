<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

/**
 * Self-service password reset via Laravel's password broker (Phase 5.1).
 *
 * Anti-enumeration: every well-formed request receives the same generic
 * success message, whether or not the email is registered. Delivery goes
 * through the configured mailer (config/mail.php) — when mail is the
 * default "log" driver, links are logged, not delivered, which the
 * generic wording below never misrepresents as a delivered email.
 */
class PasswordResetController extends Controller
{
    public const GENERIC_MESSAGE = 'If an account with that email address is registered, a password reset link has been sent. Please check your inbox.';

    public function requestForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:100',
        ]);

        $user = \App\Models\User::where('email', $request->input('email'))->first();

        if ($user) {
            Password::sendResetLink($request->only('email'));
        }

        return back()->with('success', self::GENERIC_MESSAGE);
    }

    public function resetForm(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'email' => 'required|email|max:100',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                // Note: this app's users table has no remember_token column.
                $user->forceFill([
                    'password' => Hash::make($password),
                ]);
                $user->save();

                // A password reset should not leave old API clients usable.
                $user->tokens()->delete();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', 'Your password has been reset. You can now log in with your new password.');
        }

        return back()->withErrors([
            'email' => 'This password reset link is invalid or has expired. Please request a new one.',
        ])->onlyInput('email');
    }
}
