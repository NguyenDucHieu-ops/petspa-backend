<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Điểm thưởng hiện tại của khách hàng
            $table->unsignedBigInteger('loyalty_points')->default(0)->after('fixed_salary');
            // Tổng doanh thu đã chi tiêu (dùng để xác định cấp độ VIP)
            $table->unsignedBigInteger('lifetime_revenue')->default(0)->after('loyalty_points');
            // Cấp độ khách hàng (Standard, Silver, Gold, VIP,...)
            $table->string('customer_level')->default('Standard')->after('lifetime_revenue');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('loyalty_points');
            $table->dropColumn('lifetime_revenue');
            $table->dropColumn('customer_level');
        });
    }
};