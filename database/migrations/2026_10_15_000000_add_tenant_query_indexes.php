<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'employees',
            'attendance',
            'payroll',
            'staff',
            'staff_positions',
            'staff_salaries',
            'staff_advances',
            'allowance_payments',
            'salary_advance_payments',
            'salary_payments',
            'settings',
            'alerts',
        ];

        foreach ($tables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            $indexes = collect(Schema::getIndexes($tableName))
                ->pluck('columns')
                ->map(fn (array $columns) => implode(',', $columns))
                ->all();

            Schema::table($tableName, function (Blueprint $table) use ($tableName, $indexes) {
                if (Schema::hasColumn($tableName, 'business_id')
                    && Schema::hasColumn($tableName, 'branch_id')
                    && !in_array('business_id,branch_id', $indexes, true)) {
                    $table->index(['business_id', 'branch_id'], "{$tableName}_tenant_index");
                }
            });
        }

        if (Schema::hasTable('attendance')) {
            $indexes = collect(Schema::getIndexes('attendance'))
                ->pluck('columns')
                ->map(fn (array $columns) => implode(',', $columns))
                ->all();

            if (!in_array('employee_id', $indexes, true)) {
                Schema::table('attendance', function (Blueprint $table) {
                    $table->index('employee_id', 'attendance_employee_id_index');
                });
            }
        }

        if (Schema::hasTable('payroll')) {
            $indexes = collect(Schema::getIndexes('payroll'))
                ->pluck('columns')
                ->map(fn (array $columns) => implode(',', $columns))
                ->all();

            if (!in_array('employee_id', $indexes, true)) {
                Schema::table('payroll', function (Blueprint $table) {
                    $table->index('employee_id', 'payroll_employee_id_index');
                });
            }
        }
    }

    public function down(): void
    {
        $indexes = [
            'employees' => ['employees_tenant_index'],
            'attendance' => ['attendance_tenant_index', 'attendance_employee_id_index'],
            'payroll' => ['payroll_tenant_index', 'payroll_employee_id_index'],
            'staff' => ['staff_tenant_index'],
            'staff_positions' => ['staff_positions_tenant_index'],
            'staff_salaries' => ['staff_salaries_tenant_index'],
            'staff_advances' => ['staff_advances_tenant_index'],
            'allowance_payments' => ['allowance_payments_tenant_index'],
            'salary_advance_payments' => ['salary_advance_payments_tenant_index'],
            'salary_payments' => ['salary_payments_tenant_index'],
            'settings' => ['settings_tenant_index'],
            'alerts' => ['alerts_tenant_index'],
        ];

        foreach ($indexes as $tableName => $tableIndexes) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            foreach ($tableIndexes as $index) {
                if (collect(Schema::getIndexes($tableName))->contains('name', $index)) {
                    Schema::table($tableName, function (Blueprint $table) use ($index) {
                        $table->dropIndex($index);
                    });
                }
            }
        }
    }
};
