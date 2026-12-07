<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('service_appointments', function (Blueprint $table) {
            $table->id();
            $table->string('appointment_number', 40)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->dateTime('scheduled_at');
            $table->text('complaint_summary');
            $table->string('status', 30)->default('scheduled')->index();
            $table->string('source', 30)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('checked_in_at')->nullable();
            $table->timestamps();
        });

        Schema::create('service_job_cards', function (Blueprint $table) {
            $table->id();
            $table->string('job_card_number', 40)->unique();
            $table->foreignId('service_appointment_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->decimal('odometer_km', 12, 2);
            $table->decimal('battery_soc_percent', 5, 2)->nullable();
            $table->text('customer_complaint');
            $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('service_advisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 40)->default('received')->index();
            $table->dateTime('received_at');
            $table->text('diagnosis_notes')->nullable();
            $table->dateTime('repair_started_at')->nullable();
            $table->dateTime('repair_completed_at')->nullable();
            $table->string('qc_status', 30)->nullable();
            $table->text('qc_notes')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['vehicle_id', 'received_at']);
        });

        Schema::create('service_job_complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_job_card_id')->constrained()->cascadeOnDelete();
            $table->string('complaint', 1000);
            $table->string('priority', 20)->default('normal');
            $table->boolean('customer_confirmed')->default(false);
            $table->timestamps();
        });

        Schema::create('service_diagnosis_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_job_card_id')->constrained()->cascadeOnDelete();
            $table->string('system_area', 100);
            $table->string('finding', 1500);
            $table->string('severity', 20);
            $table->string('recommended_action', 1500)->nullable();
            $table->foreignId('diagnosed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('diagnosed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('service_estimate_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_job_card_id')->constrained()->cascadeOnDelete();
            $table->string('item_type', 20);
            $table->unsignedBigInteger('catalogue_item_id')->nullable();
            $table->string('description', 240);
            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_rate', 14, 2);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('tax_rate', 6, 3)->default(0);
            $table->decimal('line_total', 14, 2);
            $table->string('approval_status', 20)->default('pending')->index();
            $table->dateTime('approved_by_customer_at')->nullable();
            $table->timestamps();
        });

        Schema::create('service_labour_operations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_job_card_id')->constrained()->cascadeOnDelete();
            $table->string('operation_code', 50)->nullable();
            $table->string('description', 240);
            $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('hours', 8, 2)->default(0);
            $table->decimal('hourly_rate', 14, 2)->default(0);
            $table->decimal('amount', 14, 2)->default(0);
            $table->string('status', 20)->default('planned');
            $table->timestamps();
        });

        Schema::create('service_part_consumptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_job_card_id')->constrained()->cascadeOnDelete();
            $table->foreignId('spare_part_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_cost', 14, 2)->default(0);
            $table->dateTime('issued_at');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reversed_at')->nullable();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('service_job_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_job_card_id')->constrained()->cascadeOnDelete();
            $table->string('status', 40);
            $table->text('message');
            $table->boolean('visible_to_customer')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('service_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 40)->unique();
            $table->foreignId('service_job_card_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->date('invoice_date');
            $table->string('status', 30)->default('issued')->index();
            $table->decimal('subtotal', 14, 2);
            $table->decimal('discount_total', 14, 2)->default(0);
            $table->decimal('tax_total', 14, 2)->default(0);
            $table->decimal('grand_total', 14, 2);
            $table->decimal('amount_received', 14, 2)->default(0);
            $table->decimal('balance_due', 14, 2)->default(0);
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('issued_at')->nullable();
            $table->timestamps();
        });

        Schema::create('service_invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_invoice_id')->constrained()->cascadeOnDelete();
            $table->string('description', 240);
            $table->string('item_type', 20);
            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_rate', 14, 2);
            $table->decimal('tax_rate', 6, 3)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('line_total', 14, 2);
            $table->timestamps();
        });

        Schema::create('service_invoice_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_invoice_id')->constrained()->restrictOnDelete();
            $table->string('receipt_number', 40)->unique();
            $table->date('payment_date');
            $table->decimal('amount', 14, 2);
            $table->foreignId('payment_method_id')->constrained()->restrictOnDelete();
            $table->string('reference', 120)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'service_invoice_receipts', 'service_invoice_lines', 'service_invoices',
            'service_job_updates', 'service_part_consumptions', 'service_labour_operations',
            'service_estimate_items', 'service_diagnosis_items', 'service_job_complaints',
            'service_job_cards', 'service_appointments',
        ] as $table) Schema::dropIfExists($table);
    }
};
