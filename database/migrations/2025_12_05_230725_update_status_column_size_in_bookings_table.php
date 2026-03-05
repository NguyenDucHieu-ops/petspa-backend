<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Yêu cầu package doctrine/dbal (php composer require doctrine/dbal) để sửa đổi cột
        Schema::table('bookings', function (Blueprint $table) {
            // Tăng kích thước lên VARCHAR(15)
            $table->string('status', 15)->change(); 
        });
        
        // Nếu bạn có bảng booking_logs, hãy làm tương tự:
        Schema::table('booking_logs', function (Blueprint $table) {
            $table->string('status', 15)->change();
        });
    }

    public function down(): void
    {
        // Nếu cần rollback, bạn có thể giảm kích thước về giá trị ban đầu (ví dụ: 8)
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('status', 8)->change();
        });
        Schema::table('booking_logs', function (Blueprint $table) {
            $table->string('status', 8)->change();
        });
    }
};