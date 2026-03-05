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
        // Thêm cột nếu chưa có
        if (!Schema::hasColumn('users', 'lifetime_revenue')) {
            $table->decimal('lifetime_revenue', 15, 2)->default(0)->after('loyalty_points'); 
        }
        if (!Schema::hasColumn('users', 'customer_level')) {
            $table->string('customer_level')->default('Standard')->after('lifetime_revenue');
        }
    });
}

public function down()
{
    Schema::table('users', function (Blueprint $table) {
        $table->dropColumn(['lifetime_revenue', 'customer_level']);
    });
}
};
