<?php

namespace App\Http\Controllers;

use App\Models\SystemNotification;

class NotificationController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $notifications = SystemNotification::where(function ($q) use ($user) {
            $q->where('user_id', $user->id)->orWhereNull('user_id');
        })->latest()->paginate(15);

        return view('notifications.index', compact('notifications'));
    }

    public function markAsRead(SystemNotification $notification)
    {
        $user = auth()->user();

        if ($notification->user_id !== null && (int) $notification->user_id !== (int) $user->id) {
            abort(403, 'Unauthorized access to notification.');
        }

        $notification->update(['is_read' => true]);

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllRead()
    {
        $user = auth()->user();
        SystemNotification::where(function ($q) use ($user) {
            $q->where('user_id', $user->id)->orWhereNull('user_id');
        })->update(['is_read' => true]);

        return back()->with('success', 'All notifications marked as read.');
    }
}
