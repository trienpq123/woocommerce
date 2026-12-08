<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentTransaction extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    /** Gateway reported a successful payment for an order that is no longer awaiting payment. */
    public const STATUS_NEEDS_REFUND = 'needs_refund';

    protected $fillable = [
        'order_id',
        'gateway',
        'gateway_transaction_id',
        'request_id',
        'amount',
        'status',
        'result_code',
        'message',
        'raw_response',
        'type',
        'gateway_ip',
    ];

    protected $casts = [
        'raw_response' => 'array',
    ];

    public function order()
    {
        return $this->belongsTo(Orders::class, 'order_id');
    }

    // Helpers
    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }
}
