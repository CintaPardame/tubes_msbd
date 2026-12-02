<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CompanyProfile;
use App\Models\Origin;
use App\Models\Product;
use App\Models\Views\ProductCatalogView;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Menampilkan halaman depan katalog yang membaca harga efektif & promo dari SQL View vw_product_catalog.
     */
    public function index(): View
    {
        $profile = CompanyProfile::first() ?? new CompanyProfile([
            'name' => 'Circle Concordia Coffee',
            'short_name' => 'C3',
            'tagline' => 'Harmony in Every Bean, Circle in Every Cup',
            'about' => 'Menyajikan biji kopi nusantara pilihan berkualitas specialty langsung dari petani lokal.',
            'vision' => 'Menjadi lingkaran penghubung harmoni antara petani kopi nusantara dan penikmat kopi dunia.',
            'mission' => [
                'Menjalin kemitraan direct trade yang etis.',
                'Proses roasting presisi menjaga karakter origin.',
                'Membangun komunitas pecinta kopi spesialti.',
            ],
            'phone' => '+62 823-2083-4007',
            'email' => 'hello@circleconcordiacoffee.com',
            'address' => 'Jl. Sembada III No. 19, Kecamatan Medan Selayang, Kota Medan, Sumatera Utara',
            'instagram' => '@circleconcordia.coffee',
        ]);

        $origins = Origin::withCount('products')->orderBy('name')->get();
        $categories = Category::withCount('products')->get();

        // Baca data katalog & harga efektif hasil kalkulasi SQL Function dari Database View vw_product_catalog
        $catalogMap = collect();
        if (Schema::hasTable('vw_product_catalog') || config('database.default') === 'pgsql') {
            try {
                $catalogMap = ProductCatalogView::all()->keyBy('id');
            } catch (\Throwable) {
                $catalogMap = collect();
            }
        }

        $enrichProduct = function (Product $product) use ($catalogMap) {
            $viewRow = $catalogMap->get($product->id);
            $product->setAttribute('effective_price', $viewRow ? (float) $viewRow->effective_price : (float) $product->price);
            $product->setAttribute('has_active_discount', $viewRow ? (bool) $viewRow->has_active_discount : false);
            $product->setAttribute('active_promo_name', $viewRow?->active_promo_name);
            return $product;
        };

        $popularProducts = Product::with(['origin', 'category'])
            ->where('is_popular', true)
            ->get()
            ->map($enrichProduct);

        $allProducts = Product::with(['origin', 'category'])
            ->orderBy('name')
            ->get()
            ->map($enrichProduct);

        return view('welcome', compact(
            'profile',
            'origins',
            'popularProducts',
            'allProducts',
            'categories'
        ));
    }
}
