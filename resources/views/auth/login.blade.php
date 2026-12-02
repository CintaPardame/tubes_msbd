<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — Circle Concordia Coffee (C3)</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,600;9..144,700&display=swap" rel="stylesheet">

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
                        forest: { DEFAULT: '#1A3328', light: '#264939', dark: '#10211A' },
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
<body class="bg-cream text-espresso font-sans antialiased min-h-screen grid grid-cols-1 lg:grid-cols-12">

    <!-- Left Atmospheric Editorial Panel -->
    <div class="hidden lg:flex lg:col-span-5 bg-forest-dark text-cream relative overflow-hidden p-12 flex-col justify-between">
        <img src="https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?q=80&w=1200&auto=format&fit=crop"
             alt="Coffee Roastery"
             class="absolute inset-0 w-full h-full object-cover opacity-25">
        <div class="absolute inset-0 bg-gradient-to-b from-forest-dark/70 via-forest-dark/80 to-forest-dark/95"></div>

        <div class="relative z-10">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-cream text-forest flex items-center justify-center font-serif font-bold text-lg shadow">
                    C<span class="text-[11px] text-amber-700 ml-0.5">3</span>
                </div>
                <div>
                    <span class="font-serif font-bold text-xl text-cream block leading-none">Circle Concordia</span>
                    <span class="text-[10px] tracking-[0.2em] uppercase text-amberCustom font-semibold block mt-1">Specialty Coffee Roasters</span>
                </div>
            </a>
        </div>

        <div class="relative z-10 space-y-4">
            <span class="inline-block px-3 py-1 rounded-full bg-amberCustom/15 border border-amberCustom/30 text-amberCustom text-[11px] font-bold uppercase tracking-wider">
                Direct Trade &middot; Medan Selayang
            </span>
            <h2 class="font-serif font-bold text-3xl leading-snug text-cream">
                "Harmony in Every Bean, Circle in Every Cup."
            </h2>
            <p class="text-xs text-cream/75 leading-relaxed max-w-sm">
                Akses portal terpadu untuk pemesanan biji kopi specialty kemasan 1 kg, operasional kasir, pasokan petani mitra, dan manajemen roastery.
            </p>
        </div>

        <div class="relative z-10 text-[11px] text-cream/55">
            &copy; {{ date('Y') }} Circle Concordia Coffee &middot; Jl. Sembada III No. 19, Medan
        </div>
    </div>

    <!-- Right Form Panel -->
    <div class="lg:col-span-7 flex flex-col justify-center items-center px-6 py-10 sm:px-12">
        <div class="w-full max-w-md">
            <!-- Mobile Brand -->
            <div class="lg:hidden text-center mb-8">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-full bg-forest text-amberCustom flex items-center justify-center font-serif font-bold text-lg">C3</div>
                    <span class="font-serif font-bold text-xl text-forest">Circle Concordia</span>
                </a>
            </div>

            <div class="mb-7">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-stone-500 hover:text-forest transition-colors mb-5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                    <span>Kembali ke Beranda</span>
                </a>
                <h1 class="font-serif font-bold text-3xl text-forest">Selamat Datang Kembali</h1>
                <p class="text-sm text-stone-500 mt-1.5">Masuk menggunakan akun terdaftar Anda untuk melanjutkan.</p>
            </div>

            @if(session('error'))
                <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if(session('success'))
                <div class="mb-5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <div class="bg-white p-7 sm:p-8 rounded-3xl shadow-sm border border-sand">
                <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label for="email" class="block text-xs font-semibold text-forest mb-1.5">Alamat Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                               class="w-full text-sm px-4 py-3 rounded-xl border border-sand bg-cream/60 focus:bg-white focus:outline-none focus:ring-2 focus:ring-forest/30 focus:border-forest text-espresso @error('email') border-rose-500 @enderror"
                               placeholder="nama@email.com">
                        @error('email')
                            <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-forest mb-1.5">Kata Sandi</label>
                        <div class="relative">
                            <input type="password" id="password" name="password" required
                                   class="w-full text-sm px-4 py-3 pr-11 rounded-xl border border-sand bg-cream/60 focus:bg-white focus:outline-none focus:ring-2 focus:ring-forest/30 focus:border-forest text-espresso"
                                   placeholder="Masukkan kata sandi">
                            <button type="button" onclick="togglePass()" class="absolute right-3 top-1/2 -translate-y-1/2 text-stone-400 hover:text-forest p-1" title="Tampilkan / sembunyikan sandi">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs text-stone-600 pt-0.5">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="remember" class="rounded border-sand text-forest focus:ring-forest">
                            <span>Ingat sesi saya</span>
                        </label>
                    </div>

                    <button type="submit" class="w-full py-3.5 rounded-xl bg-forest hover:bg-forest-light text-cream font-semibold text-sm transition-all shadow-sm hover:shadow-md flex items-center justify-center gap-2 mt-2">
                        <span>Masuk ke Akun</span>
                        <svg class="w-4 h-4 text-amberCustom" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                    </button>
                </form>

                <p class="mt-6 pt-5 border-t border-sand/70 text-center text-xs text-stone-500">
                    Belum punya akun konsumen?
                    <a href="{{ route('register') }}" class="font-bold text-forest hover:text-amberCustom underline underline-offset-2">Daftar sekarang</a>
                </p>
            </div>

            <!-- Collapsible Quick Demo Credentials -->
            <details class="mt-5 group bg-white/80 rounded-2xl border border-sand p-4">
                <summary class="list-none cursor-pointer flex items-center justify-between text-xs font-semibold text-stone-600 hover:text-forest">
                    <span>Akses Demo Cepat (4 Role)</span>
                    <svg class="w-4 h-4 text-stone-400 group-open:rotate-180 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                </summary>
                <div class="mt-3 pt-3 border-t border-sand/70 grid grid-cols-2 gap-2 text-[11px]">
                    <button type="button" onclick="fillLogin('admin@c3coffee.com', 'password')" class="p-2.5 bg-cream/70 hover:bg-white rounded-xl border border-sand hover:border-forest text-left transition">
                        <span class="font-bold text-forest block">Admin (Lvl 1)</span>
                        <span class="text-stone-500 text-[10px]">admin@c3coffee.com</span>
                    </button>
                    <button type="button" onclick="fillLogin('kasir@c3coffee.com', 'password')" class="p-2.5 bg-cream/70 hover:bg-white rounded-xl border border-sand hover:border-forest text-left transition">
                        <span class="font-bold text-forest block">Kasir (Lvl 2)</span>
                        <span class="text-stone-500 text-[10px]">kasir@c3coffee.com</span>
                    </button>
                    <button type="button" onclick="fillLogin('petani@c3coffee.com', 'password')" class="p-2.5 bg-cream/70 hover:bg-white rounded-xl border border-sand hover:border-forest text-left transition">
                        <span class="font-bold text-forest block">Petani (Lvl 2)</span>
                        <span class="text-stone-500 text-[10px]">petani@c3coffee.com</span>
                    </button>
                    <button type="button" onclick="fillLogin('user@c3coffee.com', 'password')" class="p-2.5 bg-cream/70 hover:bg-white rounded-xl border border-sand hover:border-forest text-left transition">
                        <span class="font-bold text-forest block">Konsumen (Lvl 3)</span>
                        <span class="text-stone-500 text-[10px]">user@c3coffee.com</span>
                    </button>
                </div>
            </details>
        </div>
    </div>

    <script>
        function fillLogin(email, pass) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = pass;
        }
        function togglePass() {
            const el = document.getElementById('password');
            el.type = el.type === 'password' ? 'text' : 'password';
        }
    </script>
</body>
</html>
