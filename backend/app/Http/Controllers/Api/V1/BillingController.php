<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Plan;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BillingController extends Controller
{
    public function __construct(private PaymentService $payments)
    {
    }

    /** GET /plans — public pricing list. */
    public function plans()
    {
        return $this->ok([
            'plans' => Plan::where('is_active', true)->orderBy('price')->get(),
            'gateway_configured' => $this->payments->configured(),
        ]);
    }

    /** GET /my/subscription */
    public function mySubscription(Request $request)
    {
        $sub = $request->user()->subscriptions()
            ->whereIn('status', ['active', 'expired'])
            ->with('plan')
            ->latest()
            ->first();
        $payments = Payment::whereHas('subscription', fn ($q) => $q->where('user_id', $request->user()->id))
            ->latest()->limit(10)->get(['id', 'amount', 'status', 'gateway_ref', 'paid_at']);

        return $this->ok(['subscription' => $sub, 'payments' => $payments]);
    }

    /** POST /subscriptions — create order for a plan. */
    public function subscribe(Request $request)
    {
        $request->validate(['plan_slug' => ['required', 'exists:plans,slug']]);

        $plan = Plan::where('slug', $request->plan_slug)->where('is_active', true)->firstOrFail();

        // Free plan: activate immediately, no payment
        if ((float) $plan->price === 0.0) {
            $sub = $this->payments->activate($request->user(), $plan, 'free');

            return $this->ok(['subscription' => $sub->load('plan')], 'Free plan activated.');
        }

        $order = $this->payments->createOrder($plan, $request->user());

        return $this->created(['order' => $order, 'plan' => $plan], 'Order created. Complete the payment.');
    }

    /** POST /subscriptions/confirm — verify checkout result & activate. */
    public function confirm(Request $request)
    {
        $request->validate([
            'plan_slug' => ['required', 'exists:plans,slug'],
            'order_id' => ['required', 'string', 'max:100', 'regex:/^order_[A-Za-z0-9]+$/'],
            'payment_id' => ['required', 'string', 'max:100', 'regex:/^pay_[A-Za-z0-9]+$/'],
            'signature' => ['required', 'string', 'max:255'],
        ]);

        abort_unless($this->payments->configured(), 503, 'Online payments are not configured.');

        $plan = Plan::where('slug', $request->plan_slug)->where('is_active', true)->firstOrFail();
        $payment = Payment::where('gateway', 'razorpay')
            ->where('gateway_ref', $request->order_id)
            ->with('subscription')
            ->firstOrFail();
        $subscription = $payment->subscription;
        abort_unless(
            $subscription
                && $subscription->user_id === $request->user()->id
                && $subscription->plan_id === $plan->id
                && in_array($subscription->status, ['cancelled', 'active'], true)
                && in_array($payment->status, ['created', 'paid'], true),
            403,
            'This payment order does not belong to this account and plan.'
        );

        abort_unless(
            $this->payments->verifySignature($request->order_id, $request->payment_id, $request->signature),
            400,
            'Payment signature verification failed.'
        );
        abort_unless(
            $this->payments->verifyCapturedPayment(
                $request->order_id,
                $request->payment_id,
                (int) round((float) $plan->price * 100)
            ),
            400,
            'The payment is not captured for this order and plan.'
        );

        $sub = DB::transaction(function () use ($payment, $plan, $request) {
            $lockedPayment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $lockedSubscription = $lockedPayment->subscription()->lockForUpdate()->firstOrFail();

            abort_unless(
                $lockedSubscription->user_id === $request->user()->id
                    && $lockedSubscription->plan_id === $plan->id
                    && in_array($lockedPayment->status, ['created', 'paid'], true),
                409,
                'This payment order has already been processed.'
            );

            if ($lockedSubscription->status !== 'active') {
                $now = now();
                $lockedSubscription->update([
                    'status' => 'active',
                    'starts_at' => $now,
                    'ends_at' => $now->copy()->addDays($plan->validity_days),
                ]);
            }

            $lockedPayment->update(['status' => 'paid', 'paid_at' => $lockedPayment->paid_at ?? now()]);

            return $lockedSubscription;
        });

        return $this->ok(['subscription' => $sub->load('plan')], 'Subscription activated!');
    }

    /** POST /payments/webhook — server-to-server verification. */
    public function webhook(Request $request)
    {
        $secret = config('services.razorpay.webhook_secret');
        abort_unless($secret, 503, 'Payment webhook is not configured.');
        $expected = hash_hmac('sha256', $request->getContent(), $secret);
        abort_unless(hash_equals($expected, $request->header('X-Razorpay-Signature', '')), 400, 'Invalid webhook signature.');

        $event = $request->input('event');
        $payload = $request->input('payload.payment.entity', []);

        if ($event === 'payment.captured' && ! empty($payload['id']) && ! empty($payload['order_id'])) {
            Payment::where('gateway_ref', $payload['order_id'])
                ->where('amount', (float) ($payload['amount'] ?? 0) / 100)
                ->where('status', 'created')
                ->update(['status' => 'paid', 'paid_at' => now()]);
        }

        return response()->json(['received' => true]);
    }
}
