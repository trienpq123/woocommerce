<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /** Danh sách tất cả notifications (paginated) */
    public function index()
    {
        $notifications = AdminNotification::orderByDesc('created_at')->paginate(20);
        return view('admin.pages.notifications.index', compact('notifications'));
    }

    /** Đánh dấu 1 notification đã đọc */
    public function markRead(int $id)
    {
        AdminNotification::where('id', $id)->update(['is_read' => true]);
        return response()->json(['success' => true]);
    }

    /** Đánh dấu tất cả đã đọc */
    public function markAllRead()
    {
        AdminNotification::where('is_read', false)->update(['is_read' => true]);
        return response()->json(['success' => true, 'message' => 'Đã đánh dấu tất cả đã đọc']);
    }

    /** API: lấy unread count + 10 notifications gần nhất (dùng cho header polling) */
    public function unread()
    {
        $unreadCount   = AdminNotification::unread()->count();
        $notifications = AdminNotification::recent(10)->get();

        return response()->json([
            'count'         => $unreadCount,
            'notifications' => $notifications,
        ]);
    }

    /** Xóa notification */
    public function destroy(int $id)
    {
        AdminNotification::destroy($id);
        return response()->json(['success' => true]);
    }
}
