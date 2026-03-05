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
    Schema::create('event_rewards', function (Blueprint $table) {
        $table->id();
        // Do file này tạo SAU file events nên dòng này sẽ chạy ngon lành
        $table->foreignId('event_id')->constrained('events')->onDelete('cascade');
        
        $table->string('name');
        $table->string('type');
        $table->integer('value')->nullable();
        $table->integer('probability')->default(0);
        $table->integer('stock')->default(-1);
        $table->string('image')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_rewards');
    }
};
