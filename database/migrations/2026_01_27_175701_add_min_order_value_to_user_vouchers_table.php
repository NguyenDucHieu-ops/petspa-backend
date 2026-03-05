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
    Schema::table('user_vouchers', function (Blueprint $table) {
        // Thêm cột đơn tối thiểu, mặc định là 0 (không yêu cầu)
        $table->decimal('min_order_value', 15, 0)->default(0)->after('discount_value');
    });
}
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_vouchers', function (Blueprint $table) {
            //
        });
    }
};
