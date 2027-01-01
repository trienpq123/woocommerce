<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\Users\ProductService;
use Illuminate\Http\Request;

class ProductDetailController extends Controller
{
    public function __construct(
        protected ProductService $productService,
    ) {}

    public function index(Request $request, string $slug)
    {
        $product = $this->productService->findBySlug($slug);

        if (! $product) {
            abort(404, __('Product not found'));
        }

        $product->load('specs');
        $relatedProducts = $this->productService->getRelatedProducts($product, 4);
        $productVariants = $this->productService->getProductVariants($product->id);
        $productAttributes = $this->productService->getProductAttributes($product->id);
        $reviews = Review::with('user')
            ->where('product_id', $product->id)
            ->where('is_approved', true)
            ->latest()
            ->paginate(10);

        // Prepare variant data for JS
        $variantData = [];
        foreach ($productVariants as $variant) {
            $variantAttributes = [];
            foreach ($variant->attributeValues as $attrValue) {
                $variantAttributes[$attrValue->attribute->id] = $attrValue->id;
            }
            $variantData[] = [
                'id' => $variant->id,
                'price' => $variant->price,
                'sale_price' => $variant->sale_price,
                'stock' => $variant->stock,
                'sku' => $variant->sku,
                'image' => $variant->image ? getImageUrl($variant->image) : null,
                'name' => $variant->name,
                'attributes' => $variantAttributes,
            ];
        }

        return view('users.pages.product_detail', compact(
            'product',
            'relatedProducts',
            'productVariants',
            'productAttributes',
            'variantData',
            'reviews'
        ));
    }
}
