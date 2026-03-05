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
    Schema::create('health_records', function (Blueprint $table) {
        $table->id();
        $table->foreignId('pet_id')->constrained()->onDelete('cascade');
        $table->foreignId('booking_id')->nullable()->constrained()->onDelete('set null'); // Liên kết với lần đặt lịch (nếu có)
        
        // Chỉ số sức khỏe
        $table->float('weight')->nullable(); // Cân nặng (kg)
        $table->string('condition')->nullable(); // Tình trạng (Bình thường, Sốt, Viêm da...)
        
        // Tiêm chủng (Nếu có)
        $table->string('vaccine_name')->nullable(); // Tên vắc xin
        $table->date('vaccine_date')->nullable(); // Ngày tiêm
        $table->date('next_vaccine_date')->nullable(); // Lịch hẹn mũi tiếp theo
        
        $table->text('notes')->nullable(); // Ghi chú bác sĩ
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('health_records');
    }
};
