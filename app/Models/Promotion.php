<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Promotion extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'type', 'discount_value',
        'starts_at', 'ends_at', 'is_active', 'description', 'banner_image',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at'   => 'datetime',
    ];

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'promotion_products')
            ->withPivot(['sale_price', 'quantity_limit', 'sold_count']);
    }

    public function isActive(): bool
    {
        return $this->is_active
            && now()->gte($this->starts_at)
            && now()->lte($this->ends_at);
    }

    public function getRemainingSecondsAttribute(): int
    {
        return max(0, now()->diffInSeconds($this->ends_at, false));
    }
}
