<?php

namespace App\Services\Ai\Llm;

use App\Contracts\Ai\LlmClient;
use App\Services\Ai\Data\LlmRequest;
use App\Services\Ai\Data\LlmResponse;
use App\Services\Ai\Exceptions\AiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class AnthropicClient implements LlmClient
{
    /** @param array{base_url:string,api_key:?string,model:string,version:string} $config */
    public function __construct(private array $config, private int $timeout, private int $defaultMaxTokens) {}

    public function driver(): string
    {
        return 'anthropic';
    }

    public function complete(LlmRequest $request): LlmResponse
    {
        if (blank($this->config['api_key'])) {
            throw new AiException('Thiếu ANTHROPIC_API_KEY.');
        }

        $model = $request->model ?? $this->config['model'];
        $payload = array_filter([
            'model' => $model,
            'max_tokens' => $request->maxTokens ?? $this->defaultMaxTokens,
            'temperature' => $request->temperature,
            'system' => $request->system,
            'messages' => $request->messages,
        ], fn ($v) => $v !== null);

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'x-api-key' => $this->config['api_key'],
                    'anthropic-version' => $this->config['version'],
                ])
                ->acceptJson()
                ->post(rtrim($this->config['base_url'], '/').'/v1/messages', $payload);
        } catch (ConnectionException $e) {
            throw new AiException('Không kết nối được nhà cung cấp AI.', 0, $e);
        }

        if ($response->failed()) {
            // Không đưa body/header vào thông báo lỗi: có thể chứa nội dung người dùng hoặc khóa.
            throw new AiException('Nhà cung cấp AI trả lỗi HTTP '.$response->status().'.');
        }

        $text = collect($response->json('content', []))
            ->where('type', 'text')
            ->pluck('text')
            ->implode('');

        if (trim($text) === '') {
            throw new AiException('Nhà cung cấp AI trả về phản hồi rỗng.');
        }

        return new LlmResponse(
            $text,
            (string) $response->json('model', $model),
            (int) $response->json('usage.input_tokens', 0),
            (int) $response->json('usage.output_tokens', 0),
        );
    }
}
