<?php

namespace App\Http\Controllers\Ajax\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    protected $productService;

    public function __construct(ProductService $productService)
    {
        $this->productService = $productService;
    }

    public function getAll(): JsonResponse
    {
        return response()->json([
            'status' => 200,
            'data' => $this->productService->getAll(),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $products = $this->productService->searchProducts($request->input('search'));

        return response()->json([
            'status' => 200,
            'data' => $products,
        ]);
    }

    public function getByCategory(Request $request): JsonResponse
    {
        $products = $this->productService->getProductsByCategory($request->input('category_id'));

        return response()->json([
            'status' => 200,
            'data' => $products,
        ]);
    }

    public function getFeaturedProducts(): JsonResponse
    {
        $products = $this->productService->getFeaturedProducts();

        return response()->json([
            'status' => 200,
            'data' => $products,
        ]);
    }

    public function updateStock(Request $request): JsonResponse
    {
        $this->productService->updateStock(
            $request->input('product_id'),
            $request->input('stock')
        );

        return response()->json([
            'status' => 200,
            'message' => __('Stock updated successfully'),
        ]);
    }

    public function updateStatus(Request $request): JsonResponse
    {
        $this->productService->updateStatus(
            $request->input('product_id'),
            $request->input('status')
        );

        return response()->json([
            'status' => 200,
            'message' => __('Status updated successfully'),
        ]);
    }

    public function getProductVariants(Request $request): JsonResponse
    {
        $variants = $this->productService->getProductVariants($request->input('product_id'));

        return response()->json([
            'status' => 200,
            'data' => $variants,
        ]);
    }

    public function getProductAttributes(Request $request): JsonResponse
    {
        $attributes = $this->productService->getProductAttributes($request->input('product_id'));

        return response()->json([
            'status' => 200,
            'data' => $attributes,
        ]);
    }
}
