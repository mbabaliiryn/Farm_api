<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'medications',
            'purchases',
            'purchase_items',
            'stock_movements',
            'income',
            'expenses',
            'assets',
            'asset_depreciations',
            'profit_loss',
            'production',
            'animal_records',
            'feeds',
            'feed_consumption',
            'health_schedules',
            'treatments',
            'transactions',
            'invoices',
            'staff_positions',
            'staff_salaries',
            'staff_advances',
            'allowance_payments',
            'salary_advance_payments',
            'salary_payments',
            'settings',
        ];

        foreach ($tables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'user_id')) {
                    $table->unsignedBigInteger('user_id')->nullable()->after('id');
                }
                if (!Schema::hasColumn($tableName, 'business_id')) {
                    $table->unsignedBigInteger('business_id')->nullable()->after('user_id');
                }
                if (!Schema::hasColumn($tableName, 'branch_id')) {
                    $table->unsignedBigInteger('branch_id')->nullable()->after('business_id');
                }
            });
        }
    }

    public function down(): void
    {
        $tables = [
            'medications',
            'purchases',
            'purchase_items',
            'stock_movements',
            'income',
            'expenses',
            'assets',
            'asset_depreciations',
            'profit_loss',
            'production',
            'animal_records',
            'feeds',
            'feed_consumption',
            'health_schedules',
            'treatments',
            'transactions',
            'invoices',
            'staff_positions',
            'staff_salaries',
            'staff_advances',
            'allowance_payments',
            'salary_advance_payments',
            'salary_payments',
            'settings',
        ];

        foreach ($tables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $dropColumns = [];
                if (Schema::hasColumn($tableName, 'branch_id')) {
                    $dropColumns[] = 'branch_id';
                }
                if (Schema::hasColumn($tableName, 'business_id')) {
                    $dropColumns[] = 'business_id';
                }
                if (Schema::hasColumn($tableName, 'user_id')) {
                    $dropColumns[] = 'user_id';
                }

                if (!empty($dropColumns)) {
                    $table->dropColumn($dropColumns);
                }
            });
        }
    }
};
