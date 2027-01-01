<?php

namespace App\Repositories\Contracts;

use App\Models\Tags;
use Illuminate\Database\Eloquent\Collection;

interface TagRepositoryInterface
{
    /**
     * @return Collection
     */
    public function getPopularTags(int $limit = 10);

    /**
     * @param  int  $limit  default = 5
     * @return Collection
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
