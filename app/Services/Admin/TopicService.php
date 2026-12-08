<?php

namespace App\Services\Admin;

use App\Models\Topic;
use App\Repositories\Contracts\TagRepositoryInterface;
use App\Repositories\Contracts\TopicRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class TopicService
{
    protected $topicRepo;

    protected $tagRepo;

    public function __construct(TopicRepositoryInterface $topicRepo, TagRepositoryInterface $tagRepo)
    {
        $this->topicRepo = $topicRepo;
        $this->tagRepo = $tagRepo;
    }

    /**
     * Create a new topic.
     *
     * @return \App\Models\Topic
     */
    public function create(array $data)
    {
        $topic = $this->topicRepo->create($data);

        return $topic;
    }

    /**
     * Retrieve all topics.
     */
    public function getAll(array $filters = [], ?int $perPage = null): LengthAwarePaginator|Collection
    {
        return $this->topicRepo->getAll($filters, $perPage);
    }

    public function getBySlug(string $slug): Topic
    {
        return $this->topicRepo->getBySlug($slug);
    }

    public function update(Topic $topic, array $data): Topic
    {
        $topic->update($data);

        return $topic;
    }

    public function delete(int $id): bool
    {
        return $this->topicRepo->delete($id);
    }
}
