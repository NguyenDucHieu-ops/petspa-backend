<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Chạy các migration.
     */
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            
            // Cột polymorphic để lưu ID và Type của người nhận (User, Admin, v.v.)
            $table->morphs('notifiable'); 
            
            // Dữ liệu thông báo (JSON) - nơi lưu trữ tin nhắn của bạn
            $table->text('data'); 
            
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Đảo ngược các migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};