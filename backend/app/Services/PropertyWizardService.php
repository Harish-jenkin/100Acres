<?php

namespace App\Services;

use App\Enums\ListingType;
use App\Enums\PropertyStatus;
use App\Models\City;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyGroup;
use App\Models\PropertyMedia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * 10-step property wizard workflow:
 * create draft -> update steps 1..10 -> submit -> pending -> admin moderation.
 */
class PropertyWizardService
{
    public const STEPS = 10;

    public function createDraft(array $data): Property
    {
        $ref = 'PA' . random_int(100000, 999999);
        while (Property::where('public_ref', $ref)->exists()) {
            $ref = 'PA' . random_int(100000, 999999);
        }

        return Property::create([
            ...$data,
            'public_ref' => $ref,
            'status' => PropertyStatus::Draft->value,
            'user_id' => auth()->id(),
        ]);
    }

    public function updateStep(Property $property, int $step, array $data): Property
    {
        if ($step === 1) { // transaction type
            $property->transaction_type = $data['transaction_type'];
        } elseif ($step === 2) { // category
            $property->property_category_id = $data['property_category_id'];
        } elseif ($step === 3) { // location (state → district → locality)
            $property->city_id = $data['city_id'] ?? $property->city_id;
            $property->district_id = $data['district_id'];
            $property->locality_id = $data['locality_id'];
            $property->project_name = $data['project_name'] ?? null;
            $property->pincode = $data['pincode'] ?? null;
            $property->address = $data['address'] ?? null;
            $property->lat = $data['lat'] ?? null;
            $property->lng = $data['lng'] ?? null;
        } elseif ($step === 4) { // specifications
            $specFields = [
                'bhk', 'bedrooms', 'bathrooms', 'balconies', 'area_value', 'area_unit',
                'plot_area_value', 'floor_no', 'total_floors', 'furnishing', 'age_band',
                'facing', 'ownership_type', 'covered_parking', 'open_parking', 'cabins',
                'washrooms', 'power_backup_kva', 'boundary_wall', 'gated',
                'meals_included', 'sharing_type', 'gender_restriction', 'construction_status',
            ];
            foreach ($specFields as $f) {
                if (array_key_exists($f, $data)) {
                    $property->{$f} = $data[$f];
                }
            }
        } elseif ($step === 5) { // pricing
            $priceFields = ['price', 'rent_period', 'price_negotiable', 'security_deposit', 'maintenance_charges', 'booking_amount'];
            foreach ($priceFields as $f) {
                if (array_key_exists($f, $data)) {
                    $property->{$f} = $data[$f];
                }
            }
        } elseif ($step === 6) { // media attach/detach
            if (! empty($data['media_ids'])) {
                PropertyMedia::whereIntegerInRaw('id', $data['media_ids'])
                    ->where('uploaded_by', $property->user_id)
                    ->whereNull('property_id')->update(['property_id' => $property->id]);
            }
            if (! empty($data['remove_media_ids'])) {
                PropertyMedia::whereIntegerInRaw('id', $data['remove_media_ids'])
                    ->where('property_id', $property->id)->get()->each(fn ($m) => $m->delete());
            }
        } elseif ($step === 7) { // amenities
            if (array_key_exists('amenity_ids', $data)) {
                $property->amenities()->sync($data['amenity_ids']);
            }
        } elseif ($step === 8) { // description
            $property->description = $data['description'] ?? null;
        } elseif ($step === 9) { // contact
            $contactFields = ['contact_name', 'contact_mobile', 'contact_alt_mobile', 'contact_email', 'best_time_to_call', 'hide_contact'];
            foreach ($contactFields as $f) {
                if (array_key_exists($f, $data)) {
                    $property->{$f} = $data[$f];
                }
            }
        }

        // Generate title & slug once enough info exists (after step 3)
        if ($step >= 3 && $property->district && $property->locality) {
            $this->refreshTitleAndSlug($property);
        }

        $property->save();

        return $property->fresh();
    }

    public function submit(Property $property): Property
    {
        abort_if($property->status !== PropertyStatus::Draft->value
            && $property->status !== PropertyStatus::Rejected->value
            && $property->status !== PropertyStatus::ChangesRequested->value, 422, 'This listing cannot be submitted.');

        $required = ['transaction_type', 'property_category_id', 'district_id', 'locality_id', 'price',
            'contact_name', 'contact_mobile', 'description'];
        foreach ($required as $field) {
            if (empty($property->{$field})) {
                abort(422, "Cannot submit: missing {$field}. Complete all steps first.");
            }
        }

        if (! $property->media()->where('type', 'image')->exists()) {
            abort(422, 'Cannot submit: at least one photo is required.');
        }

        // Duplicate-listing heuristic (R-04): same contact mobile + same locality + ±10% price
        $dupes = Property::public()
            ->where('contact_mobile', $property->contact_mobile)
            ->where('locality_id', $property->locality_id)
            ->when($property->price, fn ($q) => $q->whereBetween('price', [
                $property->price * 0.9,
                $property->price * 1.1,
            ]))
            ->exists();

        if ($dupes && ! auth()?->user()?->isAdmin()) {
            abort(422, 'A very similar approved listing already exists (same locality, price and contact). Duplicate listings are not allowed. If this is intentional, contact support.');
        }

        $property->listing_type = $this->deriveListingType($property);
        // Legacy city linkage for SEO URLs — derive from the district's state
        if (! $property->city_id && $property->district) {
            $property->city_id = City::where('state_id', $property->district->state_id)
                ->where('name', $property->district->name)
                ->value('id')
                ?? City::where('state_id', $property->district->state_id)->value('id');
        }
        $property->status = PropertyStatus::Pending->value;
        $property->expires_at = now()->addDays(90);
        $property->save();

        $property->moderationLogs()->create([
            'action' => $property->wasRecentlyCreated ? 'submitted' : 'resubmitted',
            'from_status' => PropertyStatus::Draft->value,
            'to_status' => PropertyStatus::Pending->value,
            'admin_id' => null,
        ]);

        return $property;
    }

    public function deriveListingType(Property $p): string
    {
        $groupSlug = $p->category->group->slug;

        if ($p->transaction_type === 'pg' || $groupSlug === 'rental') {
            return ListingType::Pg->value;
        }

        if ($groupSlug === 'commercial') {
            return $p->transaction_type === 'rent' ? ListingType::Rent->value : ListingType::Commercial->value;
        }

        return $p->transaction_type === 'rent' ? ListingType::Rent->value : ListingType::Buy->value;
    }

    public function refreshTitleAndSlug(Property $property): void
    {
        $bhk = $property->bhk ? "{$property->bhk} BHK " : '';
        $type = $property->category?->name ?? '';
        $intent = $property->transaction_type === 'rent' ? 'for Rent' : 'for Sale';
        $title = trim("{$bhk}{$type} {$intent} in {$property->locality->name}, {$property->district->name}");

        $property->title = $title;
        $property->slug = $this->uniqueSlug($title, $property->id);
    }

    public function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug(Str::limit($title, 160, ''));
        $slug = $base;
        $i = 1;
        while (Property::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . (++$i);
        }

        return $slug;
    }
}
