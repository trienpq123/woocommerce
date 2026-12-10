<?php

namespace App\Providers;

use App\Contracts\Ai\Embedder;
use App\Contracts\Ai\LlmClient;
use App\Contracts\Ai\VectorStore;
use App\Services\Ai\AiManager;
use Illuminate\Support\ServiceProvider;

class AiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AiManager::class);
        $this->app->singleton(LlmClient::class, fn ($app) => $app->make(AiManager::class)->llm());
        $this->app->singleton(Embedder::class, fn ($app) => $app->make(AiManager::class)->embedder());
        $this->app->singleton(VectorStore::class, fn ($app) => $app->make(AiManager::class)->vectorStore());
    }
}
