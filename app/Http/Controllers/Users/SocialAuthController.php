<?php

namespace App\Http\Controllers\Users;

use App\Enums\AdminStatus;
use App\Enums\RoleStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    public function redirect(string $provider)
    {
        $this->validateProvider($provider);

        return Socialite::driver($provider)->redirect();
    }

    // Callback từ Google
    public function callback(string $provider)
    {
        $this->validateProvider($provider);

        try {
            $socialUser = Socialite::driver($provider)->user();

        } catch (\Exception $e) {
            // Log the actual error for debugging
            Log::error('Social auth error: '.$e->getMessage());
            Log::error('Stack trace: '.$e->getTraceAsString());

            return redirect('/login')->with('error', 'L: '.$e->getMessage());
        }

        // Tìm hoặc tạo user
        if (! $socialUser->getEmail()) {
            return redirect('/login')->with('error', 'Email is required');
        }

        $user = User::where('email', $socialUser->getEmail())->first();
        if (! $user) {
            $user = User::updateOrCreate(
                [
                    'email' => $socialUser->getEmail(),
                ],
                [
                    'first_name' => $socialUser->getName(),
                    'last_name' => '',
                    'email' => $socialUser->getEmail(),
                    'avatar' => $socialUser->getAvatar(),
                    'google_id' => $socialUser->getId(),
                    'password' => bcrypt(Str::random(32)), // Random password
                    'email_verified_at' => now(),
                    'status' => AdminStatus::ACTIVE->value,
                    'role' => RoleStatus::CUSTOMER->value,
                    'uuid' => Str::uuid(),
                    'slug' => Str::slug($socialUser->getName()).'-'.Str::random(4),
                ]
            );
        }

        Auth::login($user, remember: true);

        return redirect()->intended('/');
    }

    private function validateProvider(string $provider): void
    {
        if (! in_array($provider, ['google'])) {
            abort(403, 'Unsupported provider.');
        }
    }
}
