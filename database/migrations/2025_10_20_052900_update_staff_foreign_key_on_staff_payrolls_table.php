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
         Schema::table('staff_payrolls', function (Blueprint $table) {
            // Drop the old foreign key first
            $table->dropForeign(['staff_id']);

            // Add the new foreign key constraint
            $table->foreign('staff_id')->references('id')->on('staff')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {

        Schema::table('staff_payrolls', function (Blueprint $table) {
            // Revert back to referencing employees
            $table->dropForeign(['staff_id']);
            $table->foreign('staff_id')->references('id')->on('employees')->onDelete('cascade');
        });
    }
};
