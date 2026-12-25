<?php

namespace App\Services\Ai;

use App\Contracts\Ai\LlmClient;
use App\Enums\AiUsageStatus;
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
        self::assertEnabled();

        $this->reserveBudget();

        $request = $request->withMessages($this->sanitize($request->messages));
        $request = $request->withSystem($request->system === null ? null : $this->clean($request->system));
        $started = microtime(true);

        try {
            $response = $this->client->complete($request);
        } catch (Throwable $e) {
            $this->log($request, null, $started, AiUsageStatus::ERROR, $e instanceof AiException ? $e->getMessage() : class_basename($e));
            throw $e instanceof AiException ? $e : new AiException('Lỗi khi gọi AI.', 0, $e);
        }

        $this->log($request, $response, $started, AiUsageStatus::OK);

        return $response;
    }

    /**
     * Công tắc tổng. Mọi đường đưa dữ liệu ra nhà cung cấp (LLM, embedding) phải gọi hàm này.
     */
    public static function assertEnabled(): void
    {
        if (! config('ai.enabled')) {
            throw new AiDisabledException('Tính năng AI đang tắt (AI_ENABLED=false).');
        }
    }

    /** @param list<array{role:string,content:string}> $messages */
    private function sanitize(array $messages): array
    {
        return array_map(fn (array $m) => ['role' => $m['role'], 'content' => $this->clean($m['content'])], $messages);
    }

    /** Cắt độ dài rồi che PII (cắt trước để regex không phải xử lý chuỗi quá dài). */
    private function clean(string $text): string
    {
        $max = (int) config('ai.limits.max_input_chars');

        return $this->redactor->redact($max > 0 ? mb_substr($text, 0, $max) : $text);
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

    private function log(LlmRequest $request, ?LlmResponse $response, float $started, AiUsageStatus $status, ?string $error = null): void
    {
        try {
            AiUsageLog::create([
                'feature' => $request->feature,
                'driver' => $this->client->driver(),
                'model' => $response?->model ?? $request->model,
                'input_tokens' => $response?->inputTokens ?? 0,
                'output_tokens' => $response?->outputTokens ?? 0,
                'latency_ms' => (int) round((microtime(true) - $started) * 1000),
                'status' => $status->value,
                'error' => $error ? mb_substr($error, 0, 255) : null,
            ]);
        } catch (Throwable $e) {
            // Nhật ký lỗi không được làm hỏng câu trả lời của khách, nhưng phải để lại dấu vết.
            report($e);
        }
    }
}
