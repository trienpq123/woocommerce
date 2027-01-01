<?php

namespace Database\Seeders;

use App\Enums\CategoryStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductStockStatus;
use App\Enums\ProductTypes;
use App\Enums\TopicStatus;
use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use App\Models\Topic;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use LogicException;

class PortfolioDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! config('app.portfolio_demo') && ! config('app.portfolio_learning')) {
            throw new LogicException('Portfolio demo or learning mode must be enabled before seeding.');
        }

        // No customer details, real catalogue import, credentials, or destructive resets.
        foreach (['placeholder', 'usb-c-hub', 'wireless-headset', 'mechanical-keyboard'] as $asset) {
            $path = "demo/{$asset}.svg";
            Storage::disk('public')->put($path, file_get_contents(public_path($path)));
        }

        DB::transaction(function () {
            Product::withoutEvents(function () {
                $category = Category::firstOrCreate(['slug' => 'demo-accessories'], [
                    'name' => 'Demo Accessories', 'status' => CategoryStatus::ACTIVE,
                    'image' => 'demo/placeholder.svg', 'description' => 'Danh mục sản phẩm giả lập.',
                ]);

                $catalogue = [
                    ['Demo USB-C Hub', 'usb-c-hub', 690000, 'Hub kết nối giả lập dành cho laptop.', [
                        ['ports', 'Cổng kết nối', 'USB-C, HDMI, USB-A'],
                        ['output', 'Đầu ra hình ảnh', 'HDMI 4K'],
                        ['power', 'Công suất sạc', '60 W'],
                    ]],
                    ['Demo Wireless Headset', 'wireless-headset', 990000, 'Tai nghe không dây giả lập dành cho công việc.', [
                        ['connectivity', 'Kết nối', 'Bluetooth 5.2'],
                        ['battery', 'Thời lượng pin', '30 giờ'],
                        ['microphone', 'Microphone', 'Tích hợp'],
                    ]],
                    ['Demo Mechanical Keyboard', 'mechanical-keyboard', 1250000, 'Bàn phím cơ giả lập dành cho lập trình.', [
                        ['layout', 'Bố cục', '75%'],
                        ['switch', 'Switch', 'Tactile'],
                        ['connectivity', 'Kết nối', 'USB-C'],
                    ]],
                ];

                foreach ($catalogue as [$title, $asset, $price, $description, $specs]) {
                    $product = Product::firstOrCreate(['slug' => 'demo-'.$asset], [
                        'title' => $title, 'uuid' => (string) Str::uuid(), 'category_id' => $category->id,
                        'price' => $price, 'sale_price' => $price, 'stock_quantity' => 50,
                        'status' => ProductStatus::PUBLISHED, 'stock_status' => ProductStockStatus::IN_STOCK,
                        'types' => ProductTypes::DEFAULT, 'image' => ["demo/{$asset}.svg"],
                        'description' => $description.' Toàn bộ thông số và giá chỉ dùng để minh họa, không phải hàng thật.',
                    ]);

                    foreach ($specs as $index => [$key, $label, $value]) {
                        $product->specs()->firstOrCreate(['spec_key' => $key], [
                            'spec_label' => $label, 'spec_value' => $value, 'sort_order' => $index,
                        ]);
                    }
                }
                $topic = Topic::firstOrCreate(['slug' => 'demo-engineering'], [
                    'title' => 'Engineering Notes', 'status' => TopicStatus::ACTIVE,
                ]);
                Article::firstOrCreate(['slug' => 'demo-checkout-integrity'], [
                    'title' => 'How transactional checkout prevents overselling', 'content' => 'This synthetic catalogue illustrates transactional checkout and inventory control. The tested checkout uses database transactions, server-side pricing and inventory row locks.',
                    'category_id' => $category->id, 'author_id' => 0, 'topic_id' => $topic->id,
                    'status' => 1, 'published_at' => now(), 'image' => 'demo/placeholder.svg',
                ]);
            });
        });
    }
}
