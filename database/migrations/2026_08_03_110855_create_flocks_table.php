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
        Schema::create('flocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->onDelete('cascade');
            $table->foreignId('branch_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('batch_id')->unique();
            $table->string('breed')->nullable();
            $table->enum('bird_type', ['layer', 'broiler', 'breeder', 'other'])->default('layer');
            $table->date('hatch_date');
            $table->string('house_assignment')->nullable();
            $table->integer('initial_quantity');
            $table->integer('current_quantity');
            $table->enum('status', ['active', 'depleted', 'sold'])->default('active');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('flocks');
    }
};
