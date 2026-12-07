<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('vehicle_components', function (Blueprint $table) {
            $table->id();
            $table->string('component_type', 30)->index();
            $table->foreignId('manufacturer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->string('model_number', 100)->nullable();
            $table->string('serial_number', 120)->unique();
            $table->string('part_number', 100)->nullable()->index();
            $table->decimal('rated_capacity_kwh', 10, 3)->nullable();
            $table->decimal('voltage', 10, 2)->nullable();
            $table->string('chemistry', 80)->nullable();
            $table->date('manufactured_at')->nullable();
            $table->date('received_at')->nullable();
            $table->string('status', 30)->default('available')->index();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        // P0 already creates the installation history table. Extend that canonical
        // table rather than creating a second table with the same name.
        Schema::table('vehicle_component_installations', function (Blueprint $table) {
            $table->foreignId('vehicle_component_id')->nullable()->after('vehicle_id')
                ->constrained('vehicle_components')->restrictOnDelete();
            $table->string('component_role', 30)->nullable()->after('component_type');
            $table->decimal('installed_odometer_km', 12, 2)->nullable();
            $table->decimal('removed_odometer_km', 12, 2)->nullable();
            $table->string('installation_reason', 100)->nullable();
            $table->foreignId('installed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('removed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('service_job_card_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_current')->default(true);
            $table->index(['vehicle_id', 'component_role', 'is_current'], 'vehicle_component_current_idx');
        });

        Schema::create('battery_diagnostics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->foreignId('vehicle_component_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_job_card_id')->nullable()->constrained()->nullOnDelete();
            $table->string('diagnostic_type', 30)->index();
            $table->decimal('state_of_health_percent', 5, 2)->nullable();
            $table->decimal('state_of_charge_percent', 5, 2)->nullable();
            $table->unsignedInteger('cycle_count')->nullable();
            $table->decimal('pack_voltage', 10, 2)->nullable();
            $table->decimal('min_cell_voltage', 8, 3)->nullable();
            $table->decimal('max_cell_voltage', 8, 3)->nullable();
            $table->decimal('temperature_min_c', 6, 2)->nullable();
            $table->decimal('temperature_max_c', 6, 2)->nullable();
            $table->json('bms_fault_codes')->nullable();
            $table->text('technician_notes')->nullable();
            $table->dateTime('measured_at');
            $table->foreignId('measured_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['vehicle_id', 'measured_at']);
        });

        Schema::create('warranty_claims', function (Blueprint $table) {
            $table->id();
            $table->string('claim_number', 40)->unique();
            $table->foreignId('vehicle_warranty_id')->constrained()->restrictOnDelete();
            $table->foreignId('warranty_policy_id')->constrained()->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_job_card_id')->constrained()->restrictOnDelete();
            $table->foreignId('vehicle_component_id')->nullable()->constrained()->nullOnDelete();
            $table->string('claim_type', 30);
            $table->date('failure_date');
            $table->text('customer_complaint');
            $table->text('diagnosis');
            $table->decimal('requested_amount', 14, 2)->nullable();
            $table->decimal('approved_amount', 14, 2)->nullable();
            $table->string('status', 40)->default('draft')->index();
            $table->string('oem_reference', 120)->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('decision_at')->nullable();
            $table->text('decision_notes')->nullable();
            $table->dateTime('settled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['vehicle_id', 'failure_date']);
        });

        Schema::create('warranty_claim_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warranty_claim_id')->constrained()->cascadeOnDelete();
            $table->string('document_type', 60);
            $table->string('disk', 40)->default('private');
            $table->string('path', 500);
            $table->string('original_name', 255);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('warranty_claim_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warranty_claim_id')->constrained()->cascadeOnDelete();
            $table->string('event_type', 50);
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40)->nullable();
            $table->text('notes')->nullable();
            $table->string('oem_reference', 120)->nullable();
            $table->decimal('amount', 14, 2)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('occurred_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'warranty_claim_events', 'warranty_claim_documents', 'warranty_claims',
            'battery_diagnostics',
        ] as $table) Schema::dropIfExists($table);

        Schema::table('vehicle_component_installations', function (Blueprint $table) {
            $table->dropIndex('vehicle_component_current_idx');
            $table->dropConstrainedForeignId('vehicle_component_id');
            $table->dropConstrainedForeignId('installed_by');
            $table->dropConstrainedForeignId('removed_by');
            $table->dropConstrainedForeignId('service_job_card_id');
            $table->dropColumn([
                'component_role', 'installed_odometer_km', 'removed_odometer_km',
                'installation_reason', 'is_current',
            ]);
        });

        Schema::dropIfExists('vehicle_components');
    }
};
