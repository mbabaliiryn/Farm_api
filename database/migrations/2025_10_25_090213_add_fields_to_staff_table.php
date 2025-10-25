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
        Schema::table('staff', function (Blueprint $table) {
            //
             $table->string('first_name')->after('id');
            $table->string('last_name')->after('first_name');
            $table->string('role')->default('worker')->after('last_name');
            $table->string('contact')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            //
        $table->dropColumn(['first_name', 'last_name', 'role', 'contact']);

        });
    }
};
