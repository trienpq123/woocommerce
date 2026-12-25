<?php

namespace Tests\Feature\Ai;

use App\Contracts\Ai\Embedder;
use App\Contracts\Ai\LlmClient;
use App\Services\Ai\Embedding\FakeEmbedder;
use App\Services\Ai\Llm\FakeLlmClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class AiTestCase extends TestCase
{
    use RefreshDatabase;

    protected FakeLlmClient $llm;

    protected FakeEmbedder $embedder;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ai.enabled' => true, 'ai.limits.daily_calls' => 0]);

        $this->llm = new FakeLlmClient;
        $this->embedder = new FakeEmbedder(64);
        $this->app->instance(LlmClient::class, $this->llm);
        $this->app->instance(Embedder::class, $this->embedder);
    }
}
