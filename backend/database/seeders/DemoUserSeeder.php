<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo accounts so the admin Users list, dashboards and enquiry flows have
 * realistic data on a fresh install. All demo passwords are the same pattern.
 */
class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            // [name, email, role, mobile, extra]
            ['Meera Sharma', 'meera.sharma@demo.test', 'owner', '9800000001', []],
            ['Arjun Patel', 'arjun.patel@demo.test', 'owner', '9800000002', []],
            ['Kavitha Rao', 'kavitha.rao@demo.test', 'owner', '9800000003', []],
            ['Imran Sheikh', 'imran.sheikh@demo.test', 'agent', '9800000004', [
                'organization_name' => 'Skyline Estates',
                'organization_type' => 'agent',
                'rera_id' => 'TS/RERA/AGT/22331',
            ]],
            ['Priya Nair', 'priya.nair@demo.test', 'agent', '9800000005', [
                'organization_name' => 'Nair Property Consultants',
                'organization_type' => 'broker',
                'rera_id' => 'KA/RERA/AGT/90871',
            ]],
            ['Suresh Reddy', 'suresh.reddy@demo.test', 'buyer', '9800000006', []],
            ['Divya Menon', 'divya.menon@demo.test', 'buyer', '9800000007', []],
            ['Rahul Verma', 'rahul.verma@demo.test', 'buyer', '9800000008', ['is_active' => false]],
        ];

        foreach ($rows as [$name, $email, $role, $mobile, $extra]) {
            User::updateOrCreate(
                ['email' => $email],
                array_merge([
                    'name' => $name,
                    'password' => Hash::make('Demo@12345'),
                    'role' => $role,
                    'mobile' => $mobile,
                    'email_verified_at' => now(),
                ], $extra)
            );
        }
    }
}
