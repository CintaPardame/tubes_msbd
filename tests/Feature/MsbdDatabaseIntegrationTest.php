<?php

namespace Tests\Feature;

use App\Models\DatabaseBackup;
use App\Models\Order;
use App\Models\Origin;
use App\Models\Product;
use App\Models\User;
use App\Models\Views\FinancialSummaryView;
use App\Models\Views\ProductCatalogView;
use App\Services\DatabaseObjectService;
use App\Services\DatabaseRecoveryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MsbdDatabaseIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_views_functions_and_msbd_center_page_load_for_admin(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->assertGreaterThan(0, ProductCatalogView::count());
        $this->assertNotNull(FinancialSummaryView::first());

        $service = app(DatabaseObjectService::class);
        $calc = $service->calculateRoastedOutput(50, 15);
        $this->assertEquals(42.5, $calc['roasted_weight_kg']);
        $this->assertEquals(42, $calc['packages_produced']);

        $response = $this->actingAs($admin)->get(route('admin.msbd.index'));
        $response->assertStatus(200);
        $response->assertSee('Pusat Objek Basis Data');
        $response->assertSee('vw_product_catalog');
        $response->assertSee('sp_place_coffee_order');
        $response->assertSee('c3_role_admin');
    }

    public function test_stored_procedures_and_triggers_manage_stock_automatically(): void
    {
        $user = User::where('role', 'user')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();
        $product = Product::where('stock', '>=', 5)->firstOrFail();

        $initialStock = (int) $product->stock;
        $service = app(DatabaseObjectService::class);

        // 1. Order 2 paket -> sp_place_coffee_order + Trigger potong stok otomatis
        $order = $service->placeOrderViaProcedure([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity_package' => 2,
            'grind_size' => 'Biji Utuh',
            'recipient_name' => 'Penguji MSBD',
            'shipping_phone' => '08123456789',
            'shipping_address' => 'Jl. Basis Data No. 1',
            'customer_notes' => 'Uji prosedur & trigger',
        ]);

        $this->assertEquals($initialStock - 2, (int) $product->fresh()->stock);

        // 2. Batalkan order -> Trigger trg_orders_restore_stock_on_cancel otomatis kembalikan stok
        $this->actingAs($admin)->patch(route('dashboard.order.status', $order), [
            'status' => 'dibatalkan',
        ]);

        $this->assertEquals($initialStock, (int) $product->fresh()->stock);

        // 3. Roasting batch 20kg susut 10% = 18 paket -> sp_record_roasting_batch + Trigger tambah stok
        $batch = $service->recordRoastingBatchViaProcedure([
            'supply_id' => null,
            'product_id' => $product->id,
            'green_bean_weight_kg' => 20,
            'shrinkage_percentage' => 10,
            'roasting_cost' => 50000,
            'notes' => 'Uji trigger tambah stok roasting',
            'created_by' => $admin->id,
        ]);

        $this->assertEquals(18, $batch['packages_produced']);
        $this->assertEquals($initialStock + 18, (int) $product->fresh()->stock);
    }

    public function test_role_middleware_blocks_unauthorized_access(): void
    {
        $konsumen = User::where('role', 'user')->firstOrFail();
        $petani = User::where('role', 'petani')->firstOrFail();

        $this->actingAs($konsumen)->get(route('admin.msbd.index'))->assertStatus(403);
        $this->actingAs($konsumen)->get(route('petani.penawaran-pasokan'))->assertStatus(403);
        $this->actingAs($petani)->get(route('petani.penawaran-pasokan'))->assertStatus(200);
    }

    public function test_transaction_rollback_simulation_and_backup_creation(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $product = Product::firstOrFail();

        $service = app(DatabaseObjectService::class);
        $demo = $service->simulateTransactionRollback($product->id);

        $this->assertEquals($demo['stock_before'], $demo['stock_after']);
        $this->assertEquals($demo['price_before'], $demo['price_after']);

        $recovery = app(DatabaseRecoveryService::class);
        $backup = $recovery->createBackup($admin->id, 'test_snapshot', 'Snapshot pengujian fitur recovery');

        $this->assertInstanceOf(DatabaseBackup::class, $backup);
        $this->assertGreaterThan(0, $backup->rows_count);

        // Uji perubahan stok produk -> rekam Audit Log -> pulihkan baris individual (Row Recovery)
        $originalStock = (int) $product->stock;
        $product->update(['stock' => $originalStock + 25]);
        $this->assertEquals($originalStock + 25, (int) $product->fresh()->stock);

        $auditLog = \App\Models\DatabaseAuditLog::where('table_name', 'products')
            ->where('record_id', $product->id)
            ->where('action', 'UPDATE')
            ->latest('id')
            ->firstOrFail();

        $recovery->recoverRowFromAuditLog($auditLog, $admin->id);
        $this->assertEquals($originalStock, (int) $product->fresh()->stock);

        // Uji Full Database Restore dari snapshot backup (tanpa merusak tabel database_backups!)
        $product->update(['stock' => $originalStock + 50]);
        $restoreResult = $recovery->restoreBackup($backup, $admin->id);
        $this->assertGreaterThan(0, $restoreResult['restored_rows']);
        $this->assertEquals($originalStock, (int) $product->fresh()->stock);
        $this->assertNotNull($backup->fresh()?->restored_at);

        // Cleanup file test snapshot dibuat di disk agar storage tetap bersih
        @unlink(storage_path('app/' . $backup->file_path));
        @unlink(preg_replace('/\.sql$/', '.json', storage_path('app/' . $backup->file_path)));
    }

    public function test_all_ui_pages_render_without_error_across_all_roles(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $kasir = User::where('role', 'kasir')->firstOrFail();
        $petani = User::where('role', 'petani')->firstOrFail();
        $user = User::where('role', 'user')->firstOrFail();
        $order = Order::firstOrFail();

        $this->get(route('home'))->assertStatus(200);
        $this->get(route('login'))->assertStatus(200);

        $this->actingAs($admin)->get(route('dashboard'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.msbd.index'))->assertStatus(200);

        $this->actingAs($kasir)->get(route('dashboard'))->assertStatus(200);
        $this->actingAs($kasir)->get(route('kasir.invoice.print', $order))->assertStatus(200);

        $this->actingAs($petani)->get(route('dashboard'))->assertStatus(200);
        $this->actingAs($petani)->get(route('petani.pasokan-panen'))->assertStatus(200);
        $this->actingAs($petani)->get(route('petani.penawaran-pasokan'))->assertStatus(200);

        $this->actingAs($user)->get(route('dashboard'))->assertStatus(200);
        $this->actingAs($user)->get(route('orders.create'))->assertStatus(200);
    }
}
