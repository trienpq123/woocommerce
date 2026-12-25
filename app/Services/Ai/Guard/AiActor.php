<?php

namespace App\Services\Ai\Guard;

use Illuminate\Http\Request;

/** "Ai đang hỏi": người dùng đăng nhập thì theo id, khách vãng lai thì theo IP. */
final class AiActor
{
    public static function fromRequest(Request $request): string
    {
        $user = $request->user();

        return $user ? 'user:'.$user->getAuthIdentifier() : 'ip:'.($request->ip() ?? 'unknown');
    }
}
