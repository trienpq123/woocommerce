<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArticleTag extends Model
{
    protected $table = 'article_tag';

    /**
     * Increment the usage count on the associated Tag.
     */
    public function incrementUsage()
    {
        $this->tag->increment('usage_count');
    }
}
