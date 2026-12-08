<?php

namespace App\Repositories;

use App\Models\Attribute;
use App\Repositories\Contracts\AttributeRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class AttributeRepository extends BaseRepository implements AttributeRepositoryInterface
{
    public function __construct(Attribute $attribute)
    {
        $this->model = $attribute;
    }

    /**
     * Get all the roles.
     */
    public function getAll(?array $filter = [], ?int $perPage = 15): LengthAwarePaginator|Collection
    {
        $attributes = $this->model
            ->when(isset($filter['s']), function ($query) use ($filter) {
                $query->where('name', 'LIKE', "%{$filter['s']}%");
            })
            ->orderBy('created_at', 'desc');

        if ($perPage) {
            return $attributes->paginate($perPage)->withQueryString();
        }

        return $attributes->get();
    }
}
