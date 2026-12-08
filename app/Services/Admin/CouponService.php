<?php

namespace App\Services\Admin;

use App\Models\Coupon;
use App\Repositories\Contracts\CouponRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class CouponService
{
    public function __construct(protected CouponRepositoryInterface $couponRepository)
    {
    }

    public function getAll(int $perPage = 15): LengthAwarePaginator
    {
        return $this->couponRepository->getAll($perPage);
    }

    public function create(array $data): Coupon
    {
        $data = $this->prepareData($data);
        return $this->couponRepository->create($data);
    }

    public function update(int $id, array $data): Coupon
    {
        $data = $this->prepareData($data);
        return $this->couponRepository->update($id, $data);
    }

    public function delete(int $id): void
    {
        $this->couponRepository->delete($id);
    }

    public function findById(int $id): Coupon
    {
        return $this->couponRepository->find($id);
    }

    private function prepareData(array $data): array
    {
        $data['code'] = strtoupper($data['code']);

        // Convert arrays to JSON for storage
        if (isset($data['product_ids'])) {
            $data['product_ids'] = ! empty($data['product_ids']) ? $data['product_ids'] : null;
        }
        if (isset($data['category_ids'])) {
            $data['category_ids'] = ! empty($data['category_ids']) ? $data['category_ids'] : null;
        }
        if (isset($data['user_ids'])) {
            $data['user_ids'] = ! empty($data['user_ids']) ? $data['user_ids'] : null;
        }

        // Handle is_active checkbox
        $data['is_active'] = isset($data['is_active']) ? (bool) $data['is_active'] : false;

        return $data;
    }

    public function existsByCode(string $code): bool
    {
        return $this->couponRepository->existsByCode($code);
    }

    public function subtotalMinNotMet(Coupon $coupon, float $subtotal): bool
    {
        return $coupon->min_order_amount > 0 && $subtotal < (float) $coupon->min_order_amount;
    }
}
