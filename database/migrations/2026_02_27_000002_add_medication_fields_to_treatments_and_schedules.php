<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Check if treatments table exists
        if (Schema::hasTable('treatments')) {
            Schema::table('treatments', function (Blueprint $table) {
                if (!Schema::hasColumn('treatments', 'medication_id')) {
                    $table->unsignedBigInteger('medication_id')->nullable()->after('medication');
                }
                if (!Schema::hasColumn('treatments', 'withdrawal_end_date')) {
                    $table->date('withdrawal_end_date')->nullable()->after('follow_up_date');
                }
                
                // Add foreign key if medication_id was added
                if (!Schema::hasColumn('treatments', 'medication_id')) {
                    $table->foreign('medication_id')->references('id')->on('medications')->onDelete('set null');
                }
            });
        }

        // Check if health_schedules table exists
        if (Schema::hasTable('health_schedules')) {
            Schema::table('health_schedules', function (Blueprint $table) {
                if (!Schema::hasColumn('health_schedules', 'medication_id')) {
                    $table->unsignedBigInteger('medication_id')->nullable()->after('medication');
                    $table->foreign('medication_id')->references('id')->on('medications')->onDelete('set null');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('treatments')) {
            Schema::table('treatments', function (Blueprint $table) {
                if (Schema::hasColumn('treatments', 'medication_id')) {
                    $table->dropForeign(['medication_id']);
                    $table->dropColumn('medication_id');
                }
                if (Schema::hasColumn('treatments', 'withdrawal_end_date')) {
                    $table->dropColumn('withdrawal_end_date');
                }
            });
        }

        if (Schema::hasTable('health_schedules')) {
            Schema::table('health_schedules', function (Blueprint $table) {
                if (Schema::hasColumn('health_schedules', 'medication_id')) {
                    $table->dropForeign(['medication_id']);
                    $table->dropColumn('medication_id');
                }
            });
        }
    }
};
