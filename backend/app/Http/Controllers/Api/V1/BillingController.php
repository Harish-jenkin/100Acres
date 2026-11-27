<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Plan;
use App\Services\PaymentService;
use Illuminate\Http\Request;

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
        $sub = $request->user()->subscriptions()->with('plan')->latest()->first();
        $payments = Payment::whereHas('subscription', fn ($q) => $q->where('user_id', $request->user()->id))
            ->latest()->limit(10)->get(['id', 'amount', 'status', 'gateway_ref', 'paid_at']);

        return $this->ok(['subscription' => $sub, 'payments' => $payments]);
    }

    /** POST /subscriptions — create order for a plan. */
    public function subscribe(Request $request)
    {
        $request->validate(['plan_slug' => ['required', 'exists:plans,slug']]);

        $plan = Plan::where('slug', $request->plan_slug)->where('is_active', true)->first();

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
            'order_id' => ['required', 'string'],
            'payment_id' => ['nullable', 'string'],
            'signature' => ['nullable', 'string'],
        ]);

        $plan = Plan::where('slug', $request->plan_slug)->firstOrFail();

        if ($this->payments->configured()) {
            abort_unless(
                $this->payments->verifySignature($request->order_id, $request->payment_id, $request->signature),
                400,
                'Payment signature verification failed.'
            );
        }

        $sub = $this->payments->activate($request->user(), $plan, $request->payment_id ?? $request->order_id);

        return $this->ok(['subscription' => $sub->load('plan')], 'Subscription activated!');
    }

    /** POST /payments/webhook — server-to-server verification. */
    public function webhook(Request $request)
    {
        $secret = config('services.razorpay.webhook_secret');
        if ($secret) {
            $expected = hash_hmac('sha256', $request->getContent(), $secret);
            abort_unless(hash_equals($expected, $request->header('X-Razorpay-Signature', '')), 400, 'Invalid webhook signature.');
        }

        $event = $request->input('event');
        $payload = $request->input('payload.payment.entity', []);

        if ($event === 'payment.captured' && ! empty($payload['id'])) {
            // Mark any matching payment record paid (subscription activation is
            // done in confirm() for the SPA flow; webhook is the safety net).
            Payment::where('gateway_ref', $payload['id'])
                ->where('status', 'created')
                ->update(['status' => 'paid', 'paid_at' => now()]);
        }

        return response()->json(['received' => true]);
    }
}
