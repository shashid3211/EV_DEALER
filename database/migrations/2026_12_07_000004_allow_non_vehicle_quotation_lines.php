<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('quotation_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vehicle_variant_id');
        });

        Schema::table('quotation_items', function (Blueprint $table) {
            $table->foreignId('vehicle_variant_id')->nullable()->constrained('vehicle_variants')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (Schema::table('quotation_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vehicle_variant_id');
        }) === false) {
            return;
        }

        Schema::table('quotation_items', function (Blueprint $table) {
            $table->foreignId('vehicle_variant_id')->constrained('vehicle_variants')->restrictOnDelete();
        });
    }
};
