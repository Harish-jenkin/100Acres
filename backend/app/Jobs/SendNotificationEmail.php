<?php

namespace App\Jobs;

use App\Models\EmailDelivery;
use App\Models\User;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Notifications\Notification;

class SendNotificationEmail
{
    use Dispatchable;

    public function __construct(
        public EmailDelivery $delivery,
        public User $recipient,
        public Notification $notification
    ) {
    }

    public function handle(): void
    {
        if ($this->delivery->status === 'sent') {
            return;
        }

        $this->recipient->notify($this->notification);

        $this->delivery->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }
}
