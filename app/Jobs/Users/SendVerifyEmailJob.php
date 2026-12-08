<?php

namespace App\Jobs\Users;

use App\Mail\Verify;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendVerifyEmailJob implements ShouldQueue
{
    use Queueable;

    public User $user;

    /**
     * Create a new job instance.
     */
    public function __construct(User $user)
    {
        $this->user = $user;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        //
        try {
            Mail::to($this->user->email)->send(new Verify($this->user));
        } catch (\Exception $e) {
            report($e);
        }
    }
}
