<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id(); $table->string('ticket_number', 40)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_job_card_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject', 180); $table->text('description');
            $table->string('category', 30); $table->string('priority', 20)->default('normal');
            $table->string('status', 30)->default('open')->index();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('opened_at'); $table->dateTime('first_response_at')->nullable();
            $table->dateTime('resolved_at')->nullable(); $table->dateTime('closed_at')->nullable();
            $table->string('source', 30); $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps(); $table->index(['customer_id', 'created_at']);
        });
        Schema::create('support_ticket_messages', function (Blueprint $table) {
            $table->id(); $table->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
            $table->string('sender_type', 20); $table->unsignedBigInteger('sender_id')->nullable();
            $table->text('message'); $table->boolean('is_internal')->default(false);
            $table->string('channel', 30)->default('portal');
            $table->string('attachment_disk', 40)->nullable(); $table->string('attachment_path', 500)->nullable();
            $table->timestamps(); $table->index(['support_ticket_id', 'created_at']);
        });
        Schema::create('support_ticket_events', function (Blueprint $table) {
            $table->id(); $table->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
            $table->string('event_type', 40); $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable(); $table->text('description')->nullable();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('occurred_at'); $table->timestamps();
        });
        Schema::create('customer_communications', function (Blueprint $table) {
            $table->id(); $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_job_card_id')->nullable()->constrained()->nullOnDelete();
            $table->string('direction', 20); $table->string('channel', 30);
            $table->string('subject', 180)->nullable(); $table->text('body');
            $table->string('external_reference', 180)->nullable();
            $table->dateTime('occurred_at');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('metadata')->nullable(); $table->timestamps();
            $table->index(['customer_id', 'occurred_at']);
        });
        Schema::create('notification_templates', function (Blueprint $table) {
            $table->id(); $table->string('code', 80); $table->string('name', 150);
            $table->string('channel', 20); $table->string('subject_template', 255)->nullable();
            $table->text('body_template'); $table->string('locale', 12)->default('en');
            $table->boolean('is_active')->default(true); $table->text('description')->nullable();
            $table->timestamps(); $table->unique(['code', 'channel', 'locale']);
        });
        Schema::create('customer_notification_logs', function (Blueprint $table) {
            $table->id(); $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('notification_template_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel', 20); $table->string('recipient', 255);
            $table->string('subject', 255)->nullable(); $table->longText('body');
            $table->string('status', 20)->default('queued')->index();
            $table->string('provider', 60)->nullable(); $table->string('provider_reference', 180)->nullable();
            $table->text('failure_reason')->nullable(); $table->dateTime('scheduled_at')->nullable();
            $table->dateTime('sent_at')->nullable(); $table->json('metadata')->nullable();
            $table->timestamps(); $table->index(['customer_id', 'created_at']);
        });
        Schema::create('service_reminders', function (Blueprint $table) {
            $table->id(); $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_job_card_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reminder_type', 40); $table->string('title', 180); $table->text('message');
            $table->dateTime('due_at')->nullable(); $table->decimal('due_odometer_km', 12, 2)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->dateTime('last_notified_at')->nullable(); $table->dateTime('completed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps(); $table->index(['status', 'due_at']);
        });
        Schema::create('customer_feedback', function (Blueprint $table) {
            $table->id(); $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_job_card_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('support_ticket_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('rating'); $table->string('category', 30);
            $table->text('comments')->nullable(); $table->boolean('follow_up_required')->default(false);
            $table->string('follow_up_status', 30)->default('not_required');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable(); $table->timestamps();
            $table->index(['follow_up_required', 'follow_up_status']);
        });
    }

    public function down(): void
    {
        foreach ([
            'customer_feedback', 'service_reminders', 'customer_notification_logs',
            'notification_templates', 'customer_communications', 'support_ticket_events',
            'support_ticket_messages', 'support_tickets',
        ] as $table) Schema::dropIfExists($table);
    }
};
