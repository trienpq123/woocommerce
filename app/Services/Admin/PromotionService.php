<?php

namespace App\Services\Admin;

use App\Models\Promotion;
use Cache;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class PromotionService
{
    private const CACHE_TTL = 60 * 60 * 24; // 24 hours

    public function getAll(int $perPage = 15): LengthAwarePaginator
    {
        return Promotion::latest()->paginate($perPage);
    }

    public function getActiveFlashSales(): Collection
    {
        return Cache::remember($this->keyCache(), self::CACHE_TTL, fn () => Promotion::where('type', 'flash_sale')
            ->where('is_active', true)
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now())
            ->with('products')
            ->get());
    }

    public function keyCache(): string
    {
        return 'homepage:flash-sales';
    }

    public function create(array $data): Promotion
    {
        $data['slug'] = Str::slug($data['name']);
        $promotion = Promotion::create($data);

        if (! empty($data['product_ids'])) {
            $syncData = [];
            foreach ($data['product_ids'] as $productId) {
                $syncData[$productId] = [
                    'sale_price' => $data['product_prices'][$productId] ?? null,
                    'quantity_limit' => $data['product_quantities'][$productId] ?? null,
                ];
            }
            $promotion->products()->sync($syncData);
        }

        return $promotion;
    }

    public function update(int $id, array $data): Promotion
    {
        $promotion = Promotion::findOrFail($id);
        $data['slug'] = Str::slug($data['name']);
        $promotion->update($data);

        if (isset($data['product_ids'])) {
            $syncData = [];
            foreach ($data['product_ids'] as $productId) {
                $syncData[$productId] = [
                    'sale_price' => $data['product_prices'][$productId] ?? null,
                    'quantity_limit' => $data['product_quantities'][$productId] ?? null,
                ];
            }
            $promotion->products()->sync($syncData);
        }

        return $promotion->fresh();
    }

    public function delete(int $id): void
    {
        Promotion::findOrFail($id)->delete();
    }

    public function findById(int $id): Promotion
    {
        return Promotion::with('products')->findOrFail($id);
    }
}
