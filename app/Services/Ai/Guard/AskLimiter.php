<?php

namespace App\Services\Ai\Guard;

use App\Services\Ai\Exceptions\AiRateLimitedException;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Giới hạn số lượt hỏi theo từng người (không phải toàn hệ thống, phần đó đã có ở AiGateway).
 * Hai tầng: theo phút (chặn spam/bot) và theo ngày (chặn một người đốt hết ngân sách chung).
 * Chạy TRƯỚC khi tìm kiếm/gọi LLM nên cũng chặn luôn chi phí embedding của câu hỏi.
 */
class AskLimiter
{
    /** Mỗi tính năng có thể truyền hạn mức riêng (vd. tìm kiếm cần thoáng hơn chatbot); bỏ trống thì dùng `ai.guard.*`. */
    public function hit(string $actor, string $feature, ?int $perMinute = null, ?int $perDay = null): void
    {
        $tiers = [
            'minute' => [$perMinute ?? (int) config('ai.guard.per_minute'), 60],
            'day' => [$perDay ?? (int) config('ai.guard.per_day'), 86400],
        ];

        foreach ($tiers as $name => [$max, $decay]) {
            if ($max <= 0) {
                continue; // 0 = không giới hạn tầng này
            }

            $key = 'ai-ask:'.$name.':'.sha1($feature.'|'.$actor);
            // increment là thao tác nguyên tử của cache: các request song song không vượt được giới hạn.
            if (RateLimiter::increment($key, $decay) > $max) {
                throw new AiRateLimitedException(max(1, RateLimiter::availableIn($key)));
            }
        }
    }
}
