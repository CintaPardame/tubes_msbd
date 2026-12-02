<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use App\Services\DatabaseObjectService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class KasirController extends Controller
{
    public function __construct(
        private readonly DatabaseObjectService $dbService
    ) {}

    /**
     * Fitur 1: Konfirmasi Pembayaran dengan DB Transaction + Audit Trigger.
     */
    public function confirmPayment(Request $request, Order $order): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$user->isKasir() && !$user->isAdmin()) {
            abort(403, 'Hanya Kasir atau Admin yang dapat memvalidasi pembayaran.');
        }

        DB::beginTransaction();
        try {
            DB::statement("SELECT set_config('app.current_user_id', ?, true)", [(string) $user->id]);

            $order->update([
                'status' => 'diproses_kasir',
                'paid_at' => now(),
                'verified_by' => $user->id,
            ]);

            DB::commit();

            return back()
                ->with('success', "Pembayaran pesanan {$order->order_code} berhasil dikonfirmasi! Status kini 'Diproses Kasir' dan invoice resmi siap dicetak.")
                ->with('print_invoice_order_id', $order->id);
        } catch (Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengonfirmasi pembayaran: ' . $e->getMessage());
        }
    }

    /**
     * Upload Bukti Pembayaran dengan DB Transaction.
     */
    public function uploadPaymentProof(Request $request, Order $order): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$user->isAdmin() && !$user->isKasir() && $order->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses untuk mengunggah bukti pembayaran pesanan ini.');
        }

        $request->validate([
            'payment_proof' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],
        ]);

        DB::beginTransaction();
        try {
            DB::statement("SELECT set_config('app.current_user_id', ?, true)", [(string) $user->id]);

            if ($request->hasFile('payment_proof')) {
                $path = $request->file('payment_proof')->store('payment_proofs', 'public');
                $order->update([
                    'payment_proof' => $path,
                ]);
            }

            DB::commit();
            return back()->with('success', "Bukti pembayaran untuk pesanan {$order->order_code} berhasil diunggah.");
        } catch (Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengunggah bukti pembayaran: ' . $e->getMessage());
        }
    }

    /**
     * Fitur 2: Input Resi Ekspedisi & Serah Terima Pengiriman dengan DB Transaction.
     */
    public function updateShipping(Request $request, Order $order): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$user->isKasir() && !$user->isAdmin()) {
            abort(403, 'Hanya Kasir atau Admin yang dapat memperbarui pengiriman.');
        }

        $validated = $request->validate([
            'courier_name' => ['required', 'string', 'max:100'],
            'tracking_number' => ['required', 'string', 'max:150'],
        ]);

        DB::beginTransaction();
        try {
            DB::statement("SELECT set_config('app.current_user_id', ?, true)", [(string) $user->id]);

            $order->update([
                'courier_name' => $validated['courier_name'],
                'tracking_number' => $validated['tracking_number'],
                'status' => 'dikirim',
                'shipped_at' => now(),
            ]);

            DB::commit();

            return back()->with('success', "Resi {$validated['courier_name']} ({$validated['tracking_number']}) berhasil disimpan. Pesanan {$order->order_code} kini berstatus 'Sedang Dikirim'.");
        } catch (Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memperbarui resi pengiriman: ' . $e->getMessage());
        }
    }

    /**
     * Fitur 3: Rekap Tutup Buku Kasir Harian melalui Stored Procedure sp_close_cashier_shift.
     */
    public function closeShift(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$user->isKasir() && !$user->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $today = Carbon::today();
        $notes = $request->input('notes') ?: ('Tutup buku shift harian kasir per tanggal ' . $today->translatedFormat('d F Y'));

        try {
            $result = $this->dbService->closeCashierShiftViaProcedure(
                $user->id,
                $today->toDateString(),
                $notes
            );

            return back()->with(
                'success',
                "Tutup buku shift berhasil diproses via sp_close_cashier_shift! Total: {$result['total_transactions']} transaksi (Rp " . number_format($result['total_revenue'], 0, ',', '.') . ').'
            );
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal memproses tutup buku shift: ' . $e->getMessage());
        }
    }

    /**
     * Cetak Invoice Resmi (Struk / Faktur Pembelian).
     */
    public function printInvoice(Order $order): View
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$user->isAdmin() && !$user->isKasir() && $order->user_id !== $user->id) {
            abort(403, 'Akses cetak invoice ditolak.');
        }

        $order->load(['user', 'items.product.origin', 'verifier']);
        return view('order.invoice', compact('order'));
    }
}
