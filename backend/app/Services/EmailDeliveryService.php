<?php

namespace App\Services;

use App\Jobs\SendNotificationEmail;
use App\Models\EmailDelivery;
use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class EmailDeliveryService
{
    public function deliver(User $recipient, Notification $notification): EmailDelivery
    {
        $delivery = EmailDelivery::create(['id' => (string) Str::uuid()]);

        try {
            SendNotificationEmail::dispatchSync($delivery, $recipient, $notification);
        } catch (Throwable $exception) {
            $delivery->update(['status' => 'failed']);
            Log::error('Notification email delivery failed.', [
                'email_delivery_id' => $delivery->id,
                'exception' => $exception,
            ]);
        }

        return $delivery->refresh();
    }
}
