<?php

namespace App\Http\Controllers\Users\Auth;

use App\Enums\RoleStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\LoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        return view('users.auth.login');
    }

    public function postLogin(LoginRequest $request)
    {
        $emailPhone = $request->input('email_phone');
        $password   = $request->input('password');

        // Check if input is email or phone
        $field = filter_var($emailPhone, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        $user = User::where($field, $emailPhone)->first();

        if (! $user) {
            return redirect()->back()->withInput()->with('error', 'Tài khoản không tồn tại');
        }

        if ($user->status === 'banned') {
            return redirect()->back()->withInput()->with('error', 'Tài khoản đã bị khóa');
        }

        if (Auth::attempt([$field => $emailPhone, 'password' => $password], $request->boolean('remember'))) {
            $request->session()->regenerate();

            // Redirect về trang được yêu cầu (từ modal hoặc intended)
            $redirectTo = $request->input('redirect_to') ?? session('redirect_after_login');
            session()->forget('redirect_after_login');

            return redirect()->to($redirectTo ?? route('index'));
        }

        return redirect()->back()->withInput()->with('error', 'Email/SĐT hoặc mật khẩu không chính xác');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        return redirect()->route('index');
    }

    // post register
    public function register(Request $request)
    {
        return view('users.auth.register');
    }

    public function postRegister(Request $request)
    {
        $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed'],
        ]);

        $user = User::create([
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => $request->password,
            'role' => RoleStatus::CUSTOMER,
        ]);

        $user->sendEmailVerificationNotification();

        Auth::login($user);

        // Redirect về trang được yêu cầu sau khi đăng ký
        $redirectTo = $request->input('redirect_to');
        return redirect()->to($redirectTo ?? route('index'))
            ->with('success', 'Đăng ký thành công');
    }

    public function verify(Request $request, $id, $hash)
    {

        $user = User::find($id);

        if (! $user) {
            return redirect()->route('login')->with('error', 'Tài khoản không tồn tại');
        }

        if (sha1($user->getEmailForVerification()) !== $hash) {
            return redirect()->route('login')->with('error', 'Mã xác minh không đúng');
        }

        $user->markEmailAsVerified();

        return redirect()->route('login')->with('success', 'Xác minh thành công');
    }
}
