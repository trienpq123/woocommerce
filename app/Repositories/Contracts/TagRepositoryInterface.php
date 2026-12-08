<?php

namespace App\Repositories\Contracts;

use App\Models\Tags;

interface TagRepositoryInterface
{
    /**
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getPopularTags(int $limit = 10);

    /**
     * @param  int  $limit  default = 5
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function search(string $query, int $limit = 5);

    /**
     * @return Tags
     */
    public function syncArticles(Tags $tag, array $articleIds);

    /**
     * @return Tags|null
     */
    public function firstOrCreate(string $name);
}
