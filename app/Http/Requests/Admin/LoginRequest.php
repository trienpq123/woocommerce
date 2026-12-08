<?php

namespace App\Http\Requests\Admin;

use App\Enums\AdminStatus;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'max:255'],
            'password' => [
                'required',
            ],
            'remember' => ['sometimes', 'boolean'],
            // 'g-capcha-response' => ['required', new \App\Rules\RecapchaRule()],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages()
    {
        return [
            'password.regex' => __('auth.password_regex'),
        ];
    }

    public function authenticate()
    {
        $this->ensureIsNotRateLimited(); // Check Rate Limit

        \Log::debug('Attempting to login with credentials:', $this->only('email', 'password'));

        if (! Auth::guard('admin')->attempt(
            $this->only('email', 'password'),
            $this->boolean('remember')
        )) {
            \Log::debug('Login failed - invalid credentials');
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        \Log::debug('Login successful');

        // check status
        $user = Auth::guard('admin')->user();
        \Log::debug('User status:', ['status' => $user->status, 'active' => AdminStatus::ACTIVE->value]);

        if ($user->status != AdminStatus::ACTIVE->value) {
            Auth::guard('admin')->logout();
            throw ValidationException::withMessages([
                'email' => trans('auth.account_inactive'),
            ]);
        }

        RateLimiter::clear($this->throttleKey()); // Clear Rate Limit
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @return void
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited()
    {
        if (RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            throw ValidationException::withMessages([
                'email' => trans('auth.throttle', [
                    'seconds' => RateLimiter::availableIn($this->throttleKey()),
                    'minutes' => ceil(RateLimiter::availableIn($this->throttleKey()) / 60),
                ]),
            ]);
        }
    }

    /**
     * Get the rate limiting throttle key for the request.
     *
     * @return string
     */
    public function throttleKey()
    {
        return Str::transliterate(
            Str::lower($this->input('email')).'|'.$this->ip()
        );
    }

    /**
     *  Handle Login Failed and Increment failed attempts
     *
     * @return void
     */
    protected function handleLoginFailed()
    {
        User::where('email', $this->email)->increment('failed_attempts');
    }
}
