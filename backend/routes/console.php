<?php

use Illuminate\Support\Facades\Schedule;

// Nightly orphan-media cleanup (uploads never attached to a property)
Schedule::call(function () {
    $count = app(\App\Services\MediaService::class)->cleanupOrphans();
    \Illuminate\Support\Facades\Log::info("orphan-media cleanup: removed {$count}");
})->daily()->name('cleanup-orphan-media');

// Expire listings past their 90-day validity
Schedule::call(function () {
    $expired = \App\Models\Property::where('status', 'approved')
        ->whereNotNull('expires_at')
        ->whereDate('expires_at', '<', today())
        ->get();

    foreach ($expired as $p) {
        $p->update(['status' => 'inactive']);
        $p->owner?->notify(new \App\Notifications\PropertyStatusNotification($p, 'inactive', 'Listing validity expired. Renew from your dashboard.'));
    }

    if ($expired->count()) {
        \Illuminate\Support\Facades\Log::info("expired {$expired->count()} listings");
    }
})->daily()->name('expire-listings');
