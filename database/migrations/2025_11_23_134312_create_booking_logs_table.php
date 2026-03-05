<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bảng này dùng để vẽ Timeline Real-time
        Schema::create('booking_logs', function (Blueprint $table) {
            $table->id();
            // Lúc này bảng 'bookings' chắc chắn đã có rồi
            $table->foreignId('booking_id')->constrained('bookings')->onDelete('cascade');
            $table->string('status'); // check_in, processing...
            $table->string('message')->nullable(); 
            $table->timestamp('created_at')->useCurrent(); // Thời điểm đổi màu
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_logs');
    }
};