<?php

namespace App\Services\Users;

use App\Models\Topic;
use App\Repositories\Contracts\TopicRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class TopicService
{
    public function __construct(
        private readonly TopicRepositoryInterface $topicRepository,
    ) {}

    public function getAll(array $filters = [], ?int $perPage = null): LengthAwarePaginator|Collection
    {
        return $this->topicRepository->getAll($filters, $perPage);
    }

    public function getBySlug(string $slug): Topic
    {
        return $this->topicRepository->getBySlug($slug);
    }
}
