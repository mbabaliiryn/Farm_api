<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add columns to animal_health_records table
        Schema::table('animal_health_records', function (Blueprint $table) {
            $table->unsignedBigInteger('medication_id')->nullable()->after('treatment_name');
            $table->date('withdrawal_end_date')->nullable()->after('next_due_date');
            
            $table->foreign('medication_id')->references('id')->on('medications')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('animal_health_records', function (Blueprint $table) {
            $table->dropForeign(['medication_id']);
            $table->dropColumn(['medication_id', 'withdrawal_end_date']);
        });
    }
};
