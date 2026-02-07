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
        Schema::table('feeds', function (Blueprint $table) {
            $table->unsignedBigInteger('supplier_id')->nullable()->after('cost_per_unit');
            $table->string('batch_number')->nullable()->after('supplier_id');
            $table->date('expiry_date')->nullable()->after('batch_number');
            $table->text('description')->nullable()->after('expiry_date');

            $table->foreign('supplier_id')->references('id')->on('suppliers')->onDelete('set null');
            $table->index('supplier_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('feeds', function (Blueprint $table) {
            $table->dropForeign(['supplier_id']);
            $table->dropColumn(['supplier_id', 'batch_number', 'expiry_date', 'description']);
        });
    }
};
