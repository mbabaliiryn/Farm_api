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

        foreach ($tables as $table_name) {
            Schema::table($table_name, function (Blueprint $table) use ($table_name) {
                if (!Schema::hasColumn($table_name, 'business_id')) {
                    $table->unsignedBigInteger('business_id')->nullable()->after('id');
                    $table->index('business_id'); 
                }
                
                if (!Schema::hasColumn($table_name, 'branch_id')) {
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
        //
    }
};
