<?php

use App\Enums\AppointmentStatus;
use App\Enums\JobOrderStatus;
use App\Enums\QuotationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->string('appointment_number', 32)->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('bay_id')->constrained('bays')->restrictOnDelete();
            $table->dateTime('scheduled_start');
            $table->dateTime('scheduled_end');
            $table->string('status', 24)->default(AppointmentStatus::Scheduled->value);
            $table->text('concern');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['bay_id', 'scheduled_start', 'scheduled_end', 'status'], 'idx_bay_slot_status');
        });

        Schema::create('inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->unsignedInteger('odometer');
            $table->string('fuel_level', 24);
            $table->text('customer_concern');
            $table->text('condition_notes')->nullable();
            $table->boolean('valuables_acknowledged')->default(false);
            $table->json('photo_paths')->nullable();
            $table->foreignId('inspected_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('inspected_at');
            $table->timestamps();

            $table->index(['vehicle_id', 'inspected_at']);
        });

        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->string('quote_number', 32);
            $table->unsignedSmallInteger('version')->default(1);
            $table->foreignId('parent_quotation_id')->nullable()->constrained('quotations')->restrictOnDelete();
            $table->unsignedBigInteger('job_order_id')->nullable()->index();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('inspection_id')->nullable()->constrained('inspections')->restrictOnDelete();
            $table->string('status', 28)->default(QuotationStatus::Draft->value);
            $table->date('valid_until')->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2)->default(0);
            $table->string('approval_method', 32)->nullable();
            $table->string('approved_by_contact')->nullable();
            $table->foreignId('approval_recorded_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_notes')->nullable();
            $table->text('exclusions')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['quote_number', 'version']);
            $table->index(['status', 'customer_id']);
        });

        Schema::create('quotation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained('quotations')->cascadeOnDelete();
            $table->string('item_type', 16); // labor | part
            $table->foreignId('service_id')->nullable()->constrained('services')->restrictOnDelete();
            $table->foreignId('part_id')->nullable()->constrained('parts')->restrictOnDelete();
            $table->string('description');
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->boolean('is_taxable')->default(true);
            $table->decimal('line_total', 12, 2);
            $table->string('approval_status', 16)->default('pending'); // pending | approved | declined
            $table->timestamps();
        });

        Schema::create('job_orders', function (Blueprint $table) {
            $table->id();
            $table->string('jo_number', 32)->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('quotation_id')->constrained('quotations')->restrictOnDelete();
            $table->foreignId('inspection_id')->nullable()->constrained('inspections')->restrictOnDelete();
            $table->string('status', 32)->default(JobOrderStatus::ApprovedReady->value);
            $table->string('priority', 16)->default('normal');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('vehicle_id');
        });

        Schema::create('diagnoses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspection_id')->constrained('inspections')->restrictOnDelete();
            $table->foreignId('job_order_id')->nullable()->constrained('job_orders')->restrictOnDelete();
            $table->foreignId('diagnosed_by')->constrained('users')->restrictOnDelete();
            $table->text('findings');
            $table->text('recommended_actions')->nullable();
            $table->timestamp('diagnosed_at');
            $table->timestamps();
        });

        Schema::create('job_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_order_id')->constrained('job_orders')->restrictOnDelete();
            $table->foreignId('quotation_item_id')->unique()->constrained('quotation_items')->restrictOnDelete();
            $table->string('item_type', 16); // labor | part
            $table->foreignId('service_id')->nullable()->constrained('services')->restrictOnDelete();
            $table->foreignId('part_id')->nullable()->constrained('parts')->restrictOnDelete();
            $table->string('description');
            $table->unsignedInteger('authorized_qty');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->boolean('is_taxable')->default(true);
            $table->decimal('line_total', 12, 2);
            $table->timestamps();
        });

        Schema::create('mechanic_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_order_id')->constrained('job_orders')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('assigned_at');
            $table->timestamp('unassigned_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'unassigned_at']);
        });

        Schema::create('repair_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_order_id')->constrained('job_orders')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('update_type', 24)->default('progress'); // progress | finding | hold
            $table->text('notes');
            $table->boolean('requires_supplementary_quote')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['job_order_id', 'created_at']);
        });

        Schema::create('quality_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_order_id')->constrained('job_orders')->restrictOnDelete();
            $table->foreignId('inspector_id')->constrained('users')->restrictOnDelete();
            $table->string('result', 16); // passed | failed
            $table->json('checklist_json')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('override_by_manager_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('inspected_at');
            $table->timestamps();

            $table->index(['job_order_id', 'inspected_at']);
        });

        Schema::create('vehicle_releases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_order_id')->unique()->constrained('job_orders')->restrictOnDelete();
            $table->foreignId('released_by')->constrained('users')->restrictOnDelete();
            $table->string('received_by_name');
            $table->string('received_by_relation', 64)->nullable();
            $table->boolean('credit_override')->default(false);
            $table->foreignId('credit_override_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('credit_override_reason')->nullable();
            $table->text('handover_notes')->nullable();
            $table->timestamp('released_at');
            $table->timestamps();
        });

        Schema::create('inventory_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_order_id')->constrained('job_orders')->restrictOnDelete();
            $table->foreignId('job_order_item_id')->constrained('job_order_items')->restrictOnDelete();
            $table->foreignId('part_id')->constrained('parts')->restrictOnDelete();
            $table->unsignedInteger('reserved_qty');
            $table->unsignedInteger('issued_qty')->default(0);
            $table->string('status', 20)->default('active'); // active | partial | fulfilled | released
            $table->timestamps();

            $table->index(['part_id', 'status']);
            $table->index('job_order_id');
        });

        Schema::create('inventory_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('part_id')->constrained('parts')->restrictOnDelete();
            $table->foreignId('job_order_id')->nullable()->constrained('job_orders')->restrictOnDelete();
            $table->foreignId('goods_receipt_id')->nullable()->constrained('goods_receipts')->restrictOnDelete();
            $table->string('movement_type', 32);
            $table->integer('qty_delta'); // signed +/- on on_hand_qty
            $table->unsignedInteger('balance_after');
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->string('reason');
            $table->foreignId('performed_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['part_id', 'created_at']);
            $table->index('job_order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_transactions');
        Schema::dropIfExists('inventory_reservations');
        Schema::dropIfExists('vehicle_releases');
        Schema::dropIfExists('quality_inspections');
        Schema::dropIfExists('repair_updates');
        Schema::dropIfExists('mechanic_assignments');
        Schema::dropIfExists('job_order_items');
        Schema::dropIfExists('diagnoses');
        Schema::dropIfExists('job_orders');
        Schema::dropIfExists('quotation_items');
        Schema::dropIfExists('quotations');
        Schema::dropIfExists('inspections');
        Schema::dropIfExists('appointments');
    }
};
