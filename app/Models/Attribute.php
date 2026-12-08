<?php

namespace App\Models;

use App\Enums\AttributeStatus;
use Illuminate\Database\Eloquent\Model;

class Attribute extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'status',
    ];

    protected $casts = [
        'status' => AttributeStatus::class,
    ];

    // Relation should be plural for hasMany
    public function attributeValues()
    {
        return $this->hasMany(AttributeValue::class);
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'product_attribute_values');
    }

    // Accessors for presentation (avoid embedding HTML in services)
    public function getStatusLabelAttribute(): string
    {
        return $this->status instanceof AttributeStatus
            ? $this->status->label()
            : (string) $this->status;
    }

    public function getStatusColorAttribute(): ?string
    {
        return $this->status instanceof AttributeStatus
            ? $this->status->color()
            : null;
    }
}
