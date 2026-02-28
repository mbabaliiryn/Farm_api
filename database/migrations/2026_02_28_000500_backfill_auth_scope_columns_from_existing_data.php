<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        $defaultUser = DB::table('users')
            ->select(['id', 'business_id', 'branch_id'])
            ->orderBy('id')
            ->first();

        if (!$defaultUser) {
            return;
        }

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

        $sourceUserColumns = [
            'recorded_by',
            'received_by',
            'performed_by',
            'generated_by',
            'administered_by',
        ];

        foreach ($tables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            $hasUser = Schema::hasColumn($tableName, 'user_id');
            $hasBusiness = Schema::hasColumn($tableName, 'business_id');
            $hasBranch = Schema::hasColumn($tableName, 'branch_id');

            if (!$hasUser && !$hasBusiness && !$hasBranch) {
                continue;
            }

            if ($hasUser) {
                foreach ($sourceUserColumns as $sourceColumn) {
                    if (!Schema::hasColumn($tableName, $sourceColumn)) {
                        continue;
                    }

                    DB::table($tableName)
                        ->whereNull('user_id')
                        ->whereNotNull($sourceColumn)
                        ->update(['user_id' => DB::raw($sourceColumn)]);
                }

                if ($hasBusiness && $hasBranch) {
                    DB::statement(
                        "UPDATE `{$tableName}` t
                         SET t.user_id = (
                            SELECT u.id
                            FROM users u
                            WHERE u.business_id = t.business_id
                              AND u.branch_id = t.branch_id
                            ORDER BY u.id
                            LIMIT 1
                         )
                         WHERE t.user_id IS NULL
                           AND t.business_id IS NOT NULL
                           AND t.branch_id IS NOT NULL"
                    );
                }
            }

            if ($hasUser && ($hasBusiness || $hasBranch)) {
                if ($hasBusiness && $hasBranch) {
                    DB::statement(
                        "UPDATE `{$tableName}` t
                         JOIN users u ON t.user_id = u.id
                         SET
                            t.business_id = COALESCE(t.business_id, u.business_id),
                            t.branch_id = COALESCE(t.branch_id, u.branch_id)
                         WHERE t.user_id IS NOT NULL
                           AND (t.business_id IS NULL OR t.branch_id IS NULL)"
                    );
                } elseif ($hasBusiness) {
                    DB::statement(
                        "UPDATE `{$tableName}` t
                         JOIN users u ON t.user_id = u.id
                         SET t.business_id = COALESCE(t.business_id, u.business_id)
                         WHERE t.user_id IS NOT NULL
                           AND t.business_id IS NULL"
                    );
                } elseif ($hasBranch) {
                    DB::statement(
                        "UPDATE `{$tableName}` t
                         JOIN users u ON t.user_id = u.id
                         SET t.branch_id = COALESCE(t.branch_id, u.branch_id)
                         WHERE t.user_id IS NOT NULL
                           AND t.branch_id IS NULL"
                    );
                }
            }

            $setParts = [];
            $whereParts = [];

            if ($hasUser) {
                $setParts[] = 't.user_id = COALESCE(t.user_id, ' . (int) $defaultUser->id . ')';
                $whereParts[] = 't.user_id IS NULL';
            }
            if ($hasBusiness) {
                $businessValue = is_null($defaultUser->business_id) ? 'NULL' : (string) ((int) $defaultUser->business_id);
                $setParts[] = 't.business_id = COALESCE(t.business_id, ' . $businessValue . ')';
                $whereParts[] = 't.business_id IS NULL';
            }
            if ($hasBranch) {
                $branchValue = is_null($defaultUser->branch_id) ? 'NULL' : (string) ((int) $defaultUser->branch_id);
                $setParts[] = 't.branch_id = COALESCE(t.branch_id, ' . $branchValue . ')';
                $whereParts[] = 't.branch_id IS NULL';
            }

            if (!empty($setParts) && !empty($whereParts)) {
                DB::statement(
                    'UPDATE `' . $tableName . '` t SET ' . implode(', ', $setParts) . ' WHERE ' . implode(' OR ', $whereParts)
                );
            }
        }
    }

    public function down(): void
    {
        // Intentionally no-op: backfilled data should be preserved.
    }
};
