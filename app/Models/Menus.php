<?php

namespace App\Models;

use App\Enums\MenuLocation;
use Illuminate\Database\Eloquent\Model;

class Menus extends Model
{
    protected $table = 'menus';

    protected $fillable = [
        'name',
        'location',
    ];

    public $timestamps = false;

    protected $casts = [
        'location' => MenuLocation::class,
    ];

    public function menuItems()
    {
        return $this->hasMany(MenuItem::class, 'menu_id', 'id');
    }
}
