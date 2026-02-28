<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('animal_records')) {
            Schema::create('animal_records', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('business_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->unsignedBigInteger('animal_id');
                $table->string('type');
                $table->date('date');
                $table->json('details')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->timestamps();

                $table->index(['business_id', 'branch_id']);
                $table->index(['animal_id', 'date']);
            });
        }

        if (!Schema::hasTable('feeds')) {
            Schema::create('feeds', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('business_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->string('name');
                $table->string('type')->nullable();
                $table->decimal('quantity', 12, 2)->default(0);
                $table->string('unit')->nullable();
                $table->decimal('cost_per_unit', 12, 2)->nullable();
                $table->string('supplier')->nullable();
                $table->unsignedBigInteger('supplier_id')->nullable();
                $table->string('batch_number')->nullable();
                $table->date('expiry_date')->nullable();
                $table->text('description')->nullable();
                $table->decimal('reorder_level', 12, 2)->nullable();
                $table->date('last_restocked')->nullable();
                $table->timestamps();

                $table->index(['business_id', 'branch_id']);
                $table->index('supplier_id');
            });
        }

        if (!Schema::hasTable('feed_consumption')) {
            Schema::create('feed_consumption', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('business_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->date('date');
                $table->unsignedBigInteger('feed_id');
                $table->decimal('quantity', 12, 2);
                $table->string('animal_group')->nullable();
                $table->json('animal_ids')->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->timestamps();

                $table->index(['business_id', 'branch_id', 'date']);
                $table->index(['feed_id', 'date']);
            });
        }

        if (!Schema::hasTable('health_schedules')) {
            Schema::create('health_schedules', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('business_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->string('type');
                $table->date('scheduled_date')->nullable();
                $table->unsignedBigInteger('animal_id')->nullable();
                $table->json('animal_ids')->nullable();
                $table->string('medication')->nullable();
                $table->unsignedBigInteger('medication_id')->nullable();
                $table->string('status')->default('pending');
                $table->text('notes')->nullable();
                $table->date('completed_date')->nullable();
                $table->unsignedBigInteger('administered_by')->nullable();
                $table->string('species')->nullable();
                $table->string('condition')->nullable();
                $table->string('tag_id')->nullable();
                $table->date('date')->nullable();
                $table->string('treatment')->nullable();
                $table->timestamps();

                $table->index(['business_id', 'branch_id', 'scheduled_date']);
            });
        }

        if (!Schema::hasTable('treatments')) {
            Schema::create('treatments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('business_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->unsignedBigInteger('animal_id');
                $table->date('date');
                $table->string('diagnosis')->nullable();
                $table->string('treatment');
                $table->string('medication')->nullable();
                $table->unsignedBigInteger('medication_id')->nullable();
                $table->string('dosage')->nullable();
                $table->decimal('cost', 12, 2)->nullable();
                $table->string('veterinarian')->nullable();
                $table->date('follow_up_date')->nullable();
                $table->unsignedBigInteger('administered_by')->nullable();
                $table->text('notes')->nullable();
                $table->string('status')->nullable();
                $table->string('condition')->nullable();
                $table->date('withdrawal_end_date')->nullable();
                $table->timestamps();

                $table->index(['business_id', 'branch_id', 'date']);
                $table->index('animal_id');
            });
        }

        if (!Schema::hasTable('transactions')) {
            Schema::create('transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('business_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->date('date')->nullable();
                $table->string('type')->nullable();
                $table->string('category')->nullable();
                $table->decimal('amount', 14, 2)->nullable();
                $table->decimal('amount_in', 14, 2)->nullable();
                $table->decimal('amount_out', 14, 2)->nullable();
                $table->text('description')->nullable();
                $table->string('payment_method')->nullable();
                $table->string('reference')->nullable();
                $table->string('related_entity_type')->nullable();
                $table->unsignedBigInteger('related_entity_id')->nullable();
                $table->unsignedBigInteger('tId')->nullable();
                $table->timestamps();

                $table->index(['business_id', 'branch_id', 'date']);
                $table->index('type');
                $table->index('category');
            });
        }

        if (!Schema::hasTable('invoices')) {
            Schema::create('invoices', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('business_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->string('invoice_number')->unique();
                $table->date('date')->nullable();
                $table->string('customer_name');
                $table->string('customer_contact')->nullable();
                $table->json('items');
                $table->decimal('subtotal', 14, 2);
                $table->decimal('tax', 14, 2)->nullable();
                $table->decimal('total', 14, 2);
                $table->string('status')->default('pending');
                $table->date('payment_date')->nullable();
                $table->date('due_date')->nullable();
                $table->timestamps();

                $table->index(['business_id', 'branch_id', 'date']);
                $table->index('status');
            });
        }

        if (!Schema::hasTable('staff_positions')) {
            Schema::create('staff_positions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('business_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->string('title');
                $table->string('department')->nullable();
                $table->text('description')->nullable();
                $table->decimal('base_salary', 12, 2)->nullable();
                $table->string('status')->default('active');
                $table->timestamps();

                $table->index(['business_id', 'branch_id']);
            });
        }

        if (!Schema::hasTable('staff_salaries')) {
            Schema::create('staff_salaries', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('business_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->unsignedBigInteger('staff_id');
                $table->decimal('basic_salary', 12, 2)->default(0);
                $table->decimal('allowances', 12, 2)->default(0);
                $table->decimal('deductions', 12, 2)->default(0);
                $table->decimal('net_salary', 12, 2)->default(0);
                $table->string('month')->nullable();
                $table->string('status')->default('active');
                $table->timestamps();

                $table->index(['business_id', 'branch_id']);
                $table->index('staff_id');
            });
        }

        if (!Schema::hasTable('staff_advances')) {
            Schema::create('staff_advances', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('business_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->unsignedBigInteger('staff_id');
                $table->decimal('amount', 12, 2);
                $table->date('advance_date')->nullable();
                $table->text('reason')->nullable();
                $table->unsignedInteger('repayment_months')->nullable();
                $table->decimal('monthly_deduction', 12, 2)->nullable();
                $table->string('status')->default('active');
                $table->timestamps();

                $table->index(['business_id', 'branch_id']);
                $table->index('staff_id');
            });
        }

        if (!Schema::hasTable('allowance_payments')) {
            Schema::create('allowance_payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('business_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->unsignedBigInteger('staff_id');
                $table->decimal('amount_disbursed', 12, 2);
                $table->date('month_year')->nullable();
                $table->date('disbursed_on')->nullable();
                $table->string('payment_method')->nullable();
                $table->timestamps();

                $table->index(['business_id', 'branch_id']);
                $table->index('staff_id');
            });
        }

        if (!Schema::hasTable('salary_advance_payments')) {
            Schema::create('salary_advance_payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('staff_id');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('business_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->date('month_year')->nullable();
                $table->decimal('amount', 12, 2)->default(0);
                $table->string('status')->default('Active');
                $table->date('date')->nullable();
                $table->string('payment_mode')->nullable();
                $table->timestamps();

                $table->index(['staff_id', 'month_year']);
                $table->index(['business_id', 'branch_id']);
            });
        }

        if (!Schema::hasTable('salary_payments')) {
            Schema::create('salary_payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('staff_id');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('business_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->date('month_year')->nullable();
                $table->decimal('amount_paid', 12, 2)->default(0);
                $table->string('payment_mode')->nullable();
                $table->date('date')->nullable();
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamps();

                $table->index(['staff_id', 'month_year']);
                $table->index(['business_id', 'branch_id']);
            });
        }

        if (!Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('business_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->string('farm_name')->nullable();
                $table->string('currency', 10)->nullable();
                $table->string('timezone', 100)->nullable();
                $table->json('notifications')->nullable();
                $table->json('preferences')->nullable();
                $table->timestamps();

                $table->index('user_id');
                $table->index(['business_id', 'branch_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('salary_payments');
        Schema::dropIfExists('salary_advance_payments');
        Schema::dropIfExists('allowance_payments');
        Schema::dropIfExists('staff_advances');
        Schema::dropIfExists('staff_salaries');
        Schema::dropIfExists('staff_positions');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('treatments');
        Schema::dropIfExists('health_schedules');
        Schema::dropIfExists('feed_consumption');
        Schema::dropIfExists('feeds');
        Schema::dropIfExists('animal_records');
    }
};
