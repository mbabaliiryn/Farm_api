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
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('business_id');
            $table->string('type'); // feed_low, vaccination_due, etc.
            $table->unsignedBigInteger('target_id')->nullable(); // FK → animal / feed / task / inventory
            $table->text('message');
            $table->string('status')->default('pending');
            $table->timestamps();
            $table->timestamp('triggered_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alerts');
    }
};
