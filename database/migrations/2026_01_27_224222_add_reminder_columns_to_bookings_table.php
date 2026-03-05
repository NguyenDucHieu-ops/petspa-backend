<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up()
{
    Schema::table('bookings', function (Blueprint $table) {
        // Thêm 2 cột này để đánh dấu đã gửi thông báo chưa
        $table->timestamp('reminder_1_day_sent_at')->nullable()->after('status');
        $table->timestamp('reminder_1_hour_sent_at')->nullable()->after('reminder_1_day_sent_at');
    });
}

public function down()
{
    Schema::table('bookings', function (Blueprint $table) {
        $table->dropColumn(['reminder_1_day_sent_at', 'reminder_1_hour_sent_at']);
    });
}
};
