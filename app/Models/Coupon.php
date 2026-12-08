<?php

namespace App\Models;

use App\Enums\CouponType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Coupon extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Flat shipping fee (VND). Shared by checkout and the free_ship coupon value.
     */
    public const FLAT_SHIPPING_FEE = 30000;

    protected $fillable = [
        'code',
        'type',
        'value',
        'min_order_amount',
        'max_discount',
        'usage_limit',
        'used_count',
        'per_user_limit',
        'is_active',
        'starts_at',
        'expires_at',
        'description',
        'product_ids',
        'category_ids',
        'user_ids',
        'user_role',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'value' => 'decimal:2',
        'min_order_amount' => 'decimal:2',
        'max_discount' => 'decimal:2',
        'product_ids' => 'array',
        'category_ids' => 'array',
        'user_ids' => 'array',
        'type' => CouponType::class,
    ];

    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    // ─── Validity checks ────────────────────────────────────────────────────────

    public function isValid(): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->starts_at && now()->lt($this->starts_at)) {
            return false;
        }
        if ($this->expires_at && now()->gt($this->expires_at)) {
            return false;
        }
        if ($this->usage_limit && $this->used_count >= $this->usage_limit) {
            return false;
        }

        return true;
    }

    /**
     * Kiểm tra coupon có áp dụng được cho user này không
     */
    public function isValidForUser(?int $userId): bool
    {
        if (! $userId) {
            return false;
        }

        // Giới hạn user cụ thể
        if (! empty($this->user_ids) && ! in_array($userId, $this->user_ids)) {
            return false;
        }

        // Giới hạn role
        if ($this->user_role) {
            $user = User::find($userId);
            if (! $user || $user->role !== $this->user_role) {
                return false;
            }
        }

        // Giới hạn số lần dùng per user
        if ($this->per_user_limit) {
            $usageCount = CouponUsage::where('coupon_id', $this->id)
                ->where('user_id', $userId)
                ->count();
            if ($usageCount >= $this->per_user_limit) {
                return false;
            }
        }

        return true;
    }

    /**
     * Kiểm tra coupon có áp dụng được cho cart items này không
     * $cartItems: array of ['product_id' => x, 'category_id' => y, ...]
     */
    public function isValidForItems(array $cartItems): bool
    {
        // Không giới hạn sản phẩm/danh mục → áp dụng tất cả
        if (empty($this->product_ids) && empty($this->category_ids)) {
            return true;
        }

        foreach ($cartItems as $item) {
            // Check product_ids
            if (! empty($this->product_ids) && in_array($item['product_id'], $this->product_ids)) {
                return true;
            }
            // Check category_ids
            if (! empty($this->category_ids) && ! empty($item['category_id'])
                && in_array($item['category_id'], $this->category_ids)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Tính discount — chỉ tính trên phần subtotal của items được áp dụng
     */
    public function calculateDiscount(float $subtotal, array $cartItems = []): float
    {
        // Tính subtotal của items được áp dụng coupon
        $applicableSubtotal = $this->getApplicableSubtotal($subtotal, $cartItems);

        if ($applicableSubtotal < ($this->min_order_amount ?? 0)) {
            return 0;
        }

        $discount = match ($this->type) {
            CouponType::PERCENT => $applicableSubtotal * ((float) $this->value / 100),
            CouponType::FIXED => min((float) $this->value, $applicableSubtotal),
            CouponType::FREE_SHIP => (float) self::FLAT_SHIPPING_FEE,
            default => 0,
        };

        if ($this->max_discount > 0 && $discount > $this->max_discount) {
            $discount = (float) $this->max_discount;
        }

        return round($discount);
    }

    /**
     * Tính subtotal của items được áp dụng coupon
     */
    private function getApplicableSubtotal(float $totalSubtotal, array $cartItems): float
    {
        // Không giới hạn → toàn bộ subtotal
        if (empty($this->product_ids) && empty($this->category_ids)) {
            return $totalSubtotal;
        }

        $applicable = 0;
        foreach ($cartItems as $item) {
            $inProduct = ! empty($this->product_ids) && in_array($item['product_id'], $this->product_ids);
            $inCategory = ! empty($this->category_ids) && ! empty($item['category_id'])
                && in_array($item['category_id'], $this->category_ids);

            if ($inProduct || $inCategory) {
                $applicable += ($item['price'] ?? 0) * ($item['quantity'] ?? 1);
            }
        }

        return $applicable > 0 ? $applicable : $totalSubtotal;
    }

    // ─── Helpers ────────────────────────────────────────────────────────────────

    public function getScopeLabel(): string
    {
        if (! empty($this->product_ids)) {
            return count($this->product_ids).' sản phẩm';
        }
        if (! empty($this->category_ids)) {
            return count($this->category_ids).' danh mục';
        }

        return 'Tất cả sản phẩm';
    }
}
