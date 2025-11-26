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
        Schema::table('tasks', function (Blueprint $table) {
             // Add task type field
            $table->enum('task_type', ['Feeding', 'Medical', 'Maintenance', 'Other'])
                  ->nullable()
                  ->after('completed_at');

            // Optional foreign keys
            $table->unsignedBigInteger('livestock_id')->nullable()->after('task_type');
            $table->unsignedBigInteger('field_id')->nullable()->after('livestock_id');
            $table->unsignedBigInteger('equipment_id')->nullable()->after('field_id');

            // Notes field
            $table->text('notes')->nullable()->after('equipment_id');

            // Start date field
            $table->date('start_date')->nullable()->after('notes');

            // If you want FK constraints (optional)
            // $table->foreign('livestock_id')->references('id')->on('livestock')->onDelete('set null');
            // $table->foreign('field_id')->references('id')->on('fields')->onDelete('set null');
            // $table->foreign('equipment_id')->references('id')->on('equipment')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            //
        });
    }
};
