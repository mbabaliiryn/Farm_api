<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('feed_inventory', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('business_id');
            $table->string('feed_type');
            $table->json('nutritional_info')->nullable(); // protein, energy, fiber
            $table->decimal('quantity', 10, 2);
            $table->string('unit'); // kg, L
            $table->decimal('cost_per_unit', 10, 2);
            $table->foreignId('supplier_id');;
            $table->decimal('min_stock_alert', 10, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('feed_inventory');
    }
};
