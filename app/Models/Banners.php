<?php

namespace App\Models;

use App\Enums\BannersStatus;
use App\Enums\Position;
use Illuminate\Database\Eloquent\Model;

class Banners extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'alt_text',
        'image',
        'link',
        'status',
        'position',
        'start_date',
        'end_date',
        'sort',
    ];

    protected $casts = [
        'status' => BannersStatus::class,
        'position' => Position::class,
        'start_date' => 'datetime',
        'end_date' => 'datetime',
    ];
}
