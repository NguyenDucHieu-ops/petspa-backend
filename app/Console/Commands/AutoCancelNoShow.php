<?php
// app/Console/Commands/AutoCancelNoShow.php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Notifications\BookingCancelledAuto; // Đảm bảo đã tạo Notification này
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class AutoCancelNoShow extends Command
{
    protected $signature = 'booking:auto-cancel';
    protected $description = 'Tự động hủy đơn hàng nếu quá 15 phút so với giờ hẹn mà chưa check-in.';

    public function handle()
    {
        // Thời điểm "chết": Hiện tại - 15 phút
        $threshold = Carbon::now()->subMinutes(15);

        // Tìm đơn quá hạn 15p mà vẫn chưa làm gì
        $overdueBookings = Booking::where('booking_time', '<=', $threshold)
            ->whereIn('status', ['confirmed', 'pending']) // Vẫn chưa check-in
            // Giới hạn trong ngày hôm nay để an toàn
            ->whereDate('booking_time', Carbon::today()) 
            ->with(['user', 'pet'])
            ->get();

        $count = 0;

        foreach ($overdueBookings as $booking) {
            DB::beginTransaction();
            try {
                // 1. Cập nhật trạng thái sang no_show
                $booking->status = 'no_show';
                $booking->save();

                // 2. Ghi Log Booking
                BookingLog::create([
                    'booking_id' => $booking->id,
                    'status'     => 'no_show',
                    'message'    => 'Hệ thống tự động hủy do khách không đến sau 15 phút.',
                    'created_at' => now()
                ]);

                // 3. Gửi thông báo cho khách (nếu có user)
                if ($booking->user) {
                    // Đảm bảo bạn đã tạo class BookingCancelledAuto trong App\Notifications
                    // Nếu chưa có, hãy tạo nó hoặc dùng BookingStatusUpdated tạm thời
                     try {
                        $booking->user->notify(new BookingCancelledAuto($booking));
                     } catch (\Exception $e) {
                        Log::error("Failed sending cancel notification: " . $e->getMessage());
                     }
                }

                DB::commit();
                Log::info("🚫 Auto Cancelled Booking {$booking->id} (No-show).");
                $count++;

            } catch (\Exception $e) {
                DB::rollBack();
                Log::error("Failed Auto Cancel Booking {$booking->id}: " . $e->getMessage());
            }
        }

        $this->info("Auto cancelled {$count} bookings.");
        return 0;
    }
}