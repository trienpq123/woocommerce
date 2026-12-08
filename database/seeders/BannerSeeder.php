<?php

namespace Database\Seeders;

use App\Enums\BannersStatus;
use App\Enums\Position;
use App\Models\Banners;
use Illuminate\Database\Seeder;

class BannerSeeder extends Seeder
{
    public function run(): void
    {
        $banners = [
            [
                'title' => 'Hero Banner Smartphone',
                'image' => 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?auto=format&fit=crop&w=1600&q=80',
                'alt_text' => 'Modern smartphone collection banner',
                'link' => route('search', ['query' => 'dien thoai']),
                'status' => BannersStatus::ACTIVE->value,
                'position' => Position::TOP->value,
                'sort' => 1,
            ],
            [
                'title' => 'Hero Banner Laptop',
                'image' => 'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?auto=format&fit=crop&w=1600&q=80',
                'alt_text' => 'Laptop and accessories banner',
                'link' => route('search', ['query' => 'laptop']),
                'status' => BannersStatus::ACTIVE->value,
                'position' => Position::TOP->value,
                'sort' => 2,
            ],
            [
                'title' => 'Hero Banner Audio',
                'image' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=1600&q=80',
                'alt_text' => 'Audio products and headphones banner',
                'link' => route('search', ['query' => 'tai nghe']),
                'status' => BannersStatus::ACTIVE->value,
                'position' => Position::TOP->value,
                'sort' => 3,
            ],
            [
                'title' => 'Hero Banner Accessories',
                'image' => 'https://images.unsplash.com/photo-1511499767150-a48a237f0083?auto=format&fit=crop&w=1600&q=80',
                'alt_text' => 'Accessories and gadgets banner',
                'link' => route('search', ['query' => 'phu kien']),
                'status' => BannersStatus::ACTIVE->value,
                'position' => Position::TOP->value,
                'sort' => 4,
            ],
        ];

        foreach ($banners as $bannerData) {
            Banners::updateOrCreate(
                ['title' => $bannerData['title']],
                $bannerData
            );
        }
    }
}
