<?php

namespace App\Services\Admin;

use App\Repositories\Contracts\DashboardWidgetRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class DashboardWidgetService
{
    protected $dashboardWidgetRepo;

    public function __construct(DashboardWidgetRepositoryInterface $dashboardWidgetRepo)
    {
        $this->dashboardWidgetRepo = $dashboardWidgetRepo;
    }

    /**
     * Retrieve all roles with optional filters and pagination.
     *
     * @param  array  $request  Optional filters for the roles, such as 'name'.
     * @param  int  $perPage  The number of roles per page for pagination. Default is 15.
     * @return LengthAwarePaginator Paginated list of roles.
     */
    public function getAll(array $request, int $perPage = 15)
    {
        return $this->dashboardWidgetRepo->getAll($request, $perPage);
    }

    public function create(array $data)
    {
        $dashboardWidget = $this->dashboardWidgetRepo->create($data);

        return $dashboardWidget;
    }

    public function update(int $id, array $data)
    {
        $dashboardWidget = $this->dashboardWidgetRepo->update($id, $data);

        return $dashboardWidget;
    }

    /**
     * Delete a dashboard widget by its ID.
     *
     * @param  int  $id  The ID of the widget to be deleted.
     * @return bool True if the widget was successfully deleted, false otherwise.
     */
    public function delete(int $id)
    {
        return $this->dashboardWidgetRepo->delete($id);
    }

    public function findById(int $id)
    {
        return $this->dashboardWidgetRepo->findById($id);
    }
}
