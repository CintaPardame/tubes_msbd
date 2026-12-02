-- ============================================================================
-- 04_procedures.sql
-- Daftar Stored Procedures (CREATE OR REPLACE PROCEDURE) untuk Transaksi Inti C3
-- ============================================================================

-- 1. Stored Procedure: Pemesanan Paket Kopi (Konsumen)
--    Menghitung harga efektif via Function & menyisipkan orders + order_items
--    (Pengurangan stok otomatis ditangani oleh Trigger trg_order_items_deduct_stock)
CREATE OR REPLACE PROCEDURE sp_place_coffee_order(
    IN p_user_id BIGINT,
    IN p_product_id BIGINT,
    IN p_quantity_package INTEGER,
    IN p_grind_size VARCHAR,
    IN p_recipient_name VARCHAR,
    IN p_shipping_phone VARCHAR,
    IN p_shipping_address TEXT,
    IN p_customer_notes TEXT,
    INOUT p_order_id BIGINT DEFAULT NULL,
    INOUT p_order_code VARCHAR DEFAULT NULL
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_unit_price NUMERIC(12, 2);
    v_subtotal NUMERIC(14, 2);
BEGIN
    IF p_quantity_package < 1 THEN
        RAISE EXCEPTION 'Jumlah pemesanan minimal 1 paket (1 kg).';
    END IF;

    v_unit_price := fn_get_effective_product_price(p_product_id);
    IF v_unit_price <= 0 THEN
        RAISE EXCEPTION 'Produk tidak ditemukan atau harga tidak valid.';
    END IF;

    v_subtotal := ROUND(v_unit_price * p_quantity_package, 2);

    IF p_order_code IS NULL OR TRIM(p_order_code) = '' THEN
        p_order_code := 'C3-' || TO_CHAR(NOW(), 'YYYYMMDD') || '-' || UPPER(SUBSTR(MD5(RANDOM()::TEXT), 1, 4));
    END IF;

    INSERT INTO orders (
        order_code,
        user_id,
        total_amount,
        status,
        recipient_name,
        shipping_phone,
        shipping_address,
        customer_notes,
        created_at,
        updated_at
    ) VALUES (
        p_order_code,
        p_user_id,
        v_subtotal,
        'menunggu_pembayaran',
        p_recipient_name,
        p_shipping_phone,
        p_shipping_address,
        p_customer_notes,
        NOW(),
        NOW()
    )
    RETURNING id INTO p_order_id;

    INSERT INTO order_items (
        order_id,
        product_id,
        quantity_package,
        weight_per_package_kg,
        unit_price,
        subtotal,
        grind_size,
        created_at,
        updated_at
    ) VALUES (
        p_order_id,
        p_product_id,
        p_quantity_package,
        1.00,
        v_unit_price,
        v_subtotal,
        p_grind_size,
        NOW(),
        NOW()
    );
END;
$$;

-- 2. Stored Procedure: Pencatatan Roasting Batch (Admin)
--    Memanggil fn_calculate_roasted_output & menyisipkan roasting_batches
--    (Penambahan stok produk otomatis ditangani oleh Trigger trg_roasting_batches_add_stock)
CREATE OR REPLACE PROCEDURE sp_record_roasting_batch(
    IN p_supply_id BIGINT,
    IN p_product_id BIGINT,
    IN p_green_bean_kg NUMERIC,
    IN p_shrinkage_pct NUMERIC,
    IN p_roasting_cost NUMERIC,
    IN p_notes TEXT,
    IN p_created_by BIGINT,
    INOUT p_batch_id BIGINT DEFAULT NULL,
    INOUT p_packages_produced INTEGER DEFAULT 0
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_roasted_kg NUMERIC(10, 2);
BEGIN
    SELECT o.roasted_weight_kg, o.packages_produced
    INTO v_roasted_kg, p_packages_produced
    FROM fn_calculate_roasted_output(p_green_bean_kg, p_shrinkage_pct) o;

    INSERT INTO roasting_batches (
        supply_id,
        product_id,
        green_bean_weight_kg,
        shrinkage_percentage,
        roasted_weight_kg,
        packages_produced,
        roasting_cost,
        notes,
        created_by,
        created_at,
        updated_at
    ) VALUES (
        p_supply_id,
        p_product_id,
        p_green_bean_kg,
        p_shrinkage_pct,
        v_roasted_kg,
        p_packages_produced,
        COALESCE(p_roasting_cost, 0),
        p_notes,
        p_created_by,
        NOW(),
        NOW()
    )
    RETURNING id INTO p_batch_id;
END;
$$;

-- 3. Stored Procedure: Pengajuan Penawaran Pasokan Petani
--    Menyimpan ke supply_offers sekaligus menerbitkan entri supplies berstatus 'menunggu' untuk Admin
CREATE OR REPLACE PROCEDURE sp_submit_supply_offer(
    IN p_user_id BIGINT,
    IN p_origin_id BIGINT,
    IN p_variety VARCHAR,
    IN p_process_method VARCHAR,
    IN p_harvest_date DATE,
    IN p_quantity_kg NUMERIC,
    IN p_offered_price_per_kg NUMERIC,
    INOUT p_offer_id BIGINT DEFAULT NULL,
    INOUT p_supply_id BIGINT DEFAULT NULL
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_origin_name VARCHAR;
BEGIN
    SELECT name INTO v_origin_name FROM origins WHERE id = p_origin_id;
    IF v_origin_name IS NULL THEN
        RAISE EXCEPTION 'Origin perkebunan tidak ditemukan.';
    END IF;

    INSERT INTO supplies (
        user_id,
        bean_type,
        origin_name,
        weight_kg,
        purchase_cost_per_kg,
        total_purchase_cost,
        status,
        created_at,
        updated_at
    ) VALUES (
        p_user_id,
        p_variety || ' (' || p_process_method || ')',
        v_origin_name,
        p_quantity_kg,
        COALESCE(p_offered_price_per_kg, 85000),
        ROUND(p_quantity_kg * COALESCE(p_offered_price_per_kg, 85000), 2),
        'menunggu',
        NOW(),
        NOW()
    )
    RETURNING id INTO p_supply_id;

    INSERT INTO supply_offers (
        user_id,
        origin_id,
        supply_id,
        variety,
        process_method,
        harvest_date,
        quantity_kg,
        offered_price_per_kg,
        status,
        created_at,
        updated_at
    ) VALUES (
        p_user_id,
        p_origin_id,
        p_supply_id,
        p_variety,
        p_process_method,
        p_harvest_date,
        p_quantity_kg,
        COALESCE(p_offered_price_per_kg, 85000),
        'menunggu',
        NOW(),
        NOW()
    )
    RETURNING id INTO p_offer_id;
END;
$$;

-- 4. Stored Procedure: Persetujuan / Penolakan Pasokan oleh Admin
CREATE OR REPLACE PROCEDURE sp_review_supply(
    IN p_supply_id BIGINT,
    IN p_admin_id BIGINT,
    IN p_decision VARCHAR,
    IN p_admin_notes TEXT DEFAULT NULL
)
LANGUAGE plpgsql
AS $$
BEGIN
    IF p_decision NOT IN ('disetujui', 'ditolak') THEN
        RAISE EXCEPTION 'Keputusan pasokan harus disetujui atau ditolak.';
    END IF;

    UPDATE supplies
    SET status = p_decision,
        admin_notes = COALESCE(p_admin_notes, admin_notes),
        approved_by = p_admin_id,
        approved_at = NOW(),
        updated_at = NOW()
    WHERE id = p_supply_id;

    UPDATE supply_offers
    SET status = p_decision,
        updated_at = NOW()
    WHERE supply_id = p_supply_id;
END;
$$;

-- 5. Stored Procedure: Rekap Tutup Buku Shift Harian Kasir
CREATE OR REPLACE PROCEDURE sp_close_cashier_shift(
    IN p_cashier_id BIGINT,
    IN p_closing_date DATE,
    IN p_notes TEXT,
    INOUT p_summary_id BIGINT DEFAULT NULL,
    INOUT p_total_transactions INTEGER DEFAULT 0,
    INOUT p_total_revenue NUMERIC(14, 2) DEFAULT 0
)
LANGUAGE plpgsql
AS $$
BEGIN
    SELECT s.total_transactions, s.total_revenue
    INTO p_total_transactions, p_total_revenue
    FROM fn_get_cashier_daily_stats(p_closing_date) s;

    SELECT id INTO p_summary_id
    FROM daily_cashier_summaries
    WHERE cashier_id = p_cashier_id
      AND closing_date = p_closing_date
    LIMIT 1;

    IF p_summary_id IS NULL THEN
        INSERT INTO daily_cashier_summaries (
            cashier_id,
            closing_date,
            total_transactions,
            total_revenue,
            notes,
            status,
            created_at,
            updated_at
        ) VALUES (
            p_cashier_id,
            p_closing_date,
            p_total_transactions,
            p_total_revenue,
            p_notes,
            'submitted_to_admin',
            NOW(),
            NOW()
        )
        RETURNING id INTO p_summary_id;
    ELSE
        UPDATE daily_cashier_summaries
        SET total_transactions = p_total_transactions,
            total_revenue = p_total_revenue,
            notes = p_notes,
            status = 'submitted_to_admin',
            updated_at = NOW()
        WHERE id = p_summary_id;
    END IF;
END;
$$;
