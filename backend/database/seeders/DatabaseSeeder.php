<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleAndAdminSeeder::class,
            IndiaLocationSeeder::class,
            IndiaPincodeSeeder::class,
            GroupCategorySeeder::class,
            PlanSeeder::class,
            DemoUserSeeder::class,
            DemoPropertySeeder::class,
            DemoPropertyDetailsSeeder::class,
            DemoNotificationSeeder::class,
        ]);
    }
}
