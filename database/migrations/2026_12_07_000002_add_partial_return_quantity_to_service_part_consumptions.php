<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('service_part_consumptions', function (Blueprint $table) {
            $table->decimal('quantity_returned', 12, 3)->default(0)->after('quantity');
        });
    }

    public function down(): void
    {
        Schema::table('service_part_consumptions', function (Blueprint $table) {
            $table->dropColumn('quantity_returned');
        });
    }
};
