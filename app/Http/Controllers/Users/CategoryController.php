<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Services\Users\CategoryService;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    private const PAGE_SIZE = 10;

    public function __construct(
        protected CategoryService $categoryService,
    ) {}

    public function index(Request $request, string $slug)
    {
        $filters = $this->categoryService->getFilters();
        $category = $this->categoryService->findBySlug($slug);

        if (! $category) {
            abort(404, 'Category not found');
        }

        $products = $category->products()
            ->applyFilters($request->all())
            ->paginate(self::PAGE_SIZE)
            ->withQueryString();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view('users.partials.product-grid', compact('products'))->render(),
                'total' => $products->total(),
                'links' => $products->links()->toHtml(),
            ]);
        }

        return view('users.pages.category', compact('category', 'products', 'filters'));
    }
}
