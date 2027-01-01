<?php

namespace App\Services\Users;

use App\Models\UserAddress;
use Illuminate\Support\Collection;

class AddressService
{
    public function getByUser(int $userId): Collection
    {
        return UserAddress::where('user_id', $userId)
            ->orderByDesc('is_default')
            ->orderByDesc('created_at')
            ->get();
    }

    public function create(int $userId, array $data): UserAddress
    {
        if ($data['is_default'] ?? false) {
            UserAddress::where('user_id', $userId)->update(['is_default' => false]);
        }

        // If first address, set as default
        $count = UserAddress::where('user_id', $userId)->count();
        if ($count === 0) {
            $data['is_default'] = true;
        }

        return UserAddress::create(array_merge($data, ['user_id' => $userId]));
    }

    public function update(int $id, int $userId, array $data): UserAddress
    {
        $address = UserAddress::where('id', $id)->where('user_id', $userId)->firstOrFail();

        if ($data['is_default'] ?? false) {
            UserAddress::where('user_id', $userId)->update(['is_default' => false]);
        }

        $address->update($data);

        return $address->fresh();
    }

    public function delete(int $id, int $userId): void
    {
        $address = UserAddress::where('id', $id)->where('user_id', $userId)->firstOrFail();
        $wasDefault = $address->is_default;
        $address->delete();

        // Assign default to next address
        if ($wasDefault) {
            UserAddress::where('user_id', $userId)->latest()->first()?->update(['is_default' => true]);
        }
    }

    public function setDefault(int $id, int $userId): void
    {
        UserAddress::where('user_id', $userId)->update(['is_default' => false]);
        UserAddress::where('id', $id)->where('user_id', $userId)->update(['is_default' => true]);
    }

    public function getDefault(int $userId): ?UserAddress
    {
        return UserAddress::where('user_id', $userId)->where('is_default', true)->first();
    }
}
