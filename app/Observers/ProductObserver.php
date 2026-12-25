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

    /** Các cột nằm trong chỉ mục AI. Cập nhật tồn kho khi checkout không được kích hoạt nhúng lại. */
    private const AI_INDEXED_COLUMNS = ['title', 'slug', 'price', 'sale_price', 'description', 'status', 'category_id'];

    public function created(Product $product): void
    {
        $this->syncAiIndex($product);
    }

    public function updated(Product $product): void
    {
        if ($product->wasChanged(self::AI_INDEXED_COLUMNS)) {
            $this->syncAiIndex($product);
        }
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
