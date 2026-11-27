<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnquiryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'property' => $this->whenLoaded('property', fn () => [
                'id' => $this->property->id,
                'title' => $this->property->title,
                'slug' => $this->property->slug,
                'cover_image' => $this->property->coverMedia
                    ? asset('storage/' . $this->property->coverMedia->disk_path) : null,
            ]),
            'name' => $this->name,
            'mobile' => $this->mobile,
            'email' => $this->email,
            'message' => $this->message,
            'preferred_time' => $this->preferred_time,
            'status' => $this->status,
            'enquirer' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'mobile' => $this->user->mobile,
                'email' => $this->user->email,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
