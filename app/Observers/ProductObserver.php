<?php

namespace App\Observers;

use App\Jobs\Ai\SyncKnowledgeSource;
use App\Models\Product;
use Ramsey\Uuid\Rfc4122\UuidV4;

class ProductObserver
{
    public function creating(Product $product)
    {
        $product->uuid = UuidV4::uuid4()->toString();
    }

    public function saved(Product $product): void
    {
        $this->syncAiIndex($product);
    }

    public function deleted(Product $product): void
    {
        $this->syncAiIndex($product);
    }

    private function syncAiIndex(Product $product): void
    {
        if (config('ai.enabled') && config('ai.auto_index')) {
            SyncKnowledgeSource::dispatch('products', (string) $product->id);
        }
    }
}
