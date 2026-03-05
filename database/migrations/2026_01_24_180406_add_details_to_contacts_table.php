<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->string('topic')->after('phone')->nullable(); // Chủ đề hỗ trợ
            $table->string('image')->after('message')->nullable(); // Ảnh khách gửi
            $table->string('reply_image')->after('admin_reply')->nullable(); // Ảnh admin trả lời
        });
    }

    public function down()
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn(['topic', 'image', 'reply_image']);
        });
    }
};