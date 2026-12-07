<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('company_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('legal_name', 180);
            $table->string('trade_name', 180)->nullable();
            $table->string('gstin', 15)->nullable();
            $table->string('pan_number', 10)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('address_line_1')->nullable();
            $table->string('address_line_2')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('postal_code', 12)->nullable();
            $table->string('country_code', 2)->default('IN');
            $table->string('timezone', 64)->default('Asia/Kolkata');
            $table->timestamps();
        });

        Schema::create('stock_locations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('code', 30)->unique();
            $table->string('location_type', 30)->default('showroom');
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('colours', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('code', 30)->nullable()->unique();
            $table->string('hex_code', 7)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('code', 30)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('vehicle_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('code', 40);
            $table->string('vehicle_type', 40)->default('electric_two_wheeler');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['brand_id', 'code']);
        });

        Schema::create('vehicle_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_model_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('code', 40);
            $table->decimal('battery_capacity_kwh', 7, 2)->nullable();
            $table->decimal('claimed_range_km', 8, 2)->nullable();
            $table->decimal('motor_power_kw', 7, 2)->nullable();
            $table->decimal('ex_showroom_price', 12, 2)->nullable();
            $table->json('specifications')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['vehicle_model_id', 'code']);
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('customer_code', 30)->unique();
            $table->string('customer_type', 20)->default('individual');
            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('business_name', 180)->nullable();
            $table->string('phone', 20)->index();
            $table->string('alternate_phone', 20)->nullable();
            $table->string('email')->nullable()->index();
            $table->date('date_of_birth')->nullable();
            $table->string('gstin', 15)->nullable();
            $table->string('pan_number', 10)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('customer_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('label', 40)->default('home');
            $table->string('address_line_1');
            $table->string('address_line_2')->nullable();
            $table->string('landmark')->nullable();
            $table->string('city', 100);
            $table->string('district', 100)->nullable();
            $table->string('state', 100);
            $table->string('postal_code', 12);
            $table->string('country_code', 2)->default('IN');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_variant_id')->constrained()->restrictOnDelete();
            $table->foreignId('colour_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('stock_location_id')->nullable()->constrained()->nullOnDelete();
            $table->string('vin', 80)->nullable()->unique();
            $table->string('chassis_number', 80)->unique();
            $table->string('motor_serial_number', 100)->nullable()->index();
            $table->unsignedTinyInteger('manufacturing_month')->nullable();
            $table->unsignedSmallInteger('manufacturing_year')->nullable();
            $table->date('purchase_date')->nullable();
            $table->decimal('purchase_cost', 12, 2)->nullable();
            $table->string('status', 40)->default('in_stock')->index();
            $table->foreignId('current_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('lead_number', 30)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source', 50)->nullable();
            $table->foreignId('interested_vehicle_variant_id')->nullable()->constrained('vehicle_variants')->nullOnDelete();
            $table->string('status', 30)->default('new')->index();
            $table->date('expected_purchase_date')->nullable();
            $table->decimal('budget_min', 12, 2)->nullable();
            $table->decimal('budget_max', 12, 2)->nullable();
            $table->string('lost_reason', 180)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('lead_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('activity_type', 40);
            $table->string('subject', 180)->nullable();
            $table->text('description')->nullable();
            $table->dateTime('scheduled_at')->nullable()->index();
            $table->dateTime('completed_at')->nullable();
            $table->string('outcome', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('vehicle_component_installations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('component_type', 30);
            $table->string('component_serial_number', 120)->index();
            $table->string('manufacturer', 120)->nullable();
            $table->date('installed_at');
            $table->date('removed_at')->nullable();
            $table->unsignedBigInteger('installation_job_card_id')->nullable();
            $table->unsignedBigInteger('removal_job_card_id')->nullable();
            $table->string('removal_reason', 180)->nullable();
            $table->date('warranty_start_date')->nullable();
            $table->date('warranty_end_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(
    ['vehicle_id', 'component_type', 'removed_at'],
    'vci_vehicle_type_removed_idx'
);
        });

        Schema::create('vehicle_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->foreignId('from_location_id')->nullable()->constrained('stock_locations')->nullOnDelete();
            $table->foreignId('to_location_id')->nullable()->constrained('stock_locations')->nullOnDelete();
            $table->string('movement_type', 40);
            $table->string('reference_type', 80)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->dateTime('moved_at');
            $table->foreignId('moved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['reference_type', 'reference_id']);
        });

        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('document_type', 60)->unique();
            $table->unsignedBigInteger('next_number')->default(1);
            $table->string('prefix', 20);
            $table->unsignedTinyInteger('padding')->default(6);
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event', 120)->index();
            $table->nullableMorphs('auditable');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 1000)->nullable();
            $table->dateTime('created_at')->index();
        });
    }

    public function down(): void
    {
        foreach ([
            'audit_logs', 'document_sequences', 'vehicle_movements',
            'vehicle_component_installations', 'leads', 'vehicles',
            'customer_addresses', 'customers', 'vehicle_variants',
            'vehicle_models', 'brands', 'colours', 'stock_locations',
            'company_profiles',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
