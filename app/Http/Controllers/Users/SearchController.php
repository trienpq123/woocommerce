<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Services\Users\ProductCatalogService;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __construct(protected ProductCatalogService $productCatalogService) {}

    public function index(Request $request)
    {
        $query = trim($request->input('query', ''));

        if ($query !== '') {
            $products = $this->productCatalogService->search($query, $request->only(['price', 'sort', 'stock_status', 'condition']), 20);
        } else {
            $products = $this->productCatalogService->paginatePublishedProducts(
                $request->only(['price', 'sort', 'stock_status', 'condition']),
                20
            );
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html'  => view('users.partials.product-grid', compact('products'))->render(),
                'total' => $products->total(),
            ]);
        }

        return view('users.pages.search', compact('products', 'query'));
    }
}
