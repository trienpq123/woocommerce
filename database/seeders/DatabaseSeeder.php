<?php

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Banners;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Menus;
use App\Models\Product;
use App\Models\ProductAttributeValues;
use App\Models\ProductVariants;
use App\Models\ProductVariantValues;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Disable foreign key checks to allow truncation
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        ProductVariantValues::truncate();
        ProductAttributeValues::truncate();
        ProductVariants::truncate();
        Product::truncate();
        AttributeValue::truncate();
        Attribute::truncate();
        MenuItem::truncate();
        Menus::truncate();
        Banners::truncate();
        Category::truncate();

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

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
