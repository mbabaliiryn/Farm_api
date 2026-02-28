<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add valuation_method column to inventory table
        if (Schema::hasTable('inventory')) {
            Schema::table('inventory', function (Blueprint $table) {
                if (!Schema::hasColumn('inventory', 'valuation_method')) {
                    $table->enum('valuation_method', ['FIFO', 'LIFO'])->default('FIFO')->after('expiry_date');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('inventory')) {
            Schema::table('inventory', function (Blueprint $table) {
                if (Schema::hasColumn('inventory', 'valuation_method')) {
                    $table->dropColumn('valuation_method');
                }
            });
        }
    }
};
