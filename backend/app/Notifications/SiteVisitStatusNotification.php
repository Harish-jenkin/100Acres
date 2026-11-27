<?php

namespace App\Notifications;

use App\Models\SiteVisit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SiteVisitStatusNotification extends Notification
{
    public function __construct(public SiteVisit $visit, public string $newStatus)
    {
    }

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Site visit ' . ucfirst($this->newStatus) . ' — ' . $this->visit->property->title)
            ->greeting("Hello {$notifiable->name},")
            ->line("Site visit request is now: {$this->newStatus}.")
            ->line("Date: {$this->visit->visit_date->format('d M Y')} ({$this->visit->slot})")
            ->when($this->visit->reason, fn ($m) => $m->line('Reason: ' . $this->visit->reason))
            ->action('View visits', url('/dashboard/visits'));
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => 'Site visit ' . ucfirst($this->newStatus),
            'body' => "Visit on {$this->visit->visit_date->format('d M Y')} ({$this->visit->slot}) for {$this->visit->property->title} is {$this->newStatus}.",
            'visit_id' => $this->visit->id,
            'property_id' => $this->visit->property_id,
            'status' => $this->newStatus,
        ];
    }
}
