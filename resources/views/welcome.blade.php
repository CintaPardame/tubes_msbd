<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $profile->name ?? 'Circle Concordia Coffee' }} ({{ $profile->short_name ?? 'C3' }}) — Specialty Coffee Roasters</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,600;0,9..144,700;1,9..144,400&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        serif: ['"Fraunces"', 'serif'],
                        sans: ['"DM Sans"', 'sans-serif'],
                    },
                    colors: {
                        forest: {
                            DEFAULT: '#1A3328',
                            light: '#264939',
                            dark: '#10211A',
                            deep: '#0B1712',
                        },
                        cream: {
                            DEFAULT: '#FAF7F2',
                            warm: '#F4EDE1',
                            dark: '#EAE0CE',
                        },
                        espresso: {
                            DEFAULT: '#231A14',
                            muted: '#57493E',
                            light: '#857467',
                        },
                        amberCustom: {
                            DEFAULT: '#D49A52',
                            dark: '#966120',
                            light: '#F6E4C9',
                        },
                        sand: {
                            DEFAULT: '#E7DDD0',
                            light: '#F3ECE1',
                        }
                    }
                }
            }
        }
    </script>

    <style>
        body {
            background-color: #FAF7F2;
            color: #231A14;
        }
        .arch-frame {
            border-top-left-radius: 220px;
            border-top-right-radius: 220px;
        }
    </style>
