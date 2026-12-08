<?php

namespace App\Repositories;

use App\Models\Tags;
use App\Repositories\Contracts\TagRepositoryInterface;

class TagRepository extends BaseRepository implements TagRepositoryInterface
{
    protected $model;

    public function __construct(Tags $model)
    {
        $this->model = $model;
    }

    /**
     * Retrieve the most popular tags.
     *
     * @param  int  $limit  The maximum number of tags to return.
     * @return \Illuminate\Database\Eloquent\Collection of popular tags.
     */
    public function getPopularTags(int $limit = 10)
    {
        return $this->model->popular($limit)->get();
    }

    /**
     * Search for tags with the given query.
     *
     * @param  int  $limit  default = 5
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function search(string $query, int $limit = 5)
    {
        return $this->model->where('name', 'like', "%{$query}%")
            ->orderBy('usage_count', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Syncs the provided article IDs with the given tag and updates the usage count.
     *
     * @param  Tags  $tag  The tag to associate with the articles.
     * @param  array  $articleIds  The IDs of the articles to sync with the tag.
     * @return Tags
     */
    public function syncArticles(Tags $tag, array $articleIds)
    {
        $tag->articles()->sync($articleIds);
        $tag->update(['usage_count' => $tag->articles()->count()]);
    }

    /**
     * Retrieve the first tag with the given name or create it if it doesn't exist.
     *
     * @param  string  $name  The name of the tag to find or create.
     * @return Tags|null The found or newly created tag instance, or null if creation fails.
     */
    public function firstOrCreate(string $name)
    {
        return $this->model->firstOrCreate(['name' => $name]);
    }
}
