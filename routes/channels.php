<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\Booking;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
*/

// 1. Kênh thông báo mặc định của Laravel
Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// 2. Kênh Chat riêng (Dùng cho cả khung Chat và cái Chuông)
// ID ở đây là ID của người dùng
Broadcast::channel('chat.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id || in_array($user->role, ['admin', 'receptionist', 'staff']);
});

// 3. Kênh Chat Admin (Dành cho Lễ tân/Admin nhận tin mới)
Broadcast::channel('chat.admin', function ($user) {
    return in_array($user->role, ['admin', 'staff', 'receptionist']);
});

// 4. Kênh Booking (SỬA LẠI ĐỂ PHÙ HỢP VỚI USER ID)
// Để cái chuông nhận được mọi cập nhật trạng thái của "Sen"
Broadcast::channel('bookings.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId || in_array($user->role, ['admin', 'receptionist', 'staff']);
});

// 5. Kênh chi tiết 1 đơn hàng cụ thể (Nếu cần dùng ở trang chi tiết đơn)
Broadcast::channel('booking.detail.{bookingId}', function ($user, $bookingId) {
    $booking = Booking::find($bookingId);
    return $booking && ((int)$user->id === (int)$booking->user_id || in_array($user->role, ['admin', 'staff', 'receptionist']));
});