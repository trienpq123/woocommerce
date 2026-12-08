<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\Cart\AddCartRequest;
use App\Services\Users\CartService;
use App\Services\Users\ProductService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(protected CartService $cartService, protected ProductService $productService) {}

    public function index()
    {
        $carts = $this->cartService->getCart();
        error_log('Cart contents: '.print_r($carts, true));
        error_log('Session cart: '.print_r(session()->get('cart'), true));

        return view('users.pages.cart', compact('carts'));
    }

    public function addCart(AddCartRequest $request)
    {
        // Guest không được thêm giỏ hàng
        if (!auth()->check()) {
            return response()->json([
                'status'        => false,
                'require_login' => true,
                'message'       => 'Vui lòng đăng nhập để thêm sản phẩm vào giỏ hàng.',
                'redirect'      => session()->previousUrl() ?? url()->current(),
            ], 401);
        }

        $data = $request->validated();

        try {
            $product = $this->productService->getProductById($data['product_id'], $data['product_variant_id'] ?? null);

            if (! $product) {
                return response()->json([
                    'status' => false,
                    'message' => __('users.product.not_found'),
                ]);
            }

            $validation = $this->productService->validatePurchase(
                $product,
                $data['product_variant_id'] ?? null,
                (int) $data['quantity']
            );

            $carts = $this->cartService->addCart(
                $product,
                (int) $data['quantity'],
                $validation['variant']
            );
        } catch (\InvalidArgumentException $exception) {
            return response()->json([
                'status' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'status' => true,
            'message' => __('users.cart.add_success'),
            'data' => $carts,
            'total' => count($carts),
        ]);
    }

    public function updateCart(Request $request)
    {
        $data = $request->all();

        try {
            $this->cartService->updateCart($data['carts']);
        } catch (\InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', __('users.cart.update_success'));
    }

    public function delete(Request $request)
    {
        $cartKey = $request->input('cart_key');
        $cart = $this->cartService->getCartKey($cartKey);

        if (! $cart) {
            return response()->json([
                'success' => false,
                'message' => __('users.cart.not_found'),
            ]);
        }

        $this->cartService->removeCart($cartKey);

        return response()->json([
            'success' => true,
            'message' => __('users.cart.remove_success'),
        ]);
    }

    public function destroy()
    {
        $this->cartService->clearCart();

        return back()->with('success', __('users.cart.clear_success'));
    }
}
