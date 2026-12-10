<?php

namespace App\Services\Ai;

use App\Contracts\Ai\LlmClient;
use App\Models\AiUsageLog;
use App\Services\Ai\Data\LlmRequest;
use App\Services\Ai\Data\LlmResponse;
use App\Services\Ai\Exceptions\AiBudgetExceededException;
use App\Services\Ai\Exceptions\AiDisabledException;
use App\Services\Ai\Exceptions\AiException;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Cổng DUY NHẤT để gọi LLM. Mọi tính năng AI phải đi qua đây để được:
 * bật/tắt tập trung, giới hạn lượt gọi mỗi ngày, che PII, cắt đầu vào và ghi nhật ký chi phí.
 */
class AiGateway
{
    public function __construct(private LlmClient $client, private PiiRedactor $redactor) {}

    public function complete(LlmRequest $request): LlmResponse
    {
        if (! config('ai.enabled')) {
            throw new AiDisabledException('Tính năng AI đang tắt (AI_ENABLED=false).');
        }

        $this->reserveBudget();

        $request = $request->withMessages($this->sanitize($request->messages));
        $started = microtime(true);

        try {
            $response = $this->client->complete($request);
        } catch (Throwable $e) {
            $this->log($request, null, $started, 'error', $e->getMessage());
            throw $e instanceof AiException ? $e : new AiException('Lỗi khi gọi AI.', 0, $e);
        }

        $this->log($request, $response, $started, 'ok');

        return $response;
    }

    /** @param list<array{role:string,content:string}> $messages */
    private function sanitize(array $messages): array
    {
        $max = (int) config('ai.limits.max_input_chars');

        return array_map(function (array $m) use ($max) {
            $content = $max > 0 ? mb_substr($m['content'], 0, $max) : $m['content'];

            return ['role' => $m['role'], 'content' => $this->redactor->redact($content)];
        }, $messages);
    }

    private function reserveBudget(): void
    {
        $limit = (int) config('ai.limits.daily_calls');
        if ($limit <= 0) {
            return;
        }

        $key = 'ai:calls:'.now()->toDateString();
        Cache::add($key, 0, now()->endOfDay());

        if (Cache::increment($key) > $limit) {
            Cache::decrement($key);
            throw new AiBudgetExceededException('Đã hết hạn mức gọi AI trong ngày.');
        }
    }

    private function log(LlmRequest $request, ?LlmResponse $response, float $started, string $status, ?string $error = null): void
    {
        try {
            AiUsageLog::create([
                'feature' => $request->feature,
                'driver' => $this->client->driver(),
                'model' => $response?->model ?? $request->model,
                'input_tokens' => $response?->inputTokens ?? 0,
                'output_tokens' => $response?->outputTokens ?? 0,
                'latency_ms' => (int) round((microtime(true) - $started) * 1000),
                'status' => $status,
                'error' => $error ? mb_substr($error, 0, 255) : null,
            ]);
        } catch (Throwable) {
            // Nhật ký lỗi không được làm hỏng câu trả lời của khách.
        }
    }
}
