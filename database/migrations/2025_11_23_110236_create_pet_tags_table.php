<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // CHỈ GIỮ LẠI BẢNG NÀY
        Schema::create('pet_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('color_code')->default('#EF4444');
            $table->timestamps();
        });

        // ĐÃ XÓA BẢNG TRUNG GIAN Ở ĐÂY ĐỂ CHUYỂN SANG FILE MỚI
    }

    public function down(): void
    {
        Schema::dropIfExists('pet_tags');
    }
};