@extends('dashboard.layout')

@section('title', 'Penawaran Pasokan Petani')

@section('content')
<div class="space-y-8">

    <!-- Header -->
    <div class="bg-forest text-cream p-6 sm:p-8 rounded-3xl shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-xs font-bold uppercase tracking-wider inline-block mb-2 border border-emerald-500/30">
                Stored Procedure: sp_submit_supply_offer
            </span>
            <h1 class="font-serif font-bold text-2xl sm:text-3xl">Penawaran Pasokan ke Roastery</h1>
            <p class="text-xs sm:text-sm text-cream/75 mt-1">
                Ajukan penawaran hasil panen biji kopi baru—otomatis masuk ke meja persetujuan Admin C3.
            </p>
        </div>

        <a href="{{ route('dashboard') }}" class="bg-cream text-forest px-4 py-2.5 rounded-xl text-xs font-bold hover:bg-amberCustom transition self-start sm:self-auto">
            ← Kembali ke Dashboard
        </a>
    </div>

    @if ($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-2xl text-xs space-y-1">
            @foreach ($errors->all() as $error)
                <p>• {{ $error }}</p>
            @endforeach
        </div>
    @endif

    <!-- Form Penawaran -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-sand shadow-sm">
        <h2 class="font-serif font-bold text-xl text-forest mb-5">Form Ajuan Penawaran Pasokan</h2>

        <form action="{{ route('petani.penawaran-pasokan.store') }}" method="POST" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <label class="block text-xs font-bold text-stone-600 mb-2">Asal Perkebunan (Origin) *</label>
                    <select name="origin_id" class="w-full border border-stone-200 bg-stone-50 rounded-xl px-3.5 py-3 text-sm focus:border-forest outline-none" required>
                        <option value="">-- Pilih asal perkebunan --</option>
                        @foreach($origins as $origin)
                            <option value="{{ $origin->id }}" @selected(old('origin_id') == $origin->id)>
                                {{ $origin->name }} ({{ $origin->province }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-stone-600 mb-2">Varietas Kopi *</label>
                    <input type="text" name="variety" value="{{ old('variety') }}" placeholder="Contoh: Arabika Gayo Lot 1" class="w-full border border-stone-200 bg-stone-50 rounded-xl px-3.5 py-3 text-sm focus:border-forest outline-none" required>
                </div>

                <div>
                    <label class="block text-xs font-bold text-stone-600 mb-2">Metode Pengolahan *</label>
                    <select name="process_method" class="w-full border border-stone-200 bg-stone-50 rounded-xl px-3.5 py-3 text-sm focus:border-forest outline-none" required>
                        <option value="">-- Pilih metode --</option>
                        <option value="Washed" @selected(old('process_method') == 'Washed')>Washed</option>
                        <option value="Honey" @selected(old('process_method') == 'Honey')>Honey</option>
                        <option value="Natural" @selected(old('process_method') == 'Natural')>Natural</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-stone-600 mb-2">Tanggal Panen *</label>
                    <input type="date" name="harvest_date" value="{{ old('harvest_date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" class="w-full border border-stone-200 bg-stone-50 rounded-xl px-3.5 py-3 text-sm focus:border-forest outline-none" required>
                </div>

                <div>
                    <label class="block text-xs font-bold text-stone-600 mb-2">Kuantitas Green Bean (kg) *</label>
                    <input type="number" step="0.01" min="0.01" name="quantity_kg" value="{{ old('quantity_kg', '50') }}" class="w-full border border-stone-200 bg-stone-50 rounded-xl px-3.5 py-3 text-sm focus:border-forest outline-none" required>
                </div>

                <div>
                    <label class="block text-xs font-bold text-stone-600 mb-2">Harga Penawaran / kg (Rp) *</label>
                    <input type="number" step="500" min="1000" name="offered_price_per_kg" value="{{ old('offered_price_per_kg', '88000') }}" class="w-full border border-stone-200 bg-stone-50 rounded-xl px-3.5 py-3 text-sm focus:border-forest outline-none" required>
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="bg-forest hover:bg-forest-light text-cream font-bold text-sm px-6 py-3 rounded-xl shadow-sm transition">
                    Kirim Penawaran ke Admin →
                </button>
            </div>
        </form>
    </div>

    <!-- Riwayat Penawaran -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-sand shadow-sm">
        <div class="flex items-center justify-between mb-5">
            <div>
                <h2 class="font-serif font-bold text-xl text-forest">Riwayat Penawaran Pasokan</h2>
                <p class="text-xs text-stone-500">Status otomatis tersinkronisasi saat Admin mengeksekusi <code>sp_review_supply</code>.</p>
            </div>
            <span class="text-xs font-semibold text-stone-500">{{ $supplyOffers->count() }} penawaran</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-cream text-forest font-serif font-bold border-b border-sand">
                    <tr>
                        <th class="p-3.5">Tanggal Panen</th>
                        <th class="p-3.5">Origin</th>
                        <th class="p-3.5">Varietas & Proses</th>
                        <th class="p-3.5 text-right">Berat (kg)</th>
                        <th class="p-3.5 text-right">Harga / kg</th>
                        <th class="p-3.5 text-right">Total Nilai</th>
                        <th class="p-3.5 text-center">Status</th>
                        <th class="p-3.5">Catatan Admin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sand">
                    @forelse($supplyOffers as $offer)
                        <tr class="hover:bg-stone-50">
                            <td class="p-3.5 text-stone-600">{{ $offer->harvest_date?->format('d M Y') ?? $offer->harvest_date }}</td>
                            <td class="p-3.5 font-semibold text-forest">{{ $offer->origin?->name ?? '-' }}</td>
                            <td class="p-3.5">{{ $offer->variety }} · <span class="text-amber-800 font-medium">{{ $offer->process_method }}</span></td>
                            <td class="p-3.5 text-right font-bold">{{ number_format((float) $offer->quantity_kg, 2, ',', '.') }} kg</td>
                            <td class="p-3.5 text-right">Rp {{ number_format((float) ($offer->offered_price_per_kg ?? 85000), 0, ',', '.') }}</td>
                            <td class="p-3.5 text-right font-bold text-forest">
                                Rp {{ number_format((float) $offer->quantity_kg * (float) ($offer->offered_price_per_kg ?? 85000), 0, ',', '.') }}
                            </td>
                            <td class="p-3.5 text-center">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase
                                    @if($offer->status === 'disetujui') bg-emerald-100 text-emerald-800
                                    @elseif($offer->status === 'ditolak') bg-rose-100 text-rose-800
                                    @else bg-amber-100 text-amber-800 @endif">
                                    {{ $offer->status }}
                                </span>
                            </td>
                            <td class="p-3.5 text-stone-500">{{ $offer->supply?->admin_notes ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-8 text-center text-stone-400">Belum ada penawaran pasokan yang diajukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
