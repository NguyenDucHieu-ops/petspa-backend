<?php
// database/migrations/..._create_staff_attendances_table.php (ĐÃ SỬA)

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users'); // ID nhân viên
            $table->timestamp('check_in_time');
            $table->timestamp('check_out_time')->nullable(); // Có thể NULL khi chưa check-out
            $table->integer('duration_minutes')->nullable(); // ✅ GIỮ: Tổng thời gian làm việc
            
            // ✅ THÊM: Cột date_worked còn thiếu
            $table->date('date_worked')->nullable(); 

            $table->string('status')->default('checked_in'); // checked_in, checked_out
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_attendances');
    }
};