-- ============================================================================
-- 03_triggers.sql
-- Daftar Trigger Functions & Triggers untuk Integritas Data, Stok, & Audit Log
-- ============================================================================

-- 1. Trigger Function: Otomatis potong stok produk saat order_items ditambahkan
CREATE OR REPLACE FUNCTION fn_deduct_stock_on_order_item()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
DECLARE
    v_current_stock INTEGER;
    v_product_name VARCHAR;
BEGIN
    IF COALESCE(current_setting('app.bypass_stock_trigger', true), 'off') = 'on' THEN
        RETURN NEW;
    END IF;

    SELECT stock, name
    INTO v_current_stock, v_product_name
    FROM products
    WHERE id = NEW.product_id
    FOR UPDATE;

    IF v_current_stock IS NULL THEN
        RAISE EXCEPTION 'Produk dengan ID % tidak ditemukan.', NEW.product_id;
    END IF;

    IF v_current_stock < NEW.quantity_package THEN
        RAISE EXCEPTION 'Stok produk "%" tidak mencukupi (tersedia: % paket, diminta: % paket).',
            v_product_name, v_current_stock, NEW.quantity_package;
    END IF;

    UPDATE products
    SET stock = stock - NEW.quantity_package
    WHERE id = NEW.product_id;

    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_order_items_deduct_stock ON order_items;
CREATE TRIGGER trg_order_items_deduct_stock
BEFORE INSERT ON order_items
FOR EACH ROW
EXECUTE FUNCTION fn_deduct_stock_on_order_item();

-- 2. Trigger Function: Otomatis tambah stok produk saat roasting_batches dicatat
CREATE OR REPLACE FUNCTION fn_add_stock_on_roasting_batch()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF COALESCE(current_setting('app.bypass_stock_trigger', true), 'off') = 'on' THEN
        RETURN NEW;
    END IF;

    IF NEW.packages_produced > 0 THEN
        UPDATE products
        SET stock = stock + NEW.packages_produced
        WHERE id = NEW.product_id;
    END IF;

    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_roasting_batches_add_stock ON roasting_batches;
CREATE TRIGGER trg_roasting_batches_add_stock
AFTER INSERT ON roasting_batches
FOR EACH ROW
EXECUTE FUNCTION fn_add_stock_on_roasting_batch();

-- 3. Trigger Function: Otomatis kembalikan stok saat pesanan dibatalkan
CREATE OR REPLACE FUNCTION fn_restore_stock_on_order_cancel()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF COALESCE(current_setting('app.bypass_stock_trigger', true), 'off') = 'on' THEN
        RETURN NEW;
    END IF;

    IF OLD.status IS DISTINCT FROM 'dibatalkan' AND NEW.status = 'dibatalkan' THEN
        UPDATE products p
        SET stock = p.stock + oi.quantity_package
        FROM order_items oi
        WHERE oi.order_id = NEW.id
          AND oi.product_id = p.id;
    END IF;

    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_orders_restore_stock_on_cancel ON orders;
CREATE TRIGGER trg_orders_restore_stock_on_cancel
AFTER UPDATE OF status ON orders
FOR EACH ROW
EXECUTE FUNCTION fn_restore_stock_on_order_cancel();

-- 4. Trigger Function: Audit Log Otomatis (merekam INSERT / UPDATE / DELETE untuk Recovery)
CREATE OR REPLACE FUNCTION fn_audit_table_changes()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
DECLARE
    v_record_id BIGINT;
    v_actor_id BIGINT;
BEGIN
    IF COALESCE(current_setting('app.bypass_audit_trigger', true), 'off') = 'on' THEN
        IF TG_OP = 'DELETE' THEN
            RETURN OLD;
        END IF;
        RETURN NEW;
    END IF;

    BEGIN
        v_actor_id := NULLIF(current_setting('app.current_user_id', true), '')::BIGINT;
    EXCEPTION WHEN OTHERS THEN
        v_actor_id := NULL;
    END;

    IF TG_OP = 'INSERT' THEN
        v_record_id := NEW.id;
        INSERT INTO database_audit_logs (table_name, record_id, action, old_values, new_values, actor_user_id, created_at)
        VALUES (TG_TABLE_NAME, v_record_id, 'INSERT', NULL, to_jsonb(NEW), v_actor_id, NOW());
        RETURN NEW;
    ELSIF TG_OP = 'UPDATE' THEN
        v_record_id := NEW.id;
        INSERT INTO database_audit_logs (table_name, record_id, action, old_values, new_values, actor_user_id, created_at)
        VALUES (TG_TABLE_NAME, v_record_id, 'UPDATE', to_jsonb(OLD), to_jsonb(NEW), v_actor_id, NOW());
        RETURN NEW;
    ELSIF TG_OP = 'DELETE' THEN
        v_record_id := OLD.id;
        INSERT INTO database_audit_logs (table_name, record_id, action, old_values, new_values, actor_user_id, created_at)
        VALUES (TG_TABLE_NAME, v_record_id, 'DELETE', to_jsonb(OLD), NULL, v_actor_id, NOW());
        RETURN OLD;
    END IF;

    RETURN NULL;
END;
$$;

DROP TRIGGER IF EXISTS trg_audit_orders ON orders;
CREATE TRIGGER trg_audit_orders
AFTER INSERT OR UPDATE OR DELETE ON orders
FOR EACH ROW
EXECUTE FUNCTION fn_audit_table_changes();

DROP TRIGGER IF EXISTS trg_audit_products ON products;
CREATE TRIGGER trg_audit_products
AFTER INSERT OR UPDATE OR DELETE ON products
FOR EACH ROW
EXECUTE FUNCTION fn_audit_table_changes();

DROP TRIGGER IF EXISTS trg_audit_supplies ON supplies;
CREATE TRIGGER trg_audit_supplies
AFTER INSERT OR UPDATE OR DELETE ON supplies
FOR EACH ROW
EXECUTE FUNCTION fn_audit_table_changes();

DROP TRIGGER IF EXISTS trg_audit_roasting_batches ON roasting_batches;
CREATE TRIGGER trg_audit_roasting_batches
AFTER INSERT OR UPDATE OR DELETE ON roasting_batches
FOR EACH ROW
EXECUTE FUNCTION fn_audit_table_changes();
