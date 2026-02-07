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
            'invoices'
        ];

        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                if (!Schema::hasColumn($table->getTable(), 'business_id')) {
                    $table->unsignedBigInteger('business_id')->nullable()->after('id');
                    // We can add index for performance
                    $table->index('business_id');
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
            'invoices'
        ];

        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                if (Schema::hasColumn($table->getTable(), 'business_id')) {
                    $table->dropColumn('business_id');
                }
            });
        }
    }
};
