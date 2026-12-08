<?php

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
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

        session(['applied_coupon' => [
            'code' => $result['coupon']->code,
            'id' => $result['coupon']->id,
            'discount' => $result['discount'],
            'type' => $result['type'],
        ]]);

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'discount' => $result['discount'],
            'type' => $result['type'],
            'discount_formatted' => number_format($result['discount'], 0, ',', '.').'₫',
        ]);
    }

    public function remove(): JsonResponse
    {
        session()->forget('applied_coupon');

        return response()->json(['success' => true, 'message' => 'Đã xóa mã giảm giá.']);
    }
}
