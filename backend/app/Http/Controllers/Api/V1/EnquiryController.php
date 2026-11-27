<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EnquiryStatus;
use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Property;
use App\Notifications\NewEnquiryNotification;
use App\Services\EmailDeliveryService;
use Illuminate\Http\Request;

class EnquiryController extends Controller
{
    public function store(Request $request, Property $property, EmailDeliveryService $emailDeliveryService)
    {
        abort_unless($property->status === 'approved', 404);
        if ($user = $request->user()) {
            abort_if($property->user_id === $user->id, 422, 'You cannot enquire on your own listing.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'mobile' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'email' => ['nullable', 'email'],
            'message' => ['nullable', 'string', 'max:2000'],
            'preferred_time' => ['nullable', 'string', 'max:80'],
            'website' => ['nullable', 'max:0'], // honeypot
        ]);

        $enquiry = Enquiry::create([
            ...collect($data)->except('website')->all(),
            'property_id' => $property->id,
            'user_id' => $request->user()?->id,
            'status' => EnquiryStatus::New->value,
        ]);

        $emailDelivery = $emailDeliveryService->deliver(
            $property->owner,
            new NewEnquiryNotification($enquiry)
        );

        return $this->created(
            ['enquiry' => $enquiry, 'email_delivery_id' => $emailDelivery->id],
            $emailDelivery->status === 'sent'
                ? 'Enquiry submitted. Email notification sent.'
                : 'Enquiry submitted, but the email notification could not be sent.'
        );
    }

    public function myEnquiries(Request $request)
    {
        $list = Enquiry::where('user_id', $request->user()->id)
            ->with(['property.city', 'property.locality', 'property.coverMedia'])
            ->latest()
            ->paginate(min($request->input('per_page', 15), 50));

        return $this->paginated($list, \App\Http\Resources\EnquiryResource::class);
    }

    public function advertiserEnquiries(Request $request)
    {
        $list = Enquiry::whereHas('property', fn ($q) => $q->where('user_id', $request->user()->id))
            ->with(['property:id,title,slug', 'user'])
            ->latest()
            ->paginate(min($request->input('per_page', 15), 50));

        return $this->paginated($list, \App\Http\Resources\EnquiryResource::class);
    }

    public function updateStatus(Request $request, Enquiry $enquiry)
    {
        abort_unless($enquiry->property->user_id === $request->user()->id, 403);

        $request->validate(['status' => ['required', 'in:new,contacted,closed,spam']]);

        $enquiry->update(['status' => $request->status]);

        return $this->ok(['enquiry' => $enquiry], 'Enquiry status updated.');
    }
}
