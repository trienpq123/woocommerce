<?php

namespace App\Http\Controllers\Admin;

use App\Core\FieldRegistry\FieldManager;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\DataSync\SpecImporter;
use Illuminate\Http\Request;

class ProductSpecController extends Controller
{
    public function __construct(private SpecImporter $importer) {}

    /** Lưu specs từ form admin */
    public function store(Request $request, string $uuid)
    {
        $product = Product::where('uuid', $uuid)->firstOrFail();
        $specs   = $request->input('specs', []);

        $this->importer->saveFromForm($product, $specs);

        toastr()->success('Đã lưu thông số kỹ thuật');
        return back();
    }

    /** Crawl specs từ URL CellphoneS */
    public function crawl(Request $request, string $uuid)
    {
        $request->validate(['crawl_url' => 'required|url']);

        $product = Product::where('uuid', $uuid)->firstOrFail();
        $records = $this->importer->importFromUrl($product, $request->input('crawl_url'));

        if (empty($records)) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy thông số kỹ thuật. Kiểm tra lại URL hoặc trang web đã thay đổi cấu trúc.',
            ], 422);
        }

        // Reload specs để trả về cho JS
        $product->load('specs');
        $fields = FieldManager::all();

        return response()->json([
            'success' => true,
            'message' => 'Đã crawl ' . count($records) . ' thông số kỹ thuật',
            'specs'   => $product->specs->mapWithKeys(fn ($s) => [$s->spec_key => $s->spec_value]),
            'fields'  => $fields,
        ]);
    }
}
