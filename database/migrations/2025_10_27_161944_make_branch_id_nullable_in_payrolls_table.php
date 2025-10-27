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
            // Drop foreign key constraint
            $table->dropForeign(['branch_id']);

            // Modify column to be nullable
            $table->unsignedBigInteger('branch_id')->nullable()->change();

            // Re-add foreign key constraint
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payrolls', function (Blueprint $table) {
            // Drop foreign key constraint
            $table->dropForeign(['branch_id']);

            // Revert column to not nullable
            $table->unsignedBigInteger('branch_id')->nullable(false)->change();

            // Re-add foreign key constraint
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
        });
    }
};
