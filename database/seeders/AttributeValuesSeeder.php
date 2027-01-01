<?php

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\AttributeValue;
use Illuminate\Database\Seeder;

class AttributeValuesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $attributeValues = [
            'color' => ['Red', 'Blue', 'Green', 'Black', 'White'],
            'size' => ['Small', 'Medium', 'Large', 'X-Large'],
            'storage' => ['64GB', '128GB', '256GB', '512GB'],
        ];

        foreach ($attributeValues as $slug => $values) {
            $attribute = Attribute::where('slug', $slug)->first();

            if ($attribute) {
                foreach ($values as $value) {
                    AttributeValue::firstOrCreate([
                        'attribute_id' => $attribute->id,
                        'name' => $value,
                        'slug' => strtolower(str_replace(' ', '-', $value)),
                    ]);
                }
            }
        }

        echo "Attribute values seeded successfully!\n";
    }
}
