<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Support\Facades\Http;

/**
 * Razorpay order + verification service (Phase 2).
 * Test mode works without keys: if RAZORPAY_KEY_ID is not set, orders are
 * created locally and the frontend uses the mock checkout flow.
 */
class PaymentService
{
    public function configured(): bool
    {
        return (bool) config('services.razorpay.key_id');
    }

    /** Create a Razorpay order (or a local mock order in dev). */
    public function createOrder(Plan $plan, $user): array
    {
        if (! $this->configured()) {
            // Dev/mock flow: order id generated locally
            return [
                'gateway' => 'mock',
                'order_id' => 'mock_' . bin2hex(random_bytes(8)),
                'amount' => (int) ($plan->price * 100),
                'currency' => 'INR',
                'key_id' => null,
            ];
        }

        $res = Http::withBasicAuth(config('services.razorpay.key_id'), config('services.razorpay.key_secret'))
            ->post('https://api.razorpay.com/v1/orders', [
                'amount' => (int) ($plan->price * 100),
                'currency' => 'INR',
                'receipt' => "plan_{$plan->id}_user_{$user->id}_" . time(),
            ])->throw()->json();

        return [
            'gateway' => 'razorpay',
            'order_id' => $res['id'],
            'amount' => $res['amount'],
            'currency' => $res['currency'],
            'key_id' => config('services.razorpay.key_id'),
        ];
    }

    /** Verify the checkout signature (Razorpay standard HMAC). */
    public function verifySignature(string $orderId, string $paymentId, string $signature): bool
    {
        $expected = hash_hmac(
            'sha256',
            "{$orderId}|{$paymentId}",
            config('services.razorpay.key_secret') ?? 'mock'
        );

        return hash_equals($expected, $signature);
    }

    /** Activate a subscription after successful payment. */
    public function activate($user, Plan $plan, string $gatewayRef): Subscription
    {
        $sub = Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'starts_at' => now(),
            'ends_at' => now()->addDays($plan->validity_days),
            'status' => 'active',
            'listings_used' => 0,
        ]);

        $sub->payments()->create([
            'gateway' => 'razorpay',
            'gateway_ref' => $gatewayRef,
            'amount' => $plan->price,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        return $sub;
    }
}
