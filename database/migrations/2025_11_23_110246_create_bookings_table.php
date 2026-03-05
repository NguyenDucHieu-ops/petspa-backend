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
    Schema::create('bookings', function (Blueprint $table) {
        $table->id();
        $table->string('code')->unique(); // Mã đơn: BK-X829A
        
        // Ai đặt?
        $table->foreignId('user_id')->constrained(); 
        $table->foreignId('pet_id')->constrained();
        
        // Làm gì? Ai làm?
        $table->foreignId('service_id')->constrained();
        $table->foreignId('stylist_id')->nullable()->constrained('users'); // Thợ
        
        // Khi nào?
        $table->dateTime('booking_time'); // 2024-10-20 09:00:00
        
        // Trạng thái (Enum chuẩn)
        $table->enum('status', [
            'pending',      // Chờ xác nhận
            'confirmed',    // Đã nhận lịch
            'check_in',     // Khách đã đến
            'processing',   // Đang làm (Tắm/Cắt)
            'drying',       // Đang sấy
            'finished',     // Xong
            'cancelled'     // Hủy
        ])->default('pending');

        // Tài chính & Ghi chú
        $table->decimal('final_price', 12, 0)->nullable();
        $table->text('customer_note')->nullable();
        $table->text('staff_note')->nullable();
        
        $table->timestamps();
    });
}
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
