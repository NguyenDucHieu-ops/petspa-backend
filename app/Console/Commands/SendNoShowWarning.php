<?php
// app/Console/Commands/SendNoShowWarning.php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Booking;
use App\Notifications\BookingNoShowWarning; 
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SendNoShowWarning extends Command
{
    // Chạy mỗi phút
    protected $signature = 'booking:no-show-warning';
    protected $description = 'Gửi cảnh báo ngay khi đến giờ hẹn (T+0) nếu khách chưa check-in.';

    public function handle()
    {
        $now = Carbon::now();
        
        // Tìm đơn:
        // 1. Thời gian hẹn <= Hiện tại (Đã đến giờ)
        // 2. Thời gian hẹn > Hiện tại - 10 phút (Chỉ quét các đơn vừa mới trễ, tránh quét lại đơn cũ)
        // 3. Trạng thái vẫn là 'pending' hoặc 'confirmed' (Chưa Check-in)
        $bookings = Booking::where('booking_time', '<=', $now)
            ->where('booking_time', '>', $now->copy()->subMinutes(10)) 
            ->whereIn('status', ['confirmed', 'pending'])
            ->with(['user', 'pet'])
            ->get();

        $count = 0;

        foreach ($bookings as $booking) {
            // Kiểm tra xem đã gửi cảnh báo này chưa để tránh spam
            $alreadyWarned = $booking->user->notifications()
                ->where('type', BookingNoShowWarning::class)
                ->where('data', 'like', "%\"booking_id\":{$booking->id}%")
                ->exists();

            if (!$alreadyWarned) {
                try {
                    $booking->user->notify(new BookingNoShowWarning($booking));
                    Log::info("⚠️ Sent No-Show Warning: Booking {$booking->id}");
                    $count++;
                } catch (\Exception $e) {
                    Log::error("Failed Warning Booking {$booking->id}: " . $e->getMessage());
                }
            }
        }

        $this->info("Sent {$count} no-show warnings.");
        return 0;
    }
}