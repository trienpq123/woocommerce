<?php

namespace App\Exceptions\Users;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class PaymentException extends Exception
{
    public function __construct(string $message = 'Payment failed', int $code = 500)
    {
        parent::__construct($message, $code);
    }

    /**
     * Report the exception.
     */
    public function report(): void
    {
        Log::error('PaymentException: '.$this->getMessage(), [
            'code' => $this->getCode(),
        ]);
    }

    /**
     * Render the exception as an HTTP response.
     */
    public function render(Request $request)
    {
        return response()->json([
            'message' => $this->getMessage(),
        ], $this->getCode());
    }
}
