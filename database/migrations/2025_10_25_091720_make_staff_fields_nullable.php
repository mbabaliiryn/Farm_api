<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Get all FK constraints on the `staff` table
        $foreignKeys = DB::select("
            SELECT CONSTRAINT_NAME 
            FROM INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS 
            WHERE CONSTRAINT_SCHEMA = DATABASE() 
              AND TABLE_NAME = 'staff';
        ");

        // Drop only actual foreign keys (not unique constraints)
        foreach ($foreignKeys as $fk) {
            DB::statement("ALTER TABLE staff DROP FOREIGN KEY `$fk->CONSTRAINT_NAME`;");
        }

        Schema::table('staff', function (Blueprint $table) {
            // Make fields nullable safely
            if (Schema::hasColumn('staff', 'first_name')) {
                $table->string('first_name')->nullable()->change();
            }
            if (Schema::hasColumn('staff', 'last_name')) {
                $table->string('last_name')->nullable()->change();
            }
            if (Schema::hasColumn('staff', 'role')) {
                $table->string('role')->default('worker')->change();
            }
            if (Schema::hasColumn('staff', 'contact')) {
                $table->string('contact')->nullable()->change();
            }
            if (Schema::hasColumn('staff', 'employee_id')) {
                $table->unsignedBigInteger('employee_id')->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            if (Schema::hasColumn('staff', 'first_name')) {
                $table->string('first_name')->nullable(false)->change();
            }
            if (Schema::hasColumn('staff', 'last_name')) {
                $table->string('last_name')->nullable(false)->change();
            }
            if (Schema::hasColumn('staff', 'role')) {
                $table->string('role')->nullable()->default(null)->change();
            }
            if (Schema::hasColumn('staff', 'contact')) {
                $table->string('contact')->nullable(false)->change();
            }
            if (Schema::hasColumn('staff', 'employee_id')) {
                $table->unsignedBigInteger('employee_id')->nullable(false)->change();
            }
        });
    }
};
