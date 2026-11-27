<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Compact card payload for search results & lists. */
class PropertyListItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'public_ref' => $this->public_ref,
            'title' => $this->title,
            'slug' => $this->slug,
            'seo_url' => "/property/{$this->city->slug}/{$this->slug}-{$this->id}",
            'listing_type' => $this->listing_type,
            'transaction_type' => $this->transaction_type,
            'status' => $this->status,
            'price' => $this->price,
            'rent_period' => $this->rent_period,
            'price_negotiable' => $this->price_negotiable,
            'bhk' => $this->bhk,
            'bathrooms' => $this->bathrooms,
            'area_value' => $this->area_value,
            'area_unit' => $this->area_unit,
            'furnishing' => $this->furnishing,
            'age_band' => $this->age_band,
            'is_featured' => $this->is_featured,
            'is_verified' => $this->is_verified,
            'views_count' => $this->views_count,
            'city' => ['name' => $this->city->name, 'slug' => $this->city->slug],
            'district' => ['name' => $this->district->name, 'slug' => $this->district->slug],
            'locality' => ['name' => $this->locality->name, 'slug' => $this->locality->slug],
            'category' => ['name' => $this->category->name, 'slug' => $this->category->slug],
            'cover_image' => $this->coverMedia ? asset('storage/' . $this->coverMedia->disk_path) : null,
            'posted_by' => $this->whenLoaded('owner', fn () => $this->owner->role),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
