<?php

namespace App\Repositories\Contracts;

use App\Models\Coupon;
use Illuminate\Pagination\LengthAwarePaginator;

interface CouponRepositoryInterface
{
    public function getAll(int $perPage = 15): LengthAwarePaginator;

    public function create(array $data): Coupon;

    public function update(int $id, array $data): Coupon;

    public function delete(int $id): bool;

    public function find(int $id): ?Coupon;

    public function findByCode(string $code): ?Coupon;

    public function existsByCode(string $code): bool;
}
