<?php

namespace App\Services\Users;

use App\Models\Coupon;
use App\Models\CouponUsage;

class CouponService
{
    /**
     * Validate coupon với đầy đủ context: user, subtotal, cart items
     */
    public function validate(string $code, float $subtotal, ?int $userId = null, array $cartItems = []): array
    {
        $coupon = Coupon::where('code', strtoupper($code))->first();

        if (!$coupon) {
            return ['valid' => false, 'message' => 'Mã giảm giá không tồn tại.'];
        }

        if (!$coupon->isValid()) {
            return ['valid' => false, 'message' => 'Mã giảm giá đã hết hạn hoặc không còn hiệu lực.'];
        }

        // Kiểm tra user
        if ($userId && !$coupon->isValidForUser($userId)) {
            return ['valid' => false, 'message' => 'Mã giảm giá này không áp dụng cho tài khoản của bạn.'];
        }

        // Kiểm tra sản phẩm/danh mục
        if (!empty($cartItems) && !$coupon->isValidForItems($cartItems)) {
            return ['valid' => false, 'message' => 'Mã giảm giá này không áp dụng cho sản phẩm trong giỏ hàng.'];
        }

        // Kiểm tra min order
        if ($subtotal < ($coupon->min_order_amount ?? 0)) {
            return [
                'valid'   => false,
                'message' => 'Đơn hàng tối thiểu ' . number_format($coupon->min_order_amount, 0, ',', '.') . '₫ để áp dụng mã này.',
            ];
        }

        $discount = $coupon->calculateDiscount($subtotal, $cartItems);

        return [
            'valid'    => true,
            'coupon'   => $coupon,
            'discount' => $discount,
            'type'     => $coupon->type,
            'message'  => 'Áp dụng thành công! Giảm ' . number_format($discount, 0, ',', '.') . '₫',
        ];
    }

    public function recordUsage(int $couponId, int $orderId, ?int $userId = null): void
    {
        CouponUsage::create([
            'coupon_id' => $couponId,
            'order_id'  => $orderId,
            'user_id'   => $userId,
        ]);

        Coupon::where('id', $couponId)->increment('used_count');
    }
}
