<?php

namespace App\Notifications;

use App\Models\Enquiry;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewEnquiryNotification extends Notification
{
    public function __construct(public Enquiry $enquiry)
    {
    }

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New enquiry on your property — ' . $this->enquiry->property->title)
            ->greeting("Hello {$notifiable->name},")
            ->line("{$this->enquiry->name} enquired about your property.")
            ->line('Mobile: ' . $this->enquiry->mobile)
            ->line($this->enquiry->message ? 'Message: ' . $this->enquiry->message : '')
            ->action('View enquiry', url('/dashboard/enquiries'));
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => 'New enquiry',
            'body' => "{$this->enquiry->name} enquired about {$this->enquiry->property->title}.",
            'enquiry_id' => $this->enquiry->id,
            'property_id' => $this->enquiry->property_id,
        ];
    }
}
