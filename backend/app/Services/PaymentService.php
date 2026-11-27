<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Payment;
use App\Models\Subscription;
use Illuminate\Support\Facades\Http;

/**
 * Razorpay order + verification service (Phase 2).
 */
class PaymentService
{
    public function configured(): bool
    {
        return (bool) (config('services.razorpay.key_id') && config('services.razorpay.key_secret'));
    }

    /** Create a Razorpay order and persist a user/plan-bound pending subscription. */
    public function createOrder(Plan $plan, $user): array
    {
        abort_unless($this->configured(), 503, 'Online payments are not configured.');

        $res = Http::withBasicAuth(config('services.razorpay.key_id'), config('services.razorpay.key_secret'))
            ->post('https://api.razorpay.com/v1/orders', [
                'amount' => (int) round((float) $plan->price * 100),
                'currency' => 'INR',
                'receipt' => "plan_{$plan->id}_user_{$user->id}_" . time(),
            ])->throw()->json();

        $subscription = $user->subscriptions()->create([
            'plan_id' => $plan->id,
            'status' => 'cancelled',
        ]);
        $subscription->payments()->create([
            'gateway' => 'razorpay',
            'gateway_ref' => $res['id'],
            'amount' => $plan->price,
            'status' => 'created',
        ]);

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
        abort_unless($this->configured(), 503, 'Online payments are not configured.');

        $expected = hash_hmac(
            'sha256',
            "{$orderId}|{$paymentId}",
            config('services.razorpay.key_secret')
        );

        return hash_equals($expected, $signature);
    }

    /** Verify the order, amount, currency, and captured status with Razorpay. */
    public function verifyCapturedPayment(string $orderId, string $paymentId, int $amount): bool
    {
        $payment = Http::withBasicAuth(config('services.razorpay.key_id'), config('services.razorpay.key_secret'))
            ->get('https://api.razorpay.com/v1/payments/' . rawurlencode($paymentId))
            ->throw()
            ->json();

        return ($payment['id'] ?? null) === $paymentId
            && ($payment['order_id'] ?? null) === $orderId
            && ($payment['amount'] ?? null) === $amount
            && ($payment['currency'] ?? null) === 'INR'
            && ($payment['status'] ?? null) === 'captured';
    }

    /** Activate a subscription after successful payment. */
    public function activate($user, Plan $plan, string $gatewayRef): Subscription
    {
        abort_if((float) $plan->price !== 0.0, 400, 'Paid plans require verified payment confirmation.');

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
