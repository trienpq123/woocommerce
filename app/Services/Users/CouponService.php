<?php

namespace App\Services\Users;

use App\Models\Coupon;
use App\Models\CouponUsage;

class CouponService
{
    /**
     * Validate coupon với đầy đủ context: user, subtotal, cart items.
     *
     * $lock = true: đọc coupon bằng SELECT ... FOR UPDATE (bắt buộc gọi trong transaction checkout)
     * để usage_limit / per_user_limit được kiểm tra trên bản đã khóa.
     */
    public function validate(string $code, float $subtotal, ?int $userId = null, array $cartItems = [], bool $lock = false): array
    {
        $query = Coupon::where('code', strtoupper($code));
        if ($lock) {
            $query->lockForUpdate();
        }
        $coupon = $query->first();

        if (! $coupon) {
            return ['valid' => false, 'message' => 'Mã giảm giá không tồn tại.'];
        }

        if (! $coupon->isValid()) {
            return ['valid' => false, 'message' => 'Mã giảm giá đã hết hạn hoặc không còn hiệu lực.'];
        }

        // Kiểm tra user
        if ($userId && ! $coupon->isValidForUser($userId)) {
            return ['valid' => false, 'message' => 'Mã giảm giá này không áp dụng cho tài khoản của bạn.'];
        }

        // Kiểm tra sản phẩm/danh mục
        if (! empty($cartItems) && ! $coupon->isValidForItems($cartItems)) {
            return ['valid' => false, 'message' => 'Mã giảm giá này không áp dụng cho sản phẩm trong giỏ hàng.'];
        }

        // Kiểm tra min order
        if ($subtotal < ($coupon->min_order_amount ?? 0)) {
            return [
                'valid' => false,
                'message' => 'Đơn hàng tối thiểu '.number_format($coupon->min_order_amount, 0, ',', '.').'₫ để áp dụng mã này.',
            ];
        }

        $discount = $coupon->calculateDiscount($subtotal, $cartItems);

        return [
            'valid' => true,
            'coupon' => $coupon,
            'discount' => $discount,
            'type' => $coupon->type?->value,
            'message' => 'Áp dụng thành công! Giảm '.number_format($discount, 0, ',', '.').'₫',
        ];
    }

    /**
     * Ghi nhận một lượt dùng coupon. used_count chỉ tăng khi còn lượt
     * (UPDATE ... WHERE used_count < usage_limit); hết lượt thì ném exception để transaction rollback.
     */
    public function recordUsage(int $couponId, int $orderId, ?int $userId = null): void
    {
        $affected = Coupon::query()
            ->whereKey($couponId)
            ->where(function ($query) {
                $query->whereNull('usage_limit')
                    ->orWhere('usage_limit', '<=', 0)
                    ->orWhereColumn('used_count', '<', 'usage_limit');
            })
            ->increment('used_count');

        if ($affected === 0) {
            throw new \RuntimeException('Mã giảm giá đã hết lượt sử dụng.');
        }

        CouponUsage::create([
            'coupon_id' => $couponId,
            'order_id' => $orderId,
            'user_id' => $userId,
        ]);
    }
}
