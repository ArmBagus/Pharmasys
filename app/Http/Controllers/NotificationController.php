<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $type   = $request->get('type');
        $status = $request->get('status'); // unread | read

        $query = AppNotification::query()
            ->where(function ($q) {
                $q->where('user_id', auth()->id())
                  ->orWhereNull('user_id');
            })
            ->orderByDesc('created_at');

        if ($type) {
            $query->where('notification_type', $type);
        }

        if ($status === 'unread') {
            $query->where('is_read', false);
        } elseif ($status === 'read') {
            $query->where('is_read', true);
        }

        $notifications = $query->paginate(15)->withQueryString();

        $unreadCount = AppNotification::where(function ($q) {
                $q->where('user_id', auth()->id())->orWhereNull('user_id');
            })
            ->where('is_read', false)
            ->count();

        return view('notifications.index', compact('notifications', 'unreadCount', 'type', 'status'));
    }

    public function markAsRead(AppNotification $notification)
    {
        $notification->update(['is_read' => true]);

        if ($notification->link_url) {
            return redirect($notification->link_url);
        }

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllAsRead()
    {
        AppNotification::where(function ($q) {
                $q->where('user_id', auth()->id())->orWhereNull('user_id');
            })
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return back()->with('success', 'Semua notifikasi telah ditandai sudah dibaca.');
    }

    public function destroy(AppNotification $notification)
    {
        $notification->delete();

        return back()->with('success', 'Notifikasi berhasil dihapus.');
    }
}