<?php

namespace App\Filters\Common;

use Illuminate\Contracts\Database\Eloquent\Builder;

class TitleFilter
{
    public function __invoke(Builder $query, $title): Builder
    {
        return $query->where('title', 'like', '%'.$title.'%');
    }
}
