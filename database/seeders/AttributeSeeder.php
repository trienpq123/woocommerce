<?php

namespace Database\Seeders;

use App\Enums\AttributeStatus;
use App\Models\Attribute;
use Illuminate\Database\Seeder;

class AttributeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $attributes = [
            ['name' => 'Color', 'slug' => 'color'],
            ['name' => 'Size', 'slug' => 'size'],
            ['name' => 'Storage', 'slug' => 'storage'],
        ];

        foreach ($attributes as $attribute) {
            Attribute::create([
                'name' => $attribute['name'],
                'slug' => $attribute['slug'],
                'status' => AttributeStatus::ACTIVE->value,
            ]);
        }

        echo "Attributes seeded successfully!\n";
    }
}
