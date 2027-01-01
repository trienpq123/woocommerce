<?php

namespace App\Repositories;

use App\Models\Coupon;
use App\Repositories\Contracts\CouponRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class CouponRepository implements CouponRepositoryInterface
{
    public function getAll(int $perPage = 15): LengthAwarePaginator
    {
        return Coupon::latest()->paginate($perPage);
    }

    public function create(array $data): Coupon
    {
        return Coupon::create($data);
    }

    public function update(int $id, array $data): Coupon
    {
        $coupon = Coupon::findOrFail($id);
        $coupon->update($data);

        return $coupon;
    }

    public function delete(int $id): bool
    {
        $coupon = Coupon::findOrFail($id);

        return $coupon->delete();
    }

    public function find(int $id): ?Coupon
    {
        return Coupon::find($id);
    }

    public function findByCode(string $code): ?Coupon
    {
        return Coupon::where('code', $code)->first();
    }

    public function existsByCode(string $code): bool
    {
        return Coupon::where('code', $code)->exists();
    }
}
