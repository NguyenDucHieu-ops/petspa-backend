<?php
// app/Console/Commands/SendDailyAppointmentReminders.php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Booking;
use App\Notifications\BookingReminder; 
use Carbon\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Log;

class SendDailyAppointmentReminders extends Command
{
    protected $signature = 'reminder:daily-appointments';
    protected $description = 'Gửi thông báo nhắc lịch hẹn 1 ngày trước khi bắt đầu.';

    public function handle()
    {
        $tomorrowStart = Carbon::tomorrow()->startOfDay();
        $tomorrowEnd = Carbon::tomorrow()->endOfDay();

        $bookings = Booking::where('status', 'confirmed')
            ->whereBetween('booking_time', [$tomorrowStart, $tomorrowEnd])
            ->with(['user', 'pet'])
            ->get();

        $count = 0;
        
        foreach ($bookings as $booking) {
            $alreadyNotified = $booking->user->notifications()
                ->where('type', BookingReminder::class)
                ->where('created_at', '>', Carbon::now()->subDay())
                ->where('data', 'like', "%\"type\":\"daily_reminder\"%") 
                ->where('data', 'like', "%\"booking_id\":{$booking->id}%")
                ->exists();
                
            if (!$alreadyNotified) {
                Notification::send($booking->user, new BookingReminder($booking, 'daily')); 
                $count++;
            }
        }

        Log::info("Daily appointment reminder command ran. Sent {$count} daily reminders.");

        return 0;
    }
}