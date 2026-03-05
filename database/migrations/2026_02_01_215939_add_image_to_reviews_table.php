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
    Schema::table('reviews', function (Blueprint $table) {
        // Thêm cột image sau cột comment, cho phép null
        $table->string('image')->nullable()->after('comment');
    });
}

public function down()
{
    Schema::table('reviews', function (Blueprint $table) {
        $table->dropColumn('image');
    });
}
};
