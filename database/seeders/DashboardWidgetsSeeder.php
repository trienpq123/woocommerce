<?php

namespace Database\Seeders;

use App\Enums\DashboardWidget;
use App\Models\DashboardWidget as DashboardWidgetModel;
use Illuminate\Database\Seeder;

class DashboardWidgetsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $widgets = [
            [
                'key' => 'TotalProductWidget',
                'title' => 'Tổng số sản phẩm',
                'sort_order' => 1,
                'is_active' => DashboardWidget::ACTIVE,
                'description' => 'Hiển thị tổng số sản phẩm trong cửa hàng',
            ],
            [
                'key' => 'TotalOrderWidget',
                'title' => 'Tổng số đơn hàng',
                'sort_order' => 2,
                'is_active' => DashboardWidget::ACTIVE,
                'description' => 'Hiển thị tổng số đơn hàng đã đặt',
            ],
            [
                'key' => 'TotalRevenueWidget',
                'title' => 'Tổng doanh thu',
                'sort_order' => 3,
                'is_active' => DashboardWidget::ACTIVE,
                'description' => 'Hiển thị tổng doanh thu từ các đơn hàng',
            ],
            [
                'key' => 'ArticlesLast7DaysWidget',
                'title' => 'Bài viết trong 7 ngày qua',
                'sort_order' => 4,
                'is_active' => DashboardWidget::ACTIVE,
                'description' => 'Hiển thị số bài viết được đăng trong 7 ngày qua',
            ],
            [
                'key' => 'TotalArticleWidget',
                'title' => 'Tổng số bài viết',
                'sort_order' => 5,
                'is_active' => DashboardWidget::ACTIVE,
                'description' => 'Hiển thị tổng số bài viết trong hệ thống',
            ],
            [
                'key' => 'ProductVariantsWidget',
                'title' => 'Tổng số biến thể sản phẩm',
                'sort_order' => 6,
                'is_active' => DashboardWidget::ACTIVE,
                'description' => 'Hiển thị tổng số biến thể sản phẩm trong cửa hàng',
            ],
        ];

        foreach ($widgets as $widget) {
            DashboardWidgetModel::updateOrCreate(
                ['key' => $widget['key']],
                $widget
            );
        }
    }
}
