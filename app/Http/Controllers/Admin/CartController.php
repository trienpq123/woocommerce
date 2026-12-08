<?php

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Services\Admin\ProductService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class CartController extends Controller
{
    protected $productService;

    protected $productRepository;

    public function __construct(
        ProductService $productService,
        ProductRepositoryInterface $productRepository
    ) {
        $this->productService = $productService;
        $this->productRepository = $productRepository;
    }

    public function addCart(Request $request)
    {
        $productId = $request->input('product_id');
        $quantity = $request->input('quantity', 1);
        $variantId = $request->input('variant_id');

        $product = $this->productRepository->find($productId);

        if (! $product) {
            return response()->json([
                'success' => false,
                'message' => __('Product not found'),
            ], 404);
        }

        $cart = Session::get('cart', []);
        $cartItemKey = $variantId ? $variantId : $productId;

        if (isset($cart[$cartItemKey])) {
            $cart[$cartItemKey]['quantity'] += $quantity;
        } else {
            $cart[$cartItemKey] = [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'quantity' => $quantity,
                'price' => $product->price,
                'name' => $product->name,
                'image' => $product->image,
            ];
        }

        Session::put('cart', $cart);

        return response()->json([
            'success' => true,
            'message' => __('Product added to cart successfully'),
            'cart_count' => $this->getCartCount(),
        ]);
    }

    public function updateCart(Request $request)
    {
        $cartItemKey = $request->input('cart_item_key');
        $quantity = $request->input('quantity');

        $cart = Session::get('cart', []);

        if (isset($cart[$cartItemKey])) {
            $cart[$cartItemKey]['quantity'] = $quantity;
            Session::put('cart', $cart);

            return response()->json([
                'success' => true,
                'message' => __('Cart updated successfully'),
                'cart_count' => $this->getCartCount(),
                'cart_total' => $this->getCartTotal(),
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => __('Cart item not found'),
        ], 404);
    }

    public function removeFromCart(Request $request)
    {
        $cartItemKey = $request->input('cart_item_key');

        $cart = Session::get('cart', []);

        if (isset($cart[$cartItemKey])) {
            unset($cart[$cartItemKey]);
            Session::put('cart', $cart);

            return response()->json([
                'success' => true,
                'message' => __('Product removed from cart'),
                'cart_count' => $this->getCartCount(),
                'cart_total' => $this->getCartTotal(),
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => __('Cart item not found'),
        ], 404);
    }

    public function getCartContent()
    {
        $cart = Session::get('cart', []);

        return response()->json([
            'success' => true,
            'cart' => $cart,
            'cart_count' => $this->getCartCount(),
            'cart_total' => $this->getCartTotal(),
        ]);
    }

    protected function getCartCount()
    {
        $cart = Session::get('cart', []);

        return array_sum(array_column($cart, 'quantity'));
    }

    protected function getCartTotal()
    {
        $cart = Session::get('cart', []);
        $total = 0;

        foreach ($cart as $item) {
            $total += $item['price'] * $item['quantity'];
        }

        return $total;
    }
}
