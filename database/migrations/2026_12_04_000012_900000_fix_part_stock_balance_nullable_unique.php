
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * Preserve the existing unique index:
         * part_stock_balance_unique
         *
         * It may be required by an existing foreign key.
         *
         * Add a generated column to normalize NULL bin IDs to 0.
         */
        DB::statement("
            ALTER TABLE part_stock_balances
            ADD COLUMN part_bin_key BIGINT UNSIGNED
            GENERATED ALWAYS AS (IFNULL(part_bin_id, 0)) STORED
        ");

        /*
         * Enforce uniqueness even when part_bin_id is NULL.
         *
         * Keep the original index intact to avoid breaking
         * existing foreign key dependencies.
         */
        DB::statement("
            ALTER TABLE part_stock_balances
            ADD UNIQUE KEY psb_part_location_bin_uq
            (
                spare_part_id,
                part_location_id,
                part_bin_key
            )
        ");
    }

    public function down(): void
    {
        /*
         * Remove only the newly introduced index and column.
         * The original index remains untouched.
         */
        DB::statement("
            ALTER TABLE part_stock_balances
            DROP INDEX psb_part_location_bin_uq
        ");

        DB::statement("
            ALTER TABLE part_stock_balances
            DROP COLUMN part_bin_key
        ");
    }
};
