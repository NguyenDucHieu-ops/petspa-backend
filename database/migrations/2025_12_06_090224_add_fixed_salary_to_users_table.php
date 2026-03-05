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
    Schema::table('users', function (Blueprint $table) {
        // Thêm cột fixed_salary, kiểu bigInteger (vì lương là số lớn), có thể null hoặc default 0
        $table->bigInteger('fixed_salary')->default(0)->after('commission_rate');
    });
}

public function down()
{
    Schema::table('users', function (Blueprint $table) {
        $table->dropColumn('fixed_salary');
    });
}
};
