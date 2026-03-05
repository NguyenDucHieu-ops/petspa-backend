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
    Schema::create('pets', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Chủ nuôi
        $table->string('name');
        $table->string('species')->default('dog'); // dog, cat
        $table->string('breed')->nullable(); // Poodle, Corgi...
        $table->float('weight'); // Quan trọng: Để tính giá
        $table->integer('age_month')->nullable();
        $table->string('photo')->nullable();
        $table->text('medical_note')->nullable(); // Ghi chú bệnh án
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pets');
    }
};
