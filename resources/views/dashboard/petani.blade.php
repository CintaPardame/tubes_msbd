@extends('dashboard.layout')

@section('title', 'Petani / Produsen Dashboard (Level 2)')

@section('content')
<div class="space-y-8">
    
    <!-- Header -->
    <div class="bg-forest text-cream p-6 sm:p-8 rounded-3xl shadow-md flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <span class="px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-xs font-bold uppercase tracking-wider inline-block mb-2 border border-emerald-500/30">
                Hak Akses: Petani & Produsen Biji Kopi (Level 2)
            </span>
            <h1 class="font-serif font-bold text-2xl sm:text-3xl text-cream">Monitoring Pasokan & Hasil Kebun</h1>
            <p class="text-xs text-cream/70 mt-1">Laporan pasokan biji kopi single origin dari perkebunan hulu mitra C3, kapasitas stok sangrai, dan penyerapan pasar.</p>
        </div>

        <div class="bg-forest-light px-4 py-3 rounded-2xl border border-emerald-600/30 text-xs">
            <span class="text-emerald-300 block font-semibold">Status Kemitraan:</span>
            <span class="font-bold text-cream">Direct Trade Terverifikasi 🌿</span>
        </div>
    </div>

    <!-- Metric Summary -->
     <div class="flex flex-wrap justify-end gap-3">
    <a href="{{ route('petani.pasokan-panen') }}"
        class="bg-forest hover:bg-forest-light text-cream px-6 py-3 rounded-xl font-semibold">
        Kelola Pasokan Panen
    </a>

    <a href="{{ route('petani.penawaran-pasokan') }}"
        class="bg-forest hover:bg-forest-light text-cream px-6 py-3 rounded-xl font-semibold">
        Penawaran Pasokan
    </a>
 </div>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
        <div class="bg-white p-6 rounded-3xl border border-sand shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs text-stone-500 block">Total Pasokan Stok Siap Jual</span>
                <span class="font-serif font-bold text-3xl text-forest mt-1 block">{{ $totalStockKg }} kg</span>
                <span class="text-[11px] text-emerald-700 font-medium">Dalam kemasan paket 1 kg</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v17.25m0 0c-1.472 0-2.882.265-4.185.75M12 20.25c1.472 0 2.882.265 4.185.75M18.75 4.97A48.416 48.416 0 0 0 12 4.5c-2.291 0-4.545.16-6.75.47m13.5 0c1.01.143 2.01.317 3 .52m-3-.52 2.62 10.726c.122.499-.106 1.028-.589 1.202a5.988 5.988 0 0 1-2.031.352 5.988 5.988 0 0 1-2.031-.352c-.483-.174-.711-.703-.59-1.202L18.75 4.971Zm-16.5.52c.99-.203 1.99-.377 3-.52m0 0 2.62 10.726c.122.499-.106 1.028-.589 1.202a5.989 5.989 0 0 1-2.031.352 5.989 5.989 0 0 1-2.031-.352c-.483-.174-.711-.703-.59-1.202L5.25 4.971Z"/></svg>
            </div>
        </div>

        <div class="bg-white p-6 rounded-3xl border border-sand shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs text-stone-500 block">Penyerapan Biji Kopi Terjual</span>
                <span class="font-serif font-bold text-3xl text-amber-800 mt-1 block">{{ $totalSalesPackages }} kg</span>
                <span class="text-[11px] text-stone-400">Total paket terdistribusi</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-700 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/></svg>
            </div>
        </div>

        <div class="bg-white p-6 rounded-3xl border border-sand shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs text-stone-500 block">Sentra Perkebunan Mitra</span>
                <span class="font-serif font-bold text-3xl text-forest mt-1 block">{{ $origins->count() }} Daerah</span>
                <span class="text-[11px] text-stone-400">Gayo, Kintamani, Bajawa, dll</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-cream text-forest flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/></svg>
            </div>
        </div>
    </div>

    {{-- Ringkasan Performa Pasokan Pribadi (dari SQL Function fn_get_farmer_summary & View vw_supply_chain_overview) --}}
    @if(isset($farmerStats))
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-sand shadow-sm space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Data Real-Time SQL Function & View</span>
                <h3 class="font-serif font-bold text-xl text-forest">Rekap Kemitraan Pasokan Anda</h3>
            </div>
            <span class="text-[11px] font-mono bg-stone-100 text-stone-600 px-3 py-1 rounded-full">fn_get_farmer_summary({{ auth()->id() }})</span>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="p-4 rounded-2xl bg-stone-50 border border-sand">
                <span class="text-xs text-stone-500 block">Batch Panen Dicatat</span>
                <span class="font-serif font-bold text-2xl text-forest mt-1 block">{{ $farmerStats['total_batches'] }} Batch</span>
            </div>
            <div class="p-4 rounded-2xl bg-stone-50 border border-sand">
                <span class="text-xs text-stone-500 block">Total Panen Tercatat</span>
                <span class="font-serif font-bold text-2xl text-emerald-700 mt-1 block">{{ number_format($farmerStats['total_harvest_kg'], 1, ',', '.') }} kg</span>
            </div>
            <div class="p-4 rounded-2xl bg-stone-50 border border-sand">
                <span class="text-xs text-stone-500 block">Penawaran Menunggu Review</span>
                <span class="font-serif font-bold text-2xl text-amber-700 mt-1 block">{{ $farmerStats['pending_offers'] }} Ajuan</span>
            </div>
            <div class="p-4 rounded-2xl bg-stone-50 border border-sand">
                <span class="text-xs text-stone-500 block">Nilai Pasokan Disetujui</span>
                <span class="font-serif font-bold text-xl text-forest mt-1 block">Rp {{ number_format($farmerStats['approved_supply_value'], 0, ',', '.') }}</span>
            </div>
        </div>

        @if(isset($mySupplyChain) && $mySupplyChain->isNotEmpty())
        <div class="overflow-x-auto pt-2">
            <table class="w-full text-left text-xs">
                <thead class="bg-cream text-forest font-serif font-bold border-b border-sand">
                    <tr>
                        <th class="p-3">Varietas & Metode</th>
                        <th class="p-3">Asal Kebun</th>
                        <th class="p-3 text-right">Berat (kg)</th>
                        <th class="p-3 text-right">Total Nilai</th>
                        <th class="p-3 text-center">Status Admin</th>
                        <th class="p-3">Catatan Reviewer</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sand">
                    @foreach($mySupplyChain as $sc)
                        <tr>
                            <td class="p-3 font-bold text-forest">{{ $sc->bean_type }}</td>
                            <td class="p-3 text-stone-600">{{ $sc->origin_name }}</td>
                            <td class="p-3 text-right font-semibold">{{ number_format($sc->weight_kg, 1, ',', '.') }} kg</td>
                            <td class="p-3 text-right font-semibold text-forest">Rp {{ number_format($sc->total_purchase_cost, 0, ',', '.') }}</td>
                            <td class="p-3 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase
                                    @if($sc->status === 'disetujui') bg-emerald-100 text-emerald-800
                                    @elseif($sc->status === 'ditolak') bg-rose-100 text-rose-800
                                    @else bg-amber-100 text-amber-800 @endif">
                                    {{ $sc->status }}
                                </span>
                            </td>
                            <td class="p-3 text-stone-500">{{ $sc->admin_notes ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
    @endif

    <!-- Origins / Kebun Binaan -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-sand shadow-sm">
        <h3 class="font-serif font-bold text-xl text-forest mb-2">Sentra Perkebunan Biji Kopi (Origins)</h3>
        <p class="text-xs text-stone-500 mb-6">Data ketinggian dan komoditas varietas kopi yang dibudidayakan para kelompok tani binaan C3</p>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($origins as $origin)
                <div class="p-5 rounded-2xl border border-sand bg-stone-50 flex gap-4 items-start">
                    <img src="{{ $origin->image_url }}" alt="{{ $origin->name }}" class="w-16 h-16 rounded-xl object-cover flex-shrink-0 shadow-sm">
                    <div>
                        <span class="text-[10px] font-bold uppercase text-amber-800 block">{{ $origin->province }}</span>
                        <h4 class="font-serif font-bold text-base text-forest">{{ $origin->name }}</h4>
                        <p class="text-xs text-stone-500 mt-1">Elevasi: <span class="font-semibold text-stone-700">{{ $origin->altitude }}</span></p>
                        <p class="text-[11px] text-emerald-700 font-semibold mt-1">✓ {{ $origin->products_count }} Varian Biji Kopi Aktif</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Produk & Ketersediaan Stok (Kemasan 1 kg) -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-sand shadow-sm">
        <h3 class="font-serif font-bold text-xl text-forest mb-2">Stok Biji Kopi Per Paket (1 kg)</h3>
        <p class="text-xs text-stone-500 mb-6">Monitoring ketersediaan produk per varian pasca sangrai di roastery</p>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-cream text-forest font-serif font-bold border-b border-sand">
                    <tr>
                        <th class="p-3.5">Varian Kopi</th>
                        <th class="p-3.5">Asal Daerah</th>
                        <th class="p-3.5">Metode Olah</th>
                        <th class="p-3.5">Roast Level</th>
                        <th class="p-3.5 text-center">Stok Siap Jual</th>
                        <th class="p-3.5 text-right">Harga / Paket (1kg)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sand">
                    @foreach($products as $p)
                        <tr class="hover:bg-stone-50">
                            <td class="p-3.5 font-bold text-forest text-sm">
                                {{ $p->name }}
                            </td>
                            <td class="p-3.5 text-stone-600">{{ $p->origin->name }}</td>
                            <td class="p-3.5 text-stone-600">{{ $p->process_method }}</td>
                            <td class="p-3.5">
                                <span class="px-2 py-0.5 rounded-md bg-stone-100 text-stone-700 text-[11px] font-medium border border-stone-200">
                                    {{ $p->roast_level }}
                                </span>
                            </td>
                            <td class="p-3.5 text-center font-bold text-forest text-sm">
                                {{ $p->stock }} Paket ({{ $p->stock }} kg)
                            </td>
                            <td class="p-3.5 text-right font-serif font-bold text-forest">
                                Rp {{ number_format($p->price, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
