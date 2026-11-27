<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationUnreadCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifications_include_the_users_total_unread_count(): void
    {
        $user = User::factory()->create();
        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\NewEnquiryNotification',
            'data' => ['title' => 'New enquiry', 'body' => 'A buyer sent an enquiry.'],
        ]);
        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\NewEnquiryNotification',
            'data' => ['title' => 'New enquiry', 'body' => 'Another buyer sent an enquiry.'],
            'read_at' => now(),
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/notifications?per_page=1')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.unread_count', 1)
            ->assertJsonCount(1, 'data');
    }
}
