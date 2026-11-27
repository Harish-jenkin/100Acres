<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\MasterDataController;
use App\Http\Controllers\Api\V1\PropertyWizardController;
use App\Http\Controllers\Api\V1\PropertyController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Controllers\Api\V1\SavedPropertyController;
use App\Http\Controllers\Api\V1\EnquiryController;
use App\Http\Controllers\Api\V1\SiteVisitController;
use App\Http\Controllers\Api\V1\EmailDeliveryController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\BillingController;
use App\Http\Controllers\Api\V1\Admin\AdminPropertyController;
use App\Http\Controllers\Api\V1\Admin\AdminUserController;
use App\Http\Controllers\Api\V1\Admin\AdminMasterController;

/*
|--------------------------------------------------------------------------
| API v1 — 100Acres
|--------------------------------------------------------------------------
| Envelope: { success, message, data, meta?, errors? }
*/

Route::prefix('v1')->group(function () {

    // ---------------- Public (no auth) ----------------
    Route::middleware('throttle:api')->group(function () {

        // Auth
        Route::post('auth/register', [AuthController::class, 'register']);
        Route::post('auth/login', [AuthController::class, 'login']);
        Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('auth/reset-password', [AuthController::class, 'resetPassword']);
        Route::get('email-deliveries/{emailDelivery}', [EmailDeliveryController::class, 'show'])
            ->whereUuid('emailDelivery');

        // Real email verification (signed URL)
        Route::get('auth/verify-email/{id}/{hash}', [AuthController::class, 'verifyEmail'])
            ->middleware(['signed'])->name('verification.verify');
        Route::post('properties/{property}/enquiries', [EnquiryController::class, 'store']);

        // Master data
        Route::get('states', [MasterDataController::class, 'states']);
        Route::get('cities', [MasterDataController::class, 'cities']);
        Route::get('districts', [MasterDataController::class, 'districts']);
        Route::get('localities', [MasterDataController::class, 'localities']);
        Route::get('groups', [MasterDataController::class, 'groups']);
        Route::get('categories', [MasterDataController::class, 'categories']);
        Route::get('amenities', [MasterDataController::class, 'amenities']);

        // Public property catalog
        Route::get('properties/search', [SearchController::class, 'index']);
        Route::get('properties/{property}/similar', [SearchController::class, 'similar'])->whereNumber('property');
        Route::post('properties/{property}/view', [SearchController::class, 'trackView'])->whereNumber('property');
        Route::post('properties/{property}/reports', [\App\Http\Controllers\Api\V1\ReportController::class, 'store'])->whereNumber('property');
        // SEO detail route LAST — {citySlug} constrained to slugs so it never
        // swallows numeric sub-routes like /properties/1/similar
        Route::get('properties/{citySlug}/{slugAndId}', [SearchController::class, 'showSeo'])
            ->where('citySlug', '[a-z][a-z0-9-]*');
    });

    // ---------------- Authenticated ----------------
    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {

        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/resend-verification', [AuthController::class, 'resendVerification']);
        Route::get('auth/posting-eligibility', [AuthController::class, 'postingEligibility']);
        Route::post('auth/mobile/send-otp', [AuthController::class, 'sendMobileOtp']);
        Route::post('auth/mobile/verify', [AuthController::class, 'verifyMobileOtp']);

        // Profile
        Route::get('profile', [ProfileController::class, 'show']);
        Route::put('profile', [ProfileController::class, 'update']);
        Route::put('profile/password', [ProfileController::class, 'changePassword']);
        Route::delete('profile/sessions', [ProfileController::class, 'revokeSessions']);

        // Property wizard (owner/agent only)
        Route::middleware('role:owner,agent')->group(function () {
            Route::post('properties', [PropertyWizardController::class, 'store']);
            Route::put('properties/{property}/steps/{step}', [PropertyWizardController::class, 'updateStep'])
                ->whereNumber('step');
            Route::post('properties/{property}/submit', [PropertyWizardController::class, 'submit']);
            Route::post('media', [\App\Http\Controllers\Api\V1\MediaController::class, 'store']);
            Route::delete('media/{media}', [\App\Http\Controllers\Api\V1\MediaController::class, 'destroy']);
            Route::post('properties/{property}/media/attach', [\App\Http\Controllers\Api\V1\MediaController::class, 'attach']);
            Route::get('my/properties', [PropertyController::class, 'index']);
            Route::get('properties/{property}', [PropertyController::class, 'show']);
            Route::put('properties/{property}', [PropertyController::class, 'update']);
            Route::delete('properties/{property}', [PropertyController::class, 'destroy']);
            Route::post('properties/{property}/status', [PropertyController::class, 'changeStatus']);
        });

        // Saved properties (any authenticated)
        Route::get('saved-properties', [SavedPropertyController::class, 'index']);
        Route::post('properties/{property}/save', [SavedPropertyController::class, 'store']);
        Route::delete('properties/{property}/save', [SavedPropertyController::class, 'destroy']);


        Route::get('my/enquiries', [EnquiryController::class, 'myEnquiries']);
        Route::get('advertiser/enquiries', [EnquiryController::class, 'advertiserEnquiries']);
        Route::put('enquiries/{enquiry}/status', [EnquiryController::class, 'updateStatus']);

        // Site visits
        Route::post('properties/{property}/visits', [SiteVisitController::class, 'store']);
        Route::get('my/visits', [SiteVisitController::class, 'myVisits']);
        Route::get('advertiser/visits', [SiteVisitController::class, 'advertiserVisits']);
        Route::put('visits/{visit}/status', [SiteVisitController::class, 'updateStatus']);

        // Notifications
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::put('notifications/{id}/read', [NotificationController::class, 'markRead']);
        Route::put('notifications/read-all', [NotificationController::class, 'markAllRead']);

        // Dashboards
        Route::get('dashboard/stats', [DashboardController::class, 'stats']);
        Route::get('dashboard/agent-analytics', [DashboardController::class, 'agentAnalytics']);

        // Billing (Phase 2)
        Route::get('plans', [BillingController::class, 'plans']);
        Route::get('my/subscription', [BillingController::class, 'mySubscription']);
        Route::post('subscriptions', [BillingController::class, 'subscribe']);
        Route::post('subscriptions/confirm', [BillingController::class, 'confirm']);
    });

    // Razorpay webhook (no auth, signature-verified)
    Route::post('payments/webhook', [\App\Http\Controllers\Api\V1\BillingController::class, 'webhook']);

    // ---------------- Admin ----------------
    Route::prefix('admin')->middleware(['auth:sanctum', 'role:admin', 'throttle:api'])->group(function () {
        Route::get('stats', [DashboardController::class, 'adminStats']);
        Route::get('properties', [AdminPropertyController::class, 'index']);
        Route::post('properties/{property}/approve', [AdminPropertyController::class, 'approve']);
        Route::post('properties/{property}/reject', [AdminPropertyController::class, 'reject']);
        Route::post('properties/{property}/feature', [AdminPropertyController::class, 'toggleFeature']);
        Route::post('properties/{property}/deactivate', [AdminPropertyController::class, 'deactivate']);
        Route::get('moderation-logs', [AdminPropertyController::class, 'moderationLogs']);
        Route::post('properties/bulk-action', [AdminPropertyController::class, 'bulkAction']);
        Route::get('reports', [AdminPropertyController::class, 'reportsIndex']);
        Route::put('reports/{report}', [AdminPropertyController::class, 'reportAction']);
        Route::get('exports/{type}', [AdminPropertyController::class, 'export'])->whereIn('type', ['listings', 'users', 'enquiries']);

        Route::get('users', [AdminUserController::class, 'index']);
        Route::put('users/{user}', [AdminUserController::class, 'update']);

        // Masters — {resource} passed explicitly (apiResource doesn't forward it)
        Route::get('masters/{resource}', [AdminMasterController::class, 'index'])
            ->whereIn('resource', ['categories', 'amenities', 'cities', 'localities', 'states']);
        Route::post('masters/{resource}', [AdminMasterController::class, 'store'])
            ->whereIn('resource', ['categories', 'amenities', 'cities', 'localities', 'states']);
        Route::put('masters/{resource}/{id}', [AdminMasterController::class, 'update'])->whereNumber('id');
        Route::delete('masters/{resource}/{id}', [AdminMasterController::class, 'destroy'])->whereNumber('id');
        Route::post('localities/bulk-import', [AdminMasterController::class, 'bulkImportLocalities']);
    });
});
