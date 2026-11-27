<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            ['name' => 'Free', 'slug' => 'free', 'price' => 0, 'listing_quota' => 3, 'featured_quota' => 0, 'validity_days' => 365],
            ['name' => 'Silver', 'slug' => 'silver', 'price' => 499, 'listing_quota' => 15, 'featured_quota' => 1, 'validity_days' => 30],
            ['name' => 'Gold', 'slug' => 'gold', 'price' => 1499, 'listing_quota' => 50, 'featured_quota' => 5, 'validity_days' => 30],
            ['name' => 'Platinum', 'slug' => 'platinum', 'price' => 3999, 'listing_quota' => 200, 'featured_quota' => 20, 'validity_days' => 90],
        ];

        foreach ($plans as $p) {
            Plan::updateOrCreate(['slug' => $p['slug']], $p);
        }
    }
}
