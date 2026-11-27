<?php

namespace Database\Seeders;

use App\Models\Property;
use Illuminate\Database\Seeder;

/**
 * Enriches the demo listings created by DemoPropertySeeder with extra
 * property details (address, coordinates, floors, parking, deposit,
 * maintenance, etc.) that the wizard collects but the basic seeder skipped.
 */
class DemoPropertyDetailsSeeder extends Seeder
{
    private array $details = [
        // public_ref => [address, lat, lng, floors etc.]
        'PA100234' => ['address' => 'Plot 42, KNR Colony, Kazipet, Warangal', 'lat' => 17.9870, 'lng' => 79.5110, 'floor_no' => 2, 'total_floors' => 4, 'covered_parking' => 1, 'open_parking' => 1, 'maintenance_charges' => 1800, 'is_verified' => true],
        'PA100235' => ['address' => 'H.No 8-2-120, Subedari, Warangal', 'lat' => 18.0050, 'lng' => 79.5400, 'floor_no' => 0, 'total_floors' => 2, 'covered_parking' => 2, 'open_parking' => 1, 'gated' => true, 'boundary_wall' => true, 'is_verified' => true],
        'PA100236' => ['address' => 'Survey 210/A, Madikonda, Warangal', 'lat' => 17.9620, 'lng' => 79.4780, 'boundary_wall' => true, 'gated' => false, 'is_verified' => true],
        'PA100237' => ['address' => "Doctor's Colony, Warangal (Rural)", 'lat' => 17.9700, 'lng' => 79.5230, 'floor_no' => 0, 'total_floors' => 2, 'covered_parking' => 2, 'maintenance_charges' => 3500, 'gated' => true],
        'PA100238' => ['address' => 'Naim Nagar Main Road, Warangal (Urban)', 'lat' => 17.9930, 'lng' => 79.5560, 'floor_no' => 1, 'total_floors' => 3, 'open_parking' => 1],
        'PA100239' => ['address' => 'Survey 45, Gachibowli Financial District, Hyderabad', 'lat' => 17.4400, 'lng' => 78.3480, 'cabins' => 12, 'washrooms' => 4, 'power_backup_kva' => 25, 'covered_parking' => 6],
        'PA100240' => ['address' => 'Road No 12, Banjara Hills, Hyderabad', 'lat' => 17.4140, 'lng' => 78.4380, 'washrooms' => 2, 'power_backup_kva' => 10, 'open_parking' => 2],
        'PA100241' => ['address' => 'BK Enclave, Kukatpally, Hyderabad', 'lat' => 17.4850, 'lng' => 78.4070, 'floor_no' => 3, 'total_floors' => 5, 'covered_parking' => 1, 'security_deposit' => 32000, 'maintenance_charges' => 1200],
        'PA100242' => ['address' => 'Palm Meadows Road, Whitefield, Bengaluru', 'lat' => 12.9690, 'lng' => 77.7500, 'floor_no' => 0, 'total_floors' => 2, 'covered_parking' => 1, 'security_deposit' => 44000, 'maintenance_charges' => 2500],
        'PA100243' => ['address' => 'Dipti Solaris, Andheri West, Mumbai', 'lat' => 19.1360, 'lng' => 72.8300, 'floor_no' => 7, 'total_floors' => 12, 'cabins' => 20, 'washrooms' => 6, 'power_backup_kva' => 40, 'covered_parking' => 4, 'security_deposit' => 75000],
        'PA100244' => ['address' => '5th Block, Koramangala, Bengaluru', 'lat' => 12.9350, 'lng' => 77.6240, 'sharing_type' => 'single', 'meals_included' => true, 'gender_restriction' => 'male', 'security_deposit' => 15000],
        'PA100245' => ['address' => 'Kakaji Nagar, Warangal (Urban)', 'lat' => 18.0100, 'lng' => 79.5700, 'sharing_type' => 'triple', 'meals_included' => true, 'gender_restriction' => 'female', 'security_deposit' => 9000],
    ];

    public function run(): void
    {
        foreach ($this->details as $ref => $attrs) {
            $property = Property::where('public_ref', $ref)->first();
            if (! $property) {
                continue;
            }

            $property->fill($attrs)->save();
        }
    }
}
