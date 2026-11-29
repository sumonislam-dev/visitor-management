<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Lets a signed-in user change their own password.
 */
class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('backend.account.password');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', 'different:current_password', Password::min(8)],
        ], [
            'current_password.current_password' => 'The current password is incorrect.',
            'password.different'                => 'The new password must be different from the current one.',
        ]);

        $user = $request->user();
        $user->forceFill(['password' => Hash::make($validated['password'])])->save();

        // Sign out other browsers/devices that used the old password, keep this session
        Auth::logoutOtherDevices($validated['password']);
        $request->session()->regenerate();

        ActivityLog::record('password.changed', "{$user->name} changed their password", $user);

        Toastr::success('Password changed successfully', 'Success');

        return redirect()->route('password.edit');
    }
}
