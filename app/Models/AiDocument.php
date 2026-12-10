<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiDocument extends Model
{
    protected $guarded = [];

    protected $casts = [
        'metadata' => 'array',
        'chunk' => 'integer',
    ];
}
