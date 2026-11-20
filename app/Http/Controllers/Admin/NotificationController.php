<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Services\Website\NotificationAdministration;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    // Show all notifications
    public function index()
    {
        $notifications = Notification::visibleTo(auth()->user())->latest()->paginate(10);

        return view('admin.notifications.index', compact('notifications'));
    }

    // Mark single notification as read and redirect
    public function markAsRead(Request $r, $id)
    {
        return redirect(app(NotificationAdministration::class)->read($r->user(), (string) $r->session()->get('auth_version'), (int) $id));
    }

    // Mark all as read
    public function markAllRead(Request $r)
    {
        return redirect(app(NotificationAdministration::class)->read($r->user(), (string) $r->session()->get('auth_version')))->with('success', 'Visible notifications marked as read.');
    }
}
