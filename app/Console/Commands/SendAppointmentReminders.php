<?php
// app/Console/Commands/SendAppointmentReminders.php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Booking;
use App\Notifications\BookingReminder;
use Carbon\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Log;

class SendAppointmentReminders extends Command
{
    protected $signature = 'reminder:appointments';
    protected $description = 'Gửi thông báo nhắc lịch hẹn 20 phút trước khi bắt đầu.';

    public function handle()
    {
        $now = Carbon::now();
        $targetStart = $now->copy()->addMinutes(18);
        $targetEnd = $now->copy()->addMinutes(22);

        // Load cả User và Pet, quan trọng cho việc gửi thông báo
        $bookings = Booking::whereIn('status', ['confirmed', 'pending']) // ✅ BAO GỒM PENDING
            ->whereBetween('booking_time', [$targetStart, $targetEnd])
            ->with(['user', 'pet']) 
            ->get();

        $count = 0;
        
        foreach ($bookings as $booking) {
            try {
                Log::info("Attempting to process Booking ID: {$booking->id}. Time: {$booking->booking_time->format('H:i')}");
                
                if (!$booking->user || !$booking->user->id) {
                    Log::warning("Skipped Booking ID {$booking->id}: User relationship missing or null.");
                    continue; 
                }
                
                // Kiểm tra tránh gửi lặp
                $hasBeenNotified = $booking->user->notifications()
                    ->where('type', BookingReminder::class)
                    ->where('data', 'like', "%\"type\":\"short_reminder\"%") 
                    ->where('data', 'like', "%\"booking_id\":{$booking->id}%")
                    ->exists();

                if (!$hasBeenNotified) {
                    Notification::send($booking->user, new BookingReminder($booking, 'short'));
                    $count++;
                    Log::info("SUCCESS: Notification sent for Booking ID {$booking->id}.");
                } else {
                    Log::info("Skipped Booking ID {$booking->id}: Already notified.");
                }

            } catch (\Exception $e) {
                $errorMessage = "Notification FAILED for Booking ID {$booking->id}. Error: " . $e->getMessage() . " on line: " . $e->getLine();
                Log::error($errorMessage);
                $this->error("LỖI GỬI THÔNG BÁO. Vui lòng kiểm tra file log!");
            }
        }

        Log::info("Appointment reminder command finished. Sent {$count} reminders.");
        $this->info("Successfully sent {$count} reminders.");

        return 0;
    }
}