<?php

namespace Database\Seeders;

use App\Enums\ListingType;
use App\Models\Amenity;
use App\Models\Locality;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Demo listings across India so the SPA has data to render on first run.
 * Locality name -> is matched against seeded localities (state disambiguated
 * where duplicated via "Name, State" suffix).
 */
class DemoPropertySeeder extends Seeder
{
    // [poster, category, txn, localityName, districtName, bhk, area, price, extra, status]
    private array $rows = [
        ['owner', 'apartment-flat', 'sell', 'Kazipet', 'Warangal', 3, 1450, 6500000, 'East-facing, near railway station', 'approved'],
        ['owner', 'independent-house', 'sell', 'Subedari', 'Warangal', 4, 2400, 12500000, 'Corner plot, gated colony', 'approved'],
        ['owner', 'residential-plot', 'sell', 'Madikonda', 'Warangal', null, 300, 4200000, 'HMDA-approved plot, clear titles', 'approved'],
        ['owner', 'villa', 'sell', "Doctor's Colony", 'Warangal (Rural)', 4, 3200, 18500000, 'Premium villa with clubhouse', 'approved'],
        ['owner', 'builder-floor', 'sell', 'Naim Nagar', 'Warangal (Urban)', 2, 1100, 4300000, 'First floor, semi furnished', 'approved'],
        ['agent', 'office-space', 'sell', 'Gachibowli', 'Hyderabad', null, 1800, 9800000, 'Ready to move office, lift + power backup', 'approved'],
        ['agent', 'shop-showroom', 'sell', 'Banjara Hills', 'Hyderabad', null, 750, 7600000, 'Main road facing showroom', 'approved'],
        ['owner', 'apartment-flat', 'rent', 'Kukatpally', 'Hyderabad', 2, 980, 16000, 'Semi furnished, family preferred', 'approved'],
        ['owner', 'independent-house', 'rent', 'Whitefield', 'Bengaluru (Bangalore) Urban', 3, 1600, 22000, 'Full house for rent with parking', 'approved'],
        ['agent', 'office-space', 'rent', 'Andheri West', 'Mumbai Suburban', null, 1200, 25000, 'Furnished office with cabins', 'approved'],
        ['agent', 'pg-coliving', 'pg', 'Koramangala', 'Bengaluru (Bangalore) Urban', 1, 120, 7500, 'Boys PG with food, single sharing', 'approved'],
        ['agent', 'pg-coliving', 'pg', 'Kakaji Nagar', 'Warangal (Urban)', 1, 150, 9000, 'Girls PG, triple sharing, meals included', 'approved'],
        ['owner', 'farmhouse', 'sell', 'Gangapur Road', 'Nashik', 2, 1500, 8900000, 'Farmhouse with mango garden', 'pending'],
        ['owner', 'warehouse', 'sell', 'Central Bilaspur', 'Bilaspur', null, 8000, 35000000, 'Warehouse on NH corridor', 'pending'],
    ];

    public function run(): void
    {
        $owner = User::where('email', 'owner@100acres.test')->first();
        $agent = User::where('email', 'agent@100acres.test')->first();
        $posters = ['owner' => $owner, 'agent' => $agent];

        $amenityIds = Amenity::pluck('id')->take(8)->all();

        foreach ($this->rows as $i => [$posterKey, $catSlug, $txn, $locName, $districtName, $bhk, $area, $price, $extra, $status]) {
            $category = PropertyCategory::where('slug', $catSlug)->first();
            $locality = Locality::where('name', $locName)
                ->whereHas('district', fn ($q) => $q->where('name', $districtName))
                ->first();

            if (! $category || ! $locality) {
                // fall back: first locality within the named district
                $locality = Locality::whereHas('district', fn ($q) => $q->where('name', $districtName))->first();
            }
            if (! $category || ! $locality) {
                continue;
            }

            $bhkPart = $bhk ? "{$bhk} BHK " : '';
            $intent = $txn === 'rent' ? 'for Rent' : ($txn === 'pg' ? 'for Rent' : 'for Sale');
            $title = trim("{$bhkPart}{$category->name} {$intent} in {$locality->name}, {$locality->district->name}");

            Property::create([
                'public_ref' => 'PA' . (100234 + $i),
                'user_id' => $posters[$posterKey]->id,
                'property_category_id' => $category->id,
                'city_id' => $locality->city_id,
                'district_id' => $locality->district_id,
                'locality_id' => $locality->id,
                'transaction_type' => $txn,
                'listing_type' => $txn === 'pg' ? ListingType::Pg->value
                    : ($locality->district->state->name === 'Telangana' && $txn === 'rent' ? 'rent' : $this->deriveType($category, $txn)),
                'title' => $title,
                'slug' => Str::slug(Str::limit($title, 160, '')) . '-' . strtolower(Str::random(4)),
                'description' => "{$title}. {$extra}. Well-connected location, clear documentation, water and electricity available. Contact for site visit and price negotiation.",
                'project_name' => null,
                'pincode' => $locality->pincodes->first()?->pincode,
                'bhk' => $bhk,
                'bathrooms' => $bhk ? max($bhk - 1, 1) : 2,
                'balconies' => $bhk ? 1 : 0,
                'area_value' => $area,
                'area_unit' => 'sqft',
                'plot_area_value' => $catSlug === 'residential-plot' ? $area : null,
                'furnishing' => $txn === 'rent' ? 'semi_furnished' : 'unfurnished',
                'age_band' => '0_1',
                'facing' => 'east',
                'ownership_type' => 'freehold',
                'construction_status' => 'resale',
                'price' => $price,
                'rent_period' => in_array($txn, ['rent', 'pg'], true) ? 'monthly' : null,
                'price_negotiable' => true,
                'status' => $status,
                'is_featured' => $i < 3,
                'published_at' => $status === 'approved' ? now()->subDays($i) : null,
                'expires_at' => now()->addDays(90),
                'views_count' => random_int(5, 250),
                'contact_name' => $posters[$posterKey]->name,
                'contact_mobile' => $posters[$posterKey]->mobile,
                'contact_email' => $posters[$posterKey]->email,
                'best_time_to_call' => '10 AM - 7 PM',
                'hide_contact' => false,
            ])->amenities()->sync($amenityIds);
        }
    }

    private function deriveType($category, string $txn): string
    {
        $groupSlug = $category->group->slug;

        if ($txn === 'pg' || $groupSlug === 'rental') {
            return 'pg';
        }
        if ($groupSlug === 'commercial') {
            return $txn === 'rent' ? 'rent' : 'commercial';
        }

        return $txn === 'rent' ? 'rent' : 'buy';
    }
}
