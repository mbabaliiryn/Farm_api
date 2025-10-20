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
        Schema::create('salary_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('employees')->onDelete('cascade');

            $table->string('payment_type'); // 'single' or 'bulk'
            $table->string('month_year'); // Format: YYYY-MM
            $table->date('disbursed_on');
            $table->string('payment_method');
            $table->decimal('amount', 10, 2)->nullable(); // For individual payment amount
            $table->string('batch_id')->nullable(); // To group bulk payments together
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('salary_payments');
    }
};
