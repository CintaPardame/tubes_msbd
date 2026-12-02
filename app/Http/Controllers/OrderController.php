<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Views\ProductCatalogView;
use App\Services\DatabaseObjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

class OrderController extends Controller
{
    public function __construct(
        private readonly DatabaseObjectService $dbService
    ) {}

    /**
     * Menampilkan form pemesanan kopi (1 paket = 1 kg) dengan harga efektif dari SQL View vw_product_catalog.
     */
    public function create(Request $request): View|RedirectResponse
    {
        if (!Auth::check()) {
            return redirect()->route('login')
                ->with('error', 'Silakan masuk (login) terlebih dahulu untuk memesan paket biji kopi.');
        }

        /** @var User $user */
        $user = Auth::user();

        $catalogMap = ProductCatalogView::all()->keyBy('id');

        $products = Product::with(['origin', 'category'])
            ->where('stock', '>', 0)
            ->orderBy('name')
            ->get()
            ->map(function (Product $product) use ($catalogMap) {
                $viewRow = $catalogMap->get($product->id);
                if ($viewRow) {
                    $product->price = $viewRow->effective_price;
                    $product->setAttribute('base_price', $viewRow->base_price);
                    $product->setAttribute('has_active_discount', $viewRow->has_active_discount);
                    $product->setAttribute('active_promo_name', $viewRow->active_promo_name);
                }
                return $product;
            });

        $selectedProductId = $request->query('product_id');
        $selectedProduct = $selectedProductId
            ? $products->firstWhere('id', (int) $selectedProductId)
            : $products->first();

        return view('order.create', compact('products', 'selectedProduct', 'user'));
    }

    /**
     * Menyimpan pesanan baru melalui Stored Procedure sp_place_coffee_order + DB Transaction.
     * Pemotongan stok produk ditangani otomatis oleh Trigger trg_order_items_deduct_stock.
     */
    public function store(Request $request): RedirectResponse
    {
        if (!Auth::check()) {
            return redirect()->route('login')
                ->with('error', 'Silakan login terlebih dahulu untuk memesan.');
        }

        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity_package' => ['required', 'integer', 'min:1'],
            'grind_size' => ['required', 'string', 'in:Biji Utuh,Giling Kasar (Cold Brew/French Press),Giling Sedang (V60/Filter),Giling Halus (Espresso/Tubruk)'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'shipping_phone' => ['required', 'string', 'max:25', 'regex:/^[0-9+\s\-]+$/'],
            'shipping_address' => ['required', 'string'],
            'customer_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $product = Product::findOrFail($validated['product_id']);
        if ($product->stock < $validated['quantity_package']) {
            return back()
                ->with('error', "Maaf, stok varian {$product->name} tidak mencukupi (tersedia {$product->stock} paket 1kg).")
                ->withInput();
        }

        try {
            $order = $this->dbService->placeOrderViaProcedure([
                'user_id' => $user->id,
                'product_id' => (int) $validated['product_id'],
                'quantity_package' => (int) $validated['quantity_package'],
                'grind_size' => $validated['grind_size'],
                'recipient_name' => $validated['recipient_name'],
                'shipping_phone' => $validated['shipping_phone'],
                'shipping_address' => $validated['shipping_address'],
                'customer_notes' => $validated['customer_notes'] ?? null,
            ]);

            return redirect()->route('orders.show', $order)
                ->with('success', "Pesanan {$order->order_code} berhasil diproses melalui Stored Procedure sp_place_coffee_order! Silakan lakukan konfirmasi pembayaran.");
        } catch (Throwable $e) {
            return back()
                ->with('error', 'Terjadi kesalahan saat memproses pesanan: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Menampilkan detail pesanan & invoice.
     */
    public function show(Order $order): View
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$user->isAdmin() && !$user->isKasir() && $order->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses untuk melihat pesanan ini.');
        }

        $order->load(['items.product.origin', 'user', 'verifier']);

        return view('order.show', compact('order'));
    }
}
