<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Akun — Circle Concordia Coffee (C3)</title>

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

    <!-- Left Atmospheric Panel -->
    <div class="hidden lg:flex lg:col-span-5 bg-forest-dark text-cream relative overflow-hidden p-12 flex-col justify-between">
        <img src="https://images.unsplash.com/photo-1447933601403-0c6688de566e?q=80&w=1200&auto=format&fit=crop"
             alt="Specialty Coffee Beans"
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
                Keanggotaan Konsumen
            </span>
            <h2 class="font-serif font-bold text-3xl leading-snug text-cream">
                Nikmati kopi single origin segar langsung dari roastery kami.
            </h2>
            <p class="text-xs text-cream/75 leading-relaxed max-w-sm">
                Buat akun untuk memesan paket 1 kg dengan opsi gilingan custom, melacak status pengiriman, dan mengakses invoice resmi kapan saja.
            </p>
        </div>

        <div class="relative z-10 text-[11px] text-cream/55">
            &copy; {{ date('Y') }} Circle Concordia Coffee &middot; Jl. Sembada III No. 19, Medan
        </div>
    </div>

    <!-- Right Form Panel -->
    <div class="lg:col-span-7 flex flex-col justify-center items-center px-6 py-10 sm:px-12">
        <div class="w-full max-w-lg">
            <div class="lg:hidden text-center mb-7">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-full bg-forest text-amberCustom flex items-center justify-center font-serif font-bold text-lg">C3</div>
                    <span class="font-serif font-bold text-xl text-forest">Circle Concordia</span>
                </a>
            </div>

            <div class="mb-6">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-stone-500 hover:text-forest transition-colors mb-4">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                    <span>Kembali ke Beranda</span>
                </a>
                <h1 class="font-serif font-bold text-3xl text-forest">Buat Akun Pemesan</h1>
                <p class="text-sm text-stone-500 mt-1">Lengkapi data di bawah untuk mulai memesan paket biji kopi 1 kg.</p>
            </div>

            <div class="bg-white p-7 sm:p-8 rounded-3xl shadow-sm border border-sand">
                <form action="{{ route('register.post') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label for="name" class="block text-xs font-semibold text-forest mb-1.5">Nama Lengkap</label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus
                               class="w-full text-sm px-4 py-3 rounded-xl border border-sand bg-cream/60 focus:bg-white focus:outline-none focus:ring-2 focus:ring-forest/30 focus:border-forest text-espresso @error('name') border-rose-500 @enderror"
                               placeholder="Contoh: Budi Pratama">
                        @error('name')
                            <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-semibold text-forest mb-1.5">Alamat Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required
                               class="w-full text-sm px-4 py-3 rounded-xl border border-sand bg-cream/60 focus:bg-white focus:outline-none focus:ring-2 focus:ring-forest/30 focus:border-forest text-espresso @error('email') border-rose-500 @enderror"
                               placeholder="nama@email.com">
                        @error('email')
                            <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="phone" class="block text-xs font-semibold text-forest mb-1.5">Nomor WhatsApp / HP</label>
                            <input type="text" id="phone" name="phone" value="{{ old('phone') }}" required
                                   class="w-full text-sm px-4 py-3 rounded-xl border border-sand bg-cream/60 focus:bg-white focus:outline-none focus:ring-2 focus:ring-forest/30 focus:border-forest text-espresso @error('phone') border-rose-500 @enderror"
                                   placeholder="082320834007">
                            @error('phone')
                                <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="address" class="block text-xs font-semibold text-forest mb-1.5">Alamat Pengiriman</label>
                            <input type="text" id="address" name="address" value="{{ old('address') }}" required
                                   class="w-full text-sm px-4 py-3 rounded-xl border border-sand bg-cream/60 focus:bg-white focus:outline-none focus:ring-2 focus:ring-forest/30 focus:border-forest text-espresso @error('address') border-rose-500 @enderror"
                                   placeholder="Kota & Alamat Lengkap">
                            @error('address')
                                <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="password" class="block text-xs font-semibold text-forest mb-1.5">Kata Sandi</label>
                            <input type="password" id="password" name="password" required
                                   class="w-full text-sm px-4 py-3 rounded-xl border border-sand bg-cream/60 focus:bg-white focus:outline-none focus:ring-2 focus:ring-forest/30 focus:border-forest text-espresso @error('password') border-rose-500 @enderror"
                                   placeholder="Min. 6 karakter">
                            @error('password')
                                <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-semibold text-forest mb-1.5">Konfirmasi Sandi</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" required
                                   class="w-full text-sm px-4 py-3 rounded-xl border border-sand bg-cream/60 focus:bg-white focus:outline-none focus:ring-2 focus:ring-forest/30 focus:border-forest text-espresso"
                                   placeholder="Ulangi sandi">
                        </div>
                    </div>

                    <button type="submit" class="w-full py-3.5 rounded-xl bg-forest hover:bg-forest-light text-cream font-semibold text-sm transition-all shadow-sm hover:shadow-md flex items-center justify-center gap-2 mt-2">
                        <span>Daftar Sekarang</span>
                        <svg class="w-4 h-4 text-amberCustom" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                    </button>
                </form>

                <p class="mt-6 pt-5 border-t border-sand/70 text-center text-xs text-stone-500">
                    Sudah memiliki akun?
                    <a href="{{ route('login') }}" class="font-bold text-forest hover:text-amberCustom underline underline-offset-2">Masuk di sini</a>
                </p>
            </div>
        </div>
    </div>

</body>
</html>
