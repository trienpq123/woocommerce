<?php

namespace Database\Seeders;

use App\Enums\AdminStatus;
use App\Enums\RoleStatus;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Disable foreign key checks to allow truncation
        \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        \App\Models\ProductVariantValues::truncate();
        \App\Models\ProductAttributeValues::truncate();
        \App\Models\ProductVariants::truncate();
        \App\Models\Product::truncate();
        \App\Models\AttributeValue::truncate();
        \App\Models\Attribute::truncate();
        \App\Models\MenuItem::truncate();
        \App\Models\Menus::truncate();
        \App\Models\Banners::truncate();
        \App\Models\Category::truncate();

        \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $this->call([
            CategorySeeder::class,
            AttributeSeeder::class,
            AttributeValuesSeeder::class,
            ProductSeeder::class,
            ProductVariantsSeeder::class,
            BannerSeeder::class,
            MenuSeeder::class,
        ]);
    }
}
