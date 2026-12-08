<?php

namespace App\Services\Admin;

use App\Repositories\Contracts\PermissionRepositoryInterface;
use App\Repositories\Contracts\RoleRepositoryInterface;
use Spatie\Permission\Models\Role;

class RoleService
{
    protected $roleRepo;

    protected $permissionRepo;

    public function __construct(RoleRepositoryInterface $roleRepo, PermissionRepositoryInterface $permissionRepo)
    {
        $this->roleRepo = $roleRepo;
        $this->permissionRepo = $permissionRepo;
    }

    /**
     * Retrieve all roles with optional filters and pagination.
     *
     * @param  array  $request  Optional filters for the roles, such as 'name'.
     * @param  int  $perPage  The number of roles per page for pagination. Default is 15.
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator Paginated list of roles.
     */
    public function getAllRoles(array $request, int $perPage = 15)
    {
        return $this->roleRepo->pagination($request, $perPage);
    }

    /**
     * Retrieve a role by its ID.
     *
     * @param  $id  The ID of the role to retrieve.
     * @return \Spatie\Permission\Models\Role || null The role with the given ID, or null if not found.
     */
    public function getRoleById($id): ?Role
    {
        return $this->roleRepo->findByRole($id);
    }

    public function createRole(array $data)
    {
        $role = $this->roleRepo->create($data);

        if (isset($data['permissions'])) {
            $role->syncPermissions($data['permissions']);
        }

        return $role;
    }

    public function updateRole(int $id, array $data)
    {
        $role = $this->roleRepo->update($id, $data);
        if (isset($data['permissions'])) {
            $role->syncPermissions($data['permissions']);
        }

        return $role;
    }

    public function deleteRole(int $id)
    {
        return $this->roleRepo->delete($id);
    }

    public function getAllPermissions(): array
    {
        return $this->permissionRepo->permissionsAdmin();
    }

    /**
     * Retrieve an array of the IDs of the permissions associated with the given role.
     *
     * @param  array  $role  The ID of the role to retrieve permissions for.
     * @return array Array of permission IDs.
     */
    public function getPermissionByRole(array $roles): array
    {

        if (empty($roles)) {
            return [];
        }

        $permissions = [];

        foreach ($roles as $roleId) {
            $role = $this->roleRepo->findByRole($roleId);
            if ($role) {
                $permissions = array_merge($permissions, $role->permissions()->pluck('id')->toArray());
            }
        }

        return $permissions;
    }
}
