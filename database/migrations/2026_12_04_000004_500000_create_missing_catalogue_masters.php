<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('manufacturers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160)->unique();
            $table->string('code', 40)->unique();
            $table->string('country', 100)->nullable();
            $table->string('website', 255)->nullable();
            $table->string('contact_email', 255)->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('spare_parts', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 80)->unique();
            $table->string('barcode', 120)->nullable()->unique();
            $table->string('name', 180);
            $table->text('description')->nullable();
            $table->string('category', 80)->nullable()->index();
            $table->string('unit_of_measure', 20)->default('pcs');
            $table->decimal('available_quantity', 14, 3)->default(0);
            $table->decimal('average_cost', 14, 2)->default(0);
            $table->decimal('reorder_level', 14, 3)->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('warranty_policies', function (Blueprint $table) {
            $table->id();
            $table->string('name', 180);
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('vehicle_model_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('vehicle_variants')->nullOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('vehicle_months')->default(0);
            $table->unsignedSmallInteger('battery_months')->default(0);
            $table->unsignedSmallInteger('motor_months')->default(0);
            $table->unsignedInteger('vehicle_km_limit')->nullable();
            $table->unsignedInteger('battery_km_limit')->nullable();
            $table->unsignedInteger('motor_km_limit')->nullable();
            $table->json('terms')->nullable();
            $table->json('exclusions')->nullable();
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->timestamps();
            $table->index(['brand_id', 'vehicle_model_id', 'variant_id', 'is_active'], 'warranty_policy_match_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warranty_policies');
        Schema::dropIfExists('spare_parts');
        Schema::dropIfExists('manufacturers');
    }
};
