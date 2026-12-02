@extends('dashboard.layout')

@section('title', 'Pusat Kontrol MSBD & Database Recovery')

@section('content')
<div class="space-y-8">

    <!-- Hero Header -->
    <section class="bg-forest text-cream p-6 sm:p-8 rounded-3xl shadow-md flex flex-col lg:flex-row lg:items-center justify-between gap-5">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="px-3 py-1 rounded-full bg-amberCustom/20 border border-amberCustom/40 text-amberCustom text-[11px] font-bold uppercase tracking-wider">
                    Manajemen Sistem Basis Data (MSBD)
                </span>
                <span class="px-3 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 text-[11px] font-bold">
                    PostgreSQL · Schema public
                </span>
            </div>
            <h1 class="font-serif font-bold text-2xl sm:text-3xl">Pusat Objek Basis Data, Hak Akses & Recovery</h1>
            <p class="text-xs sm:text-sm text-cream/75 mt-1 max-w-3xl">
                Monitoring real-time seluruh objek PostgreSQL (Views, Stored Procedures, Functions, Triggers, Database Roles, ACID Transactions) serta manajemen Backup & Point-in-Time Recovery.
            </p>
        </div>

        <a href="{{ route('dashboard') }}" class="shrink-0 bg-cream text-forest px-4 py-2.5 rounded-xl text-xs font-bold hover:bg-amberCustom transition self-start lg:self-auto">
            ← Kembali ke Admin Dashboard
        </a>
    </section>

    <!-- Summary Metric Pills (7 Pilar MSBD) -->
    <section class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-sand shadow-sm">
            <span class="text-[11px] text-stone-500 font-semibold block">SQL Views</span>
            <span class="font-serif text-2xl font-bold text-forest mt-1 block">{{ count($catalog['views']) }}</span>
            <span class="text-[10px] text-emerald-700 font-medium">vw_* aktif</span>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-sand shadow-sm">
            <span class="text-[11px] text-stone-500 font-semibold block">Stored Procedures</span>
            <span class="font-serif text-2xl font-bold text-forest mt-1 block">{{ count($catalog['procedures']) }}</span>
            <span class="text-[10px] text-emerald-700 font-medium">sp_* siap CALL</span>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-sand shadow-sm">
            <span class="text-[11px] text-stone-500 font-semibold block">SQL Functions</span>
            <span class="font-serif text-2xl font-bold text-forest mt-1 block">{{ count($catalog['functions']) }}</span>
            <span class="text-[10px] text-amber-800 font-medium">+ {{ count($catalog['triggerFunctions']) }} Trigger Fn</span>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-sand shadow-sm">
            <span class="text-[11px] text-stone-500 font-semibold block">Active Triggers</span>
            <span class="font-serif text-2xl font-bold text-forest mt-1 block">{{ count($catalog['triggers']) }}</span>
            <span class="text-[10px] text-emerald-700 font-medium">Stok, Harga & Audit</span>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-sand shadow-sm">
            <span class="text-[11px] text-stone-500 font-semibold block">Role Grants</span>
            <span class="font-serif text-2xl font-bold text-forest mt-1 block">{{ count($catalog['roleGrants']) }}</span>
            <span class="text-[10px] text-blue-700 font-medium">4 PostgreSQL Roles</span>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-sand shadow-sm">
            <span class="text-[11px] text-stone-500 font-semibold block">Recovery Points</span>
            <span class="font-serif text-2xl font-bold text-amber-800 mt-1 block">{{ $backups->count() }}</span>
            <span class="text-[10px] text-stone-500 font-medium">{{ $auditLogs->count() }} log terbaru</span>
        </div>
    </section>

    <!-- =================================================================== -->
    <!-- BAGIAN 1: DATABASE RECOVERY (BACKUP .SQL & ATOMIC RESTORE)          -->
    <!-- =================================================================== -->
    <section class="bg-white rounded-3xl p-6 sm:p-8 border border-sand shadow-sm space-y-6">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-sand pb-5">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-widest text-amber-700">Pilar 1 · Database Recovery & Disaster Management</span>
                <h2 class="font-serif text-xl font-bold text-forest mt-1">Manajemen Backup (.sql) & Pemulihan Transaksional</h2>
                <p class="text-xs text-stone-500 mt-1">
                    Membuat snapshot penuh 13 tabel bisnis ke file <code>.sql</code> dan memulihkannya secara atomik menggunakan <code>BEGIN</code>, <code>SAVEPOINT</code>, dan <code>COMMIT / ROLLBACK</code>.
                </p>
            </div>

            <form action="{{ route('admin.msbd.backups.store') }}" method="POST" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                @csrf
                <input type="text" name="notes" placeholder="Catatan backup (opsional)..." class="rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-xs outline-none focus:border-forest min-w-[220px]">
                <button type="submit" class="rounded-xl bg-forest hover:bg-forest-light text-cream px-4 py-2.5 text-xs font-bold shadow-sm transition whitespace-nowrap inline-flex items-center justify-center gap-1.5">
                    <svg class="w-4 h-4 text-amberCustom" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                    <span>Buat Backup Baru (.sql)</span>
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-cream text-forest font-serif font-bold border-b border-sand">
                    <tr>
                        <th class="p-3.5">Nama File Backup</th>
                        <th class="p-3.5">Tipe</th>
                        <th class="p-3.5 text-center">Cakupan Data</th>
                        <th class="p-3.5 text-right">Ukuran</th>
                        <th class="p-3.5">Waktu Dibuat</th>
                        <th class="p-3.5">Terakhir Direstore</th>
                        <th class="p-3.5 text-right">Aksi Recovery</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sand">
                    @forelse($backups as $bk)
                        <tr class="hover:bg-stone-50">
                            <td class="p-3.5">
                                <div class="font-mono font-bold text-forest">{{ $bk->filename }}</div>
                                <div class="text-[11px] text-stone-500">{{ $bk->notes }}</div>
                            </td>
                            <td class="p-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-stone-100 text-stone-700 border border-stone-200">
                                    {{ $bk->backup_type }}
                                </span>
                            </td>
                            <td class="p-3.5 text-center font-semibold text-stone-700">
                                {{ $bk->tables_count }} tabel · {{ $bk->rows_count }} baris
                            </td>
                            <td class="p-3.5 text-right font-mono text-stone-600">
                                {{ number_format($bk->size_bytes / 1024, 1) }} KB
                            </td>
                            <td class="p-3.5 text-stone-600">
                                {{ $bk->created_at?->format('d M Y H:i:s') }}
                                <div class="text-[10px] text-stone-400">oleh {{ $bk->creator?->name ?? 'System' }}</div>
                            </td>
                            <td class="p-3.5 text-stone-600">
                                @if($bk->restored_at)
                                    <span class="text-emerald-700 font-semibold">{{ $bk->restored_at->format('d M Y H:i:s') }}</span>
                                @else
                                    <span class="text-stone-400">Belum pernah</span>
                                @endif
                            </td>
                            <td class="p-3.5 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.msbd.backups.download', $bk) }}" class="px-3 py-1.5 rounded-lg bg-stone-100 hover:bg-stone-200 text-stone-700 font-semibold transition">
                                        ⬇ Unduh .sql
                                    </a>
                                    <form action="{{ route('admin.msbd.backups.restore', $bk) }}" method="POST" onsubmit="return confirm('Pulihkan seluruh tabel bisnis ke titik backup {{ $bk->filename }}?')">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-amberCustom hover:bg-amber-400 text-forest font-bold transition">
                                            ⟳ Restore DB
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-6 text-center text-stone-400">Belum ada titik backup tersimpan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- =================================================================== -->
    <!-- BAGIAN 2: SIMULASI TRANSACTION + SAVEPOINT & UJI SQL FUNCTION       -->
    <!-- =================================================================== -->
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Simulasi Transaction & Savepoint Rollback -->
        <div class="bg-white rounded-3xl p-6 border border-sand shadow-sm flex flex-col justify-between space-y-5">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-widest text-rose-700">Pilar 2 · ACID Transaction & Trigger Guard</span>
                <h3 class="font-serif text-lg font-bold text-forest mt-1">Uji Atomicity, Savepoint & Rollback</h3>
                <p class="text-xs text-stone-500 mt-1">
                    Menguji transaksi yang mengubah stok sementara (+999 paket), membuat <code>SAVEPOINT</code>, menguji penolakan Trigger <code>trg_products_validate_min_price</code>, lalu mengeksekusi <code>ROLLBACK</code> penuh agar stok & harga tetap konsisten.
                </p>

                @if(session('transaction_demo'))
                    @php $demo = session('transaction_demo'); @endphp
                    <div class="mt-4 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs space-y-1 text-emerald-900">
                        <div class="font-bold">Bukti Konsistensi Data ({{ $demo['product_name'] }}):</div>
                        <div>• Stok Sebelum vs Sesudah Rollback: <strong>{{ $demo['stock_before'] }} paket → {{ $demo['stock_after'] }} paket</strong></div>
                        <div>• Harga Sebelum vs Sesudah Rollback: <strong>Rp {{ number_format($demo['price_before'], 0, ',', '.') }} → Rp {{ number_format($demo['price_after'], 0, ',', '.') }}</strong></div>
                        @if($demo['trigger_message'])
                            <div class="text-[11px] text-rose-700 pt-1 font-mono break-all">Trigger Guard: {{ $demo['trigger_message'] }}</div>
                        @endif
                    </div>
                @endif
            </div>

            <form action="{{ route('admin.msbd.simulate_transaction') }}" method="POST" class="flex flex-col sm:flex-row gap-3">
                @csrf
                <select name="product_id" class="flex-1 rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-xs font-medium text-stone-700 outline-none" required>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}">{{ $p->name }} (Stok: {{ $p->stock }} | Min: Rp {{ number_format((float) $p->min_price, 0, ',', '.') }})</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-xl bg-rose-700 hover:bg-rose-800 text-white px-4 py-2.5 text-xs font-bold transition whitespace-nowrap">
                    ⚡ Jalankan Simulasi Rollback
                </button>
            </form>
        </div>

        <!-- Kalkulator Live SQL Function -->
        <div class="bg-white rounded-3xl p-6 border border-sand shadow-sm flex flex-col justify-between space-y-5">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-widest text-emerald-700">Pilar 3 · Eksekusi Langsung SQL Function</span>
                <h3 class="font-serif text-lg font-bold text-forest mt-1">Uji Fungsi <code>fn_calculate_roasted_output</code></h3>
                <p class="text-xs text-stone-500 mt-1">
                    Memanggil fungsi PL/pgSQL langsung di server PostgreSQL melalui <code>SELECT * FROM fn_calculate_roasted_output(green_kg, shrinkage_pct)</code>.
                </p>
            </div>

            <form action="{{ route('admin.msbd.test_function') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold text-stone-600 mb-1">Green Bean (kg)</label>
                    <input type="number" step="0.1" min="0.1" name="green_kg" value="65" class="w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2.5 text-xs font-bold" required>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-stone-600 mb-1">Penyusutan (%)</label>
                    <input type="number" step="0.1" min="0" max="99" name="shrinkage_pct" value="14.5" class="w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2.5 text-xs font-bold" required>
                </div>
                <button type="submit" class="rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white px-4 py-2.5 text-xs font-bold transition">
                    ▶ Panggil Function
                </button>
            </form>
        </div>
    </section>

    <!-- =================================================================== -->
    <!-- BAGIAN 3: PREVIEW DATA DARI SQL VIEWS (vw_product_catalog & order)  -->
    <!-- =================================================================== -->
    <section class="bg-white rounded-3xl p-6 sm:p-8 border border-sand shadow-sm space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-widest text-amber-700">Pilar 4 · Database Views (Live Query)</span>
                <h2 class="font-serif text-xl font-bold text-forest mt-1">Data Katalog Terintegrasi dari <code>vw_product_catalog</code></h2>
                <p class="text-xs text-stone-500">Menggabungkan <code>products</code>, <code>origins</code>, <code>categories</code>, <code>promotions</code>, dan fungsi <code>fn_get_effective_product_price()</code>.</p>
            </div>
            <span class="font-mono text-[11px] bg-cream text-forest px-3 py-1 rounded-full border border-sand">SELECT * FROM vw_product_catalog</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-cream text-forest font-serif font-bold border-b border-sand">
                    <tr>
                        <th class="p-3">Produk</th>
                        <th class="p-3">Origin & Elevasi</th>
                        <th class="p-3">Kategori</th>
                        <th class="p-3 text-right">Harga Dasar</th>
                        <th class="p-3 text-right">Harga Minimum</th>
                        <th class="p-3 text-right">Harga Efektif (Function)</th>
                        <th class="p-3 text-center">Promo Aktif</th>
                        <th class="p-3 text-center">Stok</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sand">
                    @foreach($productCatalogView as $row)
                        <tr class="hover:bg-stone-50">
                            <td class="p-3 font-bold text-forest">{{ $row->name }}</td>
                            <td class="p-3 text-stone-600">{{ $row->origin_name }} <span class="text-[10px] text-stone-400">({{ $row->origin_altitude }})</span></td>
                            <td class="p-3">{{ $row->category_name }}</td>
                            <td class="p-3 text-right">Rp {{ number_format($row->base_price, 0, ',', '.') }}</td>
                            <td class="p-3 text-right text-stone-500">Rp {{ number_format((float) $row->min_price, 0, ',', '.') }}</td>
                            <td class="p-3 text-right font-bold {{ $row->has_active_discount ? 'text-emerald-700' : 'text-forest' }}">
                                Rp {{ number_format($row->effective_price, 0, ',', '.') }}
                            </td>
                            <td class="p-3 text-center">
                                @if($row->has_active_discount)
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">{{ $row->active_promo_name }}</span>
                                @else
                                    <span class="text-stone-400">-</span>
                                @endif
                            </td>
                            <td class="p-3 text-center font-bold">{{ $row->stock }} kg</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <!-- =================================================================== -->
    <!-- BAGIAN 4: KATALOG STORED PROCEDURES, FUNCTIONS & TRIGGERS           -->
    <!-- =================================================================== -->
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Stored Procedures & Regular Functions -->
        <div class="bg-white rounded-3xl p-6 border border-sand shadow-sm space-y-4">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-widest text-amber-700">Pilar 5 · Katalog pg_proc</span>
                <h3 class="font-serif text-lg font-bold text-forest mt-1">Stored Procedures & SQL Functions</h3>
            </div>

            <div class="space-y-2.5">
                <div class="text-xs font-bold text-stone-500 uppercase tracking-wider">Stored Procedures (CALL)</div>
                @foreach($catalog['procedures'] as $proc)
                    <div class="p-3 rounded-xl bg-stone-50 border border-sand">
                        <div class="font-mono text-xs font-bold text-forest">{{ $proc->name }}</div>
                        <div class="font-mono text-[10px] text-stone-500 mt-0.5">({{ $proc->arguments }})</div>
                    </div>
                @endforeach

                <div class="text-xs font-bold text-stone-500 uppercase tracking-wider pt-2">SQL Functions (SELECT)</div>
                @foreach($catalog['functions'] as $fn)
                    <div class="p-3 rounded-xl bg-stone-50 border border-sand">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-xs font-bold text-emerald-800">{{ $fn->name }}({{ $fn->arguments }})</span>
                            <span class="text-[10px] font-mono bg-emerald-50 text-emerald-700 px-2 py-0.5 rounded">→ {{ $fn->return_type }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Database Triggers -->
        <div class="bg-white rounded-3xl p-6 border border-sand shadow-sm space-y-4">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-widest text-amber-700">Pilar 6 · Katalog information_schema.triggers</span>
                <h3 class="font-serif text-lg font-bold text-forest mt-1">Daftar Trigger Aktif di PostgreSQL</h3>
            </div>

            <div class="overflow-x-auto max-h-[430px] overflow-y-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-cream text-forest font-bold sticky top-0">
                        <tr>
                            <th class="p-2.5">Tabel</th>
                            <th class="p-2.5">Nama Trigger</th>
                            <th class="p-2.5">Timing & Event</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sand">
                        @foreach($catalog['triggers'] as $trg)
                            <tr>
                                <td class="p-2.5 font-mono font-semibold text-stone-700">{{ $trg->table_name }}</td>
                                <td class="p-2.5 font-mono text-forest font-bold">{{ $trg->trigger_name }}</td>
                                <td class="p-2.5 text-[11px] text-stone-600">{{ $trg->action_timing }} {{ $trg->events }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- =================================================================== -->
    <!-- BAGIAN 5: HAK AKSES DATABASE ROLES (GRANT PRIVILEGES MATRIX)        -->
    <!-- =================================================================== -->
    <section class="bg-white rounded-3xl p-6 sm:p-8 border border-sand shadow-sm space-y-4">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-widest text-blue-700">Pilar 7 · Hak Akses User Role (PostgreSQL GRANT Matrix)</span>
            <h2 class="font-serif text-xl font-bold text-forest mt-1">Matriks Hak Akses Role di PostgreSQL (<code>role_table_grants</code>)</h2>
            <p class="text-xs text-stone-500">Pemetaan 4 role database: <code>c3_role_admin</code> (Lvl 1), <code>c3_role_kasir</code> (Lvl 2), <code>c3_role_petani</code> (Lvl 2), dan <code>c3_role_konsumen</code> (Lvl 3).</p>
        </div>

        <div class="overflow-x-auto max-h-80 overflow-y-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-cream text-forest font-serif font-bold sticky top-0 border-b border-sand">
                    <tr>
                        <th class="p-3">PostgreSQL Role</th>
                        <th class="p-3">Tabel / View</th>
                        <th class="p-3">Hak Akses (Privileges)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sand">
                    @foreach($catalog['roleGrants'] as $grant)
                        <tr class="hover:bg-stone-50">
                            <td class="p-3 font-mono font-bold text-forest">{{ $grant->role_name }}</td>
                            <td class="p-3 font-mono text-stone-700">{{ $grant->table_name }}</td>
                            <td class="p-3 text-stone-600">{{ $grant->privileges }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <!-- =================================================================== -->
    <!-- BAGIAN 6: AUDIT LOG OTOMATIS & POINT-IN-TIME ROW RECOVERY           -->
    <!-- =================================================================== -->
    <section class="bg-white rounded-3xl p-6 sm:p-8 border border-sand shadow-sm space-y-4">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-widest text-emerald-700">Audit Trail & Row-Level Recovery</span>
            <h2 class="font-serif text-xl font-bold text-forest mt-1">Jejak Perubahan Data Otomatis (<code>database_audit_logs</code>)</h2>
            <p class="text-xs text-stone-500">Direkam otomatis oleh Trigger <code>fn_audit_table_changes()</code>. Admin dapat memulihkan nilai lama (<code>old_values</code>) per baris kapan saja.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-cream text-forest font-serif font-bold border-b border-sand">
                    <tr>
                        <th class="p-3">Waktu</th>
                        <th class="p-3">Tabel & ID</th>
                        <th class="p-3 text-center">Aksi</th>
                        <th class="p-3">Aktor</th>
                        <th class="p-3">Ringkasan Data</th>
                        <th class="p-3 text-right">Row Recovery</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sand">
                    @forelse($auditLogs as $log)
                        <tr class="hover:bg-stone-50">
                            <td class="p-3 text-stone-500 whitespace-nowrap">{{ $log->created_at?->format('d/m H:i:s') }}</td>
                            <td class="p-3 font-mono font-bold text-forest">{{ $log->table_name }} #{{ $log->record_id }}</td>
                            <td class="p-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                    @if($log->action === 'INSERT') bg-emerald-100 text-emerald-800
                                    @elseif($log->action === 'UPDATE') bg-amber-100 text-amber-800
                                    @elseif($log->action === 'RESTORE') bg-blue-100 text-blue-800
                                    @else bg-rose-100 text-rose-800 @endif">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="p-3 text-stone-600">{{ $log->actor?->name ?? 'System / DB' }}</td>
                            <td class="p-3 font-mono text-[10px] text-stone-500 max-w-md truncate">
                                {{ json_encode($log->new_values ?? $log->old_values) }}
                            </td>
                            <td class="p-3 text-right">
                                @if(!empty($log->old_values) && in_array($log->table_name, ['products', 'orders', 'supplies', 'roasting_batches']))
                                    <form action="{{ route('admin.msbd.audit.recover', $log) }}" method="POST" onsubmit="return confirm('Kembalikan baris {{ $log->table_name }} #{{ $log->record_id }} ke kondisi sebelum perubahan ini?')">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-stone-100 hover:bg-amberCustom text-forest font-bold transition">
                                            ↶ Pulihkan Baris
                                        </button>
                                    </form>
                                @else
                                    <span class="text-stone-300">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-6 text-center text-stone-400">Belum ada riwayat perubahan yang tercatat di audit log.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

</div>
@endsection
