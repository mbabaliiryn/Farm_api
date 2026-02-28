<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->string('name');
            $table->enum('type', ['vaccine', 'antibiotic', 'anti-inflammatory', 'antiparasitic', 'hormone', 'vitamin', 'other'])->default('other');
            $table->string('dosage')->nullable();
            $table->integer('withdrawal_period_days')->default(0)->comment('Days before animal products can be consumed');
            $table->string('manufacturer')->nullable();
            $table->string('batch_number')->nullable();
            $table->date('expiry_date')->nullable();
            $table->decimal('quantity', 10, 2)->default(0);
            $table->string('unit')->nullable()->comment('ml, tablets, doses, etc');
            $table->decimal('cost_per_unit', 10, 2)->nullable();
            $table->text('storage_requirements')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('business_id')->references('id')->on('businesses')->onDelete('cascade');
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medications');
    }
};
