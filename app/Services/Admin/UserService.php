<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Repositories\Contracts\PermissionRepositoryInterface;
use App\Repositories\Contracts\RoleRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class UserService
{
    protected $userRepo;

    protected $roleRepo;

    protected $permissionRepo;

    public function __construct(
        UserRepositoryInterface $userRepo,
        RoleRepositoryInterface $roleRepo,
        PermissionRepositoryInterface $permissionRepo
    ) {
        $this->userRepo = $userRepo;
        $this->roleRepo = $roleRepo;
        $this->permissionRepo = $permissionRepo;
    }

    /**
     * Get a paginated list of users filtered by the given filters.
     */
    public function getAll(array $filters = []): LengthAwarePaginator
    {
        return $this->userRepo->getALl($filters);
    }

    /**
     * Create a new user with the given data.
     */
    public function createUser(array $data): User
    {
        try {
            $user = $this->userRepo->create($data);
            if (isset($data['roles'])) {
                $user->roles()->sync($data['roles']);
            }
            if (isset($data['permissions'])) {
                $user->permissions()->sync($data['permissions']);
            }

            return $user;
        } catch (\Exception $e) {
            throw new \Exception('Failed to create user: '.$e->getMessage());
        }
    }

    /**
     * Update the specified user with new data.
     *
     * @param  int  $user  The user to update.
     * @param  array  $data  The new data for the user.
     * @return User The updated user instance.
     */
    public function updateUser(int $user, array $data): User
    {
        $user = $this->userRepo->update($user, $data);
        if (isset($data['roles'])) {
            $user->roles()->sync($data['roles']);
        }
        if (! empty($data['permissions'])) {
            $user->permissions()->sync($data['permissions']);
        }

        return $user;
    }

    /**
     * Delete the specified user.
     *
     * @param  int  $user  The user to delete.
     * @return bool True if the user was successfully deleted, false otherwise.
     */
    public function deleteUser(int $user): bool
    {
        return $this->userRepo->delete($user);
    }

    /**
     * Retrieve all roles.
     */
    public function getRoles(array $request, int $perPage = 15): Collection
    {
        return $this->roleRepo->getRoles();
    }

    public function getPermissions(array $request, int $perPage = 15): LengthAwarePaginator
    {
        return $this->permissionRepo->getAll($request, $perPage);
    }

    /**
     * Retrieve a user by their ID.
     *
     * @param  int  $id  The ID of the user to retrieve.
     * @return User|null The user instance, or null if no matching user exists.
     */
    public function getUserById(int $id): ?User
    {
        return $this->userRepo->findById($id);
    }
}
