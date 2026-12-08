<?php

namespace App\Repositories;

use App\Enums\TopicStatus;
use App\Models\Topic;
use App\Repositories\Contracts\TopicRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class TopicRepository extends BaseRepository implements TopicRepositoryInterface
{
    public function __construct(Topic $topic)
    {
        $this->model = $topic;
    }

    private const CACHE_TTL = 60 * 60; // 1 hour

    public function keyCache(): string
    {
        return 'cellphones:topics';
    }

    public function getKeyCache(): string
    {
        return $this->keyCache();
    }

    public function getCacheTtl(): int
    {
        return self::CACHE_TTL;
    }

    /**
     * Create a new topic.
     */
    public function create(array $data): Topic
    {
        return $this->model->create($data);
    }

    /**
     * @param  array  $filter  Optional filters to apply to the query.
     * @param  int  $perPage  Number of results per page for pagination.
     * @return LengthAwarePaginator | Collection Paginated list of admins with roles.
     */
    public function getAll(array $filter = [], ?int $perPage = null): LengthAwarePaginator|Collection
    {
        // Return collection if no pagination requested
        return Cache::remember($this->getKeyCache(), $this->getCacheTtl(), function () use ($filter, $perPage) {
            $query = $this->model->newQuery();

            $query->where('status', TopicStatus::ACTIVE);

            // Apply search filter if provided
            if (isset($filter['s'])) {
                $query->where('title', 'like', '%'.$filter['s'].'%');
            }

            // Apply sorting
            $query->orderByDesc('created_at');

            // Apply pagination if perPage is specified
            if ($perPage && $perPage > 0) {
                return $query->paginate($perPage);
            }

            return $query->get();
        });
    }

    public function getBySlug(string $slug): Topic
    {
        return $this->model->where('slug', $slug)->where('status', TopicStatus::ACTIVE)->firstOrFail();
    }
}
