<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\PasswordResetRequest;
use App\Notifications\Admin\PasswordResetNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class PasswordResetController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('admin.pages.auth.forgot_password');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ForgotPasswordRequest $request)
    {
        $status = Password::sendResetLink(
            ['email' => $request->email],
            function ($user, $token) {
                $user->notify(new PasswordResetNotification($token));
            }
        );

        return $status === Password::RESET_LINK_SENT
        ? redirect()->route('admin.login', ['locale' => app()->getLocale()])->with('success', 'Reset password link sent to your email')
       : back()->with('error', 'Reset password link sent to your email');
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, string $token)
    {
        return view('admin.pages.auth.reset_password', ['token' => $token, 'email' => $request->email]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(PasswordResetRequest $request, string $token)
    {
        $status = Password::broker('admins')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => bcrypt($password),
                ])->save();
            }
        );

        return $status == Password::PASSWORD_RESET
       ? redirect()->route('admin.login', ['locale' => app()->getLocale()])->with('success', 'Password reset successfully')
       : back()->with('error', 'Password reset failed');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
