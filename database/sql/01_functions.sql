-- ============================================================================
-- 01_functions.sql
-- Daftar SQL / PLpgSQL Functions (Non-Trigger) untuk Circle Concordia Coffee (C3)
-- ============================================================================

-- 1. Menghitung harga efektif produk setelah promo aktif (tetap menjaga batas min_price)
CREATE OR REPLACE FUNCTION fn_get_effective_product_price(p_product_id BIGINT)
RETURNS NUMERIC(12, 2)
LANGUAGE plpgsql
STABLE
AS $$
DECLARE
    v_base_price NUMERIC(12, 2);
    v_min_price NUMERIC(12, 2);
    v_discount_type VARCHAR;
    v_discount_value NUMERIC(12, 2);
    v_final_price NUMERIC(12, 2);
BEGIN
    SELECT price, min_price
    INTO v_base_price, v_min_price
    FROM products
    WHERE id = p_product_id;

    IF v_base_price IS NULL THEN
        RETURN 0;
    END IF;

    SELECT discount_type, discount_value
    INTO v_discount_type, v_discount_value
    FROM promotions
    WHERE product_id = p_product_id
      AND is_active = TRUE
      AND CURRENT_DATE BETWEEN start_date AND end_date
    ORDER BY id DESC
    LIMIT 1;

    IF v_discount_type IS NULL THEN
        v_final_price := v_base_price;
    ELSIF v_discount_type = 'percentage' THEN
        v_final_price := ROUND(v_base_price * (1 - (v_discount_value / 100.0)), 2);
    ELSE
        v_final_price := GREATEST(0, v_base_price - v_discount_value);
    END IF;

    IF v_min_price IS NOT NULL AND v_final_price < v_min_price THEN
        v_final_price := v_min_price;
    END IF;

    RETURN v_final_price;
END;
$$;

-- 2. Menghitung estimasi berat hasil roasting (kg) dan jumlah kemasan utuh (1 paket = 1 kg)
CREATE OR REPLACE FUNCTION fn_calculate_roasted_output(
    p_green_kg NUMERIC,
    p_shrinkage_pct NUMERIC
)
RETURNS TABLE (
    roasted_weight_kg NUMERIC(10, 2),
    packages_produced INTEGER
)
LANGUAGE plpgsql
IMMUTABLE
AS $$
DECLARE
    v_roasted NUMERIC(10, 2);
BEGIN
    v_roasted := ROUND(GREATEST(0, p_green_kg * (1 - (p_shrinkage_pct / 100.0))), 2);
    RETURN QUERY SELECT v_roasted, FLOOR(v_roasted)::INTEGER;
END;
$$;

-- 3. Menghitung statistik transaksi harian kasir pada tanggal tertentu
CREATE OR REPLACE FUNCTION fn_get_cashier_daily_stats(p_date DATE DEFAULT CURRENT_DATE)
RETURNS TABLE (
    total_transactions INTEGER,
    total_revenue NUMERIC(14, 2)
)
LANGUAGE plpgsql
STABLE
AS $$
BEGIN
    RETURN QUERY
    SELECT
        COUNT(*)::INTEGER AS total_transactions,
        COALESCE(SUM(o.total_amount), 0)::NUMERIC(14, 2) AS total_revenue
    FROM orders o
    WHERE DATE(COALESCE(o.paid_at, o.created_at)) = p_date
      AND o.status IN ('diproses_kasir', 'dikirim', 'selesai');
END;
$$;

-- 4. Menghitung ringkasan performa pasokan petani mitra C3
CREATE OR REPLACE FUNCTION fn_get_farmer_summary(p_user_id BIGINT)
RETURNS TABLE (
    total_batches INTEGER,
    total_harvest_kg NUMERIC(12, 2),
    pending_offers INTEGER,
    approved_supply_value NUMERIC(14, 2)
)
LANGUAGE plpgsql
STABLE
AS $$
BEGIN
    RETURN QUERY
    SELECT
        (SELECT COUNT(*)::INTEGER FROM supply_batches sb WHERE sb.user_id = p_user_id),
        (SELECT COALESCE(SUM(sb.quantity_kg), 0)::NUMERIC(12, 2) FROM supply_batches sb WHERE sb.user_id = p_user_id),
        (SELECT COUNT(*)::INTEGER FROM supplies s WHERE s.user_id = p_user_id AND s.status = 'menunggu'),
        (SELECT COALESCE(SUM(s.total_purchase_cost), 0)::NUMERIC(14, 2) FROM supplies s WHERE s.user_id = p_user_id AND s.status = 'disetujui');
END;
$$;
