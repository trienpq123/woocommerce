<?php

namespace App\Http\Controllers\Api\Auth;

use App\Enums\RoleStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $request->authenticate();

            // set user login and set token to verify laravel sanctum
            $user = Auth::user();

            // Back-office accounts must use the admin panel (with 2FA), never API tokens.
            $role = $user->role instanceof RoleStatus ? $user->role : RoleStatus::tryFrom((string) $user->role);
            if ($role !== RoleStatus::CUSTOMER) {
                Auth::logout();

                return response()->json([
                    'success' => false,
                    'message' => 'Invalid credentials',
                ], 401);
            }

            $exprires_at = now()->addHours(2);
            $token = $user->createToken('auth-token-'.$user->id, ['access:api'], $exprires_at);

            return response()->json([
                'success' => true,
                'message' => 'Login successful',
                'token' => $token->plainTextToken,
                'expired_at' => $exprires_at,
            ]);
        } catch (\Throwable $th) {
            // write log
            \Log::error('Login failed', [
                'exception' => $th->getMessage(),
                'email' => (string) $request->input('email'),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials',
            ], 401);
        }
    }
}
