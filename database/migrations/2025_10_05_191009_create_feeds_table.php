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
        Schema::create('feeds', function (Blueprint $table) {
             $table->id();
            $table->string('name');
            $table->string('type')->nullable();
            $table->decimal('quantity', 10, 2);
            $table->string('unit')->default('kg');
            $table->decimal('cost_per_unit', 8, 2)->nullable();
            $table->string('supplier')->nullable();
            $table->decimal('reorder_level', 10, 2)->nullable();
            $table->date('last_restocked')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('feeds');
    }
};
