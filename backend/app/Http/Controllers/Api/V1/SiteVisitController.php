<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\VisitStatus;
use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\SiteVisit;
use App\Notifications\SiteVisitStatusNotification;
use App\Services\EmailDeliveryService;
use Illuminate\Http\Request;

class SiteVisitController extends Controller
{
    public function store(Request $request, Property $property, EmailDeliveryService $emailDeliveryService)
    {
        abort_unless($property->status === 'approved', 404);
        abort_if($property->user_id === $request->user()->id, 422, 'You cannot request a visit on your own listing.');

        $data = $request->validate([
            'visit_date' => ['required', 'date', 'after:today', 'before:' . now()->addDays(60)->toDateString()],
            'slot' => ['required', 'in:morning,afternoon,evening'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        $visit = SiteVisit::create([
            ...$data,
            'property_id' => $property->id,
            'user_id' => $request->user()->id,
            'status' => VisitStatus::Pending->value,
        ]);

        $emailDelivery = $emailDeliveryService->deliver(
            $property->owner,
            new SiteVisitStatusNotification($visit, 'pending')
        );

        return $this->created(
            ['visit' => $visit, 'email_delivery_id' => $emailDelivery->id],
            $emailDelivery->status === 'sent'
                ? 'Visit request submitted. Email notification sent.'
                : 'Visit request submitted, but the email notification could not be sent.'
        );
    }

    public function myVisits(Request $request)
    {
        $list = SiteVisit::where('user_id', $request->user()->id)
            ->with(['property.city', 'property.locality', 'property.coverMedia'])
            ->latest()
            ->paginate(min($request->input('per_page', 15), 50));

        return $this->paginated($list, \App\Http\Resources\SiteVisitResource::class);
    }

    public function advertiserVisits(Request $request)
    {
        $list = SiteVisit::whereHas('property', fn ($q) => $q->where('user_id', $request->user()->id))
            ->with(['property:id,title,slug', 'user'])
            ->latest()
            ->paginate(min($request->input('per_page', 15), 50));

        return $this->paginated($list, \App\Http\Resources\SiteVisitResource::class);
    }

    public function updateStatus(Request $request, SiteVisit $visit, EmailDeliveryService $emailDeliveryService)
    {
        $isAdvertiser = $visit->property->user_id === $request->user()->id;
        $isRequester = $visit->user_id === $request->user()->id;
        abort_unless($isAdvertiser || $isRequester, 403);

        $request->validate([
            'status' => ['required', 'in:confirmed,rescheduled,declined,completed,cancelled'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        // Requesters may only cancel.
        if ($isRequester && ! $isAdvertiser && $request->status !== 'cancelled') {
            abort(403, 'You can only cancel your own visit request.');
        }

        $visit->update([
            'status' => $request->status,
            'reason' => $request->reason,
            'decided_by' => $request->user()->id,
        ]);

        // Notify the other party
        $notifyUser = $isAdvertiser ? $visit->user : $visit->property->owner;
        $emailDelivery = $emailDeliveryService->deliver(
            $notifyUser,
            new SiteVisitStatusNotification($visit, $request->status)
        );

        return $this->ok(
            ['visit' => $visit, 'email_delivery_id' => $emailDelivery->id],
            $emailDelivery->status === 'sent'
                ? 'Visit status updated. Email notification sent.'
                : 'Visit status updated, but the email notification could not be sent.'
        );
    }
}
