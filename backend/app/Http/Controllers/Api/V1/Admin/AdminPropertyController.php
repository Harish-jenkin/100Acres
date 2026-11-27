<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\PropertyStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\PropertyResource;
use App\Models\ModerationLog;
use App\Models\Property;
use App\Notifications\PropertyStatusNotification;
use App\Services\EmailDeliveryService;
use Illuminate\Http\Request;

class AdminPropertyController extends Controller
{
    public function index(Request $request)
    {
        $q = Property::with(['city', 'locality', 'category', 'owner', 'coverMedia'])
            ->latest();

        if ($request->filled('status')) {
            $q->where('status', $request->status);
        } else {
            $q->where('status', PropertyStatus::Pending->value); // moderation queue default
        }

        return $this->paginated($q->paginate(min($request->input('per_page', 20), 50)), PropertyResource::class);
    }

    public function approve(Request $request, Property $property, EmailDeliveryService $emailDeliveryService)
    {
        abort_unless(in_array($property->status, ['pending'], true), 422, 'Only pending listings can be approved.');

        $property->moderationLogs()->create([
            'action' => 'approved',
            'from_status' => $property->status,
            'to_status' => PropertyStatus::Approved->value,
            'admin_id' => $request->user()->id,
        ]);

        $property->update([
            'status' => PropertyStatus::Approved->value,
            'published_at' => now(),
            'rejection_reason' => null,
            'reason_code' => null,
        ]);

        $emailDelivery = $emailDeliveryService->deliver(
            $property->owner,
            new PropertyStatusNotification($property, 'approved')
        );

        return $this->ok(
            ['property' => new PropertyResource($property), 'email_delivery_id' => $emailDelivery->id],
            $emailDelivery->status === 'sent'
                ? 'Listing approved and published. Owner email notification sent.'
                : 'Listing approved and published, but the owner email notification could not be sent.'
        );
    }

