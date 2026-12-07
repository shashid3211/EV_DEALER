<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('part_stock_transfer_lines', function (Blueprint $table) {
            $table->foreignId('source_part_bin_id')->nullable()->after('spare_part_id')->constrained('part_bins')->restrictOnDelete();
            $table->foreignId('destination_part_bin_id')->nullable()->after('source_part_bin_id')->constrained('part_bins')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('part_stock_transfer_lines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('destination_part_bin_id');
            $table->dropConstrainedForeignId('source_part_bin_id');
        });
    }
};
