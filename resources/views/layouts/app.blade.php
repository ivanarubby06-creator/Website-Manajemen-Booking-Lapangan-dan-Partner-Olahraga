<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sewa Lapangan') - GOR Sewa Lapangan</title>
    <link rel="stylesheet" href="{{ request()->getBasePath() }}/css/fonts.css?v={{ @filemtime(public_path('css/fonts.css')) }}">
    <link rel="stylesheet" href="{{ request()->getBasePath() }}/css/site.css?v={{ @filemtime(public_path('css/site.css')) }}">
    <link rel="stylesheet" href="{{ request()->getBasePath() }}/css/tailwind.css?v={{ @filemtime(public_path('css/tailwind.css')) }}">
</head>
<body class="min-h-screen flex flex-col text-ink font-sans">

    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-score focus:px-3 focus:py-2 focus:text-pine">Lewati ke konten</a>

    <header class="site-header sticky top-0 z-40">
        <div class="mx-auto flex h-16 max-w-6xl items-center gap-6 px-4 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-3" aria-label="GOR Sewa Lapangan, beranda">
                <span class="logo-mark">
                    <svg class="h-5 w-5" viewBox="0 0 32 32" aria-hidden="true" focusable="false">
                        <rect x="3" y="7" width="26" height="18" fill="none" stroke="currentColor" stroke-width="2.6"/>
                        <line x1="16" y1="7" x2="16" y2="25" stroke="currentColor" stroke-width="2.6"/>
                        <circle cx="16" cy="16" r="3.6" fill="none" stroke="currentColor" stroke-width="2.6"/>
                    </svg>
                </span>
                <span class="leading-none">
                    <span class="font-display block text-xl text-white">GOR</span>
                    <span class="block text-[11px] font-semibold uppercase tracking-[.18em] text-white/65">Sewa Lapangan</span>
                </span>
            </a>

            <button type="button" data-nav-toggle aria-expanded="false" aria-controls="site-nav"
                    class="tap ml-auto rounded-lg border-[1.5px] border-white/60 px-3 text-sm font-bold text-white md:hidden">
                Menu
            </button>

            <nav id="site-nav" aria-label="Navigasi utama" class="site-nav ml-auto items-center gap-6 text-sm md:flex">
                <a href="{{ route('home') }}" class="nav-link" @if(request()->routeIs('home', 'courts.show')) aria-current="page" @endif>Lapangan</a>
                <a href="{{ route('matchmaking.index') }}" class="nav-link" @if(request()->routeIs('matchmaking.index')) aria-current="page" @endif>Cari Lawan</a>

                @auth
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="nav-link" @if(request()->routeIs('admin.*')) aria-current="page" @endif>Panel Admin</a>
                    @else
                        <a href="{{ route('bookings.index') }}" class="nav-link" @if(request()->routeIs('bookings.*')) aria-current="page" @endif>Riwayat Booking</a>
                        <a href="{{ route('opponents.index') }}" class="nav-link" @if(request()->routeIs('opponents.*')) aria-current="page" @endif>Lawan Saya</a>
                    @endif
                    <a href="{{ route('profile.show') }}" class="nav-link" @if(request()->routeIs('profile.*')) aria-current="page" @endif>Profil</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-line tap px-4 py-1.5 text-sm">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="nav-link" @if(request()->routeIs('login')) aria-current="page" @endif>Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-primary tap px-4 py-1.5 text-sm">Daftar</a>
                @endauth
            </nav>
        </div>
    </header>

    <main id="konten" class="flex-1">
        <div class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6 sm:py-10">
            @include('layouts.flash')
            @yield('content')
        </div>
    </main>

    <footer class="site-footer mt-20">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 pt-14 sm:px-6 md:grid-cols-12">
            <div class="md:col-span-5">
                <div class="font-display text-2xl text-white">GOR Sewa Lapangan</div>
                <p class="mt-3 max-w-sm text-sm leading-relaxed">Sewa lapangan futsal dan badminton, sekaligus cari lawan sparing. Jam yang sudah dipesan otomatis tidak bisa dipilih lagi.</p>
            </div>
            <div class="md:col-span-3">
                <div class="eyebrow !text-score">Menu</div>
                <ul class="mt-4 space-y-2 text-sm">
                    <li><a href="{{ route('home') }}" class="hover:text-score">Lapangan</a></li>
                    <li><a href="{{ route('matchmaking.index') }}" class="hover:text-score">Cari Lawan</a></li>
                    @guest
                        <li><a href="{{ route('login') }}" class="hover:text-score">Masuk</a></li>
                    @endguest
                </ul>
            </div>
            <div class="md:col-span-4">
                <div class="eyebrow !text-score">Pembayaran</div>
                <p class="mt-4 text-sm leading-relaxed">Bayar lewat transfer bank atau e-wallet dalam {{ config('payment.deadline_minutes') }} menit setelah pesanan dibuat. Admin akan memeriksa bukti bayar Anda.</p>
            </div>
        </div>
        <div class="border-t border-white/10">
            <div class="mx-auto flex max-w-6xl flex-wrap justify-between gap-2 px-4 py-5 text-xs sm:px-6">
                <span>&copy; {{ date('Y') }} GOR Sewa Lapangan</span>
            </div>
        </div>
    </footer>

    <script src="{{ request()->getBasePath() }}/js/site.js?v={{ @filemtime(public_path('js/site.js')) }}" defer></script>
</body>
</html>