</head>
<body class="font-sans antialiased selection:bg-forest selection:text-cream">

    @if(session('success'))
        <div class="bg-emerald-800 text-white text-xs py-2.5 px-4 text-center font-medium flex items-center justify-center gap-2">
            <svg class="w-4 h-4 text-emerald-300" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Announcement Bar -->
    <div class="bg-forest-dark text-cream/90 text-[11px] sm:text-xs py-2.5 px-4 text-center font-medium tracking-wide border-b border-white/10">
        <div class="max-w-7xl mx-auto flex items-center justify-center gap-2.5">
            <span class="w-1.5 h-1.5 rounded-full bg-amberCustom animate-pulse"></span>
            <span>Freshly Roasted to Order &middot; Kemasan Specialty 1 kg (One-Way Valve) &middot; Pengiriman Seluruh Indonesia</span>
        </div>
    </div>

    <!-- Sticky Navigation -->
    <header class="sticky top-0 z-50 bg-cream/90 backdrop-blur-xl border-b border-sand/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between gap-4">
            <!-- Brand -->
            <a href="#beranda" class="flex items-center gap-3 group shrink-0">
                <div class="w-10 h-10 rounded-full bg-forest text-amberCustom flex items-center justify-center font-serif font-bold text-lg shadow-sm ring-1 ring-amberCustom/30 group-hover:scale-105 transition-transform">
                    C<span class="text-[11px] text-cream ml-0.5">3</span>
                </div>
                <div>
                    <span class="font-serif font-bold text-lg sm:text-xl text-forest tracking-tight block leading-none">
                        {{ $profile->name }}
                    </span>
                    <span class="text-[10px] tracking-[0.2em] uppercase text-amberCustom-dark font-semibold block mt-1">
                        Specialty Coffee Roasters
                    </span>
                </div>
            </a>

            <!-- Desktop Navigation -->
            <nav class="hidden lg:flex items-center gap-8 text-[13px] font-medium text-espresso-muted">
                <a href="#beranda" class="hover:text-forest transition-colors">Beranda</a>
                <a href="#origins" class="hover:text-forest transition-colors">Single Origin</a>
                <a href="#koleksi" class="hover:text-forest transition-colors">Koleksi Kopi</a>
                <a href="#proses" class="hover:text-forest transition-colors">Proses Kurasi</a>
                <a href="#visi-misi" class="hover:text-forest transition-colors">Tentang Kami</a>
            </nav>

            <!-- Right Auth / Account Actions -->
            <div class="flex items-center gap-2.5">
                @auth
                    <div class="flex items-center gap-2 bg-white py-1.5 pl-2 pr-2.5 rounded-full border border-sand shadow-sm">
                        <div class="w-7 h-7 rounded-full bg-forest text-amberCustom flex items-center justify-center text-xs font-bold font-serif">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                        <div class="hidden sm:block text-left leading-tight pr-1">
                            <span class="text-xs font-bold text-forest block truncate max-w-[125px]">{{ auth()->user()->name }}</span>
                            <span class="text-[10px] text-espresso-light uppercase tracking-wider font-semibold">{{ auth()->user()->role }}</span>
                        </div>
                        <a href="{{ route('dashboard') }}" class="px-3.5 py-1.5 bg-forest hover:bg-forest-light text-cream rounded-full text-xs font-semibold transition-colors">
                            Dashboard
                        </a>
                        <form action="{{ route('logout') }}" method="POST" class="inline-flex">
                            @csrf
                            <button type="submit" class="w-7 h-7 rounded-full text-stone-400 hover:text-rose-600 hover:bg-rose-50 inline-flex items-center justify-center transition-colors" title="Keluar">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/></svg>
                            </button>
                        </form>
                    </div>
                @else
                    <a href="{{ route('register') }}" class="hidden sm:inline-flex items-center text-xs font-semibold text-forest hover:text-amberCustom-dark px-3.5 py-2 transition-colors">
                        Daftar
                    </a>
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center gap-2 bg-forest hover:bg-forest-light text-cream font-semibold text-xs sm:text-[13px] px-5 py-2.5 rounded-full shadow-sm hover:shadow-md transition-all">
                        <span>Masuk</span>
                        <svg class="w-3.5 h-3.5 text-amberCustom" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                    </a>
                @endauth

                <!-- Mobile Menu Toggle -->
                <button type="button" id="mobileMenuBtn" class="lg:hidden w-10 h-10 rounded-full border border-sand bg-white text-forest inline-flex items-center justify-center hover:bg-cream-warm transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                </button>
            </div>
        </div>

        <!-- Mobile Drawer -->
        <div id="mobileMenu" class="hidden lg:hidden border-t border-sand bg-cream px-4 py-4 space-y-2 text-sm font-medium text-espresso-muted">
            <a href="#beranda" class="block py-2 px-3 rounded-xl hover:bg-cream-warm hover:text-forest">Beranda</a>
            <a href="#origins" class="block py-2 px-3 rounded-xl hover:bg-cream-warm hover:text-forest">Single Origin</a>
            <a href="#koleksi" class="block py-2 px-3 rounded-xl hover:bg-cream-warm hover:text-forest">Koleksi Kopi</a>
            <a href="#proses" class="block py-2 px-3 rounded-xl hover:bg-cream-warm hover:text-forest">Proses Kurasi</a>
            <a href="#visi-misi" class="block py-2 px-3 rounded-xl hover:bg-cream-warm hover:text-forest">Tentang Kami</a>
        </div>
    </header>

    <!-- HERO SECTION -->
    <section id="beranda" class="relative pt-12 pb-20 lg:py-24 overflow-hidden">
        <div class="absolute top-0 right-0 w-[520px] h-[520px] bg-amberCustom/10 rounded-full blur-3xl -translate-y-1/3 translate-x-1/4 pointer-events-none"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-10 items-center">
                <!-- Editorial Copy -->
                <div class="lg:col-span-7">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white border border-sand shadow-xs text-amberCustom-dark text-[11px] font-bold tracking-[0.14em] uppercase mb-6">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                        <span>Direct Trade Nusantara &middot; Roastery Medan</span>
                    </div>

                    <h1 class="font-serif font-bold text-4xl sm:text-5xl lg:text-[58px] text-forest leading-[1.08] tracking-tight mb-6">
                        Kopi spesialti pilihan, langsung dari petani ke cangkir Anda.
                    </h1>

                    <p class="text-base sm:text-lg text-espresso-muted leading-relaxed max-w-xl mb-9">
                        {{ $profile->about }}
                    </p>

                    <div class="flex flex-wrap items-center gap-3.5">
                        <a href="{{ route('orders.create') }}"
                           class="inline-flex items-center gap-2.5 px-7 py-3.5 rounded-full bg-forest hover:bg-forest-light text-cream font-semibold text-sm shadow-md hover:shadow-lg transition-all">
                            <span>Pesan Paket 1 kg</span>
                            <svg class="w-4 h-4 text-amberCustom" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                        </a>
                        <a href="#koleksi"
                           class="inline-flex items-center gap-2 px-7 py-3.5 rounded-full bg-white border border-sand hover:border-forest text-forest font-semibold text-sm shadow-xs transition-all">
                            <span>Jelajahi Koleksi</span>
                        </a>
                    </div>

                    <!-- Trust Metrics -->
                    <div class="mt-12 pt-8 border-t border-sand grid grid-cols-3 gap-6 max-w-lg">
                        <div>
                            <span class="font-serif font-bold text-2xl sm:text-3xl text-forest block">{{ $origins->count() }}+</span>
                            <span class="text-xs text-espresso-light">Sentra Origin</span>
                        </div>
                        <div>
                            <span class="font-serif font-bold text-2xl sm:text-3xl text-forest block">100%</span>
                            <span class="text-xs text-espresso-light">Direct Trade Etis</span>
                        </div>
                        <div>
                            <span class="font-serif font-bold text-2xl sm:text-3xl text-forest block">1 kg</span>
                            <span class="text-xs text-espresso-light">Standar Roastery</span>
                        </div>
                    </div>
                </div>

                <!-- Visual Column -->
                <div class="lg:col-span-5 flex justify-center lg:justify-end relative">
                    <div class="relative w-full max-w-[380px]">
                        <div class="arch-frame overflow-hidden bg-forest shadow-2xl ring-1 ring-sand aspect-[3/4] relative">
                            <img src="https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?q=80&w=900&auto=format&fit=crop"
                                 alt="Circle Concordia Coffee Roasting"
                                 class="w-full h-full object-cover object-center scale-105 hover:scale-110 transition-transform duration-700">
                            <div class="absolute inset-0 bg-gradient-to-t from-forest-deep/85 via-forest-deep/15 to-transparent"></div>
                            <div class="absolute bottom-7 left-7 right-7 text-cream">
                                <span class="font-serif italic text-sm text-amberCustom block">{{ $profile->tagline }}</span>
                                <p class="text-xs text-cream/80 mt-1">Kurasi Arabika & Fine Robusta Nusantara</p>
                            </div>
                        </div>

                        <!-- Floating Quality Card -->
                        <div class="absolute -bottom-5 -left-4 sm:-left-8 bg-white/95 backdrop-blur-md p-4 rounded-2xl shadow-xl border border-sand max-w-[240px]">
                            <div class="flex items-center gap-2 mb-1.5">
                                <span class="w-6 h-6 rounded-full bg-forest/10 text-forest inline-flex items-center justify-center">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                                </span>
                                <span class="text-[11px] font-bold text-forest uppercase tracking-wider">Standar Kemasan</span>
                            </div>
                            <p class="text-xs text-espresso-muted leading-relaxed">
                                Setiap paket <strong class="text-forest">1 kg (1.000g)</strong> disegel dengan <em>one-way degassing valve</em> untuk menjaga kesegaran aroma.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- VALUE PROPOSITION BAND -->
    <section class="bg-forest text-cream py-12 border-y border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="flex items-start gap-4 md:pr-6 md:border-r md:border-white/10">
                    <div class="w-10 h-10 rounded-xl bg-white/10 text-amberCustom flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/></svg>
                    </div>
                    <div>
                        <h3 class="font-serif font-bold text-base text-amberCustom">Asal Kebun Tertelusur</h3>
                        <p class="text-xs text-cream/75 mt-1 leading-relaxed">Setiap lot biji kopi tercatat lengkap mulai dari petani mitra, varietas, elevasi, hingga metode proses pascapanen.</p>
                    </div>
                </div>

                <div class="flex items-start gap-4 md:px-2 md:border-r md:border-white/10">
                    <div class="w-10 h-10 rounded-xl bg-white/10 text-amberCustom flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/></svg>
                    </div>
                    <div>
                        <h3 class="font-serif font-bold text-base text-amberCustom">Roasting Presisi Per Batch</h3>
                        <p class="text-xs text-cream/75 mt-1 leading-relaxed">Profil sangrai disesuaikan karakter tiap origin dengan pemantauan penyusutan untuk konsistensi rasa terbaik.</p>
                    </div>
                </div>

                <div class="flex items-start gap-4 md:pl-2">
                    <div class="w-10 h-10 rounded-xl bg-white/10 text-amberCustom flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/></svg>
                    </div>
                    <div>
                        <h3 class="font-serif font-bold text-base text-amberCustom">Pilihan Gilingan Custom</h3>
                        <p class="text-xs text-cream/75 mt-1 leading-relaxed">Tersedia Biji Utuh, Giling Kasar (French Press), Sedang (V60/Filter), hingga Halus (Espresso & Tubruk).</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ORIGINS SECTION -->
    <section id="origins" class="py-20 lg:py-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between mb-12 gap-4">
                <div class="max-w-2xl">
                    <span class="text-xs font-bold uppercase tracking-[0.18em] text-amberCustom-dark">Peta Perkebunan Mitra</span>
                    <h2 class="font-serif font-bold text-3xl sm:text-4xl text-forest mt-2">Asal Biji Kopi Nusantara</h2>
                    <p class="text-sm text-espresso-muted mt-2.5 leading-relaxed">
                        Kami bermitra langsung dengan kelompok tani di dataran tinggi vulkanik terbaik Indonesia untuk menjaga mutu panen dan kesejahteraan petani.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($origins as $origin)
                    <article class="bg-white rounded-2xl p-6 border border-sand shadow-xs hover:shadow-md hover:border-amberCustom/60 transition-all flex flex-col justify-between group">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <span class="text-[11px] font-bold tracking-wider uppercase text-amberCustom-dark">{{ $origin->province }}</span>
                                <span class="inline-flex items-center gap-1 text-[11px] font-medium text-espresso-muted bg-cream-warm px-2.5 py-1 rounded-full">
                                    <svg class="w-3 h-3 text-amberCustom-dark" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Z"/></svg>
                                    {{ $origin->altitude }}
                                </span>
                            </div>
                            <h3 class="font-serif font-bold text-xl text-forest group-hover:text-amberCustom-dark transition-colors">
                                {{ $origin->name }}
                            </h3>
                            <p class="text-xs text-espresso-muted mt-2.5 leading-relaxed">
                                {{ $origin->description }}
                            </p>
                        </div>

                        <div class="mt-6 pt-4 border-t border-sand/70 flex items-center justify-between text-xs">
                            <span class="font-semibold text-forest">{{ $origin->products_count }} Varian Tersedia</span>
                            <a href="#koleksi" class="text-amberCustom-dark font-semibold hover:text-forest inline-flex items-center gap-1 transition-colors">
                                <span>Lihat Varian</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <!-- PRODUCT CATALOG SECTION (INTERACTIVE CATEGORY FILTER) -->
    <section id="koleksi" class="py-20 lg:py-24 bg-cream-warm/70 border-y border-sand">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between mb-10 gap-6">
                <div>
                    <span class="text-xs font-bold uppercase tracking-[0.18em] text-amberCustom-dark">Katalog Roastery</span>
                    <h2 class="font-serif font-bold text-3xl sm:text-4xl text-forest mt-2">Koleksi Biji Kopi Specialty</h2>
                    <p class="text-sm text-espresso-muted mt-2 max-w-xl">
                        Harga berlaku per <strong>1 paket utuh (1.000 gram)</strong>. Diskon promo aktif diterapkan secara otomatis saat pemesanan.
                    </p>
                </div>

                <!-- Interactive Category Filter Pills -->
                <div class="flex flex-wrap items-center gap-2" id="categoryFilters">
                    <button type="button" data-filter="all" class="filter-btn px-4 py-2 rounded-full text-xs font-semibold bg-forest text-cream shadow-xs transition">
                        Semua ({{ $allProducts->count() }})
                    </button>
                    @foreach($categories as $cat)
                        <button type="button" data-filter="{{ $cat->slug }}" class="filter-btn px-4 py-2 rounded-full text-xs font-semibold bg-white text-espresso-muted border border-sand hover:border-forest hover:text-forest transition">
                            {{ $cat->name }} ({{ $cat->products_count }})
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7" id="productsGrid">
                @foreach($allProducts as $product)
                    <article data-category="{{ $product->category->slug }}" class="product-card bg-white rounded-2xl overflow-hidden border border-sand shadow-xs hover:shadow-xl transition-all duration-300 flex flex-col group">
                        <!-- Image -->
                        <div class="relative h-60 overflow-hidden bg-cream-dark">
                            <img src="{{ $product->main_image }}"
                                 alt="{{ $product->name }}"
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/30 via-transparent to-transparent"></div>

                            <div class="absolute top-3.5 left-3.5 flex flex-wrap items-center gap-1.5">
                                <span class="px-2.5 py-1 rounded-full bg-white/95 backdrop-blur-sm text-forest text-[10px] font-bold uppercase tracking-wider shadow-xs">
                                    {{ $product->category->name }}
                                </span>
                                @if($product->is_popular)
                                    <span class="px-2.5 py-1 rounded-full bg-amberCustom text-forest-dark text-[10px] font-bold uppercase tracking-wider shadow-xs">
                                        Best Seller
                                    </span>
                                @endif
                            </div>

                            <span class="absolute bottom-3.5 right-3.5 px-2.5 py-1 rounded-full bg-forest-dark/85 backdrop-blur-sm text-cream text-[10px] font-semibold">
                                {{ $product->roast_level }} Roast
                            </span>
                        </div>

                        <!-- Details -->
                        <div class="p-6 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between gap-2 text-[11px] text-amberCustom-dark font-semibold mb-1.5">
                                    <span class="truncate">{{ $product->origin->name }} &middot; {{ $product->process_method }}</span>
                                    <span class="shrink-0 text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">Stok {{ $product->stock }}</span>
                                </div>

                                <h3 class="font-serif font-bold text-xl text-forest group-hover:text-amberCustom-dark transition-colors">
                                    {{ $product->name }}
                                </h3>

                                <p class="text-xs text-espresso-muted mt-2 leading-relaxed line-clamp-3">
                                    {{ $product->description }}
                                </p>

                                <div class="mt-4 flex flex-wrap gap-1.5">
                                    @foreach(explode(',', $product->flavor_notes) as $note)
                                        <span class="px-2.5 py-0.5 rounded-full bg-cream text-espresso-muted text-[10px] font-medium border border-sand">
                                            {{ trim($note) }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>

                            <div class="mt-6 pt-4 border-t border-sand/80 flex items-end justify-between gap-3">
                                <div>
                                    @if(!empty($product->has_active_discount))
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-[10px] font-bold mb-1">
                                            {{ $product->active_promo_name ?? 'Promo Aktif' }}
                                        </span>
                                        <span class="text-[11px] text-stone-400 line-through block">
                                            Rp {{ number_format($product->price, 0, ',', '.') }}
                                        </span>
                                        <span class="font-serif font-bold text-xl text-emerald-700 leading-none">
                                            Rp {{ number_format($product->effective_price, 0, ',', '.') }}
                                        </span>
                                    @else
                                        <span class="text-[10px] text-espresso-light block font-medium">Harga / Paket 1 kg</span>
                                        <span class="font-serif font-bold text-xl text-forest leading-none">
                                            Rp {{ number_format($product->price, 0, ',', '.') }}
                                        </span>
                                    @endif
                                </div>

                                <a href="{{ route('orders.create', ['product_id' => $product->id]) }}"
                                   class="shrink-0 px-4 py-2.5 rounded-full bg-forest hover:bg-forest-light text-cream font-semibold text-xs inline-flex items-center gap-1.5 shadow-xs transition-all">
                                    <span>Pesan</span>
                                    <svg class="w-3.5 h-3.5 text-amberCustom" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <!-- CURATION PROCESS SECTION (#proses) -->
    <section id="proses" class="py-20 lg:py-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-14">
                <span class="text-xs font-bold uppercase tracking-[0.18em] text-amberCustom-dark">Dari Hulu ke Hilir</span>
                <h2 class="font-serif font-bold text-3xl sm:text-4xl text-forest mt-2">Standar Kurasi & Roasting C3</h2>
                <p class="text-sm text-espresso-muted mt-2.5">
                    Setiap biji kopi melewati tiga tahap kendali mutu ketat sebelum disegel dalam kemasan 1 kg dan dikirim ke alamat Anda.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-7">
                <div class="bg-white rounded-2xl p-7 border border-sand shadow-xs">
                    <span class="font-serif text-3xl font-bold text-amberCustom/70 block mb-4">01</span>
                    <h3 class="font-serif font-bold text-lg text-forest mb-2">Seleksi Panen Direct Trade</h3>
                    <p class="text-xs text-espresso-muted leading-relaxed">
                        Petani mitra mengirimkan sampel biji hijau (<em>green bean</em>) dengan kadar air terkontrol dan pencatatan tanggal panen yang transparan.
                    </p>
                </div>
                <div class="bg-white rounded-2xl p-7 border border-sand shadow-xs">
                    <span class="font-serif text-3xl font-bold text-amberCustom/70 block mb-4">02</span>
                    <h3 class="font-serif font-bold text-lg text-forest mb-2">Precision Small-Batch Roasting</h3>
                    <p class="text-xs text-espresso-muted leading-relaxed">
                        Roaster kami menyangrai per batch dengan pemantauan kurva suhu dan persentase penyusutan untuk menonjolkan karakter rasa asli origin.
                    </p>
                </div>
                <div class="bg-white rounded-2xl p-7 border border-sand shadow-xs">
                    <span class="font-serif text-3xl font-bold text-amberCustom/70 block mb-4">03</span>
                    <h3 class="font-serif font-bold text-lg text-forest mb-2">Quality Check & Pengiriman Segar</h3>
                    <p class="text-xs text-espresso-muted leading-relaxed">
                        Dikemas dengan aluminium foil ber-valve satu arah, digiling sesuai permintaan seduh, dan dikirim cepat dengan nomor resi terlacak.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- VISI & MISI -->
    <section id="visi-misi" class="py-20 lg:py-24 bg-cream-warm border-t border-sand">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch">
                <div class="lg:col-span-5 bg-forest text-cream p-8 sm:p-10 rounded-3xl shadow-lg flex flex-col justify-between">
                    <div>
                        <span class="text-xs uppercase tracking-[0.18em] text-amberCustom font-bold">Visi Utama</span>
                        <h3 class="font-serif font-bold text-2xl sm:text-3xl mt-2 mb-5 text-cream">
                            Lingkaran Harmoni Kopi Nusantara
                        </h3>
                        <blockquote class="text-sm sm:text-base italic font-serif text-cream/90 leading-relaxed border-l-2 border-amberCustom pl-4 py-1">
                            "{{ $profile->vision }}"
                        </blockquote>
                    </div>
                    <p class="mt-8 pt-6 border-t border-white/10 text-xs text-cream/70">
                        Kemitraan direct trade berkelanjutan dan apresiasi kopi specialty nusantara.
                    </p>
                </div>

                <div class="lg:col-span-7 bg-white p-8 sm:p-10 rounded-3xl border border-sand shadow-xs flex flex-col justify-between">
                    <div>
                        <span class="text-xs uppercase tracking-[0.18em] text-amberCustom-dark font-bold">Misi & Komitmen</span>
                        <h3 class="font-serif font-bold text-2xl text-forest mt-2 mb-6">Tiga Pilar Operasional Kami</h3>

                        <div class="space-y-4">
                            @if(!empty($profile->mission) && is_array($profile->mission))
                                @foreach($profile->mission as $idx => $misi)
                                    <div class="flex items-start gap-4 p-4 rounded-2xl bg-cream border border-sand/80">
                                        <div class="w-8 h-8 rounded-full bg-forest text-amberCustom shrink-0 flex items-center justify-center font-bold text-xs font-serif">
                                            0{{ $idx + 1 }}
                                        </div>
                                        <p class="text-xs sm:text-sm text-espresso-muted leading-relaxed font-medium">
                                            {{ $misi }}
                                        </p>
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="bg-forest-dark text-cream pt-16 pb-10 border-t border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @php
                $ownerWaNumber = preg_replace('/[^0-9]/', '', $profile->phone ?? '6282320834007');
                if (str_starts_with($ownerWaNumber, '0')) {
                    $ownerWaNumber = '62' . substr($ownerWaNumber, 1);
                }
            @endphp

            <!-- Consultation Banner -->
            <div class="bg-forest p-8 sm:p-10 rounded-3xl border border-white/10 shadow-xl mb-14 flex flex-col md:flex-row items-center justify-between gap-6">
                <div class="text-center md:text-left">
                    <span class="text-[11px] font-bold uppercase tracking-[0.18em] text-amberCustom block mb-2">Layanan Konsultasi & Pemesanan</span>
                    <h3 class="font-serif font-bold text-2xl sm:text-3xl text-cream">Butuh Rekomendasi Biji Kopi untuk Kedai Anda?</h3>
                    <p class="text-xs sm:text-sm text-cream/75 mt-1.5 max-w-xl">
                        Diskusikan profil rasa, ketersediaan stok paket 1 kg, atau kerja sama pasokan rutin langsung bersama tim Roastery C3.
                    </p>
                </div>

                <a href="https://wa.me/{{ $ownerWaNumber }}?text=Halo%20Owner/Admin%20Circle%20Concordia%20Coffee%20(C3),%20saya%20ingin%20berkonsultasi%20seputar%20pemesanan%20biji%20kopi."
                   target="_blank"
                   class="shrink-0 px-7 py-4 rounded-full bg-[#25D366] hover:bg-[#1ebe5d] text-white font-bold text-sm inline-flex items-center gap-3 shadow-lg transition-all hover:scale-105">
                    <svg class="w-6 h-6 fill-current shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.49 0 .14 5.35.14 11.92c0 2.1.55 4.15 1.6 5.96L0 24l6.3-1.65a11.87 11.87 0 0 0 5.76 1.47h.01c6.57 0 11.92-5.35 11.92-11.92 0-3.18-1.24-6.17-3.47-8.42ZM12.07 21.8h-.01a9.88 9.88 0 0 1-5.04-1.38l-.36-.21-3.74.98 1-3.64-.24-.37a9.86 9.86 0 0 1-1.52-5.26c0-5.46 4.44-9.9 9.91-9.9 2.64 0 5.13 1.03 7 2.9a9.84 9.84 0 0 1 2.9 7c0 5.46-4.44 9.88-9.9 9.88Zm5.43-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.22 3.08.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35Z"/>
                    </svg>
                    <div class="text-left">
                        <span class="text-[10px] block opacity-90 uppercase tracking-wider">WhatsApp Roastery</span>
                        <span class="text-sm font-bold font-mono">{{ $profile->phone ?? '+62 823-2083-4007' }}</span>
                    </div>
                </a>
            </div>

            <!-- Footer Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 mb-12 text-xs text-cream/70">
                <div>
                    <span class="font-serif font-bold text-lg text-cream block mb-2.5">{{ $profile->name }}</span>
                    <p class="leading-relaxed mb-3">{{ $profile->about }}</p>
                    <span class="text-amberCustom italic font-serif">"{{ $profile->tagline }}"</span>
                </div>

                <div>
                    <h4 class="font-bold text-white uppercase tracking-wider mb-3.5 text-[11px]">Navigasi</h4>
                    <ul class="space-y-2.5">
                        <li><a href="#beranda" class="hover:text-amberCustom transition-colors">Beranda</a></li>
                        <li><a href="#origins" class="hover:text-amberCustom transition-colors">Single Origin</a></li>
                        <li><a href="#koleksi" class="hover:text-amberCustom transition-colors">Koleksi Kopi</a></li>
                        <li><a href="#proses" class="hover:text-amberCustom transition-colors">Proses Kurasi</a></li>
                        <li><a href="{{ route('login') }}" class="hover:text-amberCustom transition-colors text-white font-semibold">Portal Akun & Mitra</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="font-bold text-white uppercase tracking-wider mb-3.5 text-[11px]">Standar Layanan</h4>
                    <ul class="space-y-2.5">
                        <li>Minimal Pemesanan 1 Paket (1.000g)</li>
                        <li>Kemasan Aluminium Valve Kedap Udara</li>
                        <li>Opsi Biji Utuh & Gilingan Custom</li>
                        <li>Garansi Freshly Roasted Per Batch</li>
                    </ul>
                </div>

                <div>
                    <h4 class="font-bold text-white uppercase tracking-wider mb-3.5 text-[11px]">Alamat & Kontak Roastery</h4>
                    <div class="space-y-2.5">
                        <p class="flex items-start gap-2 leading-relaxed">
                            <svg class="w-4 h-4 text-amberCustom shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/></svg>
                            <span>{{ $profile->address }}</span>
                        </p>
                        <p class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-amberCustom shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75"/></svg>
                            <span>{{ $profile->email }}</span>
                        </p>
                        <p class="flex items-center gap-2 text-emerald-400 font-semibold">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z"/></svg>
                            <span>{{ $profile->phone }}</span>
                        </p>
                    </div>
                </div>
            </div>

            <div class="pt-6 border-t border-white/10 flex flex-col sm:flex-row items-center justify-between text-[11px] text-cream/50 gap-3">
                <p>&copy; {{ date('Y') }} {{ $profile->name }} ({{ $profile->short_name }}). All rights reserved.</p>
                <p>Specialty Coffee Roasters &middot; Medan, Sumatera Utara</p>
            </div>
        </div>
    </footer>

    <!-- Floating WhatsApp Button -->
    <a href="https://wa.me/{{ $ownerWaNumber }}?text=Halo%20Admin%20C3,%20saya%20tertarik%20dengan%20biji%20kopi%20Circle%20Concordia."
       target="_blank"
       title="Chat WhatsApp Circle Concordia Coffee"
       class="fixed bottom-6 right-6 z-50 w-14 h-14 rounded-full bg-[#25D366] hover:bg-[#1ebe5d] text-white flex items-center justify-center shadow-2xl hover:scale-110 transition-transform">
        <svg class="w-7 h-7 fill-current" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.49 0 .14 5.35.14 11.92c0 2.1.55 4.15 1.6 5.96L0 24l6.3-1.65a11.87 11.87 0 0 0 5.76 1.47h.01c6.57 0 11.92-5.35 11.92-11.92 0-3.18-1.24-6.17-3.47-8.42ZM12.07 21.8h-.01a9.88 9.88 0 0 1-5.04-1.38l-.36-.21-3.74.98 1-3.64-.24-.37a9.86 9.86 0 0 1-1.52-5.26c0-5.46 4.44-9.9 9.91-9.9 2.64 0 5.13 1.03 7 2.9a9.84 9.84 0 0 1 2.9 7c0 5.46-4.44 9.88-9.9 9.88Zm5.43-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.22 3.08.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35Z"/>
        </svg>
    </a>

    <script>
        // Mobile Menu Toggle
        const mobileBtn = document.getElementById('mobileMenuBtn');
        const mobileMenu = document.getElementById('mobileMenu');
        if (mobileBtn && mobileMenu) {
            mobileBtn.addEventListener('click', () => mobileMenu.classList.toggle('hidden'));
        }

        // Category Filter Pills
        const filterButtons = document.querySelectorAll('.filter-btn');
        const productCards = document.querySelectorAll('.product-card');
        filterButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const filter = btn.dataset.filter;
                filterButtons.forEach((b) => {
                    b.classList.remove('bg-forest', 'text-cream', 'shadow-xs');
                    b.classList.add('bg-white', 'text-espresso-muted', 'border', 'border-sand');
                });
                btn.classList.remove('bg-white', 'text-espresso-muted', 'border', 'border-sand');
                btn.classList.add('bg-forest', 'text-cream', 'shadow-xs');

                productCards.forEach((card) => {
                    const match = filter === 'all' || card.dataset.category === filter;
                    card.classList.toggle('hidden', !match);
                });
            });
        });
    </script>
</body>
</html>
