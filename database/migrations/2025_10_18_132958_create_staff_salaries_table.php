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
        Schema::create('staff_salaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('employees')->onDelete('cascade');
            $table->date('month_year');
            $table->bigInteger('amount_paid');
            $table->integer('payment_mode');
            $table->date('date');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('business_id');
            $table->integer('user_id');
            $table->tinyInteger('status')->default(1);

            // Optional: prevent duplicate salary records for same staff in same month
            $table->unique(['staff_id', 'month_year']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_salaries');
    }
};
