<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Amenity;
use App\Models\City;
use App\Models\Locality;
use App\Models\PropertyCategory;
use App\Models\State;
use Illuminate\Http\Request;

/** Generic master-data CRUD for admin. */
class AdminMasterController extends Controller
{
    private array $map = [
        'states' => [State::class, ['name', 'slug', 'is_active'], [['slug']]],
        'cities' => [City::class, ['state_id', 'name', 'slug', 'is_active', 'sort_order'], [['state_id', 'name']]],
        'localities' => [Locality::class, ['city_id', 'district_id', 'name', 'slug', 'lat', 'lng', 'is_active', 'sort_order'], [['city_id', 'slug']]],
        'categories' => [PropertyCategory::class, ['property_group_id', 'name', 'slug', 'icon', 'spec_field_config', 'is_active', 'sort_order'], [['slug']]],
        'amenities' => [Amenity::class, ['name', 'slug', 'group_tag', 'icon', 'is_active'], [['slug']]],
    ];

    public function index(Request $request, string $resource)
    {
        $this->assertKnown($resource);
        $model = $this->map[$resource][0];

        $q = $model::query();
        if ($request->filled('city_id')) {
            $q->where('city_id', $request->city_id);
        }
        if ($request->filled('district_id')) {
            $q->where('district_id', $request->district_id);
        }
        if ($request->filled('state_id')) {
            $q->where('state_id', $request->state_id);
        }
        if ($request->filled('group_id')) {
            $q->where('property_group_id', $request->group_id);
        }

        return $this->ok($q->orderBy('id')->get());
    }

    public function store(Request $request, string $resource)
    {
        $this->assertKnown($resource);
        $model = $this->map[$resource][0];
        $fields = $this->map[$resource][1];

        $data = $request->validate([
            'name' => ['required_without:slug', 'nullable', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120'],
            'state_id' => ['nullable', 'integer'],
            'city_id' => ['nullable', 'integer'],
            'district_id' => ['nullable', 'integer', 'exists:districts,id'],
            'property_group_id' => ['nullable', 'integer'],
            'lat' => ['nullable', 'numeric'],
            'lng' => ['nullable', 'numeric'],
            'icon' => ['nullable', 'string', 'max:50'],
            'group_tag' => ['nullable', 'in:residential,commercial,pg,all'],
            'spec_field_config' => ['nullable', 'array'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $fill = array_intersect_key($data, array_flip($fields));
        $fill['slug'] = $fill['slug'] ?? \Illuminate\Support\Str::slug($data['name'] ?? '');

        $created = $model::create($fill);

        return $this->created([$resource => $created], 'Created.');
    }

    public function update(Request $request, string $resource, int $id)
    {
        $this->assertKnown($resource);
        $model = $this->map[$resource][0];
        $fields = $this->map[$resource][1];

        $record = $model::findOrFail($id);
        $data = $request->only($fields);
        $record->update($data);

        return $this->ok([$resource => $record->fresh()], 'Updated.');
    }

    public function destroy(string $resource, int $id)
    {
        $this->assertKnown($resource);
        $model = $this->map[$resource][0];

        $model::findOrFail($id)->delete();

        return $this->ok(null, 'Deleted.');
    }

    /** POST /admin/localities/bulk-import — CSV rows: district_id,name,slug,pincode */
    public function bulkImportLocalities(Request $request)
    {
        $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt', 'max:4096'],
        ]);

        $handle = fopen($request->file('csv')->getRealPath(), 'r');
        $header = fgetcsv($handle);

        $idx = array_flip(array_map('trim', $header));
        foreach (['district_id', 'name'] as $required) {
            abort_unless(isset($idx[$required]), 422, "CSV is missing required column: {$required}");
        }

        $created = 0;
        $skipped = 0;
        $rows = [];

        while (($r = fgetcsv($handle)) !== false) {
            $districtId = (int) ($r[$idx['district_id']] ?? 0);
            $name = trim($r[$idx['name']] ?? '');

            if (! $districtId || $name === '' || ! \App\Models\District::find($districtId)) {
                $skipped++;
                continue;
            }

            $slug = trim($r[$idx['slug'] ?? ''] ?? '') ?: \Illuminate\Support\Str::slug($name);

            if (Locality::where('district_id', $districtId)->where('slug', $slug)->exists()) {
                $skipped++;
                continue;
            }

            $locality = Locality::create([
                'city_id' => \App\Models\City::where('slug', \App\Models\District::find($districtId)->slug)->value('id'),
                'district_id' => $districtId,
                'name' => $name,
                'slug' => $slug,
                'sort_order' => 600,
            ]);
            $created++;

            $pin = trim($r[$idx['pincode'] ?? ''] ?? '');
            if (preg_match('/^\d{6}$/', $pin)) {
                $rows[] = ['locality_id' => $locality->id, 'pincode' => $pin];
            }
        }
        fclose($handle);

        foreach (array_chunk($rows, 500) as $chunk) {
            \App\Models\Pincode::insert($chunk);
        }

        return $this->ok(['created' => $created, 'skipped' => $skipped], "Imported {$created} localities ({$skipped} skipped).");
    }

    private function assertKnown(string $resource): void
    {
        abort_unless(isset($this->map[$resource]), 404, 'Unknown resource.');
    }
}
