<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AccountPasswordController extends Controller
{
    public function edit()
    {
        return view('account.password');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(12)],
        ], [
            'current_password.current_password' => __('The current password is incorrect.'),
            'password.confirmed' => __('The new password confirmation does not match.'),
            'password.different' => __('The new password must be different from the current password.'),
            'password.min' => __('The new password must be at least 12 characters.'),
        ]);

        $request->user()->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
        ])->save();

        return redirect()->route('account.password.edit')->with('success', __('Your password has been changed.'));
    }
}
