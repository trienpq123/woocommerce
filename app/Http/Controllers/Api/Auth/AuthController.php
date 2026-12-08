<?php

namespace App\Http\Controllers\Api\Auth;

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
            $exprires_at = now()->addHours(2);
            $token = $user->createToken('auth-token-'.$user->id, ['access:api']);
            \Log::info('access token', ['token' => $token->accessToken, 'expires_at' => $exprires_at]);
            $token->accessToken->expires_at = $exprires_at;
            $token->accessToken->save();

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
                'email' => $request->email,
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
