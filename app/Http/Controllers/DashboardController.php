<?php

namespace App\Http\Controllers;

use App\Models\DailyCashierSummary;
use App\Models\DatabaseAuditLog;
use App\Models\DatabaseBackup;
use App\Models\Order;
use App\Models\Origin;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\RoastingBatch;
use App\Models\Supply;
use App\Models\User;
use App\Models\Views\FinancialSummaryView;
use App\Models\Views\OrderDetailView;
use App\Models\Views\ProductCatalogView;
use App\Models\Views\SupplyChainView;
use App\Services\DatabaseObjectService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DatabaseObjectService $dbService
    ) {}

    /**
     * Mengarahkan user ke dashboard sesuai role & level hak akses.
     */
    public function index(): View|RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->isAdmin()) {
            return $this->adminDashboard();
        }

        return match ($user->role) {
            'kasir' => $this->kasirDashboard(),
            'petani' => $this->petaniDashboard(),
            default => $this->userDashboard(),
        };
    }

    /**
     * Admin Dashboard (Level 1) — Membaca metrik dari SQL View vw_financial_summary & vw_supply_chain_overview.
     */
    private function adminDashboard(): View
    {
        $summaryView = FinancialSummaryView::first();

        $stats = [
            'total_users' => (int) ($summaryView->total_users ?? User::count()),
            'total_orders' => (int) ($summaryView->total_orders ?? Order::count()),
            'total_revenue' => (float) ($summaryView->total_revenue ?? 0),
            'total_farmer_cost' => (float) ($summaryView->total_farmer_cost ?? 0),
            'total_roasting_cost' => (float) ($summaryView->total_roasting_cost ?? 0),
            'net_profit' => (float) ($summaryView->net_profit ?? 0),
            'total_products' => (int) ($summaryView->total_products ?? Product::count()),
            'total_origins' => (int) ($summaryView->total_origins ?? Origin::count()),
            'total_batches' => (int) ($summaryView->total_batches ?? RoastingBatch::count()),
            'total_supplies_pending' => (int) ($summaryView->total_supplies_pending ?? 0),
            'total_stock_packages' => (int) ($summaryView->total_stock_packages ?? Product::sum('stock')),
            'total_backups' => DatabaseBackup::count(),
            'total_audit_logs' => DatabaseAuditLog::count(),
        ];

        $users = User::orderBy('level')->orderBy('role')->get();
        $recentOrders = Order::with(['user', 'items.product'])->latest()->take(8)->get();
        $products = Product::with(['origin', 'promotions'])->orderBy('name')->get();
        $catalogView = ProductCatalogView::orderBy('name')->get();
        $supplies = Supply::with(['user', 'approver'])->latest()->take(10)->get();
        $supplyChainView = SupplyChainView::orderByDesc('created_at')->take(10)->get();
        $approvedSupplies = Supply::with('user')->where('status', 'disetujui')->latest()->get();
        $promotions = Promotion::with('product')->latest()->get();
        $recentBatches = RoastingBatch::with(['product', 'supply'])->latest()->take(5)->get();
        $cashierSummaries = DailyCashierSummary::with('cashier')->latest()->take(10)->get();

        return view('dashboard.admin', compact(
            'stats',
            'users',
            'recentOrders',
            'products',
            'catalogView',
            'supplies',
            'supplyChainView',
            'approvedSupplies',
            'promotions',
            'recentBatches',
            'cashierSummaries'
        ));
    }

    /**
     * Kasir Dashboard (Level 2) — Memanggil SQL Function fn_get_cashier_daily_stats & View vw_order_details.
     */
    private function kasirDashboard(): View
    {
        $orders = Order::with(['user', 'items.product', 'verifier'])->latest()->get();
        $orderDetailsView = OrderDetailView::orderByDesc('created_at')->get();

        $stats = [
            'pending' => Order::where('status', 'menunggu_pembayaran')->count(),
            'processing' => Order::where('status', 'diproses_kasir')->count(),
            'shipping' => Order::where('status', 'dikirim')->count(),
            'completed' => Order::where('status', 'selesai')->count(),
        ];

        $today = Carbon::today();
        $todayStats = $this->dbService->getCashierDailyStats($today->toDateString());

        $dailySummaries = DailyCashierSummary::with('cashier')->latest()->take(5)->get();
        $todaySummary = DailyCashierSummary::whereDate('closing_date', $today)->first();

        return view('dashboard.kasir', compact(
            'orders',
            'orderDetailsView',
            'stats',
            'todayStats',
            'dailySummaries',
            'todaySummary'
        ));
    }

    /**
     * Update status pesanan dengan DB Transaction.
     * Jika status menjadi 'dibatalkan', Trigger trg_orders_restore_stock_on_cancel otomatis mengembalikan stok!
     */
    public function updateOrderStatus(Request $request, Order $order): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'status' => ['required', 'in:menunggu_pembayaran,diproses_kasir,dikirim,selesai,dibatalkan'],
        ]);

        $isOwnerCompleting = $order->user_id === $user->id
            && $order->status === 'dikirim'
            && $validated['status'] === 'selesai';

        if (!$user->isAdmin() && !$user->isKasir() && !$isOwnerCompleting) {
            abort(403, 'Akses ditolak. Hanya Kasir/Admin atau pemilik pesanan (saat barang diterima) yang dapat memperbarui status.');
        }

        DB::beginTransaction();
        try {
            DB::statement("SELECT set_config('app.current_user_id', ?, true)", [(string) $user->id]);
            $order->update(['status' => $validated['status']]);
            DB::commit();

            $extra = $validated['status'] === 'dibatalkan'
                ? ' Stok paket kopi otomatis dikembalikan oleh Trigger PostgreSQL.'
                : '';

            return back()->with('success', "Status pesanan {$order->order_code} diperbarui menjadi {$order->status_label}.{$extra}");
        } catch (Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memperbarui status pesanan: ' . $e->getMessage());
        }
    }

    /**
     * Petani Dashboard (Level 2) — Memanggil SQL Function fn_get_farmer_summary & View vw_supply_chain_overview.
     */
    private function petaniDashboard(): View
    {
        /** @var User $user */
        $user = Auth::user();

        $origins = Origin::withCount('products')->get();
        $products = Product::with(['origin', 'category'])->orderBy('name')->get();

        $totalStockKg = (int) Product::sum('stock');
        $totalSalesPackages = (int) OrderDetailView::where('status', '!=', 'dibatalkan')->sum('total_packages_kg');

        $farmerStats = $this->dbService->getFarmerSummary($user->id);
        $mySupplyChain = SupplyChainView::where('farmer_id', $user->id)->orderByDesc('created_at')->take(8)->get();

        return view('dashboard.petani', compact(
            'origins',
            'products',
            'totalStockKg',
            'totalSalesPackages',
            'farmerStats',
            'mySupplyChain'
        ));
    }

    /**
     * Konsumen Dashboard (Level 3) — Membaca riwayat pesanan & View vw_product_catalog.
     */
    private function userDashboard(): View
    {
        /** @var User $user */
        $user = Auth::user();

        $myOrders = Order::with(['items.product.origin'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $catalogMap = ProductCatalogView::all()->keyBy('id');

        $popularProducts = Product::with(['origin', 'category'])
            ->where('is_popular', true)
            ->get()
            ->map(function (Product $p) use ($catalogMap) {
                $v = $catalogMap->get($p->id);
                if ($v) {
                    $p->setAttribute('effective_price', $v->effective_price);
                    $p->setAttribute('has_active_discount', $v->has_active_discount);
                }
                return $p;
            });

        return view('dashboard.user', compact('myOrders', 'popularProducts'));
    }
}
