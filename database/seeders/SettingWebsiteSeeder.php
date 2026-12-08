<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingWebsiteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $settings = [
            'site_title' => 'WooCommerce Website',
            'meta_keywords' => 'ecommerce, online shopping, woocommerce',
            'meta_title' => 'WooCommerce - Your Online Shopping Destination',
            'meta_description' => 'Shop the latest products with our easy to use online store',
            'google_analytics' => '',
            'social_facebook' => 'https://facebook.com/your-page',
            'social_zalo' => 'https://zalo.me/your-profile',
            'social_phone' => '0123456789',
            'image' => 'settings/logo.png',
        ];

        foreach ($settings as $key => $value) {
            DB::table('setting')->insert([
                'key' => $key,
                'value' => $value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
