<?php

namespace App\Repositories;

use App\Repositories\Contracts\PermissionRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Spatie\Permission\Models\Permission;

class PermissionRepository extends BaseRepository implements PermissionRepositoryInterface
{
    public function __construct(Permission $permission)
    {
        $this->model = $permission;
    }

    /**
     * @param  int  $perPage  Number of results per page for pagination.
     * @return LengthAwarePaginator Paginated list of permissions with associated roles.
     */
    public function getAll(array $request, int $perPage = 10): LengthAwarePaginator
    {
        return $this->model
            ->with('roles:id')
            ->when(isset($request['s']), function ($query) use ($request) {
                $query->where('name', 'like', '%'.$request['s'].'%');
            })
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Get the permissions for the admin guard paginated.
     *
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->where('guard_name', 'admin')->paginate($perPage);
    }

    public function permissionsAdmin(): array
    {
        return $this->model->where('guard_name', 'admin')->pluck('name', 'id')->toArray();
    }

    public function whereIn(array $values): array
    {
        return $this->model->whereIn('id', $values)->pluck('id')->toArray();
    }
}
