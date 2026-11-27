<?php

namespace App\Services;

use App\Models\Property;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class SearchService
{
    public function search(Request $request): LengthAwarePaginator
    {
        $q = Property::query()
            ->public() // approved only
            ->with(['city', 'district', 'locality', 'category', 'coverMedia', 'owner']);

        // Intent tabs
        if ($request->filled('intent') && in_array($request->intent, ['buy', 'rent', 'pg', 'commercial'], true)) {
            $q->forIntent($request->intent);
        }

        // Location
        if ($request->filled('state_id')) {
            $q->whereHas('district', fn ($dq) => $dq->where('state_id', (int) $request->state_id));
        }
        if ($request->filled('district_ids')) {
            $q->whereIn('district_id', array_map('intval', (array) $request->district_ids));
        }
        if ($request->filled('city_id')) {
            $q->where('city_id', (int) $request->city_id);
        }
        if ($request->filled('locality_ids')) {
            $q->whereIn('locality_id', array_map('intval', (array) $request->locality_ids));
        }

        // Category
        if ($request->filled('category_ids')) {
            $q->whereIn('property_category_id', array_map('intval', (array) $request->category_ids));
        }

        // Budget
        if ($request->filled('min_price')) {
            $q->where('price', '>=', (float) $request->min_price);
        }
        if ($request->filled('max_price')) {
            $q->where('price', '<=', (float) $request->max_price);
        }

        // BHK (multi)
        if ($request->filled('bhk')) {
            $q->whereIn('bhk', array_map('intval', (array) $request->bhk));
        }

        // Area
        if ($request->filled('min_area')) {
            $q->where('area_value', '>=', (float) $request->min_area);
        }
        if ($request->filled('max_area')) {
            $q->where('area_value', '<=', (float) $request->max_area);
        }

        // Simple enum filters
        foreach (['furnishing', 'age_band', 'facing', 'construction_status'] as $f) {
            if ($request->filled($f)) {
                $q->whereIn($f, (array) $request->{$f});
            }
        }

        // Posted by
        if ($request->filled('posted_by')) {
            $q->whereHas('owner', fn ($oq) => $oq->whereIn('role', (array) $request->posted_by));
        }

        // Amenities (AND semantics)
        if ($request->filled('amenity_ids')) {
            $ids = array_map('intval', (array) $request->amenity_ids);
            $q->whereHas('amenities', fn ($aq) => $aq->whereIn('amenities.id', $ids), '>=', count($ids));
        }

        // Keyword
        if ($request->filled('q')) {
            $term = $request->q;
            $q->where(fn ($w) => $w
                ->whereFullText(['title', 'description', 'project_name'], $term)
                ->orWhere('title', 'like', "%{$term}%"));
        }

        // Sorting
        match ($request->input('sort', 'relevance')) {
            'newest' => $q->latest('published_at')->latest('id'),
            'price_low' => $q->orderBy('price'),
            'price_high' => $q->orderByDesc('price'),
            'area_high' => $q->orderByDesc('area_value'),
            default => $q->orderByDesc('is_featured')
                ->orderByDesc('is_verified')
                ->orderByDesc('views_count')
                ->latest('published_at'),
        };

        return $q->paginate(min((int) $request->input('per_page', 20), 50));
    }
}
