<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('part_locations', function (Blueprint $table) {
            $table->id(); $table->string('name', 150); $table->string('code', 40)->unique();
            $table->string('location_type', 30); $table->text('address')->nullable();
            $table->boolean('is_active')->default(true); $table->timestamps();
        });
        Schema::create('part_bins', function (Blueprint $table) {
            $table->id(); $table->foreignId('part_location_id')->constrained()->cascadeOnDelete();
            $table->string('code', 40); $table->string('description', 240)->nullable();
            $table->boolean('is_active')->default(true); $table->timestamps();
            $table->unique(['part_location_id', 'code']);
        });
        Schema::create('part_compatibilities', function (Blueprint $table) {
            $table->id(); $table->foreignId('spare_part_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_model_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('vehicle_variants')->cascadeOnDelete();
            $table->text('notes')->nullable(); $table->timestamps();
            $table->index(['spare_part_id', 'brand_id', 'vehicle_model_id', 'variant_id'], 'part_compatibility_lookup_idx');
        });
        Schema::create('part_stock_balances', function (Blueprint $table) {
            $table->id(); $table->foreignId('spare_part_id')->constrained()->restrictOnDelete();
            $table->foreignId('part_location_id')->constrained()->restrictOnDelete();
            $table->foreignId('part_bin_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('quantity_on_hand', 14, 3)->default(0);
            $table->decimal('quantity_reserved', 14, 3)->default(0);
            $table->timestamps();
            $table->unique(['spare_part_id', 'part_location_id', 'part_bin_id'], 'part_stock_balance_unique');
        });
        Schema::create('part_stock_movements', function (Blueprint $table) {
            $table->id(); $table->string('movement_number', 40)->unique();
            $table->foreignId('spare_part_id')->constrained()->restrictOnDelete();
            $table->foreignId('part_location_id')->constrained()->restrictOnDelete();
            $table->foreignId('part_bin_id')->nullable()->constrained()->nullOnDelete();
            $table->string('movement_type', 40)->index();
            $table->decimal('quantity_delta', 14, 3);
            $table->decimal('unit_cost', 14, 2)->nullable();
            $table->string('reference_type', 120)->nullable(); $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('occurred_at'); $table->timestamps();
            $table->index(['spare_part_id', 'occurred_at']);
        });
        Schema::create('part_reservations', function (Blueprint $table) {
            $table->id(); $table->string('reservation_number', 40)->unique();
            $table->foreignId('spare_part_id')->constrained()->restrictOnDelete();
            $table->foreignId('part_location_id')->constrained()->restrictOnDelete();
            $table->foreignId('part_bin_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_job_card_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 14, 3); $table->string('status', 30)->default('reserved')->index();
            $table->dateTime('expires_at')->nullable();
            $table->foreignId('reserved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('released_at')->nullable(); $table->dateTime('issued_at')->nullable();
            $table->timestamps();
        });
        Schema::create('part_stock_transfers', function (Blueprint $table) {
            $table->id(); $table->string('transfer_number', 40)->unique();
            $table->foreignId('from_location_id')->constrained('part_locations')->restrictOnDelete();
            $table->foreignId('to_location_id')->constrained('part_locations')->restrictOnDelete();
            $table->string('status', 30)->default('requested')->index();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('dispatched_at')->nullable(); $table->dateTime('received_at')->nullable();
            $table->text('notes')->nullable(); $table->timestamps();
        });
        Schema::create('part_stock_transfer_lines', function (Blueprint $table) {
            $table->id(); $table->foreignId('part_stock_transfer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('spare_part_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity_requested', 14, 3);
            $table->decimal('quantity_dispatched', 14, 3)->default(0);
            $table->decimal('quantity_received', 14, 3)->default(0);
            $table->timestamps();
        });
        Schema::create('part_stock_counts', function (Blueprint $table) {
            $table->id(); $table->string('count_number', 40)->unique();
            $table->foreignId('part_location_id')->constrained()->restrictOnDelete();
            $table->string('status', 30)->default('counting')->index();
            $table->foreignId('counted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('counted_at')->nullable(); $table->dateTime('approved_at')->nullable();
            $table->text('notes')->nullable(); $table->timestamps();
        });
        Schema::create('part_stock_count_lines', function (Blueprint $table) {
            $table->id(); $table->foreignId('part_stock_count_id')->constrained()->cascadeOnDelete();
            $table->foreignId('spare_part_id')->constrained()->restrictOnDelete();
            $table->foreignId('part_bin_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('system_quantity', 14, 3);
            $table->decimal('counted_quantity', 14, 3)->nullable();
            $table->decimal('variance_quantity', 14, 3)->nullable();
            $table->text('notes')->nullable(); $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'part_stock_count_lines', 'part_stock_counts', 'part_stock_transfer_lines',
            'part_stock_transfers', 'part_reservations', 'part_stock_movements',
            'part_stock_balances', 'part_compatibilities', 'part_bins', 'part_locations',
        ] as $table) Schema::dropIfExists($table);
    }
};
