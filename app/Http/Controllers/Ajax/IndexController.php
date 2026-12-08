<?php

namespace App\Http\Controllers\Ajax;

use App\Enums\MenuItemTypes;
use App\Http\Controllers\Controller;
use App\Services\Admin\ArticleService;
use App\Services\Admin\CategoryService;
use App\Services\Admin\ProductService;
use Illuminate\Http\JsonResponse;

class IndexController extends Controller
{
    protected $productService;

    protected $categoryService;

    protected $articleService;

    public function __construct(ProductService $productService, CategoryService $categoryService, ArticleService $articleService)
    {
        $this->productService = $productService;
        $this->categoryService = $categoryService;
        $this->articleService = $articleService;
    }

    public function getAll(string $locale, string $type): JsonResponse
    {
        $data = match ($type) {
            MenuItemTypes::PRODUCT->value => $this->productService->getAll(),
            MenuItemTypes::CATEGORY->value => $this->categoryService->getAll(),
            MenuItemTypes::POST->value => $this->articleService->getAll(),
            default => [],
        };

        return response()->json([
            'status' => 200,
            'data' => $data,
        ]);
    }
}
