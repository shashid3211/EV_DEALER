<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('quotation_catalogue_items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 180);
            $table->string('code', 40)->unique();
            $table->string('description', 240);
            $table->decimal('default_unit_price', 14, 2)->default(0);
            $table->decimal('default_tax_rate', 6, 3)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_catalogue_items');
    }
};
