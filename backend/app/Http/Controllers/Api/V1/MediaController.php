<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PropertyMediaResource;
use App\Models\Property;
use App\Models\PropertyMedia;
use Illuminate\Http\Request;
use App\Services\MediaService;

class MediaController extends Controller
{
    /** POST /media — upload an image/video; images get thumb/card/detail WebP variants. */
    public function store(Request $request, MediaService $mediaService)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:51200'], // 50 MB cap; images further restricted below
            'type' => ['required', 'in:image,video'],
            'property_id' => ['nullable', 'integer'],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        $file = $request->file('file');
        $type = $request->type;

        if ($type === 'image') {
            abort_unless(in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true), 422, 'Invalid image format.');
            abort_unless($file->getSize() <= 4 * 1024 * 1024, 422, 'Image must be ≤ 4 MB.');
        } else {
            abort_unless(in_array($file->getMimeType(), ['video/mp4', 'video/webm'], true), 422, 'Invalid video format.');
        }

        // If attaching to an existing property, verify ownership.
        $property = null;
        if ($request->filled('property_id')) {
            $property = Property::findOrFail($request->property_id);
            abort_unless($property->user_id === $request->user()->id, 403);
            abort_if($property->media()->count() >= 16, 422, 'Media limit reached (15 photos + 1 video).');
        }

        $folder = 'media/property/' . now()->format('Y/m');

        if ($type === 'image') {
            $stored = $mediaService->storeImage($file, $folder);
            $w = $stored['width'];
            $h = $stored['height'];
        } else {
            $stored = $mediaService->storeVideo($file, $folder);
            $w = null;
            $h = null;
        }

        $media = PropertyMedia::create([
            'property_id' => $property?->id,
            'uploaded_by' => $request->user()->id,
            'type' => $type,
            'disk_path' => $stored['disk_path'],
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType(),
            'size_kb' => (int) ($file->getSize() / 1024),
            'width' => $w,
            'height' => $h,
            'sort_order' => $property ? $property->media()->count() : 0,
            'alt_text' => $request->alt_text,
        ]);

        $payload = (new PropertyMediaResource($media))->resolve(request());;
        $payload['variants'] = collect($stored['variants'] ?? [])
            ->map(fn ($p) => asset('storage/' . $p))->all();

        return $this->created(['media' => $payload], 'Uploaded.');
    }

    public function destroy(Request $request, PropertyMedia $media, MediaService $mediaService)
    {
        $userId = $request->user()->id;
        abort_unless(
            $media->property_id === null
                ? $media->uploaded_by === $userId
                : $media->property->user_id === $userId,
            403
        );

        $mediaService->deleteAll($media);

        return $this->ok(null, 'Media deleted.');
    }

    /** POST /properties/{property}/media/attach — bulk attach uploaded media to a draft. */
    public function attach(Request $request, Property $property)
    {
        abort_unless($property->user_id === $request->user()->id, 403);

        $request->validate([
            'media_ids' => ['required', 'array', 'max:16'],
            'media_ids.*' => ['integer'],
        ]);

        PropertyMedia::whereIntegerInRaw('id', $request->media_ids)
            ->where('uploaded_by', $request->user()->id)
            ->whereNull('property_id')
            ->update(['property_id' => $property->id]);

        return $this->ok(
            ['media' => PropertyMediaResource::collection($property->media()->get())->resolve()],
            'Media attached.'
        );
    }
}
