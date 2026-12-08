<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentTransaction extends Model
{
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
    public function isPaid(): bool   { return $this->status === 'paid'; }
    public function isPending(): bool { return $this->status === 'pending'; }
    public function isFailed(): bool  { return $this->status === 'failed'; }
}
