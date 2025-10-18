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
        Schema::table('payrolls', function (Blueprint $table) {
            $table->foreignId('staff_id')->nullable()->after('employee_id')->constrained('staff')->onDelete('cascade');
            $table->decimal('gross_pay', 10, 2)->after('base_salary');
            $table->decimal('payee', 10, 2)->default(0)->after('gross_pay'); // Tax
            $table->decimal('nssf', 10, 2)->default(0)->after('payee'); // Social Security
            $table->foreignId('user_id')->nullable()->after('status')->constrained('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payrolls', function (Blueprint $table) {
            $table->dropForeign(['staff_id']);
            $table->dropColumn('staff_id');
            $table->dropColumn('gross_pay');
            $table->dropColumn('payee');
            $table->dropColumn('nssf');
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });
    }
};
