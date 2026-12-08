<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_appointment_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('code', 40)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        DB::table('service_appointment_sources')->insert([
            ['name' => 'Phone', 'code' => 'phone', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Walk-in', 'code' => 'walk_in', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Website', 'code' => 'web', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'WhatsApp', 'code' => 'whatsapp', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('service_appointment_sources');
    }
};
