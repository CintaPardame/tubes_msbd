<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // 1. Trigger function: otomatis memperbarui updated_at saat UPDATE langsung di SQL
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_set_updated_at()
            RETURNS TRIGGER AS $$
            BEGIN
                NEW.updated_at = NOW();
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            DROP TRIGGER IF EXISTS trg_products_set_updated_at ON products;
            CREATE TRIGGER trg_products_set_updated_at
            BEFORE UPDATE ON products
            FOR EACH ROW
            EXECUTE FUNCTION fn_set_updated_at();

            DROP TRIGGER IF EXISTS trg_orders_set_updated_at ON orders;
            CREATE TRIGGER trg_orders_set_updated_at
            BEFORE UPDATE ON orders
            FOR EACH ROW
            EXECUTE FUNCTION fn_set_updated_at();

            DROP TRIGGER IF EXISTS trg_supplies_set_updated_at ON supplies;
            CREATE TRIGGER trg_supplies_set_updated_at
            BEFORE UPDATE ON supplies
            FOR EACH ROW
            EXECUTE FUNCTION fn_set_updated_at();

            DROP TRIGGER IF EXISTS trg_users_set_updated_at ON users;
            CREATE TRIGGER trg_users_set_updated_at
            BEFORE UPDATE ON users
            FOR EACH ROW
            EXECUTE FUNCTION fn_set_updated_at();
        SQL);

        // 2. Trigger function: hitung total_purchase_cost pada tabel supplies
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_recalculate_supply_total_cost()
            RETURNS TRIGGER AS $$
            BEGIN
                IF NEW.total_purchase_cost IS NULL OR NEW.total_purchase_cost = 0
                   OR (TG_OP = 'UPDATE' AND (NEW.weight_kg IS DISTINCT FROM OLD.weight_kg OR NEW.purchase_cost_per_kg IS DISTINCT FROM OLD.purchase_cost_per_kg)) THEN
                    NEW.total_purchase_cost := ROUND(COALESCE(NEW.weight_kg, 0) * COALESCE(NEW.purchase_cost_per_kg, 0), 2);
                END IF;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            DROP TRIGGER IF EXISTS trg_supplies_recalculate_total ON supplies;
            CREATE TRIGGER trg_supplies_recalculate_total
            BEFORE INSERT OR UPDATE ON supplies
            FOR EACH ROW
            EXECUTE FUNCTION fn_recalculate_supply_total_cost();
        SQL);

        // 3. Trigger function: validasi harga jual produk tidak di bawah min_price
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_validate_product_min_price()
            RETURNS TRIGGER AS $$
            BEGIN
                IF NEW.min_price IS NOT NULL AND NEW.price < NEW.min_price THEN
                    RAISE EXCEPTION 'Harga produk (%) tidak boleh lebih rendah dari harga minimum (%)', NEW.price, NEW.min_price;
                END IF;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            DROP TRIGGER IF EXISTS trg_products_validate_min_price ON products;
            CREATE TRIGGER trg_products_validate_min_price
            BEFORE INSERT OR UPDATE ON products
            FOR EACH ROW
            EXECUTE FUNCTION fn_validate_product_min_price();
        SQL);

        // 4. Trigger function: kembalikan stok produk otomatis saat order dibatalkan
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_restore_stock_on_order_cancel()
            RETURNS TRIGGER AS $$
            BEGIN
                IF OLD.status IS DISTINCT FROM 'dibatalkan' AND NEW.status = 'dibatalkan' THEN
                    UPDATE products p
                    SET stock = p.stock + oi.quantity_package
                    FROM order_items oi
                    WHERE oi.order_id = NEW.id
                      AND oi.product_id = p.id;
                END IF;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            DROP TRIGGER IF EXISTS trg_orders_restore_stock_on_cancel ON orders;
            CREATE TRIGGER trg_orders_restore_stock_on_cancel
            AFTER UPDATE OF status ON orders
            FOR EACH ROW
            EXECUTE FUNCTION fn_restore_stock_on_order_cancel();
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS trg_orders_restore_stock_on_cancel ON orders;
            DROP FUNCTION IF EXISTS fn_restore_stock_on_order_cancel();

            DROP TRIGGER IF EXISTS trg_products_validate_min_price ON products;
            DROP FUNCTION IF EXISTS fn_validate_product_min_price();

            DROP TRIGGER IF EXISTS trg_supplies_recalculate_total ON supplies;
            DROP FUNCTION IF EXISTS fn_recalculate_supply_total_cost();

            DROP TRIGGER IF EXISTS trg_users_set_updated_at ON users;
            DROP TRIGGER IF EXISTS trg_supplies_set_updated_at ON supplies;
            DROP TRIGGER IF EXISTS trg_orders_set_updated_at ON orders;
            DROP TRIGGER IF EXISTS trg_products_set_updated_at ON products;
            DROP FUNCTION IF EXISTS fn_set_updated_at();
        SQL);
    }
};
