<?php

namespace App\Models;

use App\Enums\MenuItemLayout;
use App\Enums\MenuItemTypes;
use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    protected $table = 'menu_items';

    protected $fillable = [
        'menu_id',
        'parent_id',
        'label',
        'link',
        'target',
        'order',
        'status',
        'type',
        'layout',
        'referenced_id',
    ];

    protected $casts = [
        'type' => MenuItemTypes::class,
        'layout' => MenuItemLayout::class,
    ];

    public function childMenu()
    {
        return $this->hasMany(MenuItem::class, 'parent_id');
    }

    public function parentMenu()
    {
        return $this->belongsTo(MenuItem::class, 'parent_id');
    }

    public function menu()
    {
        return $this->belongsTo(Menus::class, 'menu_id');
    }

    public function parents()
    {
        return $this->whereNull('parent_id');
    }

    public function childs()
    {
        return $this->whereNotNull('parent_id');
    }

    public function referenced()
    {
        return match ($this->type) {
            // MenuItemTypes::PAGE => Page::find($this->referenced_id),
            MenuItemTypes::POST => Post::find($this->referenced_id),
            MenuItemTypes::PRODUCT => Product::find($this->referenced_id),
            MenuItemTypes::CATEGORY => Category::find($this->referenced_id),
            MenuItemTypes::CUSTOM => null,
        };
    }
}
