<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminNotification extends Model
{
    protected $table = 'admin_notifications';

    protected $fillable = [
        'type',
        'title',
        'body',
        'icon',
        'color',
        'url',
        'related_id',
        'is_read',
    ];

    protected $casts = [
        'is_read' => 'boolean',
    ];

    // ─── Scopes ──────────────────────────────────────────────────────────────

    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function scopeRecent($query, int $limit = 20)
    {
        return $query->orderByDesc('created_at')->limit($limit);
    }

    // ─── Static helpers ──────────────────────────────────────────────────────

    public static function notifyNewOrder(int $orderId, string $orderCode): void
    {
        static::create([
            'type' => 'order_new',
            'title' => 'Đơn hàng mới #'.$orderCode,
            'body' => 'Có đơn hàng mới cần xử lý.',
            'icon' => 'mdi mdi-cart-outline',
            'color' => 'bg-success',
            'url' => route('admin.orders.show', $orderId),
            'related_id' => $orderId,
        ]);
    }

    public static function notifyNewReview(int $reviewId, string $productTitle): void
    {
        static::create([
            'type' => 'review_new',
            'title' => 'Đánh giá mới',
            'body' => "Sản phẩm \"{$productTitle}\" có đánh giá mới chờ duyệt.",
            'icon' => 'mdi mdi-star-outline',
            'color' => 'bg-warning',
            'url' => route('admin.review.index'),
            'related_id' => $reviewId,
        ]);
    }

    public static function notifyLowStock(int $productId, string $productTitle, int $stock): void
    {
        static::create([
            'type' => 'low_stock',
            'title' => 'Sắp hết hàng',
            'body' => "\"{$productTitle}\" chỉ còn {$stock} sản phẩm.",
            'icon' => 'mdi mdi-alert-outline',
            'color' => 'bg-danger',
            'url' => route('admin.products.edit', $productId),
            'related_id' => $productId,
        ]);
    }
}
