<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.change-password');
    }

    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $password = (string) $request->validated('password');

        $request->user()->forceFill([
            'password' => $password,
            'must_change_password' => false,
        ])->save();

        Auth::logoutOtherDevices($password);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Password berhasil diganti');
    }
}
