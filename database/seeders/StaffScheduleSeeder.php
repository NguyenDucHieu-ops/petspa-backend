<?php
// database/seeders/StaffScheduleSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\StaffSchedule;
use App\Models\User;
use Carbon\Carbon;

class StaffScheduleSeeder extends Seeder
{
    public function run(): void
    {
        echo "🚀 Đang tạo Lịch làm việc cố định mẫu...\n";

        // Lấy Staff (ID Lễ Tân và Stylist đầu tiên)
        $receptionist = User::where('name', 'Lễ Tân Lan Phương')->first();
        $stylist = User::where('name', 'Stylist Tuấn Anh')->first();
        $vet = User::where('role', 'vet')->first();

        // Định nghĩa Ca làm việc Mẫu (8h - 17h)
        $scheduleData = [
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
        ];

        // Lấy 7 ngày tiếp theo để tạo lịch mẫu
        for ($i = 0; $i < 7; $i++) {
            $date = Carbon::today()->addDays($i);
            
            // 1. Lễ Tân làm full tuần (Thứ 2 - Thứ 7)
            if ($receptionist && $date->dayOfWeek != Carbon::SUNDAY) {
                 StaffSchedule::updateOrCreate(
                    ['user_id' => $receptionist->id, 'date' => $date->toDateString()],
                    ['start_time' => '08:00:00', 'end_time' => '17:00:00', 'day_of_week' => $date->englishDayOfWeek]
                );
            }
            
            // 2. Stylist Tuấn Anh làm 5 ngày (Thứ 3 - Thứ 7)
            if ($stylist && $date->dayOfWeek >= Carbon::TUESDAY && $date->dayOfWeek <= Carbon::SATURDAY) {
                StaffSchedule::updateOrCreate(
                    ['user_id' => $stylist->id, 'date' => $date->toDateString()],
                    ['start_time' => '09:00:00', 'end_time' => '18:00:00', 'day_of_week' => $date->englishDayOfWeek]
                );
            }
            
            // 3. Bác sĩ làm 3 ngày (Thứ 4, Thứ 5, Thứ 6)
            if ($vet && $date->dayOfWeek >= Carbon::WEDNESDAY && $date->dayOfWeek <= Carbon::FRIDAY) {
                StaffSchedule::updateOrCreate(
                    ['user_id' => $vet->id, 'date' => $date->toDateString()],
                    ['start_time' => '13:00:00', 'end_time' => '21:00:00', 'day_of_week' => $date->englishDayOfWeek]
                );
            }
        }
        echo "✅ Lịch làm việc cố định mẫu đã được tạo.\n";
    }
}