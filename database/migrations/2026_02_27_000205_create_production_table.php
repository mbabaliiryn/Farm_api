<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('animal_id')->nullable();
            $table->string('production_type'); // milk, eggs, wool, honey
            $table->date('date');
            $table->decimal('quantity', 10, 2);
            $table->string('unit'); // litres, dozens, kg
            $table->string('quality_grade')->nullable();
            $table->decimal('sold_quantity', 10, 2)->default(0);
            $table->decimal('price_per_unit', 10, 2)->nullable();
            $table->decimal('revenue', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->timestamps();

            $table->foreign('business_id')->references('id')->on('businesses')->onDelete('cascade');
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
            $table->foreign('animal_id')->references('id')->on('livestocks')->onDelete('set null');
            $table->foreign('recorded_by')->references('id')->on('users')->onDelete('set null');
            
            $table->index(['business_id', 'date']);
            $table->index(['production_type', 'date']);
            $table->index(['animal_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production');
    }
};
