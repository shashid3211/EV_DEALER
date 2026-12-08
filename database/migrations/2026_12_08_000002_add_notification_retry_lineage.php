<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('customer_notification_logs', function (Blueprint $table) {
            $table->foreignId('retry_of_notification_id')->nullable()->after('id')
                ->constrained('customer_notification_logs')->restrictOnDelete();
            $table->index('retry_of_notification_id', 'cnl_retry_parent_idx');
        });
    }

    public function down(): void
    {
        Schema::table('customer_notification_logs', function (Blueprint $table) {
            $table->dropForeign(['retry_of_notification_id']);
            $table->dropIndex('cnl_retry_parent_idx');
            $table->dropColumn('retry_of_notification_id');
        });
    }
};
