-- ============================================================================
-- 05_roles_privileges.sql
-- Hak Akses User Role di Level Basis Data PostgreSQL (RBAC 3 Level C3)
-- ============================================================================

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'c3_role_admin') THEN
        CREATE ROLE c3_role_admin NOLOGIN;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'c3_role_kasir') THEN
        CREATE ROLE c3_role_kasir NOLOGIN;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'c3_role_petani') THEN
        CREATE ROLE c3_role_petani NOLOGIN;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'c3_role_konsumen') THEN
        CREATE ROLE c3_role_konsumen NOLOGIN;
    END IF;
END
$$;

GRANT USAGE ON SCHEMA public TO c3_role_admin, c3_role_kasir, c3_role_petani, c3_role_konsumen;

-- Level 1: Admin (Akses penuh ke seluruh tabel, view, sequence, function, dan procedure)
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA public TO c3_role_admin;
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA public TO c3_role_admin;
GRANT ALL PRIVILEGES ON ALL ROUTINES IN SCHEMA public TO c3_role_admin;

-- Level 2: Kasir (Operasional pesanan, verifikasi bayar, resi pengiriman, dan tutup buku)
GRANT SELECT ON company_profiles, origins, categories, products, promotions, users TO c3_role_kasir;
GRANT SELECT ON vw_product_catalog, vw_order_details TO c3_role_kasir;
GRANT SELECT, UPDATE ON orders TO c3_role_kasir;
GRANT SELECT ON order_items TO c3_role_kasir;
GRANT SELECT, INSERT, UPDATE ON daily_cashier_summaries TO c3_role_kasir;
GRANT INSERT ON database_audit_logs TO c3_role_kasir;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO c3_role_kasir;

-- Level 2: Petani (Pencatatan panen hulu & pengajuan penawaran pasokan)
GRANT SELECT ON company_profiles, origins, categories, products TO c3_role_petani;
GRANT SELECT ON vw_product_catalog, vw_supply_chain_overview TO c3_role_petani;
GRANT SELECT, INSERT ON supply_batches, supply_offers, supplies TO c3_role_petani;
GRANT INSERT ON database_audit_logs TO c3_role_petani;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO c3_role_petani;

-- Level 3: Konsumen (Katalog biji kopi, pemesanan paket 1 kg, dan riwayat order)
GRANT SELECT ON company_profiles, origins, categories, products, promotions TO c3_role_konsumen;
GRANT SELECT ON vw_product_catalog, vw_order_details TO c3_role_konsumen;
GRANT SELECT, INSERT ON orders, order_items TO c3_role_konsumen;
GRANT UPDATE (payment_proof, updated_at) ON orders TO c3_role_konsumen;
GRANT UPDATE (stock, updated_at) ON products TO c3_role_konsumen;
GRANT INSERT ON database_audit_logs TO c3_role_konsumen;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO c3_role_konsumen;
