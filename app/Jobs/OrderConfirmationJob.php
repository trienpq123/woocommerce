<?php

namespace App\Jobs;

use App\Mail\OrderConfirmation;
use App\Models\Orders;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class OrderConfirmationJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(public Orders $order)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            Mail::to($this->order->email)->send(new OrderConfirmation($this->order));
        } catch (\Throwable $th) {
            // Log the error or handle it as needed
            \Log::error('OrderConfirmationJob failed: '.$th->getMessage());
        }
    }
}
