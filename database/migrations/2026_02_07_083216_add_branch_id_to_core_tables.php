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
        $tables = [
            'locations',
            'livestocks',
            'feeds',
            'inventories',
            'tasks',
            'transactions',
            'invoices',
            'treatments'
        ];

        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                if (!Schema::hasColumn($table->getTable(), 'branch_id')) {
                    $table->unsignedBigInteger('branch_id')->nullable()->after('business_id');
                    $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
                    $table->index('branch_id');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'locations',
            'livestocks',
            'feeds',
            'inventories',
            'tasks',
            'transactions',
            'invoices',
            'treatments'
        ];

        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                if (Schema::hasColumn($table->getTable(), 'branch_id')) {
                    $table->dropForeign(['branch_id']);
                    $table->dropColumn('branch_id');
                }
            });
        }
    }
};
