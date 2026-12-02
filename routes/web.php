<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\MsbdController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\SupplyBatchController;
use App\Http\Controllers\SupplyOfferController;
use Illuminate\Support\Facades\Route;

// ── Public Landing Page (Membaca Katalog dari SQL View vw_product_catalog) ──
Route::get('/', [HomeController::class, 'index'])->name('home');

// ── Authentication Routes (Guest) ───────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// ── Protected Routes (Role-Based Access Control Level 1 - 3) ────────────────
Route::middleware(['auth', 'role:admin,kasir,petani,user'])->group(function () {

    // Dashboard Utama (Otomatis menyesuaikan Role Level 1 / 2 / 3)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Update Status Pesanan (Kasir & Admin penuh; Konsumen pemilik boleh konfirmasi selesai saat dikirim)
    Route::patch('/dashboard/orders/{order}/status', [DashboardController::class, 'updateOrderStatus'])
        ->name('dashboard.order.status');

    // ── Level 2: Modul Petani (Pasokan Panen & Penawaran via sp_submit_supply_offer)
    Route::middleware('role:petani,admin')->prefix('petani')->name('petani.')->group(function () {
        Route::get('/pasokan-panen', [SupplyBatchController::class, 'index'])->name('pasokan-panen');
        Route::post('/pasokan-panen', [SupplyBatchController::class, 'store'])->name('pasokan-panen.store');

        Route::get('/penawaran-pasokan', [SupplyOfferController::class, 'index'])->name('penawaran-pasokan');
        Route::post('/penawaran-pasokan', [SupplyOfferController::class, 'store'])->name('penawaran-pasokan.store');
    });

    // ── Level 1: Modul Admin & Pusat Kontrol MSBD + Database Recovery ───────
    Route::middleware(['admin', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {

        // Persetujuan Pasokan & Roasting Batch (Stored Procedures + Triggers)
        Route::patch('/supplies/{supply}/approve', [AdminController::class, 'approveSupply'])->name('supplies.approve');
        Route::patch('/supplies/{supply}/reject', [AdminController::class, 'rejectSupply'])->name('supplies.reject');
        Route::post('/roasting-batches', [AdminController::class, 'storeRoastingBatch'])->name('roasting.store');

        // Harga Minimum (Trigger Guard), Promosi (Function Harga Efektif), & User Matrix
        Route::patch('/products/{product}/min-price', [AdminController::class, 'updateMinPrice'])->name('products.min_price');
        Route::post('/promotions', [AdminController::class, 'storePromotion'])->name('promotions.store');
        Route::patch('/promotions/{promotion}/toggle', [AdminController::class, 'togglePromotion'])->name('promotions.toggle');
        Route::delete('/promotions/{promotion}', [AdminController::class, 'deletePromotion'])->name('promotions.destroy');
        Route::patch('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::delete('/users/{user}', [AdminController::class, 'deleteUser'])->name('users.destroy');

        // Pusat Kontrol MSBD (Views, Functions, Procedures, Triggers, Roles, Transaction, & Recovery)
        Route::get('/msbd', [MsbdController::class, 'index'])->name('msbd.index');
        Route::post('/msbd/simulate-transaction', [MsbdController::class, 'simulateTransaction'])->name('msbd.simulate_transaction');
        Route::post('/msbd/test-function', [MsbdController::class, 'testFunctionCalculator'])->name('msbd.test_function');
        Route::post('/msbd/backups', [MsbdController::class, 'createBackup'])->name('msbd.backups.store');
        Route::get('/msbd/backups/{backup}/download', [MsbdController::class, 'downloadBackup'])->name('msbd.backups.download');
        Route::post('/msbd/backups/{backup}/restore', [MsbdController::class, 'restoreBackup'])->name('msbd.backups.restore');
        Route::post('/msbd/audit-logs/{auditLog}/recover', [MsbdController::class, 'recoverAuditRow'])->name('msbd.audit.recover');
    });

    // ── Level 2: Modul Kasir (Pembayaran, Invoice, Resi, & Tutup Buku Shift) ─
    Route::prefix('kasir')->name('kasir.')->group(function () {
        // Upload bukti & lihat invoice dapat diakses pemilik pesanan, Kasir, atau Admin
        Route::post('/orders/{order}/upload-proof', [KasirController::class, 'uploadPaymentProof'])->name('orders.upload_proof');
        Route::get('/orders/{order}/invoice', [KasirController::class, 'printInvoice'])->name('invoice.print');

        // Aksi operasional khusus Kasir & Admin
        Route::middleware('role:kasir,admin')->group(function () {
            Route::post('/orders/{order}/confirm-payment', [KasirController::class, 'confirmPayment'])->name('orders.confirm_payment');
            Route::patch('/orders/{order}/shipping', [KasirController::class, 'updateShipping'])->name('orders.shipping');
            Route::post('/shift/close', [KasirController::class, 'closeShift'])->name('shift.close');
        });
    });

    // ── Level 3: Pemesanan Paket Biji Kopi (via sp_place_coffee_order) ──────
    Route::get('/order/create', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/order', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/order/{order}', [OrderController::class, 'show'])->name('orders.show');
});
