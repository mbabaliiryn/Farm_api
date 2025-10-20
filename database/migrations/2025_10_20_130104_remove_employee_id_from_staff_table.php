<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Check if column exists first
        if (Schema::hasColumn('staff', 'employee_id')) {
            // Attempt to find any foreign key constraint name for this column and drop it
            try {
                $dbName = env('DB_DATABASE');
                $constraints = DB::select(
                    'SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
                    [$dbName, 'staff', 'employee_id']
                );

                foreach ($constraints as $c) {
                    $constraintName = $c->CONSTRAINT_NAME ?? $c->constraint_name ?? null;
                    if ($constraintName) {
                        DB::statement("ALTER TABLE `staff` DROP FOREIGN KEY `{$constraintName}`");
                    }
                }
            } catch (\Exception $e) {
                // ignore any error while attempting to drop FK
            }

            // Now drop the column inside the schema builder if it still exists
            try {
                if (Schema::hasColumn('staff', 'employee_id')) {
                    Schema::table('staff', function (Blueprint $table) {
                        $table->dropColumn('employee_id');
                    });
                }
            } catch (\Exception $e) {
                // ignore if already removed or any other drop error
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('staff', 'employee_id')) {
            Schema::table('staff', function (Blueprint $table) {
                $table->unsignedBigInteger('employee_id')->nullable();
                $table->foreign('employee_id')
                      ->references('id')
                      ->on('employees')
                      ->onDelete('cascade');
            });
        }
    }
};
