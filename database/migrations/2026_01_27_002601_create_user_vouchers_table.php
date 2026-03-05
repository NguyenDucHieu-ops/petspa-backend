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
    Schema::create('user_vouchers', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Của ai?
        $table->string('code')->unique(); // Mã voucher (VD: TET-X829A)
        $table->string('name'); // Tên voucher (Voucher 20%)
        $table->integer('discount_value'); // Giá trị giảm (20, 100...)
        $table->string('discount_type')->default('percent'); // 'percent' hoặc 'fixed' (tiền mặt)
        $table->dateTime('expires_at')->nullable(); // Hạn sử dụng
        $table->boolean('is_used')->default(false); // Đã xài chưa?
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_vouchers');
    }
};
