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
        Schema::table('bookings', function (Blueprint $table) {
            // Thêm cột lưu trữ điểm đã dùng để giảm giá
            $table->unsignedInteger('points_used')->default(0)->after('is_loyalty_processed'); 
            
            // Thêm cột lưu trữ số tiền giảm giá
            $table->unsignedInteger('discount_amount')->default(0)->after('points_used'); 
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('discount_amount');
            $table->dropColumn('points_used');
        });
    }
};