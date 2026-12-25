<?php

namespace App\Services\Ai\Llm;

use App\Contracts\Ai\LlmClient;
use App\Services\Ai\Data\LlmRequest;
use App\Services\Ai\Data\LlmResponse;
use App\Services\Ai\Exceptions\AiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Google Gemini qua API gốc `generateContent`.
 * Khóa gửi bằng header `x-goog-api-key` (không bao giờ đưa vào URL để khỏi lọt vào log/proxy).
 */
class GeminiClient implements LlmClient
{
    /** @param array{base_url:string,api_key:?string,model:string,thinking_level?:?string} $config */
    public function __construct(private array $config, private int $timeout, private int $defaultMaxTokens) {}

    public function driver(): string
    {
        return 'gemini';
    }

    public function complete(LlmRequest $request): LlmResponse
    {
        if (blank($this->config['api_key'])) {
            throw new AiException('Thiếu GEMINI_API_KEY.');
        }

        $model = $request->model ?? $this->config['model'];
        if (preg_match('/^[A-Za-z0-9._-]+$/', $model) !== 1) { // model đi vào URL nên chỉ nhận ký tự an toàn
            throw new AiException('Tên model Gemini không hợp lệ.');
        }

        $payload = [
            'contents' => array_map(fn (array $m) => [
                'role' => $m['role'] === 'assistant' ? 'model' : 'user', // Gemini gọi vai trợ lý là "model"
                'parts' => [['text' => $m['content']]],
            ], $request->messages),
            'generationConfig' => [
                'temperature' => $request->temperature,
                'maxOutputTokens' => $request->maxTokens ?? $this->defaultMaxTokens,
            ],
        ];

        // Tùy chọn, mặc định KHÔNG gửi: bản lite đã đo là không "suy nghĩ". Chỉ đặt khi dùng model có suy nghĩ và đã tự thử với model đó.
        if (! empty($this->config['thinking_level']) && preg_match('/^[a-z]+$/', (string) $this->config['thinking_level']) === 1) {
            $payload['generationConfig']['thinkingConfig'] = ['thinkingLevel' => $this->config['thinking_level']];
        }

        if ($request->system !== null && $request->system !== '') {
            $payload['systemInstruction'] = ['parts' => [['text' => $request->system]]];
        }

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders(['x-goog-api-key' => $this->config['api_key']])
                ->acceptJson()
                ->post(rtrim($this->config['base_url'], '/')."/v1beta/models/{$model}:generateContent", $payload);
        } catch (ConnectionException $e) {
            throw new AiException('Không kết nối được nhà cung cấp AI.', 0, $e);
        }

        if ($response->failed()) {
            // Không đưa body/header vào thông báo lỗi: có thể chứa nội dung người dùng hoặc khóa.
            throw new AiException('Nhà cung cấp AI trả lỗi HTTP '.$response->status().'.');
        }

        if ($response->json('promptFeedback.blockReason')) {
            throw new AiException('Nhà cung cấp AI từ chối xử lý câu hỏi này.');
        }

        $text = collect($response->json('candidates.0.content.parts', []))
            ->filter(fn ($part) => empty($part['thought'])) // bỏ phần "suy nghĩ" nếu model trả kèm
            ->pluck('text')
            ->implode('');

        if (trim($text) === '') {
            throw new AiException('Nhà cung cấp AI trả về phản hồi rỗng.');
        }

        return new LlmResponse(
            $text,
            (string) $response->json('modelVersion', $model),
            (int) $response->json('usageMetadata.promptTokenCount', 0),
            // Token "suy nghĩ" của model cũng bị tính tiền nên cộng vào đầu ra để nhật ký chi phí không thiếu.
            (int) $response->json('usageMetadata.candidatesTokenCount', 0) + (int) $response->json('usageMetadata.thoughtsTokenCount', 0),
        );
    }
}
