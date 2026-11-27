<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Property\StepRequest;
use App\Http\Resources\PropertyResource;
use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Services\PropertyWizardService;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class PropertyWizardController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private PropertyWizardService $wizard)
    {
    }

    /** Step 0: create an empty draft. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'transaction_type' => ['nullable', 'in:sell,rent,pg'],
            'property_category_id' => ['nullable', 'integer', 'exists:property_categories,id'],
            'title' => ['nullable', 'string', 'max:180'],
        ]);

        $property = $this->wizard->createDraft($data);

        return $this->created(
            ['property' => new PropertyResource($property)],
            'Draft created. Continue with the wizard steps.'
        );
    }

    /** Steps 1..10 partial update. */
    public function updateStep(StepRequest $request, Property $property, int $step)
    {
        $this->authorize('update', $property);

        $data = $request->validated();
        $property = $this->wizard->updateStep($property, $step, $data);

        if (in_array($property->status, [
            PropertyStatus::Approved->value,
            PropertyStatus::Sold->value,
            PropertyStatus::Rented->value,
            PropertyStatus::Inactive->value,
        ], true)) {
            $property->moderationLogs()->create([
                'action' => 'resubmitted',
                'from_status' => $property->status,
                'to_status' => PropertyStatus::Pending->value,
            ]);
            $property->status = PropertyStatus::Pending->value;
            $property->save();
        }

        return $this->ok(
            ['property' => new PropertyResource($property)],
            "Step {$step} saved."
        );
    }

    public function submit(Request $request, Property $property)
    {
        $this->authorize('update', $property);

        // Email-verification gate (FR-2.7)
        $user = $request->user();
        abort_unless($user->email_verified_at, 403, 'Verify your email address before posting a property. Check your inbox or resend the link from your profile.');

        $property = $this->wizard->submit($property);

        return $this->ok(
            ['property' => new PropertyResource($property)],
            'Listing submitted for approval. Moderation usually completes within 24 hours.'
        );
    }
}
