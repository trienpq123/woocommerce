<?php

namespace Tests\Feature\Ai;

use App\Contracts\Ai\LlmClient;
use App\Models\AiUsageLog;
use App\Services\Ai\AiGateway;
use App\Services\Ai\AiManager;
use App\Services\Ai\Data\LlmRequest;
use App\Services\Ai\Data\LlmResponse;
use App\Services\Ai\Embedding\OpenAiCompatibleEmbedder;
use App\Services\Ai\Exceptions\AiBudgetExceededException;
use App\Services\Ai\Exceptions\AiDisabledException;
use App\Services\Ai\Exceptions\AiException;
use App\Services\Ai\Llm\AnthropicClient;
use App\Services\Ai\PiiRedactor;
use App\Services\Ai\Retriever;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GatewayAndDriversTest extends AiTestCase
{
    private function request(string $text = 'xin chào'): LlmRequest
    {
        return new LlmRequest('test.feature', [['role' => 'user', 'content' => $text]]);
    }

    public function test_disabled_gateway_never_calls_the_client(): void
    {
        config(['ai.enabled' => false]);

        $this->expectException(AiDisabledException::class);
        try {
            app(AiGateway::class)->complete($this->request());
        } finally {
            $this->assertSame([], $this->llm->requests);
        }
    }

    public function test_daily_budget_is_enforced(): void
    {
        Cache::flush();
        config(['ai.limits.daily_calls' => 2]);
        $gateway = app(AiGateway::class);

        $gateway->complete($this->request());
        $gateway->complete($this->request());

        $this->expectException(AiBudgetExceededException::class);
        try {
            $gateway->complete($this->request());
        } finally {
            $this->assertCount(2, $this->llm->requests);
        }
    }

    public function test_pii_is_redacted_before_reaching_the_provider_and_usage_is_logged_without_content(): void
    {
        app(AiGateway::class)->complete($this->request('Gọi tôi 0912 345 678 hoặc mail an@example.com, thẻ 4111 1111 1111 1111'));

        $sent = $this->llm->requests[0]->messages[0]['content'];
        $this->assertStringNotContainsString('0912', $sent);
        $this->assertStringNotContainsString('an@example.com', $sent);
        $this->assertStringNotContainsString('4111', $sent);
        $this->assertStringContainsString('[phone]', $sent);

        $log = AiUsageLog::first();
        $this->assertSame('test.feature', $log->feature);
        $this->assertSame('ok', $log->status);
        $this->assertSame(10, $log->input_tokens);
        $this->assertStringNotContainsString('an@example.com', json_encode($log->toArray()));
    }

    public function test_provider_error_is_logged_and_wrapped(): void
    {
        $this->app->instance(LlmClient::class, new class implements LlmClient
        {
            public function driver(): string
            {
                return 'boom';
            }

            public function complete(LlmRequest $request): LlmResponse
            {
                throw new \RuntimeException('secret-detail');
            }
        });

        try {
            app(AiGateway::class)->complete($this->request());
            $this->fail('Phải ném AiException.');
        } catch (AiException $e) {
            $this->assertStringNotContainsString('secret-detail', $e->getMessage());
        }

        $this->assertSame('error', AiUsageLog::first()->status);
    }

    public function test_system_prompt_is_redacted_and_capped(): void
    {
        config(['ai.limits.max_input_chars' => 100]);
        $request = new LlmRequest('t', [['role' => 'user', 'content' => 'hi']], system: 'Liên hệ 0912345678 '.str_repeat('x', 500));

        app(AiGateway::class)->complete($request);

        $system = $this->llm->requests[0]->system;
        $this->assertStringNotContainsString('0912345678', $system);
        $this->assertLessThanOrEqual(100, mb_strlen($system));
    }

    public function test_embedding_paths_respect_the_kill_switch(): void
    {
        $this->embedder->calls = 0;
        config(['ai.enabled' => false]);

        try {
            app(Retriever::class)->retrieve('products', 'camera đẹp');
            $this->fail('Retriever phải bị chặn khi AI tắt.');
        } catch (AiDisabledException) {
        }

        $this->assertSame(0, $this->embedder->calls, 'Không được gọi embedding khi AI tắt.');
    }

    public function test_empty_provider_reply_is_an_error(): void
    {
        Http::fake(['*' => Http::response(['content' => [], 'usage' => []])]);
        $client = new AnthropicClient(['base_url' => 'https://x.test', 'api_key' => 'k', 'model' => 'm', 'version' => 'v'], 5, 10);

        $this->expectException(AiException::class);
        $client->complete(new LlmRequest('t', [['role' => 'user', 'content' => 'hi']]));
    }

    public function test_redactor_leaves_normal_text_alone(): void
    {
        $this->assertSame('iPhone 15 giá 20 triệu', (new PiiRedactor)->redact('iPhone 15 giá 20 triệu'));
        $this->assertSame('[email]', (new PiiRedactor)->redact('a.b+c@mail.co.uk'));
        $this->assertStringNotContainsString('0912', (new PiiRedactor)->redact('09123456780987654321'), 'Chuỗi số dài bất thường.');
        $this->assertStringNotContainsString('0912', (new PiiRedactor)->redact('０９１２３４５６７８'), 'Chữ số full-width.');
    }

    public function test_redactor_is_bounded_and_fails_closed(): void
    {
        $started = microtime(true);
        $out = (new PiiRedactor)->redact(str_repeat('a', 400000));
        $this->assertLessThan(2.0, microtime(true) - $started, 'Chuỗi dài không được làm regex chạy chậm.');
        $this->assertLessThanOrEqual(50000, mb_strlen($out));

        // Khi regex lỗi (UTF-8 không hợp lệ làm preg_replace trả null) thì không được trả bản gốc.
        $this->assertSame('', (new PiiRedactor)->redact("\xff\xfe gọi 0912345678"));
    }

    public function test_redactor_catches_common_phone_formats(): void
    {
        foreach (['LH.0912345678', 'tel:+84912345678', '(+84)912345678', '0912.345.678', '0912-345-678'] as $text) {
            $this->assertStringNotContainsString('912', (new PiiRedactor)->redact($text), $text);
        }
    }

    public function test_anthropic_client_sends_expected_request_and_parses_reply(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response([
            'model' => 'claude-haiku-5-5',
            'content' => [['type' => 'text', 'text' => 'Chào bạn']],
            'usage' => ['input_tokens' => 12, 'output_tokens' => 3],
        ])]);

        $client = new AnthropicClient(
            ['base_url' => 'https://api.anthropic.com', 'api_key' => 'sk-test', 'model' => 'claude-haiku-5-5', 'version' => '2023-06-01'],
            10,
            600,
        );
        $r = $client->complete(new LlmRequest('t', [['role' => 'user', 'content' => 'hi']], system: 'sys'));

        $this->assertSame('Chào bạn', $r->text);
        $this->assertSame([12, 3], [$r->inputTokens, $r->outputTokens]);

        Http::assertSent(fn ($req) => $req->url() === 'https://api.anthropic.com/v1/messages'
            && $req->header('x-api-key')[0] === 'sk-test'
            && $req['model'] === 'claude-haiku-5-5'
            && $req['system'] === 'sys'
            && $req['max_tokens'] === 600);
    }

    public function test_anthropic_http_error_does_not_leak_key_or_body(): void
    {
        Http::fake(['*' => Http::response(['error' => 'prompt text and sk-test'], 500)]);
        $client = new AnthropicClient(['base_url' => 'https://x.test', 'api_key' => 'sk-test', 'model' => 'm', 'version' => 'v'], 5, 10);

        try {
            $client->complete(new LlmRequest('t', [['role' => 'user', 'content' => 'hi']]));
            $this->fail();
        } catch (AiException $e) {
            $this->assertStringNotContainsString('sk-test', $e->getMessage());
            $this->assertStringContainsString('500', $e->getMessage());
        }
    }

    public function test_openai_compatible_embedder_batches_and_orders_vectors(): void
    {
        Http::fake(['*' => Http::sequence()
            ->push(['data' => [['index' => 1, 'embedding' => [0, 1]], ['index' => 0, 'embedding' => [1, 0]]]])
            ->push(['data' => [['index' => 0, 'embedding' => [0.5, 0.5]]]])]);

        $e = new OpenAiCompatibleEmbedder(['base_url' => 'https://e.test/v1', 'api_key' => 'k', 'model' => 'm', 'dimensions' => 2], 5, 2);

        $this->assertSame([[1.0, 0.0], [0.0, 1.0], [0.5, 0.5]], $e->embed(['a', 'b', 'c']));
    }

    public function test_new_provider_can_be_plugged_in_without_touching_core(): void
    {
        config(['ai.llm.driver' => 'custom']);
        $manager = app(AiManager::class); // dùng bản đã đăng ký trong container, như production
        $manager->extend('llm', 'custom', fn () => $this->llm);

        $this->assertSame($this->llm, $manager->llm());
    }
}
