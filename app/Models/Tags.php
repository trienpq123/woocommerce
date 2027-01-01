<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Tags extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'color',
        'usage_count',
    ];

    /**
     * Many-To-Many relationship with Article Model
     *
     * @return BelongsToMany
     */
    public function articles()
    {
        return $this->belongsToMany(Article::class, 'article_tag')
            ->withTimestamps()
            ->using(ArticleTag::class);
    }

    // Scope phổ biến
    public function scopePopular($query, $limit = 10)
    {
        return $query->orderByDesc('usage_count')
            ->addSelect(\DB::raw('COUNT(*) OVER () AS total'))
            ->take($limit);
    }

    // Tự động tạo slug khi tạo tag
    protected static function booted()
    {
        static::creating(function ($tag) {
            $tag->slug = $tag->slug ?: Str::slug($tag->name);
        });
    }
}
