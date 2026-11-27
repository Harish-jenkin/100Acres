<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Amenity;
use App\Models\City;
use App\Models\District;
use App\Models\Locality;
use App\Models\PropertyCategory;
use App\Models\PropertyGroup;
use App\Models\State;
use Illuminate\Http\Request;

class MasterDataController extends Controller
{
    public function states()
    {
        return $this->ok(State::where('is_active', true)->orderBy('name')->get());
    }

    public function cities(Request $request)
    {
        $q = City::where('is_active', true)->with('state')->orderBy('sort_order');

        if ($request->filled('state_id')) {
            $q->where('state_id', $request->state_id);
        }

        return $this->ok($q->get());
    }

    public function localities(Request $request)
    {
        $request->validate(['city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'district_id' => ['nullable', 'integer', 'exists:districts,id']]);

        $q = Locality::where('is_active', true)->orderBy('sort_order');

        if ($request->filled('city_id')) {
            $q->where('city_id', $request->city_id);
        }
        if ($request->filled('district_id')) {
            $q->where('district_id', $request->district_id);
        }

        return $this->ok($q->get());
    }

    public function districts(Request $request)
    {
        $request->validate(['state_id' => ['nullable', 'integer', 'exists:states,id']]);

        $q = District::where('is_active', true)->orderBy('name');

        if ($request->filled('state_id')) {
            $q->where('state_id', $request->state_id);
        }

        return $this->ok($q->get());
    }

    public function groups()
    {
        return $this->ok(PropertyGroup::with('categories')->orderBy('id')->get());
    }

    public function categories(Request $request)
    {
        $q = PropertyCategory::where('is_active', true)->with('group')->orderBy('sort_order');

        if ($request->filled('group_id')) {
            $q->where('property_group_id', $request->group_id);
        }

        return $this->ok($q->get());
    }

    public function amenities(Request $request)
    {
        $q = Amenity::where('is_active', true)->orderBy('name');

        if ($request->filled('group_tag')) {
            $q->whereIn('group_tag', [$request->group_tag, 'all']);
        }

        return $this->ok($q->get());
    }
}
