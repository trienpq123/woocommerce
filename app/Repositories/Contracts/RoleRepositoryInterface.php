<?php

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Role;

interface RoleRepositoryInterface
{
    /**
     * @return LengthAwarePaginator
     */
    public function pagination(array $request, int $perPage);

    public function create(array $data): Role;

    public function update(int $id, array $data): Role;

    /**
     * @return bool
     */
    public function delete(int $id);

    /**
     * @param  int  $roleId
     * @param  array  $permissionIds
     * @return Role
     */
    // public function syncPermissions(int $roleId, array $permissionIds);
    public function paginate(int $perPage = 15): LengthAwarePaginator;

    public function findByRole(int $role): ?Role;

    public function getRoles(): Collection;
}
