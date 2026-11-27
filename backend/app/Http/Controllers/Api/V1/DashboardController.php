<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Property;
use App\Models\SiteVisit;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /** Role-aware dashboard stats. */
    public function stats(Request $request)
    {
        $user = $request->user();

        if ($user->isAdvertiser()) {
            $propertyIds = Property::where('user_id', $user->id)->pluck('id');

            return $this->ok(['stats' => [
                'role' => $user->role,
                'total_listings' => $propertyIds->count(),
                'active_listings' => Property::where('user_id', $user->id)->where('status', 'approved')->count(),
                'pending_listings' => Property::where('user_id', $user->id)->where('status', 'pending')->count(),
                'draft_listings' => Property::where('user_id', $user->id)->where('status', 'draft')->count(),
                'rejected_listings' => Property::where('user_id', $user->id)->whereIn('status', ['rejected', 'changes_requested'])->count(),
                'total_views' => (int) Property::where('user_id', $user->id)->sum('views_count'),
                'new_enquiries' => Enquiry::whereIn('property_id', $propertyIds)->where('status', 'new')->count(),
                'pending_visits' => SiteVisit::whereIn('property_id', $propertyIds)->where('status', 'pending')->count(),
            ]]);
        }

        // Buyer/tenant
        return $this->ok(['stats' => [
            'role' => $user->role,
            'saved_properties' => $user->savedProperties()->count(),
            'my_enquiries' => $user->enquiries()->count(),
            'my_visits' => $user->siteVisits()->count(),
        ]]);
    }

    /** GET /dashboard/agent-analytics — per-listing views/enquiries/visits for agents. */
    public function agentAnalytics(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isAdvertiser() || $user->isAdmin(), 403, 'Advertiser account required.');

        $listings = Property::where('user_id', $user->id)
            ->withCount(['enquiries', 'siteVisits'])
            ->orderByDesc('views_count')
            ->limit(12)
            ->get(['id', 'title', 'public_ref', 'views_count', 'status']);

        return $this->ok(['analytics' => $listings->map(fn ($p) => [
            'id' => $p->id,
            'title' => \Illuminate\Support\Str::limit($p->title, 40),
            'public_ref' => $p->public_ref,
            'views' => $p->views_count,
            'enquiries' => $p->enquiries_count,
            'visits' => $p->site_visits_count,
            'status' => $p->status,
        ])]);
    }

    public function adminStats(Request $request)
    {
        return $this->ok(['stats' => [
            'total_properties' => Property::count(),
            'pending_properties' => Property::where('status', 'pending')->count(),
            'approved_properties' => Property::where('status', 'approved')->count(),
            'rejected_properties' => Property::where('status', 'rejected')->count(),
            'total_users' => \App\Models\User::count(),
            'users_by_role' => \App\Models\User::selectRaw('role, count(*) as c')->groupBy('role')->pluck('c', 'role'),
            'total_views' => (int) Property::sum('views_count'),
            'total_enquiries' => Enquiry::count(),
            'spam_enquiries' => Enquiry::where('status', 'spam')->count(),
            'total_visits' => SiteVisit::count(),
        ]]);
    }
}
