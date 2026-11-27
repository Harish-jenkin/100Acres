<?php

namespace Tests\Feature;

use App\Jobs\SendNotificationEmail;
use App\Models\EmailDelivery;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ResendVerificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role')->default('buyer');
            $table->string('mobile')->nullable();
            $table->timestamp('mobile_verified_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('email_deliveries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('status')->default('pending');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_resend_verification_requires_authentication(): void
    {
        $this->postJson('/api/v1/auth/resend-verification')
            ->assertUnauthorized();
    }

    public function test_resend_verification_sends_email_before_returning_success(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create(['email' => 'recipient@example.com']);

        $response = $this->actingAs($user)
            ->postJson('/api/v1/auth/resend-verification')
            ->assertOk()
            ->assertJsonPath('data.email', 'recipient@example.com')
            ->assertJsonPath('message', 'Verification email sent to recipient@example.com.');

        $deliveryId = $response->json('data.email_delivery_id');
        $this->assertDatabaseHas('email_deliveries', ['id' => $deliveryId, 'status' => 'sent']);
        Notification::assertSentTo($user, VerifyEmailNotification::class);
        $this->getJson("/api/v1/email-deliveries/{$deliveryId}")
            ->assertOk()
            ->assertJsonPath('data.status', 'sent');
    }

    public function test_synchronous_verification_email_marks_delivery_sent_after_send(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'recipient@example.com']);
        $delivery = EmailDelivery::create(['id' => (string) \Illuminate\Support\Str::uuid()]);

        (new SendNotificationEmail(
            $delivery,
            $user,
            new VerifyEmailNotification('https://example.test/verify')
        ))->handle();

        $this->assertDatabaseHas('email_deliveries', [
            'id' => $delivery->id,
            'status' => 'sent',
        ]);
        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_synchronous_email_failure_is_returned_as_failed_delivery(): void
    {
        Log::shouldReceive('error')->once();
        $user = User::factory()->create(['email' => 'recipient@example.com']);
        $notification = new class extends \Illuminate\Notifications\Notification {
            public function via($notifiable): array
            {
                throw new \RuntimeException('SMTP unavailable');
            }
        };

        $delivery = app(\App\Services\EmailDeliveryService::class)->deliver($user, $notification);

        $this->assertSame('failed', $delivery->status);
        $this->getJson("/api/v1/email-deliveries/{$delivery->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'failed')
            ->assertJsonPath('data.message', 'The email could not be sent. Please try again.');
    }
}
