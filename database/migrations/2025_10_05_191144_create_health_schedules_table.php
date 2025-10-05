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
        Schema::create('health_schedules', function (Blueprint $table) {
              $table->id();
            $table->enum('type', ['vaccination', 'deworming', 'checkup']);
            $table->date('scheduled_date');
            $table->json('animal_ids');
            $table->string('medication')->nullable();
            $table->enum('status', ['pending', 'completed', 'missed'])->default('pending');
            $table->text('notes')->nullable();
            $table->date('completed_date')->nullable();
            $table->foreignId('administered_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('health_schedules');
    }
};
