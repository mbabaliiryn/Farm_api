<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('batches')) {
            Schema::table('batches', function (Blueprint $table) {
                if (!Schema::hasColumn('batches', 'branch_id')) {
                    $table->unsignedBigInteger('branch_id')->nullable()->after('business_id');
                    $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
                }
                
                if (!Schema::hasColumn('batches', 'start_date')) {
                    $table->date('start_date')->nullable()->after('description');
                }
                
                if (!Schema::hasColumn('batches', 'end_date')) {
                    $table->date('end_date')->nullable()->after('start_date');
                }
                
                if (!Schema::hasColumn('batches', 'status')) {
                    $table->enum('status', ['active', 'completed', 'archived'])->default('active')->after('end_date');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('batches')) {
            Schema::table('batches', function (Blueprint $table) {
                if (Schema::hasColumn('batches', 'branch_id')) {
                    $table->dropForeign(['branch_id']);
                    $table->dropColumn('branch_id');
                }
                if (Schema::hasColumn('batches', 'start_date')) {
                    $table->dropColumn('start_date');
                }
                if (Schema::hasColumn('batches', 'end_date')) {
                    $table->dropColumn('end_date');
                }
                if (Schema::hasColumn('batches', 'status')) {
                    $table->dropColumn('status');
                }
            });
        }
    }
};
