<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('booking_services', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id');
            $table->unsignedBigInteger('service_id');
            $table->decimal('price', 12, 2)->default(0); // Lưu giá tại thời điểm đặt
            $table->timestamps();

            // Khóa ngoại
            $table->foreign('booking_id')->references('id')->on('bookings')->onDelete('cascade');
            $table->foreign('service_id')->references('id')->on('services')->onDelete('cascade');
        });

        // (Tùy chọn) Xóa cột service_id cũ trong bảng bookings để tránh dư thừa, 
        // hoặc giữ lại để lưu "dịch vụ chính" nếu muốn.
        // Ở đây mình giữ lại cột cũ nhưng cho phép null để tương thích ngược.
        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedBigInteger('service_id')->nullable()->change();
        });
    }

    public function down()
    {
        Schema::dropIfExists('booking_services');
    }
};