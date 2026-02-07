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
            // Update enums using raw SQL for MySQL
            \DB::statement("ALTER TABLE tasks MODIFY COLUMN priority ENUM('low', 'medium', 'high', 'critical', 'urgent') DEFAULT 'medium'");
            \DB::statement("ALTER TABLE tasks MODIFY COLUMN status ENUM('pending', 'in-progress', 'completed', 'on-hold', 'cancelled') DEFAULT 'pending'");
            
            // task_type might not exist if 2025_11_25_085242_add_extra_fields_to_tasks_table.php hasn't run, 
            // but assuming it exists from the error message.
            \DB::statement("ALTER TABLE tasks MODIFY COLUMN task_type ENUM('Feeding', 'Medical', 'Maintenance', 'Cleaning', 'Harvesting', 'Other')");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            \DB::statement("ALTER TABLE tasks MODIFY COLUMN priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium'");
            \DB::statement("ALTER TABLE tasks MODIFY COLUMN status ENUM('pending', 'in-progress', 'completed', 'cancelled') DEFAULT 'pending'");
            \DB::statement("ALTER TABLE tasks MODIFY COLUMN task_type ENUM('Feeding', 'Medical', 'Maintenance', 'Other')");
        });
    }
};
