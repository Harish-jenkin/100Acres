<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PropertyListItemResource;
use App\Models\Property;
use App\Models\SavedProperty;
use Illuminate\Http\Request;

class SavedPropertyController extends Controller
{
    public function index(Request $request)
    {
        $list = SavedProperty::where('user_id', $request->user()->id)
            ->with(['property.city', 'property.locality', 'property.category', 'property.coverMedia', 'property.owner'])
            ->latest()
            ->paginate(min($request->input('per_page', 15), 50));

        $items = $list->getCollection()->map(fn ($sp) => (new PropertyListItemResource($sp->property))->resolve($request));

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $items->all(),
            'meta' => [
                'current_page' => $list->currentPage(),
                'last_page' => $list->lastPage(),
                'per_page' => $list->perPage(),
                'total' => $list->total(),
            ],
        ]);
    }

    public function store(Request $request, Property $property)
    {
        abort_unless($property->status === 'approved', 404);

        SavedProperty::firstOrCreate([
            'user_id' => $request->user()->id,
            'property_id' => $property->id,
        ]);

        return $this->ok(null, 'Property saved.');
    }

    public function destroy(Request $request, Property $property)
    {
        SavedProperty::where('user_id', $request->user()->id)
            ->where('property_id', $property->id)
            ->delete();

        return $this->ok(null, 'Property removed from saved list.');
    }
}
