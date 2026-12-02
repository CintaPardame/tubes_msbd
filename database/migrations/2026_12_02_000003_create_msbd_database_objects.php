<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $sqlFiles = [
            database_path('sql/01_functions.sql'),
            database_path('sql/02_views.sql'),
            database_path('sql/03_triggers.sql'),
            database_path('sql/04_procedures.sql'),
            database_path('sql/05_roles_privileges.sql'),
        ];

        foreach ($sqlFiles as $file) {
            if (file_exists($file)) {
                DB::unprepared(file_get_contents($file));
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            DROP PROCEDURE IF EXISTS sp_close_cashier_shift(BIGINT, DATE, TEXT, BIGINT, INTEGER, NUMERIC);
            DROP PROCEDURE IF EXISTS sp_review_supply(BIGINT, BIGINT, VARCHAR, TEXT);
            DROP PROCEDURE IF EXISTS sp_submit_supply_offer(BIGINT, BIGINT, VARCHAR, VARCHAR, DATE, NUMERIC, NUMERIC, BIGINT, BIGINT);
            DROP PROCEDURE IF EXISTS sp_record_roasting_batch(BIGINT, BIGINT, NUMERIC, NUMERIC, NUMERIC, TEXT, BIGINT, BIGINT, INTEGER);
            DROP PROCEDURE IF EXISTS sp_place_coffee_order(BIGINT, BIGINT, INTEGER, VARCHAR, VARCHAR, VARCHAR, TEXT, TEXT, BIGINT, VARCHAR);

            DROP TRIGGER IF EXISTS trg_audit_roasting_batches ON roasting_batches;
            DROP TRIGGER IF EXISTS trg_audit_supplies ON supplies;
            DROP TRIGGER IF EXISTS trg_audit_products ON products;
            DROP TRIGGER IF EXISTS trg_audit_orders ON orders;
            DROP FUNCTION IF EXISTS fn_audit_table_changes();

            DROP TRIGGER IF EXISTS trg_roasting_batches_add_stock ON roasting_batches;
            DROP FUNCTION IF EXISTS fn_add_stock_on_roasting_batch();

            DROP TRIGGER IF EXISTS trg_order_items_deduct_stock ON order_items;
            DROP FUNCTION IF EXISTS fn_deduct_stock_on_order_item();

            DROP VIEW IF EXISTS vw_financial_summary CASCADE;
            DROP VIEW IF EXISTS vw_supply_chain_overview CASCADE;
            DROP VIEW IF EXISTS vw_order_details CASCADE;
            DROP VIEW IF EXISTS vw_product_catalog CASCADE;

            DROP FUNCTION IF EXISTS fn_get_farmer_summary(BIGINT);
            DROP FUNCTION IF EXISTS fn_get_cashier_daily_stats(DATE);
            DROP FUNCTION IF EXISTS fn_calculate_roasted_output(NUMERIC, NUMERIC);
            DROP FUNCTION IF EXISTS fn_get_effective_product_price(BIGINT);
        SQL);
    }
};
