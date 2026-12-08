<?php

namespace App\Repositories;

use App\Models\DashboardWidget;
use App\Repositories\Contracts\DashboardWidgetRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class DashboardWidgetRepository extends BaseRepository implements DashboardWidgetRepositoryInterface
{
    protected $model;

    public function __construct(DashboardWidget $model)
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
            ->when(isset($filter['s']), function ($query) use ($filter) {
                $query->whereFullText('s', $filter['s']);
            })
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Create a new admin with roles and permissions in a transaction.
     */
    public function create(array $data): DashboardWidget
    {
        return $this->model->create($data);
    }

    /**
     * Update an existing admin with roles and permissions in a transaction.
     *
     * @param  int  $user  ID of the admin to update.
     */
    public function update(int $Idwidget, array $data): DashboardWidget
    {
        $widget = $this->model->find($Idwidget);

        return \DB::transaction(function () use ($widget, $data) {
            $widget->update($data);

            return $widget;
        });
    }

    public function delete(int $id): bool
    {
        return $this->model->whereId($id)->delete() > 0;
    }

    public function findById(int $id): ?DashboardWidget
    {
        return $this->model->findOrFail($id);
    }

    public function allActiveOrdered()
    {
        return $this->model->isActive()->orderBy('sort_order', 'asc')->get();
    }
}
