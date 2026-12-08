<?php

namespace App\Repositories\Contracts;

use App\Models\Topic;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface TopicRepositoryInterface
{
    public function create(array $data): Topic;

    public function getAll(array $filter = [], ?int $perPage = null): LengthAwarePaginator|Collection;

    public function getBySlug(string $slug): Topic;

    public function delete(int $id);
}
