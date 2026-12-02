<?php

namespace Database\Seeders;

use App\Models\DailyCashierSummary;
use App\Models\DatabaseBackup;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Origin;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\RoastingBatch;
use App\Models\Supply;
use App\Models\SupplyBatch;
use App\Models\SupplyOffer;
use App\Models\User;
use App\Services\DatabaseObjectService;
use App\Services\DatabaseRecoveryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class MsbdDummyDataSeeder extends Seeder
{
    /**
     * Mengisi data dummy lengkap untuk seluruh tabel & objek MSBD jika belum tersedia.
     */
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();
        $kasir = User::where('role', 'kasir')->first();
        $petani1 = User::where('role', 'petani')->first();
        $konsumen1 = User::where('role', 'user')->first();

        if (!$admin || !$kasir || !$petani1 || !$konsumen1) {
            return;
        }

        // Tambahan akun dummy Petani kedua & Konsumen kedua agar tabel makin hidup
        $petani2 = User::updateOrCreate(
            ['email' => 'petani.bali@c3coffee.com'],
            [
                'name' => 'I Made Wirawan - Kelompok Tani Kintamani',
                'password' => Hash::make('password'),
                'role' => 'petani',
                'level' => 2,
                'phone' => '+62 817-2233-4455',
                'address' => 'Desa Mengani, Kintamani, Bangli, Bali',
            ]
        );

        $konsumen2 = User::updateOrCreate(
            ['email' => 'cafe.senja@c3coffee.com'],
            [
                'name' => 'Kedai Kopi Senja Nusantara',
                'password' => Hash::make('password'),
                'role' => 'user',
                'level' => 3,
                'phone' => '+62 811-9988-7766',
                'address' => 'Jl. Braga No. 48, Bandung, Jawa Barat',
            ]
        );

        $origins = Origin::all()->keyBy('name');
        $gayo = $origins->get('Takengon, Aceh Gayo') ?? Origin::first();
        $bali = $origins->get('Kintamani, Bali') ?? Origin::first();
        $flores = $origins->get('Bajawa, Flores') ?? Origin::first();

        // 1. Dummy Supply Batches (Pasokan Panen Petani)
        if (SupplyBatch::count() === 0 && $gayo && $bali) {
            SupplyBatch::create([
                'user_id' => $petani1->id,
                'origin_id' => $gayo->id,
                'variety' => 'Arabika Timtim & Bourbon',
                'process_method' => 'Washed',
                'harvest_date' => now()->subDays(14)->toDateString(),
                'quantity_kg' => 120.00,
                'status' => 'tersedia',
            ]);

            SupplyBatch::create([
                'user_id' => $petani1->id,
                'origin_id' => $flores ? $flores->id : $gayo->id,
                'variety' => 'Arabika Typica Juria',
                'process_method' => 'Natural',
                'harvest_date' => now()->subDays(9)->toDateString(),
                'quantity_kg' => 85.50,
                'status' => 'tersedia',
            ]);

            SupplyBatch::create([
                'user_id' => $petani2->id,
                'origin_id' => $bali->id,
                'variety' => 'Arabika Kopyol Kintamani',
                'process_method' => 'Honey',
                'harvest_date' => now()->subDays(5)->toDateString(),
                'quantity_kg' => 95.00,
                'status' => 'tersedia',
            ]);
        }

        // 2. Dummy Supply Offers + Supplies via Stored Procedure sp_submit_supply_offer
        $dbService = app(DatabaseObjectService::class);
        if (SupplyOffer::count() === 0 && $gayo && $bali) {
            $offer1 = $dbService->submitSupplyOfferViaProcedure([
                'user_id' => $petani1->id,
                'origin_id' => $gayo->id,
                'variety' => 'Arabika Gayo Lot Puncak',
                'process_method' => 'Washed',
                'harvest_date' => now()->subDays(10)->toDateString(),
                'quantity_kg' => 75.00,
                'offered_price_per_kg' => 92000,
            ]);
            // Setujui penawaran pertama via Stored Procedure sp_review_supply
            $dbService->reviewSupplyViaProcedure(
                $offer1['supply_id'],
                $admin->id,
                'disetujui',
                'Kadar air 11.8% sangat baik, disetujui untuk stok roasting.'
            );

            // Penawaran kedua berstatus menunggu untuk didemokan di Dashboard Admin
            $dbService->submitSupplyOfferViaProcedure([
                'user_id' => $petani2->id,
                'origin_id' => $bali->id,
                'variety' => 'Arabika Kintamani Yellow Honey',
                'process_method' => 'Honey',
                'harvest_date' => now()->subDays(3)->toDateString(),
                'quantity_kg' => 60.00,
                'offered_price_per_kg' => 88000,
            ]);
        }

        // 3. Tambahan Roasting Batch kedua jika baru ada <= 1
        $products = Product::orderBy('id')->get();
        if (RoastingBatch::count() < 2 && $products->count() >= 2) {
            $approvedSupply = Supply::where('status', 'disetujui')->latest('id')->first();
            $dbService->recordRoastingBatchViaProcedure([
                'supply_id' => $approvedSupply?->id,
                'product_id' => $products[1]->id,
                'green_bean_weight_kg' => 40.00,
                'shrinkage_percentage' => 14.50,
                'roasting_cost' => 125000,
                'notes' => 'Batch medium roast profil citrus segar Kintamani',
                'created_by' => $admin->id,
            ]);
        }

        // 4. Tambahan Promo kedua (tipe nominal fixed) agar kedua tipe promo terwakili
        if (Promotion::count() < 2 && $products->count() >= 3) {
            Promotion::firstOrCreate(
                ['name' => 'Potongan Langsung Roastery Bajawa'],
                [
                    'product_id' => $products[2]->id,
                    'discount_type' => 'fixed',
                    'discount_value' => 15000,
                    'start_date' => now()->subDays(2)->toDateString(),
                    'end_date' => now()->addDays(25)->toDateString(),
                    'is_active' => true,
                ]
            );
        }

        // 5. Lengkapi variasi status Orders (dikirim & selesai) untuk Kasir & Laporan Keuangan
        if (!Order::where('order_code', 'ORD-20261201-003')->exists() && $products->count() >= 4) {
            DB::transaction(function () use ($konsumen2, $kasir, $products) {
                DB::statement("SELECT set_config('app.current_user_id', ?, true)", [(string) $kasir->id]);

                // Update order pertama dari CoffeeShopSeeder agar punya verifikator & paid_at hari ini
                Order::where('order_code', 'ORD-20261124-001')->update([
                    'paid_at' => now()->subHours(3),
                    'verified_by' => $kasir->id,
                ]);

                $orderShipped = Order::create([
                    'order_code' => 'ORD-20261201-003',
                    'user_id' => $konsumen2->id,
                    'total_amount' => 640000,
                    'status' => 'dikirim',
                    'recipient_name' => $konsumen2->name,
                    'shipping_phone' => $konsumen2->phone,
                    'shipping_address' => $konsumen2->address,
                    'customer_notes' => 'Kirim pagi untuk stok espresso bar.',
                    'paid_at' => now()->subHours(5),
                    'verified_by' => $kasir->id,
                    'courier_name' => 'JNE Trucking (JTR)',
                    'tracking_number' => 'JNE8829104492ID',
                    'shipped_at' => now()->subHours(2),
                ]);

                OrderItem::create([
                    'order_id' => $orderShipped->id,
                    'product_id' => $products[3]->id,
                    'quantity_package' => 2,
                    'weight_per_package_kg' => 1.00,
                    'unit_price' => 320000,
                    'subtotal' => 640000,
                    'grind_size' => 'Biji Utuh',
                ]);

                $orderCompleted = Order::create([
                    'order_code' => 'ORD-20261130-004',
                    'user_id' => $konsumen2->id,
                    'total_amount' => 480000,
                    'status' => 'selesai',
                    'recipient_name' => $konsumen2->name,
                    'shipping_phone' => $konsumen2->phone,
                    'shipping_address' => $konsumen2->address,
                    'customer_notes' => 'Langganan bulanan house blend.',
                    'paid_at' => now()->subDay(),
                    'verified_by' => $kasir->id,
                    'courier_name' => 'Kurir Roastery C3',
                    'tracking_number' => 'C3-BANDUNG-009',
                    'shipped_at' => now()->subDay()->addHours(2),
                ]);

                OrderItem::create([
                    'order_id' => $orderCompleted->id,
                    'product_id' => $products[4]->id,
                    'quantity_package' => 3,
                    'weight_per_package_kg' => 1.00,
                    'unit_price' => 160000,
                    'subtotal' => 480000,
                    'grind_size' => 'Giling Halus (Espresso/Tubruk)',
                ]);
            });
        }

        // 6. Dummy Rekap Tutup Buku Kasir Harian via Stored Procedure sp_close_cashier_shift
        if (DailyCashierSummary::count() === 0) {
            $dbService->closeCashierShiftViaProcedure(
                $kasir->id,
                now()->subDay()->toDateString(),
                'Rekap tutup buku shift kemarin (otomatis tervalidasi)'
            );

            $dbService->closeCashierShiftViaProcedure(
                $kasir->id,
                now()->toDateString(),
                'Rekap sementara shift operasional hari ini'
            );
        }

        // 7. Buat Snapshot Backup Awal untuk fitur Database Recovery jika belum ada backup
        if (DatabaseBackup::count() === 0) {
            app(DatabaseRecoveryService::class)->createBackup(
                $admin->id,
                'auto_seed',
                'Baseline Recovery Point awal setelah inisialisasi data dummy MSBD'
            );
        }
    }
}
