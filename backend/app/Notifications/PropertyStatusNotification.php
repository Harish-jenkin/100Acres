<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PropertyStatusNotification extends Notification
{
    public function __construct(
        public \App\Models\Property $property,
        public string $newStatus,
        public ?string $reason = null
    ) {
    }

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('Your listing "' . $this->property->title . '" is ' . ucfirst($this->newStatus))
            ->greeting("Hello {$notifiable->name},");

        if ($this->newStatus === 'approved') {
            $mail->line('Great news! Your property listing has been approved and is now live on 100Acres.')
                ->action('View listing', url("/property/{$this->property->city->slug}/{$this->property->slug}-{$this->property->id}"));
        } elseif (in_array($this->newStatus, ['rejected', 'changes_requested'], true)) {
            $mail->line('Unfortunately your listing was not approved.')
                ->line('Reason: ' . ($this->reason ?: 'Not specified'))
                ->line('You can edit and resubmit it from your dashboard.')
                ->action('Open dashboard', url('/dashboard/properties'));
        } else {
            $mail->line("Your listing status changed to: {$this->newStatus}.");
        }

        return $mail;
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => 'Listing ' . ucfirst($this->newStatus),
            'body' => "Your property \"{$this->property->title}\" is now {$this->newStatus}."
                . ($this->reason ? " Reason: {$this->reason}" : ''),
            'property_id' => $this->property->id,
            'status' => $this->newStatus,
        ];
    }
}
