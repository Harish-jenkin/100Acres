<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()
            ->paginate(min($request->input('per_page', 20), 50));

        return $this->paginated(
            $notifications,
            \App\Http\Resources\NotificationResource::class,
            extraMeta: ['unread_count' => $request->user()->unreadNotifications()->count()]
        );
    }

    public function markRead(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();

        return $this->ok(null, 'Marked as read.');
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return $this->ok(null, 'All notifications marked as read.');
    }
}
