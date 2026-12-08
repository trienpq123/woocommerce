<?php

namespace App\Services\DataSync;

use App\Core\FieldRegistry\FieldManager;
use App\Models\Product;
use App\Models\ProductSpec;
use App\Services\Crawler\Parsers\CellphoneSParser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * SpecImporter — map crawled specs vào bảng product_specs.
 */
class SpecImporter
{
    public function __construct(private CellphoneSParser $parser) {}

    /**
     * Crawl từ URL rồi import vào product.
     */
    public function importFromUrl(Product $product, string $url): array
    {
        $rawSpecs = $this->parser->parse($url);
        return $this->import($product, $rawSpecs);
    }

    /**
     * Import từ mảng specs đã có sẵn (không crawl).
     *
     * @param  array $rawSpecs  ['spec_key' => 'value', ...]
     */
    public function import(Product $product, array $rawSpecs): array
    {
        if (empty($rawSpecs)) {
            return [];
        }

        $fields  = FieldManager::all();
        $records = [];

        foreach ($rawSpecs as $key => $value) {
            if (! isset($fields[$key])) {
                continue; // bỏ qua key không có trong registry
            }
            $records[] = [
                'product_id'  => $product->id,
                'spec_key'    => $key,
                'spec_label'  => $fields[$key]['label'],
                'spec_value'  => $value,
                'sort_order'  => $fields[$key]['sort_order'] ?? 99,
                'created_at'  => now(),
                'updated_at'  => now(),
            ];
        }

        if (empty($records)) {
            return [];
        }

        DB::transaction(function () use ($product, $records) {
            // Xóa specs cũ rồi insert mới (upsert by spec_key)
            $keys = array_column($records, 'spec_key');
            ProductSpec::where('product_id', $product->id)
                ->whereIn('spec_key', $keys)
                ->delete();

            ProductSpec::insert($records);
        });

        Log::info("SpecImporter: imported " . count($records) . " specs for product #{$product->id}");

        return $records;
    }

    /**
     * Lưu specs từ form admin (array key => value).
     */
    public function saveFromForm(Product $product, array $formData): void
    {
        $fields = FieldManager::all();

        DB::transaction(function () use ($product, $formData, $fields) {
            foreach ($formData as $key => $value) {
                if (! isset($fields[$key])) {
                    continue;
                }
                ProductSpec::updateOrCreate(
                    ['product_id' => $product->id, 'spec_key' => $key],
                    [
                        'spec_label'  => $fields[$key]['label'],
                        'spec_value'  => $value,
                        'sort_order'  => $fields[$key]['sort_order'] ?? 99,
                    ]
                );
            }
        });
    }
}
