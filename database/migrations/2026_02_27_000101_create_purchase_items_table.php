<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('purchase_items')) {
            Schema::create('purchase_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('purchase_id');
                $table->unsignedBigInteger('inventory_id');
                $table->decimal('quantity', 10, 2);
                $table->decimal('unit_cost', 10, 2);
                $table->string('batch_number')->nullable();
                $table->date('expiry_date')->nullable();
                $table->decimal('received_quantity', 10, 2)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->foreign('purchase_id')->references('id')->on('purchases')->onDelete('cascade');
                $table->foreign('inventory_id')->references('id')->on('inventory')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_items');
    }
};
