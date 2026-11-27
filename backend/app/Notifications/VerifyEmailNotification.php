<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VerifyEmailNotification extends Notification
{
    public function __construct(public string $verificationUrl)
    {
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Verify your email — 100Acres')
            ->greeting("Hello {$notifiable->name},")
            ->line('Welcome to 100Acres! Please confirm your email address to unlock property posting.')
            ->action('Verify Email Address', $this->verificationUrl)
            ->line('This link expires in 24 hours.')
            ->line('If you did not create an account, no action is required.');
    }
}
