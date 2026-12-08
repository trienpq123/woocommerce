<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComboItem extends Model
{
    protected $table = 'combo_item';

    protected $fillable = [
        'product_id',
        'combo_id',
    ];

    public function combo()
    {
        return $this->belongsTo(Product::class, 'combo_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
