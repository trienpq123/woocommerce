<?php

namespace App\Repositories;

use App\Repositories\Contracts\RoleRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class RoleRepository extends BaseRepository implements RoleRepositoryInterface
{
    /**
     * RoleRepository constructor.
     */
    public function __construct(Role $role)
    {
        $this->model = $role;
    }

    /**
     * Get the roles for the admin guard paginated.
     */
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->where('guard_name', 'admin')->paginate($perPage);
    }

    /**
     * Get all the roles.
     */
    public function pagination(array $request = [], int $perPage = 15): LengthAwarePaginator
    {
        $roles = $this->model
            ->where('guard_name', 'admin')
            ->select('id', 'name', 'created_at')
            ->when(isset($request['s']), function ($query) use ($request) {
                $query->where('name', 'LIKE', "%{$request['s']}%");
            })
            ->with(['permissions' => function ($query) {
                $query->select('id', 'name')->where('guard_name', 'admin');
            }])
            ->orderBy('created_at', 'desc');

        return $roles->paginate($perPage);
    }

    /**
     * Create a new role with the given data.
     *
     * @param  array  $data  The data for creating the role, including 'name' and optionally 'permissions'.
     * @return \Spatie\Permission\Models\Role The newly created role.
     */
    public function create(array $data): Role
    {
        return DB::transaction(function () use ($data) {
            $role = $this->model->create([
                'name' => $data['name'],
                'guard_name' => 'admin',
            ]);

            if (isset($data['permissions'])) {

                $role->syncPermissions($data['permissions']);
            }

            return $role;
        });
    }

    /**
     * Update a role with the given data.
     *
     * @param  int  $id  The ID of the role to update.
     * @param  array  $data  The data for updating the role, including 'name' and optionally 'permissions'.
     * @return \Spatie\Permission\Models\Role The updated role.
     */
    public function update(int $id, array $data): Role
    {
        return DB::transaction(function () use ($id, $data) {
            $role = $this->model->where('id', $id)->where('guard_name', 'admin')->firstOrFail();
            $role->updateOrFail($data);

            return $role;
        });
    }

    /**
     * Delete a role by its ID.
     *
     * @param  int  $id  The ID of the role to delete.
     * @return bool True if the role was successfully deleted, false otherwise.
     */
    public function delete(int $id): bool
    {
        return $this->model->where('id', $id)->where('guard_name', 'admin')->delete() > 0;
    }

    /**
     * Sync permissions for a role.
     *
     * @param  int  $roleId  The ID of the role to sync permissions for.
     * @param  array  $permissionIds  The IDs of the permissions to sync.
     * @return \Spatie\Permission\Models\Role The role with synced permissions.
     */
    public function syncPermissions(int $roleId, array $permissionIds): Role
    {
        $role = $this->model->findOrFail($roleId);
        $role->syncPermissions($permissionIds);

        return $role;
    }

    public function findByRole(int $role): ?Role
    {
        return $this->model->where('id', $role)->where('guard_name', 'admin')->first();
    }

    public function getRoles(): Collection
    {
        return $this->model->get();
    }
}
