<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RoleAndAdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'harishacresadmin@gmail.com'],
            [
                'name' => 'Platform Admin',
                'password' => Hash::make('Admin@12345'),
                'role' => 'admin',
                'mobile' => '9999999999',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'owner@100acres.test'],
            [
                'name' => 'Ravi Kumar (Owner)',
                'password' => Hash::make('Owner@12345'),
                'role' => 'owner',
                'mobile' => '9888888888',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'agent@100acres.test'],
            [
                'name' => 'Sri Sai Realty',
                'password' => Hash::make('Agent@12345'),
                'role' => 'agent',
                'mobile' => '9777777777',
                'organization_name' => 'Sri Sai Realty',
                'organization_type' => 'agent',
                'rera_id' => 'TS/RERA/AGT/12345',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'buyer@100acres.test'],
            [
                'name' => 'Anitha Reddy (Buyer)',
                'password' => Hash::make('Buyer@12345'),
                'role' => 'buyer',
                'mobile' => '9666666666',
                'email_verified_at' => now(),
            ]
        );
    }
}
