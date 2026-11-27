<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo notifications for the seeded accounts so the Notifications page and
 * the header bell have data on a fresh install. Uses Laravel's standard
 * database notifications table (type, data, read_at).
 */
class DemoNotificationSeeder extends Seeder
{
    public function run(): void
    {
        $blueprints = [
            // [userEmail, typeClass, title, body, extraData, read, daysAgo]
            ['owner@100acres.test', 'NewEnquiryNotification', 'New enquiry received',
                'Suresh Reddy is interested in your 3 BHK Apartment for Sale in Kazipet, Warangal.',
                ['property_id' => 1, 'enquirer_name' => 'Suresh Reddy'], false, 0],
            ['owner@100acres.test', 'PropertyApprovedNotification', 'Property approved',
                'Your listing "4 BHK Independent House for Sale in Subedari, Warangal" has been approved and is now live.',
                ['status' => 'approved'], false, 1],
            ['owner@100acres.test', 'SiteVisitStatusNotification', 'Site visit scheduled',
                'Divya Menon requested a site visit for 21 Nov, 11:00 AM for your residential plot in Madikonda.',
                ['visit_status' => 'requested'], false, 2],
            ['agent@100acres.test', 'NewEnquiryNotification', 'New enquiry received',
                'Priya Nair enquired about Office Space for Sale in Gachibowli, Hyderabad.',
                ['property_id' => 6, 'enquirer_name' => 'Priya Nair'], false, 0],
            ['agent@100acres.test', 'PropertyApprovedNotification', 'Property approved',
                'Your listing "Shop/Showroom for Sale in Banjara Hills, Hyderabad" is now live.',
                ['status' => 'approved'], true, 3],
            ['buyer@100acres.test', 'SiteVisitStatusNotification', 'Visit confirmed',
                'The advertiser confirmed your site visit on 22 Nov, 4:00 PM. Address will be shared on the day.',
                ['visit_status' => 'confirmed'], false, 1],
            ['buyer@100acres.test', 'PriceAlertNotification', 'Price drop alert',
                'A saved property "2 BHK Apartment for Rent in Kukatpally, Hyderabad" had a price update.',
                ['property_id' => 8], false, 2],
            ['meera.sharma@demo.test', 'PropertyApprovedNotification', 'Listing live',
                'Welcome! Your first listing has been approved and published.',
                ['status' => 'approved'], false, 0],
            ['meera.sharma@demo.test', 'NewEnquiryNotification', 'New enquiry received',
                'Rahul Verma enquired about your property. Reply within 24 hours for a faster sale.',
                ['enquirer_name' => 'Rahul Verma'], true, 5],
        ];

        foreach ($blueprints as [$email, $type, $title, $body, $extra, $read, $daysAgo]) {
            $user = User::where('email', $email)->first();
            if (! $user) {
                continue;
            }

            // idempotent: one row per user/type (not per created_at)
            $existing = $user->notifications()
                ->where('type', "App\\Notifications\\{$type}")
                ->first();

            if ($existing) {
                $existing->fill([
                    'data' => array_merge(['title' => $title, 'body' => $body], $extra),
                    'read_at' => $read ? now()->subDays($daysAgo)->addHour() : null,
                    'updated_at' => now()->subDays($daysAgo),
                ])->save();
                continue;
            }

            $user->notifications()->create([
                'id' => \Illuminate\Support\Str::uuid()->toString(),
                'type' => "App\\Notifications\\{$type}",
                'data' => array_merge(['title' => $title, 'body' => $body], $extra),
                'read_at' => $read ? now()->subDays($daysAgo)->addHour() : null,
                'created_at' => now()->subDays($daysAgo),
                'updated_at' => now()->subDays($daysAgo),
            ]);
        }
    }
}
