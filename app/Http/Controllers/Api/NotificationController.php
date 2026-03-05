<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * API 1: Dùng cho Dropdown (Chỉ lấy 5 tin mới nhất để nhẹ hệ thống)
     * Endpoint: GET /api/user/notifications/latest
     */
    public function getLatest(Request $request)
    {
        $user = $request->user();

        // Lấy 5 thông báo mới nhất
        $notifications = $user->notifications()
            ->latest()
            ->take(5)
            ->get();

        // Đếm số lượng chưa đọc thực tế
        $unreadCount = $user->unreadNotifications->count();

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => $unreadCount
        ]);
    }

    /**
     * API 2: Dùng cho trang "Xem tất cả" (Phân trang - Infinite Scroll)
     * Endpoint: GET /api/user/notifications
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Lấy thông báo có phân trang (10 tin mỗi trang)
        $notifications = $user->notifications()
            ->latest()
            ->paginate(10);

        return response()->json($notifications);
    }

    /**
     * Đánh dấu tất cả là đã đọc
     * Endpoint: POST /api/user/notifications/mark-as-read
     */
    public function markAsRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();
        return response()->json(['message' => 'All notifications marked as read']);
    }

    /**
     * Đánh dấu 1 thông báo cụ thể là đã đọc
     * Endpoint: PATCH /api/user/notifications/{id}/read
     */
    public function markOneAsRead(Request $request, $id)
    {
        $notification = $request->user()->notifications()->where('id', $id)->first();
        
        if ($notification) {
            $notification->markAsRead();
        }

        return response()->json(['message' => 'Notification marked as read']);
    }
}