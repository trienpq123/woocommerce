<?php

namespace App\Services\Ai;

use App\Contracts\Ai\Embedder;
use App\Contracts\Ai\LlmClient;
use App\Contracts\Ai\VectorStore;
use App\Services\Ai\Embedding\FakeEmbedder;
use App\Services\Ai\Embedding\OpenAiCompatibleEmbedder;
use App\Services\Ai\Exceptions\AiException;
use App\Services\Ai\Llm\AnthropicClient;
use App\Services\Ai\Llm\FakeLlmClient;
use App\Services\Ai\Llm\GeminiClient;
use App\Services\Ai\Vector\DatabaseVectorStore;
use Closure;

/**
 * Chọn driver theo config/ai.php. Muốn thêm nhà cung cấp mới (không sửa lõi):
 *   app(AiManager::class)->extend('llm', 'openai', fn ($config) => new MyClient(...));
 * rồi đặt AI_LLM_DRIVER=openai.
 */
class AiManager
{
    /** @var array<string,array<string,Closure>> */
    private array $custom = [];

    public function extend(string $kind, string $name, Closure $factory): void
    {
        if (! in_array($kind, ['llm', 'embeddings', 'vector'], true)) {
            throw new AiException("Loại driver không hợp lệ: $kind (chọn llm, embeddings hoặc vector).");
        }

        $this->custom[$kind][$name] = $factory;
    }

    public function llm(): LlmClient
    {
        $name = config('ai.llm.driver');
        $config = config("ai.llm.drivers.$name", []);

        if (isset($this->custom['llm'][$name])) {
            return $this->custom['llm'][$name]($config);
        }

        return match ($name) {
            'fake' => new FakeLlmClient,
            'anthropic' => new AnthropicClient($config, (int) config('ai.llm.timeout'), (int) config('ai.llm.max_tokens')),
            'gemini' => new GeminiClient($config, (int) config('ai.llm.timeout'), (int) config('ai.llm.max_tokens')),
            default => throw new AiException("Driver LLM không hợp lệ: $name"),
        };
    }

    public function embedder(): Embedder
    {
        $name = config('ai.embeddings.driver');
        $config = config("ai.embeddings.drivers.$name", []);

        if (isset($this->custom['embeddings'][$name])) {
            return $this->custom['embeddings'][$name]($config);
        }

        return match ($name) {
            'fake' => new FakeEmbedder($config['dimensions'] ?? 64),
            'openai', 'gemini' => new OpenAiCompatibleEmbedder($config, (int) config('ai.llm.timeout'), (int) ($config['batch_size'] ?? config('ai.embeddings.batch_size'))), // Gemini có endpoint tương thích OpenAI
            default => throw new AiException("Driver embedding không hợp lệ: $name"),
        };
    }

    public function vectorStore(): VectorStore
    {
        $name = config('ai.vector.driver');

        if (isset($this->custom['vector'][$name])) {
            return $this->custom['vector'][$name](config("ai.vector.drivers.$name", []));
        }

        return match ($name) {
            'database' => new DatabaseVectorStore,
            default => throw new AiException("Driver vector không hợp lệ: $name"),
        };
    }
}
