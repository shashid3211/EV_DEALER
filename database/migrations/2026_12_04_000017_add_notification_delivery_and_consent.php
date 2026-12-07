
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('customer_notification_logs', function (Blueprint $table) {
            $table->string('idempotency_key', 100)
                ->nullable()
                ->unique('cnl_idempotency_uq');

            $table->unsignedSmallInteger('attempts')->default(0);
            $table->unsignedSmallInteger('max_attempts')->default(4);
            $table->dateTime('last_attempt_at')->nullable();

            $table->dateTime('next_attempt_at')
                ->nullable()
                ->index('cnl_next_attempt_idx');

            $table->dateTime('processing_started_at')
                ->nullable()
                ->index('cnl_processing_started_idx');
        });

        Schema::create('customer_notification_preferences', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('channel', 20);
            $table->string('recipient', 255)->nullable();
            $table->boolean('is_enabled')->default(false);
            $table->dateTime('consented_at')->nullable();
            $table->string('consent_source', 80)->nullable();
            $table->dateTime('revoked_at')->nullable();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(
                ['customer_id', 'channel'],
                'cnp_customer_channel_uq'
            );

            $table->index(
                ['channel', 'is_enabled', 'revoked_at'],
                'cnp_channel_enabled_revoked_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_notification_preferences');

        Schema::table('customer_notification_logs', function (Blueprint $table) {
            $table->dropUnique('cnl_idempotency_uq');

            $table->dropIndex('cnl_next_attempt_idx');
            $table->dropIndex('cnl_processing_started_idx');

            $table->dropColumn([
                'idempotency_key',
                'attempts',
                'max_attempts',
                'last_attempt_at',
                'next_attempt_at',
                'processing_started_at',
            ]);
        });
    }
};
