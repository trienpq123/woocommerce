<?php

namespace App\Http\Controllers\Ajax;

use App\Enums\CouponType;
use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Services\Users\CartService;
use App\Services\Users\CouponService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    public function __construct(
        protected CouponService $couponService,
        protected CartService $cartService,
    ) {}

    public function apply(Request $request): JsonResponse
    {
        $request->validate(['code' => 'required|string']);

        $userId = auth()->id();

        // Subtotal and items are priced on the server; the client-sent `subtotal` is ignored.
        $cartItems = $this->cartService->getServerPricedItems();
        $subtotal = (float) array_sum(array_map(fn ($item) => $item['price'] * $item['quantity'], $cartItems));

        $result = $this->couponService->validate($request->code, $subtotal, $userId, $cartItems);

        if (! $result['valid']) {
            return response()->json(['success' => false, 'message' => $result['message']], 422);
        }

        // free_ship waives the shipping fee only (same as CheckoutService): no discount on goods,
        // otherwise the checkout page would show the 30.000đ twice (discount + free shipping).
        $isFreeShip = $result['type'] === CouponType::FREE_SHIP->value;
        $discount = $isFreeShip ? 0 : $result['discount'];
        $message = $isFreeShip ? 'Áp dụng thành công! Miễn phí vận chuyển.' : $result['message'];

        session(['applied_coupon' => [
            'code' => $result['coupon']->code,
            'id' => $result['coupon']->id,
            'discount' => $discount,
            'type' => $result['type'],
        ]]);

        $shippingFee = $isFreeShip ? 0 : Coupon::FLAT_SHIPPING_FEE;

        return response()->json([
            'success' => true,
            'shipping_fee' => $shippingFee,
            'total' => max(0, $subtotal - $discount + $shippingFee),
            'message' => $message,
            'discount' => $discount,
            'type' => $result['type'],
            'discount_formatted' => number_format($discount, 0, ',', '.').'₫',
        ]);
    }

    public function remove(): JsonResponse
    {
        session()->forget('applied_coupon');

        return response()->json(['success' => true, 'message' => 'Đã xóa mã giảm giá.']);
    }
}
