<?php

namespace App\Services\Payment;

/**
 * Outcome of a payment state transition requested by a gateway callback.
 */
enum PaymentStateResult: string
{
    /** Order moved from awaiting payment to paid. */
    case PAID = 'paid';

    /** Order moved from awaiting payment to cancelled (payment failed). */
    case FAILED = 'failed';

    /** Same gateway transaction already handled, or the order already left the awaiting state. */
    case ALREADY_PROCESSED = 'already_processed';

    /** Gateway amount differs from the order payable amount; nothing was written. */
    case AMOUNT_MISMATCH = 'amount_mismatch';

    /** Successful payment for an order that is no longer awaiting payment (e.g. cancelled): recorded for refund. */
    case NEEDS_REFUND = 'needs_refund';

    case ORDER_NOT_FOUND = 'order_not_found';
}
