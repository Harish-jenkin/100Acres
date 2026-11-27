<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PropertyStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\PropertyResource;
use App\Models\Property;
use App\Services\PropertyWizardService;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class PropertyController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private PropertyWizardService $wizard)
    {
    }

    /** GET /my/properties — advertiser's own listings. */
    public function index(Request $request)
    {
        $q = Property::where('user_id', $request->user()->id)
            ->with(['city', 'locality', 'category', 'coverMedia']);

        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }

        $list = $q->latest()->paginate(min($request->input('per_page', 15), 50));

        return $this->paginated($list, PropertyResource::class);
    }

    public function show(Request $request, Property $property)
    {
        $this->authorize('view', $property);

        return $this->ok(['property' => new PropertyResource(
            $property->load(['city', 'district.state', 'locality', 'category.group', 'media', 'amenities', 'owner'])
        )]);
    }

    public function update(Request $request, Property $property)
    {
        $this->authorize('update', $property);

        // Editing an approved listing sends it back to moderation.
        if ($property->status === PropertyStatus::Approved->value) {
            $property->status = PropertyStatus::Pending->value;
            $property->save();
            $property->moderationLogs()->create([
                'action' => 'resubmitted',
                'from_status' => PropertyStatus::Approved->value,
                'to_status' => PropertyStatus::Pending->value,
            ]);
        }

        return $this->ok(['property' => new PropertyResource($property->fresh())], 'Listing updated and queued for review.');
    }

    public function destroy(Request $request, Property $property)
    {
        $this->authorize('delete', $property);

        $property->delete();

        return $this->ok(null, 'Listing deleted.');
    }

    /** Mark sold/rented/inactive (or back to approved/reactivate). */
    public function changeStatus(Request $request, Property $property)
    {
        $this->authorize('update', $property);

        $request->validate([
            'status' => ['required', 'in:sold,rented,inactive,approved'],
        ]);

        $to = $request->status;
        $allowed = [
            'approved' => ['sold', 'rented', 'inactive'],
            'sold' => ['approved'],
            'rented' => ['approved'],
            'inactive' => ['approved'],
        ];

        abort_unless(
            in_array($to, $allowed[$property->status] ?? [], true),
            422,
            "Cannot change status from {$property->status} to {$to}."
        );

        $property->moderationLogs()->create([
            'action' => 'status_changed',
            'from_status' => $property->status,
            'to_status' => $to,
        ]);

        $property->status = $to;
        $property->save();

        return $this->ok(['property' => new PropertyResource($property)], 'Status updated.');
    }
}
