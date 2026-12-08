<?php

namespace App\Http\Requests\Admin;

use App\Enums\AdminStatus;
use App\Models\Admin;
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
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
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

        $guard = Auth::guard('admin');

        // The admins provider uses App\Models\Admin, whose global scope already
        // limits lookups to role admin/staff; the closure below states it explicitly.
        $credentials = [
            'email' => (string) $this->input('email'),
            'password' => (string) $this->input('password'),
            fn ($query) => $query->whereIn('role', Admin::backOfficeRoles()),
        ];

        if (! $guard->attempt($credentials, $this->boolean('remember'))) {
            $this->failLogin();
        }

        $user = $guard->user();

        // Defence in depth: re-check role and status after the attempt.
        if (! $user instanceof Admin || ! $user->isBackOffice()) {
            $guard->logout();
            $this->failLogin();
        }

        $status = $user->status instanceof AdminStatus ? $user->status->value : (int) $user->status;

        if ($status !== AdminStatus::ACTIVE->value) {
            $guard->logout();
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.account_inactive'),
            ]);
        }

        RateLimiter::clear($this->throttleKey()); // Clear Rate Limit
    }

    /**
     * @throws ValidationException
     */
    protected function failLogin(): never
    {
        RateLimiter::hit($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.failed'),
        ]);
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
            Str::lower((string) $this->input('email')).'|'.$this->ip()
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
