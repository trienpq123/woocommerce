<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrderDetails extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'order_details';

    protected $fillable = [
        'order_id',
        'product_id',
        'product_variant_id',
        'product_name',
        'variant_name',
        'quantity',
        'price',
        'sub_total',
    ];

    public function order()
    {
        return $this->belongsTo(Orders::class, 'order_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function productVariant()
    {
        return $this->belongsTo(ProductVariants::class, 'product_variant_id');
    }

    /**
     * Name to display for the line: the snapshot taken at checkout, falling back to the live product
     * (rows created before the snapshot existed, or by admin order editing).
     */
    public function getDisplayNameAttribute(): string
    {
        $name = $this->product_name ?? $this->product?->title ?? '';
        $variant = $this->variant_name ?? $this->productVariant?->name;

        return implode(' - ', array_filter([$name, $variant], fn ($part) => $part !== null && $part !== ''));
    }
}
