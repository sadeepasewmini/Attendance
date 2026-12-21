<?php

namespace App\Http\Controllers;

use App\Models\SystemNotification;
use Illuminate\Http\JsonResponse;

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

    public function summary(): JsonResponse
    {
        $user = auth()->user();

        $baseQuery = SystemNotification::query()
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)->orWhereNull('user_id');
            })
            ->where('is_read', false);

        $count = (clone $baseQuery)->count();
        $notifications = (clone $baseQuery)
            ->latest()
            ->take(10)
            ->get()
            ->map(fn (SystemNotification $n) => [
                'id' => $n->id,
                'type' => $n->type,
                'title' => $n->title,
                'message' => $n->message,
                'icon' => $n->icon ?? 'bell',
                'created_at_human' => $n->created_at?->diffForHumans() ?? 'Just now',
                'read_url' => route('notifications.read', $n),
            ])
            ->values();

        return response()->json([
            'count' => $count,
            'notifications' => $notifications,
        ]);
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
