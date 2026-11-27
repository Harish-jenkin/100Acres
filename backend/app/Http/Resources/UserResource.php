<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'mobile' => $this->mobile,
            'role' => $this->role,
            'avatar' => $this->avatar,
            'about' => $this->about,
            'organization_name' => $this->organization_name,
            'organization_type' => $this->organization_type,
            'rera_id' => $this->rera_id,
            'city' => new CityResource($this->whenLoaded('city')),
            'contact_display_name' => $this->contact_display_name,
            'show_contact_publicly' => $this->show_contact_publicly,
            'is_active' => $this->is_active,
            'email_verified' => $this->email_verified_at !== null,
            'mobile_verified' => $this->mobile_verified_at !== null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
