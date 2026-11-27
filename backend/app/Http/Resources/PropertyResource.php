<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PropertyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'public_ref' => $this->public_ref,
            'title' => $this->title,
            'slug' => $this->slug,
            'seo_url' => $this->when(
                $this->city && $this->slug,
                fn () => "/property/{$this->city->slug}/{$this->slug}-{$this->id}"
            ),
            'transaction_type' => $this->transaction_type,
            'listing_type' => $this->listing_type,
            'status' => $this->status,
            'property_category_id' => $this->property_category_id,
            'city_id' => $this->city_id,
            'district_id' => $this->district_id,
            'locality_id' => $this->locality_id,
            'description' => $this->description,
            'project_name' => $this->project_name,
            'address' => $this->address,
            'pincode' => $this->pincode,
            'lat' => $this->lat,
            'lng' => $this->lng,

            'category' => new PropertyCategoryResource($this->whenLoaded('category')),
            'city' => new CityResource($this->whenLoaded('city')),
            'district' => new DistrictResource($this->whenLoaded('district')),
            'locality' => new LocalityResource($this->whenLoaded('locality')),

            // Specs
            'bhk' => $this->bhk,
            'bedrooms' => $this->bedrooms,
            'bathrooms' => $this->bathrooms,
            'balconies' => $this->balconies,
            'area_value' => $this->area_value,
            'area_unit' => $this->area_unit,
            'plot_area_value' => $this->plot_area_value,
            'floor_no' => $this->floor_no,
            'total_floors' => $this->total_floors,
            'furnishing' => $this->furnishing,
            'age_band' => $this->age_band,
            'facing' => $this->facing,
            'ownership_type' => $this->ownership_type,
            'covered_parking' => $this->covered_parking,
            'open_parking' => $this->open_parking,
            'cabins' => $this->cabins,
            'washrooms' => $this->washrooms,
            'power_backup_kva' => $this->power_backup_kva,
            'boundary_wall' => $this->boundary_wall,
            'gated' => $this->gated,
            'meals_included' => $this->meals_included,
            'sharing_type' => $this->sharing_type,
            'gender_restriction' => $this->gender_restriction,
            'construction_status' => $this->construction_status,

            // Pricing
            'price' => $this->price,
            'rent_period' => $this->rent_period,
            'price_negotiable' => $this->price_negotiable,
            'security_deposit' => $this->security_deposit,
            'maintenance_charges' => $this->maintenance_charges,
            'booking_amount' => $this->booking_amount,

            'is_featured' => $this->is_featured,
            'is_verified' => $this->is_verified,
            'views_count' => $this->views_count,
            'published_at' => $this->published_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toDateString(),

            'media' => PropertyMediaResource::collection($this->whenLoaded('media')),
            'cover_image' => $this->whenLoaded(
                'coverMedia',
                fn () => $this->coverMedia ? asset('storage/' . $this->coverMedia->disk_path) : null
            ),
            'amenities' => AmenityResource::collection($this->whenLoaded('amenities')),

            // Advertiser info (hidden if hide_contact, or if not public-approved for non-admins)
            'advertiser' => $this->whenLoaded('owner', function () {
                $o = $this->owner;
                if ($this->hide_contact && ! auth()?->user()?->isAdmin()) {
                    return ['display_name' => $o->contact_display_name ?? $o->name, 'mobile' => null];
                }

                return [
                    'display_name' => $this->contact_name ?: ($o->contact_display_name ?? $o->name),
                    'mobile' => $this->contact_mobile,
                    'alt_mobile' => $this->contact_alt_mobile,
                    'email' => $this->contact_email,
                    'best_time_to_call' => $this->best_time_to_call,
                    'poster_role' => $o->role,
                    'organization_name' => $o->organization_name,
                    'organization_type' => $o->organization_type,
                    'rera_id' => $o->rera_id,
                ];
            }),

            'contact_name' => $this->when(
                $this->user_id === auth()?->id() || auth()?->user()?->isAdmin(),
                $this->contact_name
            ),
            'contact_mobile' => $this->when(
                $this->user_id === auth()?->id() || auth()?->user()?->isAdmin(),
                $this->contact_mobile
            ),
            'contact_alt_mobile' => $this->when(
                $this->user_id === auth()?->id() || auth()?->user()?->isAdmin(),
                $this->contact_alt_mobile
            ),
            'contact_email' => $this->when(
                $this->user_id === auth()?->id() || auth()?->user()?->isAdmin(),
                $this->contact_email
            ),
            'best_time_to_call' => $this->when(
                $this->user_id === auth()?->id() || auth()?->user()?->isAdmin(),
                $this->best_time_to_call
            ),
            'hide_contact' => $this->when(
                $this->user_id === auth()?->id() || auth()?->user()?->isAdmin(),
                $this->hide_contact
            ),

            'rejection_reason' => $this->when(
                $this->status === 'rejected' && $this->user_id === auth()?->id(),
                $this->rejection_reason
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
