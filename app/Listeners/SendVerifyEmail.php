<?php

namespace App\Listeners;

use App\Events\UserRegistered;
use App\Jobs\Users\SendVerifyEmailJob;

class SendVerifyEmail
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(UserRegistered $event): void
    {
        try {
            SendVerifyEmailJob::dispatch($event->user);
        } catch (\Exception $e) {
            report($e);
        }
    }
}
