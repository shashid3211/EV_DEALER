<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('service_estimate_catalogue_items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 180);
            $table->string('code', 40)->unique();
            $table->string('item_type', 20);
            $table->string('description', 240);
            $table->decimal('default_unit_rate', 14, 2)->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->index(['item_type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_estimate_catalogue_items');
    }
};
