<?php

namespace App\Services\Payment\Exceptions;

use RuntimeException;

/**
 * Thrown when a gateway is used without its credentials (empty secret / access key).
 * An empty HMAC secret would let anyone forge a valid signature, so we refuse to sign or verify.
 */
class PaymentConfigurationException extends RuntimeException
{
    public static function missing(string $gateway, string $key): self
    {
        return new self("Payment gateway '{$gateway}' is not configured: '{$key}' is empty.");
    }
}
