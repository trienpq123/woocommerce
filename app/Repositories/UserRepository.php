<?php

namespace App\Repositories;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class UserRepository extends BaseRepository implements UserRepositoryInterface
{
    protected $model;

    public function __construct(User $model)
    {
        $this->model = $model;
    }

    /**
     * Retrieve paginated list of admins with optional filtering by email.
     *
     * @param  array  $filter  Optional filters to apply to the query.
     * @param  int  $perPage  Number of results per page for pagination.
     * @return LengthAwarePaginator Paginated list of admins with roles.
     */
    public function getAll(array $filter = [], int $perPage = 10): LengthAwarePaginator
    {
        return $this->model
            ->with('roles:id')
            ->when(isset($filter['s']), function ($query) use ($filter) {
                $query->where('email', 'like', '%'.$filter['s'].'%');
            })
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Create a new admin with roles and permissions in a transaction.
     */
    public function create(array $data): User
    {
        return $this->model->create($data);
    }

    /**
     * Update an existing admin with roles and permissions in a transaction.
     *
     * @param  int  $user  ID of the admin to update.
     */
    public function update(int $user, array $data): User
    {
        $user = $this->model->find($user);

        return \DB::transaction(function () use ($user, $data) {
            if (empty($data['password'])) {
                unset($data['password']);
            }
            $user->update($data);

            return $user;
        });
    }

    public function delete(int $id): bool
    {
        return $this->model->whereId($id)->delete() > 0;
    }

    public function findById(int $id): ?User
    {
        return $this->model->findOrFail($id)->load('roles', 'permissions');
    }
}
