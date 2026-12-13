<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * "My Profile" pages (UI completion): students maintain their academic
 * profile (StudentProfileController@upsertMine); every role can update
 * account name/email and optionally change their password here.
 */
class ProfileController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if ($user->isStudent()) {
            $profile = $user->studentProfile()->first();

            return view('profile.student', [
                'user' => $user,
                'profile' => $profile,
                'universities' => \App\Models\University::where('status', 'active')->orderBy('name')->get(),
                'academicSessions' => \App\Models\AcademicSession::orderByDesc('id')->get(),
            ]);
        }

        return view('profile.account', ['user' => $user]);
    }

    public function updateAccount(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:8|confirmed',
            'current_password' => 'nullable|string',
        ]);

        if (!empty($validated['password'])) {
            if (empty($validated['current_password']) || !Hash::check($validated['current_password'], $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => 'Your current password is incorrect.',
                ]);
            }
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }
        unset($validated['current_password']);

        $user->update($validated);

        if ($request->expectsJson()) {
            return response()->json($user->fresh());
        }

        return redirect()->route('profile.index')->with('success', 'Account details updated successfully.');
    }
}
