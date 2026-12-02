-- ============================================================================
-- 02_views.sql
-- Daftar Database Views untuk pelaporan & pembacaan terintegrasi di Laravel
-- ============================================================================

-- 1. View Katalog Produk Lengkap (Origin, Kategori, Promo Aktif, Harga Efektif)
CREATE OR REPLACE VIEW vw_product_catalog AS
SELECT
    p.id,
    p.name,
    p.slug,
    p.origin_id,
    o.name AS origin_name,
    o.province AS origin_province,
    o.altitude AS origin_altitude,
    p.category_id,
    c.name AS category_name,
    c.slug AS category_slug,
    p.roast_level,
    p.process_method,
    p.price AS base_price,
    p.min_price,
    fn_get_effective_product_price(p.id) AS effective_price,
    (fn_get_effective_product_price(p.id) < p.price) AS has_active_discount,
    pr.name AS active_promo_name,
    pr.discount_type,
    pr.discount_value,
    p.weight_grams,
    p.stock,
    p.flavor_notes,
    p.description,
    p.is_popular,
    p.main_image,
    p.created_at,
    p.updated_at
FROM products p
JOIN origins o ON o.id = p.origin_id
JOIN categories c ON c.id = p.category_id
LEFT JOIN LATERAL (
    SELECT promo.name, promo.discount_type, promo.discount_value
    FROM promotions promo
    WHERE promo.product_id = p.id
      AND promo.is_active = TRUE
      AND CURRENT_DATE BETWEEN promo.start_date AND promo.end_date
    ORDER BY promo.id DESC
    LIMIT 1
) pr ON TRUE;

-- 2. View Ringkasan Pesanan & Pengiriman Terintegrasi
CREATE OR REPLACE VIEW vw_order_details AS
SELECT
    ord.id,
    ord.order_code,
    ord.user_id,
    u.name AS customer_name,
    u.email AS customer_email,
    ord.recipient_name,
    ord.shipping_phone,
    ord.shipping_address,
    ord.total_amount,
    ord.status,
    ord.payment_proof,
    ord.paid_at,
    ord.verified_by,
    v.name AS verifier_name,
    ord.courier_name,
    ord.tracking_number,
    ord.shipped_at,
    COALESCE(item_agg.total_items, 0)::INTEGER AS total_items,
    COALESCE(item_agg.total_packages_kg, 0)::INTEGER AS total_packages_kg,
    COALESCE(item_agg.items_summary, '-') AS items_summary,
    ord.created_at,
    ord.updated_at
FROM orders ord
JOIN users u ON u.id = ord.user_id
LEFT JOIN users v ON v.id = ord.verified_by
LEFT JOIN (
    SELECT
        oi.order_id,
        COUNT(*) AS total_items,
        SUM(oi.quantity_package) AS total_packages_kg,
        STRING_AGG(prod.name || ' (' || oi.quantity_package || ' kg - ' || oi.grind_size || ')', ', ') AS items_summary
    FROM order_items oi
    JOIN products prod ON prod.id = oi.product_id
    GROUP BY oi.order_id
) item_agg ON item_agg.order_id = ord.id;

-- 3. View Rantai Pasok Petani & Persetujuan Admin
CREATE OR REPLACE VIEW vw_supply_chain_overview AS
SELECT
    s.id,
    s.user_id AS farmer_id,
    f.name AS farmer_name,
    f.phone AS farmer_phone,
    s.bean_type,
    s.origin_name,
    s.weight_kg,
    s.purchase_cost_per_kg,
    s.total_purchase_cost,
    s.status,
    s.admin_notes,
    s.approved_by,
    a.name AS approver_name,
    s.approved_at,
    COALESCE(rb_agg.batches_count, 0)::INTEGER AS roasting_batches_count,
    COALESCE(rb_agg.roasted_packages_total, 0)::INTEGER AS roasted_packages_total,
    s.created_at,
    s.updated_at
FROM supplies s
JOIN users f ON f.id = s.user_id
LEFT JOIN users a ON a.id = s.approved_by
LEFT JOIN (
    SELECT
        rb.supply_id,
        COUNT(*) AS batches_count,
        SUM(rb.packages_produced) AS roasted_packages_total
    FROM roasting_batches rb
    WHERE rb.supply_id IS NOT NULL
    GROUP BY rb.supply_id
) rb_agg ON rb_agg.supply_id = s.id;

-- 4. View Ringkasan Finansial & Operasional Eksekutif (Admin Dashboard)
CREATE OR REPLACE VIEW vw_financial_summary AS
SELECT
    (SELECT COUNT(*)::INTEGER FROM users) AS total_users,
    (SELECT COUNT(*)::INTEGER FROM orders) AS total_orders,
    (SELECT COALESCE(SUM(total_amount), 0)::NUMERIC(14, 2) FROM orders WHERE status <> 'dibatalkan') AS total_revenue,
    (SELECT COALESCE(SUM(total_purchase_cost), 0)::NUMERIC(14, 2) FROM supplies WHERE status = 'disetujui') AS total_farmer_cost,
    (SELECT COALESCE(SUM(roasting_cost), 0)::NUMERIC(14, 2) FROM roasting_batches) AS total_roasting_cost,
    (
        (SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status <> 'dibatalkan')
        - (
            (SELECT COALESCE(SUM(total_purchase_cost), 0) FROM supplies WHERE status = 'disetujui')
            + (SELECT COALESCE(SUM(roasting_cost), 0) FROM roasting_batches)
          )
    )::NUMERIC(14, 2) AS net_profit,
    (SELECT COUNT(*)::INTEGER FROM products) AS total_products,
    (SELECT COALESCE(SUM(stock), 0)::INTEGER FROM products) AS total_stock_packages,
    (SELECT COUNT(*)::INTEGER FROM origins) AS total_origins,
    (SELECT COUNT(*)::INTEGER FROM roasting_batches) AS total_batches,
    (SELECT COUNT(*)::INTEGER FROM supplies WHERE status = 'menunggu') AS total_supplies_pending;
