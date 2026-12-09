<?php

namespace App\Models;

use App\Casts\Image;
use App\Enums\ArticlesStatus;
use App\Support\Casts\SanitizedHtml;
use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    protected $fillable = [
        'title',
        'content',
        'slug',
        'status',
        'author_id',
        'published_at',
        'featured_image',
        'gallery',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'image',
        'category_id',
        'topic_id',
    ];

    protected $casts = [
        'gallery' => 'array',
        'published_at' => 'datetime',
        'image' => Image::class,
        'featured_image' => Image::class,
        'content' => SanitizedHtml::class,
    ];

    public function tags()
    {
        return $this->belongsToMany(Tags::class, ArticleTag::class, 'article_id', 'tag_id');
    }

    public function categories()
    {
        return $this->belongsTo(Category::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function topic()
    {
        return $this->belongsTo(Topic::class);
    }

    public function scopePublished($query)
    {
        return $query->where('status', ArticlesStatus::PUBLIC)->where('published_at', '<=', now());
    }
}
