<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Booking;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class BookingProcess extends Command
{
    protected $signature = 'booking:process';
    protected $description = 'Quét đơn hàng để gửi thông báo nhắc lịch hoặc hủy đơn quá hạn';

    public function handle()
    {
        $this->info('🚀 Bắt đầu quét đơn hàng...');
        $count = 0;

        // =========================================================
        // 1. NHẮC LỊCH TRƯỚC 1 NGÀY (Trong khoảng 23h - 25h tới)
        // =========================================================
        $bookingsDay = Booking::where('status', 'confirmed')
            ->whereNull('reminder_1_day_sent_at') // Chưa gửi
            ->whereBetween('booking_time', [now()->addHours(23), now()->addHours(25)]) // 👈 Quét rộng ra
            ->get();

        foreach ($bookingsDay as $booking) {
            $this->info("✅ Tìm thấy đơn nhắc 1 ngày: ID " . $booking->id);
            // Gửi mail (Thay bằng class Notification của bạn)
            // $booking->user->notify(new \App\Notifications\BookingReminder($booking, '1_day'));
            
            // Đánh dấu đã gửi
            $booking->update(['reminder_1_day_sent_at' => now()]);
            $count++;
        }

        // =========================================================
        // 2. NHẮC LỊCH TRƯỚC 1 GIỜ (Trong khoảng 30p - 90p tới)
        // =========================================================
        $bookingsHour = Booking::where('status', 'confirmed')
            ->whereNull('reminder_1_hour_sent_at')
            ->whereBetween('booking_time', [now()->addMinutes(30), now()->addMinutes(90)]) // 👈 Quét rộng ra
            ->get();

        foreach ($bookingsHour as $booking) {
            $this->info("⏰ Tìm thấy đơn nhắc 1 giờ: ID " . $booking->id);
            // $booking->user->notify(new \App\Notifications\BookingReminder($booking, '1_hour'));
            
            $booking->update(['reminder_1_hour_sent_at' => now()]);
            $count++;
        }

        // =========================================================
        // 3. TỰ ĐỘNG HỦY NẾU TRỄ (Quá 15 phút)
        // =========================================================
        $bookingsLate = Booking::where('status', 'confirmed')
            ->where('booking_time', '<', now()->subMinutes(15)) // 👈 Quá khứ 15p
            ->get();

        foreach ($bookingsLate as $booking) {
            $this->info("🚫 Tìm thấy đơn trễ giờ: ID " . $booking->id . " -> Đang hủy...");
            
            $booking->update(['status' => 'cancelled']);
            // $booking->user->notify(new \App\Notifications\BookingCancelledAuto($booking));
            $count++;
        }

        if ($count === 0) {
            $this->warn('⚠️ Không tìm thấy đơn nào phù hợp để xử lý.');
        } else {
            $this->info("🎉 Đã xử lý xong $count đơn hàng!");
        }
    }
}