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
        Schema::table('transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('crop_id')->nullable()->after('related_entity_id');
            $table->unsignedBigInteger('livestock_id')->nullable()->after('crop_id');
            $table->unsignedBigInteger('supplier_id')->nullable()->after('livestock_id');
            $table->unsignedBigInteger('customer_id')->nullable()->after('supplier_id');
            $table->decimal('quantity', 12, 2)->nullable()->after('customer_id');
            $table->string('unit')->nullable()->after('quantity');
            $table->string('receipt_url')->nullable()->after('description');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn([
                'crop_id',
                'livestock_id',
                'supplier_id',
                'customer_id',
                'quantity',
                'unit',
                'receipt_url',
            ]);
        });
    }
};
