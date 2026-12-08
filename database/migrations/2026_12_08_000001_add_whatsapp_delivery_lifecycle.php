<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('customer_notification_logs', function (Blueprint $table) {
            $table->dateTime('delivered_at')->nullable()->after('sent_at');
            $table->dateTime('read_at')->nullable()->after('delivered_at');
        });

        Schema::create('customer_notification_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 40);
            $table->char('event_key', 64)->unique();
            $table->string('message_id', 180)->index();
            $table->string('status', 20);
            $table->json('payload')->nullable();
            $table->dateTime('processed_at')->nullable();
            $table->timestamps();
            $table->index(['provider', 'message_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_notification_webhook_events');

        Schema::table('customer_notification_logs', function (Blueprint $table) {
            $table->dropColumn(['delivered_at', 'read_at']);
        });
    }
};
