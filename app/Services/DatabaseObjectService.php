<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class DatabaseObjectService
{
    /**
     * Set konteks user aktif pada sesi PostgreSQL untuk Trigger Audit Log.
     */
    private function bindActorContext(?int $userId = null): void
    {
        $actorId = $userId ?? Auth::id();
        if ($actorId && DB::getDriverName() === 'pgsql') {
            DB::statement("SELECT set_config('app.current_user_id', ?, true)", [(string) $actorId]);
        }
    }

    // =========================================================================
    // 1. PEMANGGILAN SQL FUNCTIONS (SELECT fn_...)
    // =========================================================================

    public function getEffectiveProductPrice(int $productId): float
    {
        $row = DB::selectOne('SELECT fn_get_effective_product_price(?) AS price', [$productId]);
        return (float) ($row->price ?? 0);
    }

    public function calculateRoastedOutput(float $greenKg, float $shrinkagePct): array
    {
        $row = DB::selectOne(
            'SELECT roasted_weight_kg, packages_produced FROM fn_calculate_roasted_output(?, ?)',
            [$greenKg, $shrinkagePct]
        );

        return [
            'roasted_weight_kg' => (float) ($row->roasted_weight_kg ?? 0),
            'packages_produced' => (int) ($row->packages_produced ?? 0),
        ];
    }

    public function getCashierDailyStats(string $date): array
    {
        $row = DB::selectOne(
            'SELECT total_transactions, total_revenue FROM fn_get_cashier_daily_stats(?::date)',
            [$date]
        );

        return [
            'count' => (int) ($row->total_transactions ?? 0),
            'revenue' => (float) ($row->total_revenue ?? 0),
        ];
    }

    public function getFarmerSummary(int $userId): array
    {
        $row = DB::selectOne(
            'SELECT total_batches, total_harvest_kg, pending_offers, approved_supply_value FROM fn_get_farmer_summary(?)',
            [$userId]
        );

        return [
            'total_batches' => (int) ($row->total_batches ?? 0),
            'total_harvest_kg' => (float) ($row->total_harvest_kg ?? 0),
            'pending_offers' => (int) ($row->pending_offers ?? 0),
            'approved_supply_value' => (float) ($row->approved_supply_value ?? 0),
        ];
    }

    // =========================================================================
    // 2. PEMANGGILAN STORED PROCEDURES + DATABASE TRANSACTION & SAVEPOINT
    // =========================================================================

    /**
     * Memanggil Stored Procedure sp_place_coffee_order di dalam DB Transaction + Savepoint.
     * Pemotongan stok otomatis dilakukan oleh Trigger trg_order_items_deduct_stock.
     */
    public function placeOrderViaProcedure(array $data): Order
    {
        DB::beginTransaction();
        try {
            $this->bindActorContext((int) $data['user_id']);
            DB::statement('SAVEPOINT sp_before_place_order');

            $generatedCode = 'C3-' . date('Ymd') . '-' . strtoupper(Str::random(4));

            $result = DB::selectOne(
                'CALL sp_place_coffee_order(?::bigint, ?::bigint, ?::integer, ?::varchar, ?::varchar, ?::varchar, ?::text, ?::text, NULL, ?::varchar)',
                [
                    (int) $data['user_id'],
                    (int) $data['product_id'],
                    (int) $data['quantity_package'],
                    $data['grind_size'],
                    $data['recipient_name'],
                    $data['shipping_phone'],
                    $data['shipping_address'],
                    $data['customer_notes'] ?? null,
                    $generatedCode,
                ]
            );

            DB::commit();

            return Order::findOrFail($result->p_order_id);
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Memanggil Stored Procedure sp_record_roasting_batch di dalam DB Transaction.
     * Penambahan stok produk otomatis dilakukan oleh Trigger trg_roasting_batches_add_stock.
     */
    public function recordRoastingBatchViaProcedure(array $data): array
    {
        DB::beginTransaction();
        try {
            $this->bindActorContext((int) $data['created_by']);
            DB::statement('SAVEPOINT sp_before_roasting');

            $result = DB::selectOne(
                'CALL sp_record_roasting_batch(?::bigint, ?::bigint, ?::numeric, ?::numeric, ?::numeric, ?::text, ?::bigint, NULL, 0)',
                [
                    !empty($data['supply_id']) ? (int) $data['supply_id'] : null,
                    (int) $data['product_id'],
                    (float) $data['green_bean_weight_kg'],
                    (float) $data['shrinkage_percentage'],
                    (float) ($data['roasting_cost'] ?? 0),
                    $data['notes'] ?? null,
                    (int) $data['created_by'],
                ]
            );

            DB::commit();

            return [
                'batch_id' => (int) ($result->p_batch_id ?? 0),
                'packages_produced' => (int) ($result->p_packages_produced ?? 0),
            ];
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Memanggil Stored Procedure sp_submit_supply_offer (Petani -> Admin Supplies).
     */
    public function submitSupplyOfferViaProcedure(array $data): array
    {
        DB::beginTransaction();
        try {
            $this->bindActorContext((int) $data['user_id']);

            $result = DB::selectOne(
                'CALL sp_submit_supply_offer(?::bigint, ?::bigint, ?::varchar, ?::varchar, ?::date, ?::numeric, ?::numeric, NULL, NULL)',
                [
                    (int) $data['user_id'],
                    (int) $data['origin_id'],
                    $data['variety'],
                    $data['process_method'],
                    $data['harvest_date'],
                    (float) $data['quantity_kg'],
                    (float) ($data['offered_price_per_kg'] ?? 85000),
                ]
            );

            DB::commit();

            return [
                'offer_id' => (int) ($result->p_offer_id ?? 0),
                'supply_id' => (int) ($result->p_supply_id ?? 0),
            ];
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Memanggil Stored Procedure sp_review_supply (Approve / Reject Pasokan).
     */
    public function reviewSupplyViaProcedure(int $supplyId, int $adminId, string $decision, ?string $notes = null): void
    {
        DB::beginTransaction();
        try {
            $this->bindActorContext($adminId);

            DB::statement(
                'CALL sp_review_supply(?::bigint, ?::bigint, ?::varchar, ?::text)',
                [$supplyId, $adminId, $decision, $notes]
            );

            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Memanggil Stored Procedure sp_close_cashier_shift (Tutup Buku Harian Kasir).
     */
    public function closeCashierShiftViaProcedure(int $cashierId, string $closingDate, string $notes): array
    {
        DB::beginTransaction();
        try {
            $this->bindActorContext($cashierId);

            $result = DB::selectOne(
                'CALL sp_close_cashier_shift(?::bigint, ?::date, ?::text, NULL, 0, 0)',
                [$cashierId, $closingDate, $notes]
            );

            DB::commit();

            return [
                'summary_id' => (int) ($result->p_summary_id ?? 0),
                'total_transactions' => (int) ($result->p_total_transactions ?? 0),
                'total_revenue' => (float) ($result->p_total_revenue ?? 0),
            ];
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    // =========================================================================
    // 3. SIMULASI ACID TRANSACTION + SAVEPOINT + TRIGGER GUARD ROLLBACK
    // =========================================================================

    public function simulateTransactionRollback(int $productId): array
    {
        $productBefore = Product::findOrFail($productId);
        $stockBefore = (int) $productBefore->stock;
        $priceBefore = (float) $productBefore->price;
        $minPrice = (float) ($productBefore->min_price ?? ($priceBefore * 0.85));
        $triggerError = null;

        DB::beginTransaction();
        try {
            $this->bindActorContext();

            // Perubahan 1 (valid sementara di dalam transaksi)
            DB::table('products')->where('id', $productId)->update([
                'stock' => $stockBefore + 999,
            ]);

            DB::statement('SAVEPOINT before_invalid_price_change');

            try {
                // Perubahan 2 (melanggar Trigger trg_products_validate_min_price: harga < min_price)
                DB::table('products')->where('id', $productId)->update([
                    'min_price' => $minPrice,
                    'price' => max(1000, $minPrice - 50000),
                ]);
            } catch (Throwable $inner) {
                $triggerError = $inner->getMessage();
                DB::statement('ROLLBACK TO SAVEPOINT before_invalid_price_change');
            }

            // Batalkan seluruh transaksi uji coba agar data produksi 100% utuh (Atomicity)
            DB::rollBack();
        } catch (Throwable $outer) {
            DB::rollBack();
            $triggerError = $outer->getMessage();
        }

        $productAfter = Product::findOrFail($productId);

        return [
            'product_name' => $productAfter->name,
            'stock_before' => $stockBefore,
            'stock_after' => (int) $productAfter->stock,
            'price_before' => $priceBefore,
            'price_after' => (float) $productAfter->price,
            'trigger_message' => $triggerError,
        ];
    }

    // =========================================================================
    // 4. INSPEKSI METADATA OBJEK DATABASE POSTGRESQL (UNTUK PANEL MSBD)
    // =========================================================================

    public function inspectDatabaseCatalog(): array
    {
        $views = DB::select(
            "SELECT table_name AS view_name
             FROM information_schema.views
             WHERE table_schema = current_schema()
             ORDER BY table_name"
        );

        $functions = DB::select(
            "SELECT p.proname AS name,
                    pg_catalog.pg_get_function_arguments(p.oid) AS arguments,
                    pg_catalog.format_type(p.prorettype, NULL) AS return_type
             FROM pg_proc p
             JOIN pg_namespace n ON p.pronamespace = n.oid
             WHERE n.nspname = current_schema()
               AND p.prokind = 'f'
               AND p.prorettype <> 'trigger'::regtype
             ORDER BY p.proname"
        );

        $triggerFunctions = DB::select(
            "SELECT p.proname AS name
             FROM pg_proc p
             JOIN pg_namespace n ON p.pronamespace = n.oid
             WHERE n.nspname = current_schema()
               AND p.prokind = 'f'
               AND p.prorettype = 'trigger'::regtype
             ORDER BY p.proname"
        );

        $procedures = DB::select(
            "SELECT p.proname AS name,
                    pg_catalog.pg_get_function_arguments(p.oid) AS arguments
             FROM pg_proc p
             JOIN pg_namespace n ON p.pronamespace = n.oid
             WHERE n.nspname = current_schema()
               AND p.prokind = 'p'
             ORDER BY p.proname"
        );

        $triggers = DB::select(
            "SELECT event_object_table AS table_name,
                    trigger_name,
                    action_timing,
                    STRING_AGG(event_manipulation, ', ' ORDER BY event_manipulation) AS events,
                    action_statement
             FROM information_schema.triggers
             WHERE trigger_schema = current_schema()
             GROUP BY event_object_table, trigger_name, action_timing, action_statement
             ORDER BY event_object_table, trigger_name"
        );

        $roleGrants = DB::select(
            "SELECT grantee AS role_name,
                    table_name,
                    STRING_AGG(privilege_type, ', ' ORDER BY privilege_type) AS privileges
             FROM information_schema.role_table_grants
             WHERE table_schema = current_schema()
               AND grantee LIKE 'c3_role_%'
             GROUP BY grantee, table_name
             ORDER BY grantee, table_name"
        );

        return compact(
            'views',
            'functions',
            'triggerFunctions',
            'procedures',
            'triggers',
            'roleGrants'
        );
    }
}
