<?php

namespace App\Services\Ai\Exceptions;

/** Một người dùng/IP hỏi quá nhanh. Controller nên trả HTTP 429 kèm `Retry-After`. */
class AiRateLimitedException extends AiException
{
    public function __construct(public readonly int $retryAfter, string $message = 'Bạn đã hỏi quá nhiều, vui lòng thử lại sau.')
    {
        parent::__construct($message);
    }
}
