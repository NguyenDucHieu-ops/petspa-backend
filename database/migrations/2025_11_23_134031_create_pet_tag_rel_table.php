<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pet_tag_rel', function (Blueprint $table) {
            $table->id();
            // Lúc này bảng 'pets' chắc chắn đã tồn tại nên không bị lỗi nữa
            $table->foreignId('pet_id')->constrained('pets')->onDelete('cascade');
            $table->foreignId('tag_id')->constrained('pet_tags')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pet_tag_rel');
    }
};