<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Locality;
use App\Models\Pincode;
use App\Models\State;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Real PIN-code import: matches each locality to a real PIN from the
 * India-Post dataset and fills missing lat/lng. Creates extra localities
 * for major areas that we haven't seeded yet (only for districts that
 * already exist — no new districts are invented).
 */
class IndiaPincodeSeeder extends Seeder
{
    /** State names in the dataset (uppercase) → our state slugs. */
    private function stateSlug(string $name): ?string
    {
        $map = [
            'ANDHRA PRADESH' => 'andhra-pradesh', 'ARUNACHAL PRADESH' => 'arunachal-pradesh',
            'ASSAM' => 'assam', 'BIHAR' => 'bihar', 'CHHATTISGARH' => 'chhattisgarh',
            'GOA' => 'goa', 'GUJARAT' => 'gujarat', 'HARYANA' => 'haryana',
            'HIMACHAL PRADESH' => 'himachal-pradesh', 'JHARKHAND' => 'jharkhand',
            'KARNATAKA' => 'karnataka', 'KERALA' => 'kerala', 'MADHYA PRADESH' => 'madhya-pradesh',
            'MAHARASHTRA' => 'maharashtra', 'MANIPUR' => 'manipur', 'MEGHALAYA' => 'meghalaya',
            'MIZORAM' => 'mizoram', 'NAGALAND' => 'nagaland', 'ODISHA' => 'odisha', 'ORISSA' => 'odisha',
            'PUNJAB' => 'punjab', 'RAJASTHAN' => 'rajasthan', 'SIKKIM' => 'sikkim',
            'TAMIL NADU' => 'tamil-nadu', 'TELANGANA' => 'telangana', 'TRIPURA' => 'tripura',
            'UTTAR PRADESH' => 'uttar-pradesh', 'UTTARAKHAND' => 'uttarakhand',
            'WEST BENGAL' => 'west-bengal', 'DELHI' => 'delhi', 'NCT OF DELHI' => 'delhi', 'NEW DELHI' => 'delhi',
            'JAMMU AND KASHMIR' => 'jammu-and-kashmir', 'JAMMU & KASHMIR' => 'jammu-and-kashmir',
            'LADAKH' => 'ladakh', 'CHANDIGARH' => 'chandigarh',
            'PUDUCHERRY' => 'puducherry', 'ANDAMAN AND NICOBAR ISLANDS' => 'andaman-and-nicobar',
            'THE DADRA AND NAGAR HAVELI AND DAMAN AND DIU' => 'dadra-and-nagar-haveli-and-daman-and-diu',
            'DADRA AND NAGAR HAVELI' => 'dadra-and-nagar-haveli-and-daman-and-diu',
            'DAMAN AND DIU' => 'dadra-and-nagar-haveli-and-daman-and-diu',
            'LAKSHADWEEP' => 'lakshadweep',
        ];

        return $map[strtoupper(trim($name))] ?? null;
    }

    public function run(): void
    {
        $csvPath = storage_path('india_pincodes.csv');
        abort_unless(file_exists($csvPath), 500, 'PIN dataset missing: storage/india_pincodes.csv');

        $states = State::all()->mapWithKeys(fn ($s) => [$s->slug => $s]);

        // Preload in-memory maps (19k rows × per-row queries is too slow)
        $districtsByState = District::all()->groupBy('state_id')
            ->map(fn ($g) => $g->mapWithKeys(fn ($d) => [$d->slug => $d]));

        $localitiesByDistrict = Locality::all()
            ->groupBy('district_id')
            ->map(fn ($g) => $g->mapWithKeys(fn ($l) => [$l->slug => $l]));

        $existingPins = Pincode::all()
            ->mapWithKeys(fn ($p) => ["{$p->locality_id}|{$p->pincode}" => true]);

        $citiesByStateSlug = \App\Models\City::all()
            ->mapWithKeys(fn ($c) => ["{$c->state_id}|{$c->slug}" => $c]);

        $handle = fopen($csvPath, 'r');
        fgetcsv($handle); // header

        $created = 0;
        $updatedLocalities = 0;
        $seen = [];
        $pinRows = [];

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 4) {
                continue;
            }
            [$key, $place, $stateName, $lat, $lng] = $row;
            $pin = substr($key, 3);
            if (! preg_match('/^\d{6}$/', $pin)) {
                continue;
            }

            $stateSlug = $this->stateSlug((string) $stateName);
            if (! $stateSlug || ! isset($states[$stateSlug])) {
                continue;
            }
            $state = $states[$stateSlug];

            $dSlug = Str::slug($place);
            $stateDistricts = $districtsByState->get($state->id, collect());

            // 1) exact district match → 2) name-contains → 3) state's first district
            $district = $stateDistricts->get($dSlug)
                ?? $stateDistricts->first(fn ($d) => str_contains($d->name, $place) || str_contains($place, $d->name))
                ?? $stateDistricts->first();
            if (! $district) {
                continue;
            }

            // Update an existing locality with real PIN + coordinates
            $locality = $localitiesByDistrict->get($district->id, collect())
                ->get($dSlug)
                ?? $localitiesByDistrict->get($district->id, collect())
                    ->first(fn ($l) => str_contains($l->name, $place));

            if ($locality) {
                if (! isset($existingPins["{$locality->id}|{$pin}"])) {
                    $pinRows[] = ['locality_id' => $locality->id, 'pincode' => $pin];
                    $existingPins["{$locality->id}|{$pin}"] = true;
                    $updatedLocalities++;
                }
                if (! $locality->lat && $lat && $lng) {
                    $locality->lat = $lat;
                    $locality->lng = $lng;
                    $locality->save();
                }
                continue;
            }

            // Create a new locality from the dataset place (deduped per district)
            $sig = "{$district->id}|{$dSlug}";
            if (isset($seen[$sig])) {
                // attach this extra PIN to the first-created locality of that slug
                $pinRows[] = ['locality_id' => $seen[$sig], 'pincode' => $pin];
                continue;
            }

            $city = $citiesByStateSlug->get("{$state->id}|{$district->slug}")
                ?? $citiesByStateSlug->first(fn ($c) => $c->state_id === $state->id);
            if (! $city) {
                continue;
            }

            $loc = new Locality([
                'city_id' => $city->id,
                'district_id' => $district->id,
                'name' => $place,
                'slug' => Str::slug($place) . '-' . substr($pin, 0, 3),
                'lat' => $lat ?: null,
                'lng' => $lng ?: null,
                'sort_order' => 500,
            ]);
            $loc->save();
            $seen[$sig] = $loc->id;
            $pinRows[] = ['locality_id' => $loc->id, 'pincode' => $pin];
            $created++;
        }

        fclose($handle);

        // Bulk insert PINs
        foreach (array_chunk($pinRows, 500) as $chunk) {
            Pincode::insert($chunk);
        }

        $this->command?->info("PIN import: {$created} localities created, {$updatedLocalities} PINs attached to existing localities.");
    }
}
