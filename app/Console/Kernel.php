<?php
// app/Console/Kernel.php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

// Import đầy đủ các Commands
use App\Console\Commands\SendAppointmentReminders; 
use App\Console\Commands\SendDailyAppointmentReminders; 
use App\Console\Commands\AutoCancelNoShow; // Sửa tên class cho khớp với file command
use App\Console\Commands\SendNoShowWarning; 

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        SendAppointmentReminders::class, 
        SendDailyAppointmentReminders::class, 
        AutoCancelNoShow::class, 
        SendNoShowWarning::class, 
    ];

    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // 1. Nhắc nhở 20 phút trước (Chạy mỗi phút để quét chính xác)
        $schedule->command('reminder:appointments')->everyMinute(); 
        
        // 2. Nhắc nhở 1 ngày trước (Chạy 7h sáng mỗi ngày)
        $schedule->command('reminder:daily-appointments')->dailyAt('07:00'); 
        
        // 3. CẢNH BÁO NO-SHOW (T+0 phút - Chạy mỗi phút)
        $schedule->command('booking:no-show-warning')->everyMinute(); 
        
        // 4. Tự động hủy No-Show (T+15 phút - Chạy mỗi phút)
        $schedule->command('booking:auto-cancel')->everyMinute(); 
        
        // Log test để kiểm tra Cronjob có chạy không
        $schedule->call(function () {
            file_put_contents(storage_path('logs/schedule_test.log'), now() . "\n", FILE_APPEND);
        })->everyMinute();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');
        require base_path('routes/console.php');
    }
}