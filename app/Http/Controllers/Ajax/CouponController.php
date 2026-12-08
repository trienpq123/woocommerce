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

        $subtotal  = (float) $request->input('subtotal', 0);
        $userId    = auth()->id();

        // Lấy cart items để validate per-product/per-category coupon
        $cartItems = collect($this->cartService->getCart())->map(fn($item) => [
            'product_id'  => $item['product_id'],
            'category_id' => $item['category_id'] ?? null,
            'price'       => $item['price'],
            'quantity'    => $item['quantity'],
        ])->values()->toArray();

        $result = $this->couponService->validate($request->code, $subtotal, $userId, $cartItems);

        if (!$result['valid']) {
            return response()->json(['success' => false, 'message' => $result['message']], 422);
        }

        session(['applied_coupon' => [
            'code'     => $result['coupon']->code,
            'id'       => $result['coupon']->id,
            'discount' => $result['discount'],
            'type'     => $result['coupon']->type,
        ]]);

        return response()->json([
            'success'            => true,
            'message'            => $result['message'],
            'discount'           => $result['discount'],
            'type'               => $result['type'],
            'discount_formatted' => number_format($result['discount'], 0, ',', '.') . '₫',
        ]);
    }

    public function remove(): JsonResponse
    {
        session()->forget('applied_coupon');
        return response()->json(['success' => true, 'message' => 'Đã xóa mã giảm giá.']);
    }
}
