<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('service_part_consumptions', function (Blueprint $table) {
            $table->foreignId('part_location_id')->nullable()->after('spare_part_id')
                ->constrained('part_locations')->restrictOnDelete();
            $table->foreignId('part_bin_id')->nullable()->after('part_location_id')
                ->constrained('part_bins')->nullOnDelete();
            $table->foreignId('stock_movement_id')->nullable()->after('part_bin_id')
                ->constrained('part_stock_movements')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('service_part_consumptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('stock_movement_id');
            $table->dropConstrainedForeignId('part_bin_id');
            $table->dropConstrainedForeignId('part_location_id');
        });
    }
};
