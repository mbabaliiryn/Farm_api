<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('salary_advance_payments', function (Blueprint $table) {
            $table->id();

            // ✅ Reference employees table instead of staff
            $table->foreignId('staff_id')
                ->constrained('employees')
                ->onDelete('cascade');

            $table->decimal('amount', 10, 2);
            $table->date('advance_date');
            $table->text('reason')->nullable();
            $table->integer('repayment_months')->nullable();
            $table->decimal('monthly_deduction', 10, 2)->default(0);
            $table->enum('status', ['pending', 'approved', 'rejected', 'completed'])->default('pending');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('staff_advances');
    }
};
