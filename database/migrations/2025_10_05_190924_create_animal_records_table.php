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
        Schema::create('animal_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->nullable()->constrained('livestocks')->onDelete('cascade');
            $table->enum('type', ['health', 'breeding', 'growth', 'weight']);
            $table->date('date');
            $table->json('details')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('animal_records');
    }
};
