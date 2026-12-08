<?php

namespace App\Repositories\Contracts;

use Illuminate\Pagination\LengthAwarePaginator;

interface PermissionRepositoryInterface
{
    /**
     * @param  int  $perPage  default 10
     */
    public function getAll(array $request, int $perPage = 10): LengthAwarePaginator;

    public function paginate(int $perPage = 15): LengthAwarePaginator;

    /**
     * @return \Spatie\Permission\Models\Permission
     */
    public function find(int $id);

    /**
     * @return \Spatie\Permission\Models\Permission
     */
    public function create(array $data);

    /**
     * @return \Spatie\Permission\Models\Permission
     */
    public function update(int $id, array $data);

    /**
     * @return bool
     */
    public function delete(int $id);

    public function permissionsAdmin(): array;

    public function whereIn(array $values): array;
}
