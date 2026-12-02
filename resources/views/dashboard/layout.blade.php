<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') — Circle Concordia Coffee (C3)</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,600;9..144,700&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        serif: ['"Fraunces"', 'serif'],
                        sans: ['"DM Sans"', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    },
                    colors: {
                        forest: {
                            DEFAULT: '#1A3328',
                            light: '#264939',
                            dark: '#10211A',
                        },
                        cream: '#FAF7F2',
                        espresso: '#231A14',
                        amberCustom: '#D49A52',
                        sand: '#E7DDD0',
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-[#F5F2EC] text-espresso font-sans antialiased min-h-screen flex flex-col justify-between">

    <!-- Top Navigation Bar -->
    <header class="bg-forest-dark/95 backdrop-blur-md text-cream border-b border-white/10 sticky top-0 z-40 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">

            <!-- Left: Brand & Nav -->
            <div class="flex items-center gap-3 sm:gap-5">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 group shrink-0">
                    <div class="w-9 h-9 rounded-full bg-cream text-forest flex items-center justify-center font-serif font-bold text-base shadow-sm ring-1 ring-amberCustom/40 group-hover:scale-105 transition-transform">
                        C<span class="text-[10px] text-amber-700 ml-0.5">3</span>
                    </div>
                    <div class="hidden xs:block">
                        <span class="font-serif font-bold text-base text-cream block leading-none">Circle Concordia</span>
                        <span class="text-[9px] text-amberCustom uppercase tracking-[0.18em] block mt-0.5">Roastery Portal</span>
                    </div>
                </a>

                <div class="hidden sm:block h-6 w-px bg-white/15"></div>

                <nav class="flex items-center gap-1.5 sm:gap-2">
                    <a href="{{ route('home') }}"
                       class="hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium text-cream/75 hover:text-cream hover:bg-white/10 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418"/></svg>
                        <span>Storefront</span>
                    </a>

                    <a href="{{ route('dashboard') }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ request()->routeIs('dashboard') ? 'bg-white/15 text-amberCustom' : 'text-cream/80 hover:text-cream hover:bg-white/10' }}">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z"/></svg>
                        <span>Dashboard</span>
                    </a>

                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.msbd.index') }}"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ request()->routeIs('admin.msbd.*') ? 'bg-amberCustom text-forest-dark shadow-sm' : 'bg-white/10 text-amberCustom hover:bg-amberCustom hover:text-forest-dark' }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 0v3.75m-16.5-3.75v3.75m16.5 0v3.75C20.25 16.153 16.556 18 12 18s-8.25-1.847-8.25-4.125v-3.75"/></svg>
                            <span class="hidden sm:inline">Pusat MSBD & Recovery</span>
                            <span class="sm:hidden">MSBD</span>
                        </a>
                    @endif
                </nav>
            </div>

            <!-- Right: User Account & Logout -->
            <div class="flex items-center gap-3">
                <div class="hidden sm:flex items-center gap-2.5">
                    <div class="text-right leading-tight">
                        <span class="text-xs font-bold text-cream block">{{ auth()->user()->name }}</span>
                        <span class="text-[10px] text-cream/65 font-medium">
                            {{ auth()->user()->role_label }} &middot; <code class="text-amberCustom/90">{{ auth()->user()->database_role_name }}</code>
                        </span>
                    </div>
                    <div class="w-8 h-8 rounded-full bg-forest-light border border-amberCustom/40 text-amberCustom flex items-center justify-center font-serif font-bold text-xs">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                </div>

                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider
                    @if(auth()->user()->role === 'admin') bg-rose-500/20 text-rose-200 border border-rose-400/30
                    @elseif(auth()->user()->role === 'kasir') bg-sky-500/20 text-sky-200 border border-sky-400/30
                    @elseif(auth()->user()->role === 'petani') bg-emerald-500/20 text-emerald-200 border border-emerald-400/30
                    @else bg-amber-500/20 text-amber-200 border border-amber-400/30
                    @endif">
                    {{ auth()->user()->role }} &middot; Lvl {{ auth()->user()->level }}
                </span>

                <form action="{{ route('logout') }}" method="POST" class="inline-flex">
                    @csrf
                    <button type="submit" class="h-8 px-3 rounded-lg bg-white/10 hover:bg-rose-600 text-cream text-xs font-medium inline-flex items-center gap-1.5 transition-colors" title="Keluar Akun">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/></svg>
                        <span class="hidden md:inline">Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full flex-1">
        @if(session('success'))
            <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200/90 text-emerald-900 text-xs sm:text-sm flex items-center justify-between gap-3 shadow-xs">
                <div class="flex items-center gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-emerald-600 text-white inline-flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                    </span>
                    <span class="font-medium">{{ session('success') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700/60 hover:text-emerald-900 p-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200/90 text-rose-900 text-xs sm:text-sm flex items-center justify-between gap-3 shadow-xs">
                <div class="flex items-center gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-rose-600 text-white inline-flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008Z"/></svg>
                    </span>
                    <span class="font-medium">{{ session('error') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-rose-700/60 hover:text-rose-900 p-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white/80 border-t border-sand py-4 text-center text-xs text-stone-500">
        <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-2">
            <p>&copy; {{ date('Y') }} Circle Concordia Coffee (C3). Specialty Coffee Roasters.</p>
            <p class="text-[11px] text-stone-400">Jl. Sembada III No. 19, Medan Selayang &middot; PostgreSQL Portal</p>
        </div>
    </footer>

</body>
</html>
