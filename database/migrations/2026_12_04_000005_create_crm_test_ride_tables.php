<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('test_rides', function (Blueprint $table) {
            $table->id();
            $table->string('test_ride_number', 40)->unique();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->dateTime('scheduled_at')->index();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('odometer_start_km', 10, 2)->nullable();
            $table->decimal('odometer_end_km', 10, 2)->nullable();
            $table->boolean('licence_verified')->default(false);
            $table->boolean('consent_recorded')->default(false);
            $table->string('status', 30)->default('scheduled')->index();
            $table->text('customer_feedback')->nullable();
            $table->text('staff_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->index(['status', 'assigned_to']);
            $table->index(['expected_purchase_date']);
        });

        Schema::table('lead_activities', function (Blueprint $table) {
            $table->index(['lead_id', 'scheduled_at', 'completed_at'], 'lead_activity_followup_idx');
        });
    }

    public function down(): void
    {
        Schema::table('lead_activities', function (Blueprint $table) {
            $table->dropIndex('lead_activity_followup_idx');
        });
        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex(['status', 'assigned_to']);
            $table->dropIndex(['expected_purchase_date']);
        });
        Schema::dropIfExists('test_rides');
    }
};
