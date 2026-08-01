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
        Schema::table('payroll', function (Blueprint $table) {
            $table->renameColumn('employee_id', 'staff_id');
            $table->renameColumn('gross_salary', 'gross_pay');
            $table->renameColumn('deductions', 'payee');
            $table->decimal('nssf', 10, 2)->nullable()->default(0);
        });

        Schema::table('payroll', function (Blueprint $table) {
            $table->decimal('gross_pay', 10, 2)->nullable()->change();
            $table->decimal('payee', 10, 2)->nullable()->change();
        });

        Schema::rename('payroll', 'payrolls');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
