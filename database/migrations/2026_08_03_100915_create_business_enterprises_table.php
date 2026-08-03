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
        Schema::create('business_enterprises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->onDelete('cascade');
            $table->enum('enterprise_type', ['crop', 'livestock', 'poultry']);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            // A business should only have one active record per enterprise type
            $table->unique(['business_id', 'enterprise_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('business_enterprises');
    }
};
