<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface AttributeRepositoryInterface
{
    public function getAll(?array $filter, ?int $perPage): LengthAwarePaginator|Collection;
}
