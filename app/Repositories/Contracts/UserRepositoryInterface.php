<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

interface UserRepositoryInterface
{
    public function getALl(array $filter, int $perPage): LengthAwarePaginator;

    public function create(array $data): User;

    public function update(int $user, array $data): User;

    public function delete(int $id): bool;

    public function findById(int $id): ?User;
}
