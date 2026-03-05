<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('reward_items', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Tên quà: Voucher 50k
            $table->text('description')->nullable(); // Mô tả
            $table->integer('points_required'); // Giá điểm: 5000
            $table->integer('voucher_value'); // Giá trị giảm: 50000 hoặc 10
            $table->string('voucher_type')->default('fixed'); // 'fixed' (tiền) hoặc 'percent' (%)
            $table->string('image')->nullable(); // Ảnh quà (nếu có)
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('reward_items');
    }
};