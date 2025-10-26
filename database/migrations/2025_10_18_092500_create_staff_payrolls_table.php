<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Branch;
use App\Models\Business;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payrolls', function (Blueprint $table) {

            $table->id();
            $table->foreignId('staff_id')->constrained('employees')->onDelete('cascade');
            $table->bigInteger('gross_pay');
            $table->bigInteger('payee')->nullable();
            $table->bigInteger('nssf')->nullable();

            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('business_id')->nullable();

            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
            // $table->foreign('business_id')->references('id')->on('businesses')->onDelete('cascade');

            $table->integer('user_id');
            $table->boolean('status')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_payrolls');
    }
};
