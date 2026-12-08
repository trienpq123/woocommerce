<?php

namespace App\Http\Controllers\Admin;

use App\Core\FieldRegistry\FieldManager;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\DataSync\SpecImporter;
use App\Services\Security\UnsafeUrlException;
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
        $request->validate(['crawl_url' => ['required', 'string', 'max:2048', 'url:https']]);

        $product = Product::where('uuid', $uuid)->firstOrFail();

        try {
            $records = $this->importer->importFromUrl($product, $request->input('crawl_url'));
        } catch (UnsafeUrlException $e) {
            return response()->json([
                'success' => false,
                'message' => 'URL không được phép: '.$e->getMessage(),
            ], 422);
        }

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
