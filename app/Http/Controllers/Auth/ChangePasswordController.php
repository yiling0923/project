<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\RememberToken;
use App\Models\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Mock "Choose your password" / "Choose your PIN": the password was set by someone else
 * (new account or reset by an admin), so the person must pick their own before using the system.
 */
class ChangePasswordController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if (! $request->user()->must_change_password) {
            return redirect()->route($request->user()->homeRoute());
        }

        return view('pages.auth.change-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->validate(
            ['password' => ['required', 'string', Password::defaults(), 'confirmed']],
            ['password.confirmed' => 'The two passwords do not match.'],
        );
        if (Hash::check($request->input('password'), $user->password)) {
            throw ValidationException::withMessages(['password' => 'Choose a password that is different from the one you were given.']);
        }

        $user->forceFill(['password' => $request->input('password'), 'must_change_password' => false, 'password_changed_at' => now()])->save();
        // other devices that still know or remember the old password are signed out (this one stays signed in)
        RememberToken::where('user_id', $user->id)->delete();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        }
        SecurityLog::record($user, 'password_changed', 'Chose own password at first sign-in');

        return redirect()->route($user->homeRoute())->with('toast', 'Password saved');
    }
}
