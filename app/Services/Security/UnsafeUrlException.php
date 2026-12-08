<?php

namespace App\Services\Security;

use InvalidArgumentException;

/**
 * Thrown when an outbound URL is rejected by {@see OutboundUrlGuard}.
 */
class UnsafeUrlException extends InvalidArgumentException {}
