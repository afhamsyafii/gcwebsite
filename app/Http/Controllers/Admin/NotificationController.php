<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;

class NotificationController extends Controller
{
    // Show all notifications
    public function index()
    {
        $notifications = Notification::visibleTo(auth()->user())->latest()->paginate(10);

        return view('admin.notifications.index', compact('notifications'));
    }

    // Mark single notification as read and redirect
    public function markAsRead($id)
    {
        $notification = Notification::visibleTo(auth()->user())->findOrFail($id);
        $notification->update(['is_read' => true]);

        return redirect($notification->link ?? route('admin.notifications'));
    }

    // Mark all as read
    public function markAllRead()
    {
        Notification::visibleTo(auth()->user())->where('is_read', false)->update(['is_read' => true]);

        return redirect()->back()->with('success', 'All notifications marked as read.');
    }
}
