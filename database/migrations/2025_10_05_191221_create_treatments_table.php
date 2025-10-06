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
        Schema::create('treatments', function (Blueprint $table) {
             $table->id();
            $table->foreignId('animal_id')->constrained('livestocks')->onDelete('cascade');
            $table->date('date');
            $table->string('diagnosis')->nullable();
            $table->text('treatment');
            $table->string('medication')->nullable();
            $table->string('dosage')->nullable();
            $table->decimal('cost', 10, 2)->nullable();
            $table->string('veterinarian')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->foreignId('administered_by')->constrained('users');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('treatments');
    }
};
