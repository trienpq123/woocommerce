<?php

namespace App\Services\Admin;

use App\Repositories\Contracts\PermissionRepositoryInterface;
use App\Repositories\Contracts\RoleRepositoryInterface;

class PermissionService
{
    protected $permissionRepo;

    protected $roleRepo;

    public function __construct(PermissionRepositoryInterface $permissionRepo, RoleRepositoryInterface $roleRepo)
    {
        $this->permissionRepo = $permissionRepo;
        $this->roleRepo = $roleRepo;
    }

    /**
     * @return \Illuminate\Pagination\LengthAwarePaginator
     */
    public function getAll(array $request, $paginate = 10)
    {
        return $this->permissionRepo->getAll($request, $paginate);
    }

    /**
     * Get all roles
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getRoles()
    {
        return $this->roleRepo->getRoles();
    }

    /**
     * Create a new permission
     *
     * @param  array  $data
     *                       ['name' => string, 'roles' => array<integer>]
     * @return \Spatie\Permission\Models\Permission
     */
    public function create(array $data)
    {
        return $this->permissionRepo->create($data);
    }

    /**
     * Get a permission by ID
     *
     * @param  int  $id
     *                   The ID of the permission
     * @return \Spatie\Permission\Models\Permission|null
     */
    public function getById(int $id)
    {
        return $this->permissionRepo->find($id);
    }

    /**
     * Delete a permission by ID
     *
     *
     * @return bool
     */
    public function delete(int $id)
    {
        return $this->permissionRepo->delete($id);
    }
}
