<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Panel Admin') - Admin</title>
    <link rel="stylesheet" href="{{ request()->getBasePath() }}/css/fonts.css?v={{ @filemtime(public_path('css/fonts.css')) }}">
    <link rel="stylesheet" href="{{ request()->getBasePath() }}/css/site.css?v={{ @filemtime(public_path('css/site.css')) }}">
    <link rel="stylesheet" href="{{ request()->getBasePath() }}/css/tailwind.css?v={{ @filemtime(public_path('css/tailwind.css')) }}">
</head>
<body class="min-h-screen bg-mist font-sans text-ink">
<div class="min-h-screen md:flex">
    <aside class="relative bg-pine text-white md:sticky md:top-0 md:h-screen md:w-60 md:shrink-0 md:flex md:flex-col p-5 md:p-6">
        <div class="flex items-center justify-between gap-3">
            <div class="font-display text-2xl leading-tight">Panel<br>Pengelola</div>
            <button type="button" data-nav-toggle aria-expanded="false" aria-controls="admin-nav" class="tap rounded px-3 text-sm font-semibold hover:bg-white/10 md:hidden">Menu</button>
        </div>

        @php
            $menu = [
                ['admin.dashboard', 'Ringkasan'],
                ['admin.bookings', 'Pesanan'],
                ['admin.courts.index', 'Data Lapangan'],
                ['admin.blocks', 'Blokir Slot'],
                ['admin.report', 'Laporan Pendapatan'],
                ['admin.users.index', 'Pengguna & Admin'],
                ['profile.show', 'Profil & Kata Sandi'],
            ];
        @endphp

        <nav id="admin-nav" aria-label="Menu admin" class="site-nav mt-8 flex flex-col gap-1 text-sm md:flex">
            @foreach($menu as [$r, $label])
                <a href="{{ route($r) }}"
                   class="block rounded-sm px-3 py-2.5 transition-colors {{ request()->routeIs($r) ? 'bg-white/15 font-semibold text-score' : 'hover:bg-white/10' }}"
                   @if(request()->routeIs($r)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        <div class="mt-auto border-t border-white/15 pt-5 text-sm">
            <a href="{{ route('home') }}" class="block px-3 py-2 hover:text-score">Lihat situs</a>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="px-3 py-2 hover:text-score">Keluar</button>
            </form>
        </div>
    </aside>

    <main class="flex-1 px-4 py-8 sm:px-8 md:py-10 max-w-6xl">
        @include('layouts.flash')
        @yield('content')
    </main>
</div>
<script src="{{ request()->getBasePath() }}/js/site.js?v={{ @filemtime(public_path('js/site.js')) }}" defer></script>
</body>
</html>
