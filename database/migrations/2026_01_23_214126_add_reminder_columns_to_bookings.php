<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('bookings', function (Blueprint $table) {
            // Thêm 2 cột đánh dấu nhắc nhở, mặc định là false (0)
            // Để sau cột 'status' cho dễ nhìn
            if (!Schema::hasColumn('bookings', 'reminder_1h_sent')) {
                $table->boolean('reminder_1h_sent')->default(false)->after('status');
            }
            if (!Schema::hasColumn('bookings', 'reminder_24h_sent')) {
                $table->boolean('reminder_24h_sent')->default(false)->after('reminder_1h_sent');
            }
        });
    }

    public function down()
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['reminder_1h_sent', 'reminder_24h_sent']);
        });
    }
};