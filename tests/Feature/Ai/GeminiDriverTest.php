<?php

namespace Tests\Feature\Ai;

use App\Contracts\Ai\Embedder;
use App\Contracts\Ai\LlmClient;
use App\Services\Ai\AiManager;
use App\Services\Ai\Data\LlmRequest;
use App\Services\Ai\Embedding\OpenAiCompatibleEmbedder;
use App\Services\Ai\Exceptions\AiException;
use App\Services\Ai\Llm\GeminiClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

class GeminiDriverTest extends AiTestCase
{
    private const URL = 'https://generativelanguage.googleapis.com';

    private function client(string $key = 'gm-secret-key'): GeminiClient
    {
        return new GeminiClient(['base_url' => self::URL, 'api_key' => $key, 'model' => 'gemini-3.5-flash-lite'], 5, 600);
    }

    private function reply(array $overrides = []): array
    {
        return array_replace_recursive([
            'candidates' => [['content' => ['parts' => [['text' => 'Xin chào!']]], 'finishReason' => 'STOP']],
            'usageMetadata' => ['promptTokenCount' => 10, 'candidatesTokenCount' => 3],
            'modelVersion' => 'gemini-3.5-flash-lite',
        ], $overrides);
    }

    public function test_sends_expected_request_and_parses_reply(): void
    {
        Http::fake([self::URL.'/*' => Http::response($this->reply())]);

        $res = $this->client()->complete(new LlmRequest('t', [
            ['role' => 'user', 'content' => 'chào'],
            ['role' => 'assistant', 'content' => 'chào bạn'],
            ['role' => 'user', 'content' => 'tư vấn giúp'],
        ], system: 'Bạn là trợ lý.', maxTokens: 123, temperature: 0.3));

        $this->assertSame('Xin chào!', $res->text);
        $this->assertSame([10, 3], [$res->inputTokens, $res->outputTokens]);

        Http::assertSent(function ($req) {
            $b = $req->data();

            return $req->url() === self::URL.'/v1beta/models/gemini-3.5-flash-lite:generateContent'
                && $req->hasHeader('x-goog-api-key', 'gm-secret-key')
                && ! str_contains($req->url(), 'gm-secret-key')
                && $b['systemInstruction']['parts'][0]['text'] === 'Bạn là trợ lý.'
                && array_column($b['contents'], 'role') === ['user', 'model', 'user']
                && $b['generationConfig']['maxOutputTokens'] === 123
                && $b['generationConfig']['temperature'] === 0.3;
        });
    }

