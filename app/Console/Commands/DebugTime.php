<?php
// app/Console/Commands/DebugTime.php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Carbon\Carbon;

class DebugTime extends Command
{
    protected $signature = 'debug:time';
    protected $description = 'Displays current server time and cancellation threshold.';

    public function handle()
    {
        $now = Carbon::now();
        $cancellationTime = $now->copy()->subMinutes(10); 
        $targetBookingTime = Carbon::create(2025, 12, 9, 20, 21, 0); // Lấy Booking ID 10 (8:21 PM)

        $this->info("-------------------------------------------------------");
        $this->info("1. PHP Server Time (NOW): " . $now->toDateTimeString());
        $this->info("2. Cancellation Threshold (NOW - 10m): " . $cancellationTime->toDateTimeString());
        $this->info("3. Target Booking Time (ID 10): " . $targetBookingTime->toDateTimeString());
        
        if ($targetBookingTime->lessThanOrEqualTo($cancellationTime)) {
            $this->info("4. Comparison Result: TRUE (Should be CANCELLED)");
        } else {
            $this->info("4. Comparison Result: FALSE (Still in the future/grace period)");
        }
        $this->info("-------------------------------------------------------");
        return 0;
    }
}