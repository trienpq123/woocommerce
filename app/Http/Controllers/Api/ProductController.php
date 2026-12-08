<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductsResource;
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

    public function index(Request $request): JsonResponse
    {
        $this->authorize('update', $request->user());
        $filter = $request->all();

        try {
            $getProducts = $this->productService->getProducts($filter);
            $products = ProductsResource::collection($getProducts);

            return apiResponse($products);
        } catch (\Exception $e) {
            return apiResponse([], $e->getMessage(), 500);
        }
    }

    public function show(string $id): JsonResponse
    {
        try {
            $product = $this->productService->getProductById($id);

            if (! $product) {
                return apiResponse([], __('Product not found'), 404);
            }

            return apiResponse(new ProductsResource($product));
        } catch (\Exception $e) {
            return apiResponse([], $e->getMessage(), 500);
        }
    }

    public function search(Request $request): JsonResponse
    {
        try {
            $products = $this->productService->searchProducts($request->input('q'));

            return apiResponse(ProductsResource::collection($products));
        } catch (\Exception $e) {
            return apiResponse([], $e->getMessage(), 500);
        }
    }

    public function getByCategory(string $categoryId): JsonResponse
    {
        try {
            $products = $this->productService->getProductsByCategory($categoryId);

            return apiResponse(ProductsResource::collection($products));
        } catch (\Exception $e) {
            return apiResponse([], $e->getMessage(), 500);
        }
    }

    public function getFeatured(): JsonResponse
    {
        try {
            $products = $this->productService->getFeaturedProducts();

            return apiResponse(ProductsResource::collection($products));
        } catch (\Exception $e) {
            return apiResponse([], $e->getMessage(), 500);
        }
    }

    public function getNewArrivals(): JsonResponse
    {
        try {
            $products = $this->productService->getNewArrivals();

            return apiResponse(ProductsResource::collection($products));
        } catch (\Exception $e) {
            return apiResponse([], $e->getMessage(), 500);
        }
    }

    public function getBestSellers(): JsonResponse
    {
        try {
            $products = $this->productService->getBestSellers();

            return apiResponse(ProductsResource::collection($products));
        } catch (\Exception $e) {
            return apiResponse([], $e->getMessage(), 500);
        }
    }

    public function getProductVariants(string $id): JsonResponse
    {
        try {
            $variants = $this->productService->getProductVariants($id);

            return apiResponse($variants);
        } catch (\Exception $e) {
            return apiResponse([], $e->getMessage(), 500);
        }
    }
}
