<?php

namespace App\Models;

use App\Enums\DashboardWidget as EnumsDashboardWidget;
use Illuminate\Database\Eloquent\Model;

class DashboardWidget extends Model
{
    protected $table = 'dashboard_widget';

    protected $fillable = [
        'key',
        'title',
        'sort_order',
        'is_active',
        'description',
    ];

    public function scopeIsActive($query)
    {
        return $query->where('is_active', EnumsDashboardWidget::ACTIVE);
    }
}
