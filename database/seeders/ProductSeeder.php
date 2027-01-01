<?php

namespace Database\Seeders;

use App\Enums\ProductStatus;
use App\Enums\ProductTypes;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $chunk = 100;
        $total = 500;

        for ($i = 0; $i < $total / $chunk; $i++) {
            $data = Product::factory()
                ->count($chunk)
                ->make()
                ->map(function ($p) {
                    $productArray = Arr::except($p->toArray(), ['id']);
                    if (is_array($productArray['image'])) {
                        $productArray['image'] = json_encode($productArray['image']);
                    }
                    // Cast enum to value for bulk insert
                    if ($productArray['status'] instanceof ProductStatus) {
                        $productArray['status'] = $productArray['status']->value;
                    }
                    if ($productArray['types'] instanceof ProductTypes) {
                        $productArray['types'] = $productArray['types']->value;
                    }

                    return $productArray;
                })
                ->toArray();

            Product::query()->insert($data);
        }
    }
}
