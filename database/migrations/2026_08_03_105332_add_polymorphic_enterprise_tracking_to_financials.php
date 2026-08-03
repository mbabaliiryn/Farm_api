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
        $tables = ['income', 'expenses', 'inventory', 'tasks'];
        
        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                if (!Schema::hasColumn($table->getTable(), 'enterprise_type')) {
                    $table->string('enterprise_type')->nullable()->after('branch_id')
                          ->comment('e.g., crop, livestock, poultry - for broad filtering');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = ['income', 'expenses', 'inventory', 'tasks'];
        
        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                if (Schema::hasColumn($table->getTable(), 'enterprise_type')) {
                    $table->dropColumn('enterprise_type');
                }
            });
        }
    }
};
