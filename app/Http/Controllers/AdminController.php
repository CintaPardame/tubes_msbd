<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Promotion;
use App\Models\Supply;
use App\Models\User;
use App\Services\DatabaseObjectService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

class AdminController extends Controller
{
    public function __construct(
        private readonly DatabaseObjectService $dbService
    ) {}

    // ── Supply Management (Memanggil Stored Procedure sp_review_supply) ──────

    public function approveSupply(Supply $supply): RedirectResponse
    {
        try {
            $this->dbService->reviewSupplyViaProcedure(
                $supply->id,
                (int) Auth::id(),
                'disetujui',
                'Disetujui oleh Admin melalui Stored Procedure sp_review_supply'
            );

            return back()->with('success', "Pasokan {$supply->bean_type} ({$supply->weight_kg} kg) berhasil disetujui via Stored Procedure.");
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal menyetujui pasokan: ' . $e->getMessage());
        }
    }

    public function rejectSupply(Request $request, Supply $supply): RedirectResponse
    {
        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->dbService->reviewSupplyViaProcedure(
                $supply->id,
                (int) Auth::id(),
                'ditolak',
                $validated['admin_notes'] ?? 'Ditolak oleh Admin'
            );

            return back()->with('success', "Pasokan {$supply->bean_type} ditolak via Stored Procedure.");
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal menolak pasokan: ' . $e->getMessage());
        }
    }

    // ── Roasting Batch (Memanggil sp_record_roasting_batch + Trigger Stok) ───

    public function storeRoastingBatch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supply_id' => ['nullable', 'exists:supplies,id'],
            'product_id' => ['required', 'exists:products,id'],
            'green_bean_weight_kg' => ['required', 'numeric', 'min:0.1'],
            'shrinkage_percentage' => ['required', 'numeric', 'min:0', 'max:99'],
            'roasting_cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $result = $this->dbService->recordRoastingBatchViaProcedure([
                'supply_id' => $validated['supply_id'] ?: null,
                'product_id' => (int) $validated['product_id'],
                'green_bean_weight_kg' => (float) $validated['green_bean_weight_kg'],
                'shrinkage_percentage' => (float) $validated['shrinkage_percentage'],
                'roasting_cost' => (float) ($validated['roasting_cost'] ?? 0),
                'notes' => $validated['notes'] ?? null,
                'created_by' => (int) Auth::id(),
            ]);

            return back()->with(
                'success',
                "Batch roasting #{$result['batch_id']} disimpan via sp_record_roasting_batch! {$result['packages_produced']} paket 1 kg otomatis ditambahkan oleh Trigger PostgreSQL."
            );
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal menyimpan batch roasting: ' . $e->getMessage());
        }
    }

    // ── Harga Minimum (Dijaga oleh Trigger trg_products_validate_min_price) ──

    public function updateMinPrice(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'min_price' => ['required', 'numeric', 'min:0'],
        ]);

        DB::beginTransaction();
        try {
            DB::statement("SELECT set_config('app.current_user_id', ?, true)", [(string) Auth::id()]);
            $product->update(['min_price' => $validated['min_price']]);
            DB::commit();

            return back()->with(
                'success',
                "Harga minimum {$product->name} diperbarui menjadi Rp " . number_format((float) $validated['min_price'], 0, ',', '.')
            );
        } catch (QueryException $e) {
            DB::rollBack();
            return back()->with(
                'error',
                'Ditolak oleh Trigger Database (trg_products_validate_min_price): Harga minimum tidak boleh melebihi harga jual produk saat ini (Rp ' . number_format((float) $product->price, 0, ',', '.') . ').'
            );
        } catch (Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memperbarui harga minimum: ' . $e->getMessage());
        }
    }

    // ── User Management (Hak Akses RBAC 3 Level) ─────────────────────────────

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat mengubah akun sendiri.');
        }

        $validated = $request->validate([
            'role' => ['required', 'in:kasir,petani,user'],
        ]);

        $level = match ($validated['role']) {
            'kasir', 'petani' => 2,
            default => 3,
        };

        DB::beginTransaction();
        try {
            DB::statement("SELECT set_config('app.current_user_id', ?, true)", [(string) Auth::id()]);
            $user->update([
                'role' => $validated['role'],
                'level' => $level,
            ]);
            DB::commit();

            return back()->with('success', "Role {$user->name} diperbarui menjadi {$user->role_label} (DB Role: {$user->database_role_name}).");
        } catch (Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengubah role user: ' . $e->getMessage());
        }
    }

    public function deleteUser(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if ($user->isAdmin()) {
            return back()->with('error', 'Akun Admin tidak dapat dihapus.');
        }

        DB::beginTransaction();
        try {
            DB::statement("SELECT set_config('app.current_user_id', ?, true)", [(string) Auth::id()]);
            $name = $user->name;
            $user->delete();
            DB::commit();

            return back()->with('success', "Pengguna {$name} berhasil dihapus.");
        } catch (Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus user (masih memiliki relasi data pasokan/pesanan): ' . $e->getMessage());
        }
    }

    // ── Promotions ───────────────────────────────────────────────────────────

    public function storePromotion(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'name' => ['required', 'string', 'max:255'],
            'discount_type' => ['required', 'in:percentage,fixed'],
            'discount_value' => ['required', 'numeric', 'min:0.01'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        if ($validated['discount_type'] === 'percentage' && $validated['discount_value'] > 100) {
            return back()->with('error', 'Diskon persentase tidak boleh lebih dari 100%.');
        }

        DB::beginTransaction();
        try {
            Promotion::create([
                ...$validated,
                'is_active' => true,
            ]);
            DB::commit();

            return back()->with('success', "Promo \"{$validated['name']}\" berhasil dibuat. Harga efektif otomatis dihitung oleh fn_get_effective_product_price.");
        } catch (Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyimpan promosi: ' . $e->getMessage());
        }
    }

    public function togglePromotion(Promotion $promotion): RedirectResponse
    {
        DB::beginTransaction();
        try {
            $promotion->update(['is_active' => !$promotion->is_active]);
            DB::commit();

            $status = $promotion->is_active ? 'diaktifkan' : 'dinonaktifkan';
            return back()->with('success', "Promo \"{$promotion->name}\" berhasil {$status}.");
        } catch (Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengubah status promo: ' . $e->getMessage());
        }
    }

    public function deletePromotion(Promotion $promotion): RedirectResponse
    {
        DB::beginTransaction();
        try {
            $name = $promotion->name;
            $promotion->delete();
            DB::commit();

            return back()->with('success', "Promo \"{$name}\" berhasil dihapus.");
        } catch (Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus promo: ' . $e->getMessage());
        }
    }
}
