<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PropertyListItemResource;
use App\Http\Resources\PropertyResource;
use App\Models\Property;
use App\Services\SearchService;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __construct(private SearchService $search)
    {
    }

    public function index(Request $request)
    {
        $paginator = $this->search->search($request);

        return $this->paginated($paginator, PropertyListItemResource::class);
    }

    /** SEO URL: /api/v1/properties/{citySlug}/{slug}-{id} */
    public function showSeo(Request $request, string $citySlug, string $slugAndId)
    {
        $id = (int) substr($slugAndId, strrpos($slugAndId, '-') + 1);

        $property = Property::public()
            ->with(['city', 'district', 'locality', 'category.group', 'media', 'amenities', 'owner'])
            ->find($id);

        abort_unless($property, 404, 'Property not found.');
        abort_unless($property->city->slug === $citySlug, 404, 'Property not found.');

        // 301 if the slug part is stale
        if (! str_starts_with($slugAndId, $property->slug)) {
            return redirect()->to("/api/v1/properties/{$citySlug}/{$property->slug}-{$property->id}", 301);
        }

        return $this->ok(['property' => new PropertyResource($property)]);
    }

    public function similar(Request $request, Property $property)
    {
        abort_unless($property->status === 'approved', 404);

        $list = Property::public()
            ->with(['city', 'locality', 'category', 'coverMedia'])
            ->where('id', '!=', $property->id)
            ->where('property_category_id', $property->property_category_id)
            ->where(function ($q) use ($property) {
                $q->where('locality_id', $property->locality_id)
                    ->orWhere('city_id', $property->city_id);
            })
            ->when($property->price, fn ($q) => $q->whereBetween('price', [
                max($property->price * 0.7, 0),
                $property->price * 1.3,
            ]))
            ->latest('published_at')
            ->limit(6)
            ->get();

        return $this->ok(['properties' => PropertyListItemResource::collection($list)->resolve()]);
    }

    public function trackView(Request $request, Property $property)
    {
        abort_unless($property->status === 'approved', 404);

        $hash = hash('sha256', ($request->header('x-forwarded-for') ?: $request->ip()) . request()->header('user-agent'));

        $inserted = $property->views()->firstOrCreate([
            'session_hash' => $hash,
            'viewed_on' => today(),
        ]);

        if ($inserted->wasRecentlyCreated) {
            $property->increment('views_count');
        }

        return $this->ok(['views_count' => $property->views_count]);
    }
}