    public function reject(Request $request, Property $property, EmailDeliveryService $emailDeliveryService)
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
            'reason_code' => ['nullable', 'in:incomplete_info,poor_images,wrong_category,price_unrealistic,duplicate,prohibited_content'],
        ]);

        abort_unless(in_array($property->status, ['pending'], true), 422, 'Only pending listings can be rejected.');

        $property->moderationLogs()->create([
            'action' => 'rejected',
            'from_status' => $property->status,
            'to_status' => PropertyStatus::Rejected->value,
            'admin_id' => $request->user()->id,
            'reason' => $request->reason,
        ]);

        $property->update([
            'status' => PropertyStatus::Rejected->value,
            'rejection_reason' => $request->reason,
            'reason_code' => $request->reason_code,
        ]);

        $emailDelivery = $emailDeliveryService->deliver(
            $property->owner,
            new PropertyStatusNotification($property, 'rejected', $request->reason)
        );

        return $this->ok(
            ['property' => new PropertyResource($property), 'email_delivery_id' => $emailDelivery->id],
            $emailDelivery->status === 'sent'
                ? 'Listing rejected. Owner email notification sent.'
                : 'Listing rejected, but the owner email notification could not be sent.'
        );
    }

    public function toggleFeature(Request $request, Property $property)
    {
        $property->update(['is_featured' => ! $property->is_featured]);

        return $this->ok(['property' => new PropertyResource($property)], 'Featured flag toggled.');
    }

    public function deactivate(Request $request, Property $property, EmailDeliveryService $emailDeliveryService)
    {
        $property->moderationLogs()->create([
            'action' => 'status_changed',
            'from_status' => $property->status,
            'to_status' => PropertyStatus::Inactive->value,
            'admin_id' => $request->user()->id,
            'reason' => $request->input('reason'),
        ]);

        $property->update(['status' => PropertyStatus::Inactive->value]);
        $emailDelivery = $emailDeliveryService->deliver(
            $property->owner,
            new PropertyStatusNotification($property, 'inactive', $request->input('reason'))
        );

        return $this->ok(
            ['property' => new PropertyResource($property), 'email_delivery_id' => $emailDelivery->id],
            $emailDelivery->status === 'sent'
                ? 'Listing deactivated. Owner email notification sent.'
                : 'Listing deactivated, but the owner email notification could not be sent.'
        );
    }

    public function moderationLogs(Request $request)
    {
        $logs = ModerationLog::with(['property:id,title,slug', 'admin:id,name'])
            ->latest('id')
            ->paginate(min($request->input('per_page', 20), 50));

        return $this->paginated($logs, \App\Http\Resources\ModerationLogResource::class);
    }

    /** POST /admin/properties/bulk-action — bulk approve/reject/deactivate/feature. */
    public function bulkAction(Request $request, EmailDeliveryService $emailDeliveryService)
    {
        $request->validate([
            'action' => ['required', 'in:approve,reject,deactivate,feature,unfeature'],
            'property_ids' => ['required', 'array', 'min:1', 'max:100'],
            'property_ids.*' => ['integer'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $action = $request->action;
        $ids = array_map('intval', $request->property_ids);
        $done = 0;
        $emailDeliveryIds = [];

        foreach (Property::whereIn('id', $ids)->get() as $property) {
            $emailDeliveryId = match ($action) {
                'approve' => $this->doApprove($request, $property, $emailDeliveryService),
                'reject' => $this->doReject($request, $property, $request->reason ?: 'Rejected in bulk moderation.', $emailDeliveryService),
                'deactivate' => $this->doDeactivate($request, $property, $request->reason, $emailDeliveryService),
                'feature', 'unfeature' => $property->update(['is_featured' => $action === 'feature']),
            };
            if (is_string($emailDeliveryId)) {
                $emailDeliveryIds[] = $emailDeliveryId;
            }
            $done++;
        }

        $message = $emailDeliveryIds
            ? "Bulk {$action} applied to {$done} listings. Email notification attempts completed."
            : "Bulk {$action} applied to {$done} listings.";

        return $this->ok(
            ['processed' => $done, 'email_delivery_ids' => $emailDeliveryIds],
            $message
        );
    }

    /** GET /admin/reports — abuse reports queue. */
    public function reportsIndex(Request $request)
    {
        $q = \App\Models\Report::with(['property:id,title,slug,status', 'user:id,name'])
            ->latest();

        if ($request->filled('status')) {
            $q->where('status', $request->status);
        } else {
            $q->where('status', 'open');
        }

        return $this->ok(['reports' => $q->paginate(min($request->input('per_page', 20), 50))]);
    }

    /** PUT /admin/reports/{report} — action or dismiss a report. */
    public function reportAction(
        Request $request,
        \App\Models\Report $report,
        EmailDeliveryService $emailDeliveryService
    )
    {
        $request->validate([
            'status' => ['required', 'in:actioned,dismissed'],
            'takedown' => ['nullable', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $report->update(['status' => $request->status, 'admin_id' => $request->user()->id]);

        $emailDeliveryId = null;
        if ($request->boolean('takedown')) {
            $emailDeliveryId = $this->doDeactivate(
                $request,
                $report->property,
                $request->reason ?: 'Removed after abuse report.',
                $emailDeliveryService
            );
        }

        return $this->ok(
            ['email_delivery_id' => $emailDeliveryId],
            $emailDeliveryId ? 'Report updated. Owner email notification attempt completed.' : 'Report updated.'
        );
    }

    // ---- shared single-item helpers (used by approve/reject/bulk) ----

    private function doApprove(
        Request $request,
        Property $property,
        EmailDeliveryService $emailDeliveryService
    ): ?string
    {
        if ($property->status !== 'pending') {
            return null;
        }

        $property->moderationLogs()->create([
            'action' => 'approved',
            'from_status' => $property->status,
            'to_status' => PropertyStatus::Approved->value,
            'admin_id' => $request->user()->id,
        ]);

        $property->update([
            'status' => PropertyStatus::Approved->value,
            'published_at' => now(),
            'rejection_reason' => null,
            'reason_code' => null,
        ]);

        return $emailDeliveryService->deliver(
            $property->owner,
            new PropertyStatusNotification($property, 'approved')
        )->id;
    }

    private function doReject(
        Request $request,
        Property $property,
        string $reason,
        EmailDeliveryService $emailDeliveryService
    ): ?string
    {
        if ($property->status !== 'pending') {
            return null;
        }

        $property->moderationLogs()->create([
            'action' => 'rejected',
            'from_status' => $property->status,
            'to_status' => PropertyStatus::Rejected->value,
            'admin_id' => $request->user()->id,
            'reason' => $reason,
        ]);

        $property->update([
            'status' => PropertyStatus::Rejected->value,
            'rejection_reason' => $reason,
            'reason_code' => $request->input('reason_code'),
        ]);

        return $emailDeliveryService->deliver(
            $property->owner,
            new PropertyStatusNotification($property, 'rejected', $reason)
        )->id;
    }

    private function doDeactivate(
        Request $request,
        Property $property,
        ?string $reason,
        EmailDeliveryService $emailDeliveryService
    ): string
    {
        $property->moderationLogs()->create([
            'action' => 'status_changed',
            'from_status' => $property->status,
            'to_status' => PropertyStatus::Inactive->value,
            'admin_id' => $request->user()->id,
            'reason' => $reason,
        ]);

        $property->update(['status' => PropertyStatus::Inactive->value]);

        return $emailDeliveryService->deliver(
            $property->owner,
            new PropertyStatusNotification($property, 'inactive', $reason)
        )->id;
    }

    /** GET /admin/exports/{type}.csv — listings | users | enquiries */
    public function export(string $type)
    {
        $filename = "100acres_{$type}_" . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($type) {
            $out = fopen('php://output', 'w');

            match ($type) {
                'listings' => $this->exportListings($out),
                'users' => $this->exportUsers($out),
                'enquiries' => $this->exportEnquiries($out),
                default => abort(404),
            };

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function exportListings($out): void
    {
        fputcsv($out, ['ID', 'Public Ref', 'Title', 'Category', 'City', 'Locality', 'Transaction', 'Price', 'Status', 'Views', 'Posted By', 'Created']);
        Property::with(['category', 'city', 'locality', 'owner'])->chunk(500, function ($rows) use ($out) {
            foreach ($rows as $p) {
                fputcsv($out, [$p->id, $p->public_ref, $p->title, $p->category?->name, $p->city?->name,
                    $p->locality?->name, $p->transaction_type, $p->price, $p->status, $p->views_count,
                    $p->owner?->email, $p->created_at]);
            }
        });
    }

    private function exportUsers($out): void
    {
        fputcsv($out, ['ID', 'Name', 'Email', 'Mobile', 'Role', 'Organization', 'Active', 'Joined']);
        \App\Models\User::chunk(500, function ($rows) use ($out) {
            foreach ($rows as $u) {
                fputcsv($out, [$u->id, $u->name, $u->email, $u->mobile, $u->role, $u->organization_name,
                    $u->is_active ? 'yes' : 'no', $u->created_at]);
            }
        });
    }

    private function exportEnquiries($out): void
    {
        fputcsv($out, ['ID', 'Property', 'Enquirer', 'Mobile', 'Status', 'Created']);
        \App\Models\Enquiry::with(['property:id,title', 'user:id,name'])->chunk(500, function ($rows) use ($out) {
            foreach ($rows as $e) {
                fputcsv($out, [$e->id, $e->property?->title, $e->user?->name ?? $e->name, $e->mobile, $e->status, $e->created_at]);
            }
        });
    }
}