    public function test_thinking_tokens_are_billed_and_thought_parts_are_not_shown(): void
    {
        Http::fake([self::URL.'/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'đang nghĩ...', 'thought' => true], ['text' => 'Đáp án.']]]]],
            'usageMetadata' => ['promptTokenCount' => 5, 'candidatesTokenCount' => 4, 'thoughtsTokenCount' => 100],
        ])]);

        $res = $this->client()->complete(new LlmRequest('t', [['role' => 'user', 'content' => 'x']]));

        $this->assertSame('Đáp án.', $res->text);
        $this->assertSame(104, $res->outputTokens);
    }

    public function test_http_error_does_not_leak_key_or_body(): void
    {
        Http::fake([self::URL.'/*' => Http::response(['error' => ['message' => 'bad key gm-secret-key; echo: câu hỏi của khách']], 403)]);

        try {
            $this->client()->complete(new LlmRequest('t', [['role' => 'user', 'content' => 'x']]));
            $this->fail('Phải ném AiException');
        } catch (AiException $e) {
            $this->assertStringContainsString('403', $e->getMessage());
            $this->assertStringNotContainsString('gm-secret-key', $e->getMessage());
            $this->assertStringNotContainsString('khách', $e->getMessage());
        }
    }

    public function test_blocked_empty_and_keyless_responses_raise_ai_exception(): void
    {
        Http::fake([self::URL.'/*' => Http::sequence()
            ->push(['promptFeedback' => ['blockReason' => 'SAFETY']])
            ->push(['candidates' => [['content' => ['parts' => [['text' => '  ']]]]]])]);
        $req = new LlmRequest('t', [['role' => 'user', 'content' => 'x']]);

        foreach ([[$this->client(), 'từ chối'], [$this->client(), 'rỗng'], [$this->client(''), 'GEMINI_API_KEY']] as [$client, $msg]) {
            try {
                $client->complete($req);
                $this->fail("Phải lỗi: $msg");
            } catch (AiException $e) {
                $this->assertStringContainsString($msg, $e->getMessage());
            }
        }
    }

    public function test_model_name_cannot_inject_into_the_url(): void
    {
        Http::fake();

        try {
            $this->client()->complete(new LlmRequest('t', [['role' => 'user', 'content' => 'x']], model: '../../v1/secrets?x='));
            $this->fail('Phải từ chối tên model');
        } catch (AiException $e) {
            $this->assertSame('Tên model Gemini không hợp lệ.', $e->getMessage());
        }
        Http::assertNothingSent();
    }

    public function test_thinking_level_is_sent_only_when_configured_and_safe(): void
    {
        Http::fake([self::URL.'/*' => Http::response($this->reply())]);
        $req = new LlmRequest('t', [['role' => 'user', 'content' => 'x']]);

        $this->client()->complete($req);
        (new GeminiClient(['base_url' => self::URL, 'api_key' => 'k', 'model' => 'm', 'thinking_level' => 'low'], 5, 100))->complete($req);
        (new GeminiClient(['base_url' => self::URL, 'api_key' => 'k', 'model' => 'm', 'thinking_level' => 'low"}; x'], 5, 100))->complete($req);

        $sent = Http::recorded()->map(fn ($pair) => $pair[0]->data()['generationConfig']['thinkingConfig']['thinkingLevel'] ?? null)->all();
        $this->assertSame([null, 'low', null], array_values($sent));
    }

    public function test_manager_resolves_gemini_llm_and_embedder(): void
    {
        config([
            'ai.llm.driver' => 'gemini', 'ai.llm.drivers.gemini.api_key' => 'k',
            'ai.embeddings.driver' => 'gemini', 'ai.embeddings.drivers.gemini.api_key' => 'k',
        ]);
        $manager = new AiManager;

        $this->assertInstanceOf(GeminiClient::class, $manager->llm());
        $this->assertInstanceOf(OpenAiCompatibleEmbedder::class, $manager->embedder());
        $this->assertSame('gemini-embedding-001@768', $manager->embedder()->model(), 'số chiều là một phần định danh chỉ mục');
    }

    public function test_gemini_embedder_sends_dimensions_with_bearer_token_and_checks_vector_size(): void
    {
        config(['ai.embeddings.driver' => 'gemini', 'ai.embeddings.drivers.gemini.api_key' => 'gm-secret-key', 'ai.embeddings.drivers.gemini.dimensions' => 3]);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['data' => [['index' => 0, 'embedding' => [0.1, 0.2, 0.3]]]])]);

        $vectors = (new AiManager)->embedder()->embed(['chụp đêm']);

        $this->assertSame([[0.1, 0.2, 0.3]], $vectors);
        Http::assertSent(fn ($req) => $req->url() === 'https://generativelanguage.googleapis.com/v1beta/openai/embeddings'
            && $req->hasHeader('Authorization', 'Bearer gm-secret-key')
            && $req['dimensions'] === 3 && $req['model'] === 'gemini-embedding-001');
    }

    public function test_gemini_embedder_rejects_a_vector_of_the_wrong_size(): void
    {
        config(['ai.embeddings.driver' => 'gemini', 'ai.embeddings.drivers.gemini.api_key' => 'k', 'ai.embeddings.drivers.gemini.dimensions' => 3]);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['data' => [['index' => 0, 'embedding' => [0.1, 0.2]]]])]);

        $this->expectException(AiException::class);
        (new AiManager)->embedder()->embed(['x']);
    }

    public function test_embedder_waits_and_retries_on_429_for_batches_only(): void
    {
        Sleep::fake();
        $ok = ['data' => [['index' => 0, 'embedding' => [1.0]], ['index' => 1, 'embedding' => [2.0]]]];
        Http::fake(['*' => Http::sequence()->push([], 429)->push([], 503)->push($ok, 200)]);
        $e = new OpenAiCompatibleEmbedder(['base_url' => 'https://x.test/v1', 'api_key' => 'k', 'model' => 'm', 'dimensions' => 1, 'retry_delays' => [20, 30]], 5, 10);

        $this->assertSame([[1.0], [2.0]], $e->embed(['a', 'b']));
        Sleep::assertSleptTimes(2);
        Sleep::assertSequence([Sleep::for(20)->seconds(), Sleep::for(30)->seconds()]);
    }

    public function test_single_text_is_not_retried_so_customer_requests_never_hang(): void
    {
        Sleep::fake();
        Http::fake(['*' => Http::response([], 429)]);
        $e = new OpenAiCompatibleEmbedder(['base_url' => 'https://x.test/v1', 'api_key' => 'k', 'model' => 'm', 'dimensions' => 1, 'retry_delays' => [20, 30]], 5, 10);

        try {
            $e->embed(['một câu hỏi']);
            $this->fail('Phải lỗi ngay');
        } catch (AiException $ex) {
            $this->assertStringContainsString('429', $ex->getMessage());
        }
        Sleep::assertNeverSlept();
    }

    public function test_batch_gives_up_after_the_last_delay(): void
    {
        Sleep::fake();
        Http::fake(['*' => Http::response([], 429)]);
        $e = new OpenAiCompatibleEmbedder(['base_url' => 'https://x.test/v1', 'api_key' => 'k', 'model' => 'm', 'dimensions' => 1, 'retry_delays' => [5]], 5, 10);

        $this->expectException(AiException::class);
        try {
            $e->embed(['a', 'b']);
        } finally {
            Sleep::assertSleptTimes(1);
        }
    }

    public function test_openai_driver_does_not_send_dimensions_unless_enabled(): void
    {
        Http::fake(['*' => Http::response(['data' => [['index' => 0, 'embedding' => [0.5]]]])]);
        $e = new OpenAiCompatibleEmbedder(['base_url' => 'https://x.test/v1', 'api_key' => 'k', 'model' => 'm', 'dimensions' => 1], 5, 10);

        $e->embed(['a']);

        Http::assertSent(fn ($req) => ! array_key_exists('dimensions', $req->data()));
        $this->assertInstanceOf(Embedder::class, $e);
        $this->assertInstanceOf(LlmClient::class, $this->client());
    }
}
