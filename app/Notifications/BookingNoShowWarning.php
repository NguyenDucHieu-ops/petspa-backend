<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\DatabaseMessage;
use App\Models\Booking;

class BookingNoShowWarning extends Notification
{
    use Queueable;

    protected $booking;

    public function __construct(Booking $booking)
    {
        $this->booking = $booking;
    }

    public function via($notifiable)
    {
        return ['database', 'broadcast']; // Lưu DB + Realtime
    }

    public function toDatabase($notifiable)
    {
        return [
            'booking_id' => $this->booking->id,
            'title' => '⚠️ Bạn đã trễ giờ hẹn!',
            'message' => "Đã đến giờ hẹn cho bé {$this->booking->pet->name}. Vui lòng có mặt trong 15 phút nữa, nếu không lịch sẽ tự động bị hủy.",
            'type' => 'warning_late', // Dùng để frontend hiển thị icon
        ];
    }
    
    public function toBroadcast($notifiable)
    {
        return new \Illuminate\Notifications\Messages\BroadcastMessage($this->toDatabase($notifiable));
    }
}