<?php
// database/migrations/..._increase_attendance_time_precision.php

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
        Schema::table('staff_attendances', function (Blueprint $table) {
            // Chuyển đổi sang kiểu dữ liệu DATETIME với độ chính xác 6
            // (Lưu ý: Tùy thuộc vào Database, DATETIME(6) hoặc TIMESTAMP(6) được hỗ trợ)
            $table->dateTime('check_in_time', 6)->change();
            $table->dateTime('check_out_time', 6)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('staff_attendances', function (Blueprint $table) {
            // Chuyển về kiểu DATETIME mặc định (không có độ chính xác)
            $table->dateTime('check_in_time')->change();
            $table->dateTime('check_out_time')->nullable()->change();
        });
    }
};