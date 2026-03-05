<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast; // 👈 1. Thêm dòng này
use Illuminate\Notifications\Messages\BroadcastMessage; // 👈 2. Thêm dòng này
use App\Models\Booking;

// 👇 3. Thêm "implements ShouldBroadcast" vào class
class BookingReminder extends Notification implements ShouldQueue, ShouldBroadcast
{
    use Queueable;

    protected $booking;
    protected $reminderType;

    public function __construct(Booking $booking, string $reminderType = 'short')
    {
        $this->booking = $booking;
        $this->reminderType = $reminderType;
    }

    public function via($notifiable)
    {
        // 👇 4. Thêm 'broadcast' vào mảng này
        return ['database', 'broadcast']; 
    }

    // Hàm lưu vào Database (Giữ nguyên để hiện quả chuông)
    public function toDatabase($notifiable)
    {
        if (!$this->booking->relationLoaded('pet')) {
            $this->booking->load('pet');
        }

        $petName = $this->booking->pet->name ?? 'Bé cưng';
        $time = $this->booking->booking_time->format('H:i');
        $date = $this->booking->booking_time->format('d/m/Y');
        
        if ($this->reminderType === 'daily') {
            $title = "🗓️ Nhắc lịch hẹn ngày mai";
            $message = "Lịch hẹn của {$petName} lúc {$time} ngày mai ({$date}) đã được xác nhận. Sen nhớ nhé!";
            $type = 'daily_reminder';
        } else {
            $title = "⏰ Sắp đến giờ hẹn (20p)";
            $message = "Chỉ còn 20 phút nữa là đến lịch của {$petName} ({$time}). Hãy chuẩn bị xuất phát nhé!";
            $type = 'short_reminder';
        }
        
        return [
            'booking_id' => $this->booking->id,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'time' => $time,
            'date' => $date,
        ];
    }

    // 👇 5. Hàm bắn tin hiệu sang Pusher cho React (MỚI)
    public function toBroadcast($notifiable)
    {
        // Lấy lại dữ liệu từ toDatabase để đồng bộ nội dung
        $data = $this->toDatabase($notifiable);

        return new BroadcastMessage([
            'id' => $this->id, // ID của notification
            'title' => $data['title'],
            'message' => $data['message'],
            'type' => $data['type'],
            'booking_id' => $data['booking_id'],
            'created_at' => now(),
            'read_at' => null,
        ]);
    }
}