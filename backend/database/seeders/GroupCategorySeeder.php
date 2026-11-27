<?php

namespace Database\Seeders;

use App\Models\Amenity;
use App\Models\PropertyCategory;
use App\Models\PropertyGroup;
use Illuminate\Database\Seeder;

class GroupCategorySeeder extends Seeder
{
    public function run(): void
    {
        $residential = PropertyGroup::create(['name' => 'Residential', 'slug' => 'residential']);
        $commercial = PropertyGroup::create(['name' => 'Commercial', 'slug' => 'commercial']);
        $rental = PropertyGroup::create(['name' => 'Rental', 'slug' => 'rental']);

        // Physical categories (12 + PG). Rent intents are handled via transaction_type.
        $categories = [
            [$residential, 'Apartment / Flat', 'apartment-flat', 'building'],
            [$residential, 'Independent House', 'independent-house', 'house'],
            [$residential, 'Villa', 'villa', 'house'],
            [$residential, 'Residential Plot', 'residential-plot', 'plot'],
            [$residential, 'Builder Floor', 'builder-floor', 'floor'],
            [$residential, 'Farmhouse', 'farmhouse', 'farm'],
            [$commercial, 'Office Space', 'office-space', 'office'],
            [$commercial, 'Shop / Showroom', 'shop-showroom', 'shop'],
            [$commercial, 'Warehouse', 'warehouse', 'warehouse'],
            [$commercial, 'Industrial Building', 'industrial-building', 'industry'],
            [$commercial, 'Commercial Land', 'commercial-land', 'plot'],
            [$commercial, 'Commercial Apartment', 'commercial-apartment', 'building'],
            [$rental, 'PG / Co-living', 'pg-coliving', 'bed'],
        ];

        $i = 0;
        foreach ($categories as [$group, $name, $slug, $icon]) {
            PropertyCategory::create([
                'property_group_id' => $group->id,
                'name' => $name,
                'slug' => $slug,
                'icon' => $icon,
                'sort_order' => ++$i,
                'spec_field_config' => $this->specConfig($slug),
            ]);
        }

        // Amenities
        $amenities = [
            ['Lift', 'residential'],
            ['Power Backup', 'all'],
            ['24x7 Water Supply', 'all'],
            ['Security / CCTV', 'all'],
            ['Parking', 'all'],
            ['Gym', 'residential'],
            ['Swimming Pool', 'residential'],
            ['Clubhouse', 'residential'],
            ['Children Play Area', 'residential'],
            ['Garden / Park', 'residential'],
            ['Rain Water Harvesting', 'all'],
            ['Vastu Compliant', 'residential'],
            ['Vaastu Facing', 'residential'],
            ['Intercom', 'residential'],
            ['Servant Room', 'residential'],
            ['Piped Gas', 'residential'],
            ['Modular Kitchen', 'residential'],
            ['Panic / Emergency Alarm', 'commercial'],
            ['Conference Room', 'commercial'],
            ['Central Air Conditioning', 'commercial'],
            ['Fire Safety Systems', 'commercial'],
            ['Loading Dock', 'commercial'],
            ['Freight Lift', 'commercial'],
            ['Reception / Lobby', 'commercial'],
            ['High Speed Internet', 'all'],
            ['House Keeping', 'commercial'],
            ['ATM', 'commercial'],
            ['Water Purifier', 'pg'],
            ['Meals Provided', 'pg'],
            ['Laundry Service', 'pg'],
            ['Wi-Fi Included', 'pg'],
            ['Cupboard / Wardrobe', 'pg'],
            ['Geyser', 'pg'],
            ['Attached Bathroom', 'pg'],
        ];

        foreach ($amenities as [$name, $tag]) {
            Amenity::create([
                'name' => $name,
                'slug' => \Illuminate\Support\Str::slug($name),
                'group_tag' => $tag,
            ]);
        }
    }

    /** Which spec fields apply per category (metadata-driven forms). */
    private function specConfig(string $slug): array
    {
        return match (true) {
            in_array($slug, ['apartment-flat', 'builder-floor'], true) => [
                'bhk' => true, 'bedrooms' => true, 'bathrooms' => true, 'balconies' => true,
                'area_builtup' => true, 'floors' => true, 'furnishing' => true,
                'age' => true, 'facing' => true, 'parking' => true, 'ownership' => true, 'construction_status' => true,
            ],
            in_array($slug, ['independent-house', 'villa', 'farmhouse'], true) => [
                'bhk' => true, 'bedrooms' => true, 'bathrooms' => true, 'balconies' => true,
                'area_builtup' => true, 'area_plot' => true, 'furnishing' => true,
                'age' => true, 'facing' => true, 'parking' => true, 'ownership' => true, 'construction_status' => true,
            ],
            in_array($slug, ['residential-plot', 'commercial-land'], true) => [
                'area_plot' => true, 'boundary_wall' => true, 'gated' => true, 'ownership' => true, 'facing' => true,
            ],
            in_array($slug, ['office-space', 'shop-showroom', 'warehouse', 'industrial-building'], true) => [
                'area_builtup' => true, 'floors' => true, 'furnishing' => true, 'age' => true,
                'facing' => true, 'parking' => true, 'cabins' => true, 'washrooms' => true,
                'power_backup_kva' => true, 'ownership' => true, 'construction_status' => true,
            ],
            $slug === 'commercial-apartment' => [
                'bhk' => true, 'area_builtup' => true, 'floors' => true, 'furnishing' => true,
                'age' => true, 'parking' => true, 'ownership' => true,
            ],
            $slug === 'pg-coliving' => [
                'bhk' => true, 'furnishing' => true, 'meals_included' => true,
                'sharing_type' => true, 'gender_restriction' => true, 'area_builtup' => true,
            ],
            default => [],
        };
    }
}
