<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            
            // ✅ SỬA LỖI: Sử dụng 'decimal' thay vì 'unsignedDecimal' (không tồn tại)
            // Cột 1: hourly_rate (Lương theo giờ)
            $table->decimal('hourly_rate', 10, 2)->unsigned()->nullable()->default(0)->after('is_active');
            
            // Cột 2: commission_rate (Tỷ lệ hoa hồng)
            $table->decimal('commission_rate', 3, 2)->unsigned()->nullable()->default(0.10)->after('hourly_rate'); 
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Lệnh xóa các cột
            $table->dropColumn('hourly_rate');
            $table->dropColumn('commission_rate');
        });
    }
};