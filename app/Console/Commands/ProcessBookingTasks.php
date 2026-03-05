<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Mail\BookingReminderMail; // Import Mail Nhắc hẹn

class ProcessBookingTasks extends Command
{
    protected $signature = 'booking:process';
    protected $description = 'Quét đơn hàng: Tự hủy nếu trễ, Nhắc nhở trước giờ hẹn';

    public function handle()
    {
        $now = Carbon::now('Asia/Ho_Chi_Minh');
        $this->info("⏰ Bắt đầu quét lúc: " . $now->toDateTimeString());

        // =================================================================
        // 1. TỰ ĐỘNG HỦY NẾU TRỄ 15 PHÚT (Chưa check-in)
        // =================================================================
        $lateLimit = $now->copy()->subMinutes(15);
        
        $lateBookings = Booking::whereIn('status', ['pending', 'confirmed'])
            ->where('booking_time', '<=', $lateLimit)
            ->whereDate('booking_time', $now->toDateString()) // Chỉ tính đơn hôm nay
            ->get();

        foreach ($lateBookings as $bk) {
            // CHỈ CẦN UPDATE STATUS
            // Model Booking (Observer) sẽ tự động bắt sự kiện này để gửi Mail Hủy & Tạo thông báo
            $bk->update([
                'status' => 'cancelled',
                'customer_note' => $bk->customer_note . ' [Hệ thống tự hủy do khách trễ 15 phút]'
            ]);
            
            $this->info("--> Đã hủy đơn tự động: " . $bk->code);
        }

        // =================================================================
        // 2. NHẮC TRƯỚC 1 TIẾNG
        // =================================================================
        $oneHourFuture = $now->copy()->addHour();
        // Tìm đơn trong khoảng (Bây giờ -> 1 tiếng nữa)
        $remind1h = Booking::whereIn('status', ['pending', 'confirmed'])
            ->where('booking_time', '>', $now)
            ->where('booking_time', '<=', $oneHourFuture)
            ->where('reminder_1h_sent', false)
            ->get();

        foreach ($remind1h as $bk) {
            // A. Gửi Mail Nhắc Hẹn (HTML)
            if ($bk->user && $bk->user->email) {
                try {
                    Mail::to($bk->user->email)->send(new BookingReminderMail($bk, '1h'));
                } catch (\Exception $e) {}
            }

            // B. Tạo thông báo Web
            $this->createNotification($bk->user_id, 'Sắp đến giờ hẹn', "Còn 1 tiếng nữa là đến lịch của {$bk->pet->name}.", 'short_reminder', $bk->id);

            $bk->update(['reminder_1h_sent' => true]);
            $this->info("--> Đã nhắc 1h: " . $bk->code);
        }

        // =================================================================
        // 3. NHẮC TRƯỚC 1 NGÀY
        // =================================================================
        $tomorrow = $now->copy()->addDay()->toDateString();
        $remind24h = Booking::whereIn('status', ['pending', 'confirmed'])
            ->whereDate('booking_time', $tomorrow)
            ->where('reminder_24h_sent', false)
            ->get();

        foreach ($remind24h as $bk) {
            // A. Gửi Mail Nhắc Hẹn (HTML)
            if ($bk->user && $bk->user->email) {
                try {
                    Mail::to($bk->user->email)->send(new BookingReminderMail($bk, '24h'));
                } catch (\Exception $e) {}
            }
            
            // B. Tạo thông báo Web
            $this->createNotification($bk->user_id, 'Nhắc lịch ngày mai', "Ngày mai có lịch của {$bk->pet->name} bạn nhé.", 'daily_reminder', $bk->id);

            $bk->update(['reminder_24h_sent' => true]);
            $this->info("--> Đã nhắc 24h: " . $bk->code);
        }
    }

    // Hàm phụ để lưu thông báo vào bảng 'notifications'
    private function createNotification($userId, $title, $message, $type, $bookingId)
    {
        DB::table('notifications')->insert([
            'id' => Str::uuid()->toString(),
            'type' => 'App\Notifications\SystemNotification',
            'notifiable_type' => 'App\Models\User',
            'notifiable_id' => $userId,
            'data' => json_encode([
                'title' => $title,
                'message' => $message,
                'type' => $type,
                'booking_id' => $bookingId,
                'link' => '/my-history/' . $bookingId
            ]),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}