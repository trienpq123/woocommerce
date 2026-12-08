<?php

namespace App\Repositories\Contracts;

use App\Models\DashboardWidget;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface DashboardWidgetRepositoryInterface
{
    public function getALl(array $filter, int $perPage): LengthAwarePaginator;

    public function create(array $data): DashboardWidget;

    public function update(int $user, array $data): DashboardWidget;

    public function delete(int $id): bool;

    public function findById(int $id): ?DashboardWidget;

    public function allActiveOrdered();
}
