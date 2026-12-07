<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('ALTER TABLE purchase_order_items MODIFY quantity DECIMAL(14,3) NOT NULL, MODIFY received_quantity DECIMAL(14,3) NOT NULL DEFAULT 0');

        Schema::table('purchase_order_items', function (Blueprint $table) {
            $table->foreignId('spare_part_id')->nullable()->after('vehicle_variant_id')
                ->constrained('spare_parts')->restrictOnDelete();
            $table->index(['spare_part_id', 'purchase_order_id'], 'po_items_spare_part_idx');
        });
        DB::statement("ALTER TABLE purchase_order_items ADD CONSTRAINT chk_po_item_inventory_target CHECK ((vehicle_variant_id IS NOT NULL AND spare_part_id IS NULL) OR (vehicle_variant_id IS NULL AND spare_part_id IS NOT NULL))");

        Schema::create('goods_receipt_part_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goods_receipt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('purchase_order_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('spare_part_id')->constrained()->restrictOnDelete();
            $table->foreignId('part_location_id')->constrained()->restrictOnDelete();
            $table->foreignId('part_bin_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('quantity_received', 14, 3);
            $table->decimal('unit_cost', 14, 2);
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->index(['spare_part_id', 'part_location_id']);
        });

        Schema::create('supplier_part_returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_number', 40)->unique();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('purchase_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('part_location_id')->constrained()->restrictOnDelete();
            $table->string('status', 30)->default('posted')->index();
            $table->text('reason');
            $table->dateTime('returned_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('supplier_part_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_part_return_id')->constrained()->cascadeOnDelete();
            $table->foreignId('spare_part_id')->constrained()->restrictOnDelete();
            $table->foreignId('part_bin_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_cost', 14, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_part_return_items');
        Schema::dropIfExists('supplier_part_returns');
        Schema::dropIfExists('goods_receipt_part_items');
        DB::statement('ALTER TABLE purchase_order_items DROP CHECK chk_po_item_inventory_target');
        Schema::table('purchase_order_items', function (Blueprint $table) {
            $table->dropIndex('po_items_spare_part_idx');
            $table->dropConstrainedForeignId('spare_part_id');
        });
        DB::statement('ALTER TABLE purchase_order_items MODIFY quantity INT UNSIGNED NOT NULL, MODIFY received_quantity INT UNSIGNED NOT NULL DEFAULT 0');
    }
};
