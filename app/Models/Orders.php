<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;

class Orders extends Model
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'order_number',
        'user_id',
        'name',
        'phone',
        'email',
        'address',
        'province',
        'district',
        'ward',
        'status',
        'sub_total',
        'total',
        'coupon_code',
        'discount_amount',
        'shipping_fee',
        'payment_method',
        'payment_status',
        'note',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getTotalAmountAttribute()
    {
        return $this->total;
    }

    protected $casts = [
        'payment_method' => PaymentMethod::class,
        'payment_status' => PaymentStatus::class,
        'status' => OrderStatus::class,
    ];

    public function orderDetails()
    {
        return $this->hasMany(OrderDetails::class, 'order_id');
    }

    public function paymentTransactions()
    {
        return $this->hasMany(PaymentTransaction::class, 'order_id');
    }

    /**
     * Amount (integer VND) the payment gateways must charge for this order.
     * Single source for building gateway requests and for checking IPN amounts.
     */
    public function payableAmount(): int
    {
        return (int) round((float) $this->total);
    }

    /**
     * True while the order is still waiting for its payment (the only state a gateway may change).
     */
    public function isAwaitingPayment(): bool
    {
        return $this->payment_status === PaymentStatus::PROCESS;
    }

    public function latestTransaction()
    {
        return $this->hasOne(PaymentTransaction::class, 'order_id')->latestOfMany();
    }

    /**
     * Route notifications for the mail channel.
     *
     * @param  Notification  $notification
     * @return array|string
     */
    public function routeNotificationForMail($notification)
    {
        return $this->email;
    }
}
