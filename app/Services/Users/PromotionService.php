<?php

namespace App\Services\Users;

use App\Models\Promotion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class PromotionService
{
    private const CACHE_TTL = 60 * 60 * 24;

    public function getActiveFlashSales(): Collection
    {
        return Cache::remember($this->keyCache(), self::CACHE_TTL, fn () => Promotion::query()
            ->where('type', 'flash_sale')
            ->where('is_active', true)
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now())
            ->with('products')
            ->get());
    }

    private function keyCache(): string
    {
        return 'homepage:flash-sales';
    }
}
