<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Locality;
use App\Models\Pincode;
use App\Models\State;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TelanganaLocationSeeder extends Seeder
{
    public function run(): void
    {
        $telangana = State::create(['name' => 'Telangana', 'slug' => 'telangana']);

        $data = [
            'Warangal' => [
                'Kazipet' => '506003',
                'Subedari' => '506002',
                "Doctor's Colony" => '506007',
                'Madikonda' => '506006',
                'Naim Nagar' => '506007',
                'Kothapet' => '506002',
                'Budharaopet' => '506002',
                'Vidyanagar' => '506004',
                'Rampur' => '506005',
                'Arepally' => '506006',
            ],
            'Hanamkonda' => [
                'Hanamkonda Chowrasta' => '506001',
                'JP Nagar' => '506001',
                'Kakaji Nagar' => '506015',
                'Lashkar Guda' => '506001',
                'Narsampet Road' => '506031',
                'Bhupasamudram' => '506001',
                'Chintalpally' => '506003',
                'Fastand Nagar' => '506001',
            ],
        ];

        $sortCity = 0;
        foreach ($data as $cityName => $localities) {
            $city = City::create([
                'state_id' => $telangana->id,
                'name' => $cityName,
                'slug' => Str::slug($cityName),
                'sort_order' => ++$sortCity,
            ]);

            $sortLoc = 0;
            foreach ($localities as $locName => $pin) {
                $locality = Locality::create([
                    'city_id' => $city->id,
                    'name' => $locName,
                    'slug' => Str::slug($locName),
                    'sort_order' => ++$sortLoc,
                ]);

                Pincode::create(['locality_id' => $locality->id, 'pincode' => $pin]);
            }
        }
    }
}
