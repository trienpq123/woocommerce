<?php

namespace App\Models;

use App\Enums\CategoryStatus;
use App\Enums\ProductStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'image',
        'meta_keywords',
        'meta_description',
        'meta_title',
        'parent_id',
        'status',
        'user_id',
    ];

    protected $casts = [
        'status' => CategoryStatus::class,
    ];

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class)->where('status', ProductStatus::PUBLISHED);
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }
}
