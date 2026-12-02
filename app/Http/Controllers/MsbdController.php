<?php

namespace App\Http\Controllers;

use App\Models\DatabaseAuditLog;
use App\Models\DatabaseBackup;
use App\Models\Product;
use App\Models\Views\FinancialSummaryView;
use App\Models\Views\OrderDetailView;
use App\Models\Views\ProductCatalogView;
use App\Models\Views\SupplyChainView;
use App\Services\DatabaseObjectService;
use App\Services\DatabaseRecoveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class MsbdController extends Controller
{
    public function __construct(
        private readonly DatabaseObjectService $dbService,
        private readonly DatabaseRecoveryService $recoveryService
    ) {}

    /**
     * Halaman Pusat Kontrol MSBD: menampilkan status live Views, Functions,
     * Stored Procedures, Triggers, Roles/Privileges, Transaction Demo, Audit Log, & Recovery.
     */
    public function index(): View
    {
        $catalog = $this->dbService->inspectDatabaseCatalog();

        $financialView = FinancialSummaryView::first();
        $productCatalogView = ProductCatalogView::orderBy('name')->get();
        $orderDetailsView = OrderDetailView::orderByDesc('created_at')->take(8)->get();
        $supplyChainView = SupplyChainView::orderByDesc('created_at')->take(8)->get();

        $products = Product::orderBy('name')->get();
        $backups = DatabaseBackup::with('creator')->latest()->get();
        $auditLogs = DatabaseAuditLog::with('actor')->orderByDesc('id')->take(25)->get();

        return view('admin.msbd-center', compact(
            'catalog',
            'financialView',
            'productCatalogView',
            'orderDetailsView',
            'supplyChainView',
            'products',
            'backups',
            'auditLogs'
        ));
    }

    /**
     * Simulasi ACID Transaction + Savepoint + Trigger Guard Rollback.
     */
    public function simulateTransaction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
        ]);

        try {
            $demo = $this->dbService->simulateTransactionRollback((int) $validated['product_id']);

            return back()->with(
                'success',
                "Simulasi ACID Transaction + Savepoint berhasil! Perubahan stok sementara (+999) dan pelanggaran harga minimum pada \"{$demo['product_name']}\" dibatalkan otomatis (Stok tetap {$demo['stock_after']} paket, Harga tetap Rp " . number_format($demo['price_after'], 0, ',', '.') . ').'
            )->with('transaction_demo', $demo);
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal menjalankan simulasi transaksi: ' . $e->getMessage());
        }
    }

    /**
     * Uji langsung SQL Function fn_calculate_roasted_output dari UI.
     */
    public function testFunctionCalculator(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'green_kg' => ['required', 'numeric', 'min:0.1'],
            'shrinkage_pct' => ['required', 'numeric', 'min:0', 'max:99'],
        ]);

        $res = $this->dbService->calculateRoastedOutput(
            (float) $validated['green_kg'],
            (float) $validated['shrinkage_pct']
        );

        return back()->with(
            'success',
            "Hasil eksekusi SQL Function fn_calculate_roasted_output({$validated['green_kg']}, {$validated['shrinkage_pct']}): Berat Sangrai = {$res['roasted_weight_kg']} kg, Paket 1 kg = {$res['packages_produced']} paket."
        );
    }

    /**
     * Membuat snapshot Backup Database (.sql + .json).
     */
    public function createBackup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $backup = $this->recoveryService->createBackup(
                (int) Auth::id(),
                'manual_snapshot',
                $validated['notes'] ?? null
            );

            return back()->with(
                'success',
                "Backup database berhasil dibuat: {$backup->filename} ({$backup->rows_count} baris dari {$backup->tables_count} tabel)."
            );
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal membuat backup database: ' . $e->getMessage());
        }
    }

    /**
     * Mengunduh file dump .sql hasil backup.
     */
    public function downloadBackup(DatabaseBackup $backup): BinaryFileResponse|RedirectResponse
    {
        $fullPath = storage_path('app/' . $backup->file_path);
        if (!file_exists($fullPath)) {
            return back()->with('error', "File {$backup->filename} tidak ditemukan di server.");
        }

        return response()->download($fullPath, $backup->filename, [
            'Content-Type' => 'application/sql',
        ]);
    }

    /**
     * Memulihkan seluruh database dari titik backup terpilih (Database Recovery).
     */
    public function restoreBackup(DatabaseBackup $backup): RedirectResponse
    {
        try {
            $result = $this->recoveryService->restoreBackup($backup, (int) Auth::id());

            return back()->with(
                'success',
                "Database Recovery berhasil! Sebanyak {$result['restored_rows']} baris pada {$result['tables_count']} tabel dipulihkan dari {$result['filename']} secara atomik."
            );
        } catch (Throwable $e) {
            return back()->with('error', 'Restore database gagal (Transaksi di-rollback otomatis): ' . $e->getMessage());
        }
    }

    /**
     * Point-in-time Row Recovery dari Audit Log.
     */
    public function recoverAuditRow(DatabaseAuditLog $auditLog): RedirectResponse
    {
        try {
            $msg = $this->recoveryService->recoverRowFromAuditLog($auditLog, (int) Auth::id());
            return back()->with('success', $msg);
        } catch (Throwable $e) {
            return back()->with('error', 'Pemulihan baris gagal: ' . $e->getMessage());
        }
    }
}
