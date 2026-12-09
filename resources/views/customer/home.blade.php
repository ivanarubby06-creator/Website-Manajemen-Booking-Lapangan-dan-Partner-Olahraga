@extends('layouts.app')
@section('title', 'Katalog Lapangan')
@section('content')
@php
    $t          = request('type');
    $totalFree  = $scoreboard->sum('free');
    $panelClass = fn ($type) => $type === 'badminton' ? 'bg-indoor' : 'bg-turf';
    $filters    = ['' => 'Semua', 'futsal' => 'Futsal', 'badminton' => 'Badminton'];
@endphp

{{-- HERO: judul besar di kiri, papan skor di kanan dengan garis lapangan di belakangnya --}}
<section class="grid items-center gap-12 lg:grid-cols-12">
    <div class="lg:col-span-7">
        
        <h1 class="font-display mt-5 text-5xl text-pine sm:text-6xl lg:text-7xl">Pesan lapangan futsal dan badminton</h1>
        <p class="mt-6 max-w-xl text-lg leading-relaxed text-ink/70">Pilih tanggal, lalu jam yang masih kosong. Jam yang sudah dipesan otomatis tertutup, dan pembayaran dilakukan di halaman yang sama.</p>

        <div class="mt-8 flex flex-wrap gap-3">
            <a href="#lapangan" class="btn btn-primary">Lihat lapangan</a>
            <a href="{{ route('matchmaking.index') }}" class="btn btn-line text-pine">Cari lawan sparing</a>
        </div>

        <dl class="mono mt-12 grid max-w-lg grid-cols-3 gap-6 border-t-[1.5px] border-ink pt-6">
            <div>
                <dt class="text-sm text-muted">Lapangan</dt>
                <dd class="font-display mt-1 text-3xl text-pine">{{ $courts->count() }}</dd>
            </div>
            <div>
                <dt class="text-sm text-muted">Jam buka</dt>
                <dd class="font-display mt-1 text-3xl text-pine">{{ $courts->isNotEmpty() ? sprintf('%02d.00', $courts->min('open_hour')) : '-' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-muted">Batas bayar</dt>
                <dd class="font-display mt-1 text-3xl text-pine">{{ config('payment.deadline_minutes') }} mnt</dd>
            </div>
        </dl>
    </div>

    <div class="relative lg:col-span-5">
        <div class="court-dark pointer-events-none absolute -right-10 -top-10 w-3/4 opacity-70" aria-hidden="true">
            @include('partials.court-art', ['type' => 'futsal', 'draw' => true])
        </div>

        @if($courts->isNotEmpty())
            <div class="scoreboard relative p-6 shadow-[0_24px_60px_-28px_rgba(7,33,26,.7)] sm:p-8">
                <div class="flex items-baseline justify-between text-sm text-white/75">
                    <span>Slot kosong hari ini</span>
                    <span>{{ now()->translatedFormat('d M Y') }}</span>
                </div>
                <div class="font-display mt-2 text-8xl leading-none">{{ $totalFree }}</div>
                <ul class="mt-6 text-sm text-white">
                    @foreach($scoreboard as $s)
                        <li class="row flex items-center justify-between gap-4 py-3">
                            <span>{{ $s['name'] }}</span>
                            <span class="font-semibold text-scoreboard">{{ $s['free'] }} dari {{ $s['hours'] }} jam</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</section>

{{-- KATALOG: filter, satu kartu unggulan lebar, lalu sisanya berpasangan --}}
<section id="lapangan" class="mt-24 scroll-mt-24">
    <div class="flex flex-wrap items-end justify-between gap-5 border-t-2 border-pine pt-8">
        <div>
            <h2 class="font-display text-4xl text-pine sm:text-5xl">Pilih lapangan</h2>
            <p class="mt-2 text-muted">Klik kartu untuk melihat jam yang masih kosong.</p>
        </div>
        <div class="flex flex-wrap gap-2 text-sm" role="group" aria-label="Filter olahraga">
            @foreach($filters as $value => $label)
                @php $active = $t ? $t === $value : $value === ''; @endphp
                <a href="{{ route('home', $value ? ['type' => $value] : []) }}#lapangan"
                   class="tap inline-flex items-center rounded-sm border px-4 py-1.5 font-medium transition-colors {{ $active ? 'border-pine bg-pine text-white' : 'border-pine/25 bg-white text-pine hover:border-pine' }}"
                   @if($active) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </div>
    </div>

    @if($courts->isEmpty())
        <p class="mt-8 bg-white p-8 text-muted">Belum ada lapangan untuk kategori ini.</p>
    @else
        @php $featured = $courts->first(); @endphp

        {{-- Kartu unggulan: lebar penuh, panel lapangan di kiri, info di kanan --}}
        <a href="{{ route('courts.show', $featured) }}" class="court-card group mt-8 grid overflow-hidden bg-white md:grid-cols-5">
            <div class="{{ $panelClass($featured->type) }} relative flex min-h-[15rem] items-center p-8 md:col-span-3">
                @if($featured->image_url)
                    <img src="{{ $featured->image_url }}" alt="Foto {{ $featured->name }}" class="absolute inset-0 h-full w-full object-cover" loading="lazy">
                @else
                    <div class="w-full">
                        @include('partials.court-art', ['type' => $featured->type])
                    </div>
                @endif
                <span class="sport-tag absolute bottom-4 left-4 rounded-sm bg-black/25 px-2.5 py-1 text-xs font-medium text-white">{{ ucfirst($featured->type) }}</span>
            </div>
            <div class="flex flex-col justify-between gap-6 p-7 md:col-span-2">
                <div>
                    <h3 class="font-display text-3xl text-ink">{{ $featured->name }}</h3>
                    <p class="mt-3 leading-relaxed text-muted">{{ $featured->description }}</p>
                </div>
                <div class="flex items-end justify-between gap-4 border-t border-ink/10 pt-5">
                    <span class="text-sm text-muted">{{ sprintf('%02d:00', $featured->open_hour) }} sampai {{ sprintf('%02d:00', $featured->close_hour) }}</span>
                    <span class="text-right">
                        <span class="font-display block text-2xl text-pine">Rp {{ number_format($featured->price_per_hour, 0, ',', '.') }}</span>
                        <span class="block text-xs text-muted">per jam</span>
                    </span>
                </div>
            </div>
        </a>

        @if($courts->count() > 1)
            <div class="mt-6 grid gap-6 sm:grid-cols-2">
                @foreach($courts->slice(1) as $court)
                    <a href="{{ route('courts.show', $court) }}" class="court-card group flex flex-col bg-white">
                        <div class="{{ $panelClass($court->type) }} relative flex h-40 items-center justify-center p-6">
                            @if($court->image_url)
                                <img src="{{ $court->image_url }}" alt="Foto {{ $court->name }}" class="absolute inset-0 h-full w-full object-cover" loading="lazy">
                            @else
                                <div class="w-4/5 max-w-xs">
                                    @include('partials.court-art', ['type' => $court->type])
                                </div>
                            @endif
                            <span class="sport-tag absolute bottom-3 left-4 rounded-sm bg-black/25 px-2.5 py-1 text-xs font-medium text-white">{{ ucfirst($court->type) }}</span>
                        </div>
                        <div class="flex flex-1 flex-col p-6">
                            <h3 class="font-display text-2xl text-ink">{{ $court->name }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-muted">{{ $court->description }}</p>
                            <div class="mt-auto flex items-end justify-between gap-4 border-t border-ink/10 pt-4 text-sm">
                                <span class="text-muted">{{ sprintf('%02d:00', $court->open_hour) }} sampai {{ sprintf('%02d:00', $court->close_hour) }}</span>
                                <span class="font-display text-lg text-pine">Rp {{ number_format($court->price_per_hour, 0, ',', '.') }}<span class="font-sans text-xs text-muted"> /jam</span></span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    @endif
</section>

{{-- CARA MEMESAN: tiga langkah yang memang berurutan --}}
<section class="mt-28 grid gap-12 lg:grid-cols-12">
    <div class="lg:col-span-4">
        <h2 class="font-display text-4xl text-pine sm:text-5xl">Dari pilih jam sampai main</h2>
        <p class="mt-3 max-w-sm text-muted">Tiga langkah, semuanya di satu alur.</p>
    </div>
    <ol class="grid gap-8 border-t-2 border-pine pt-8 sm:grid-cols-3 sm:gap-0 lg:col-span-8">
        <li class="sm:pr-8">
            <span class="step-num">1</span>
            <h3 class="mt-3 text-lg font-semibold">Pilih jam kosong</h3>
            <p class="mt-2 text-sm leading-relaxed text-muted">Jam berwarna putih masih bisa dipesan. Tentukan durasi 1 sampai 3 jam.</p>
        </li>
        <li class="sm:border-l sm:border-pine/20 sm:px-8">
            <span class="step-num">2</span>
            <h3 class="mt-3 text-lg font-semibold">Bayar sebelum batas waktu</h3>
            <p class="mt-2 text-sm leading-relaxed text-muted">Pilih transfer bank atau DANA, lalu unggah bukti bayar. Jam tertahan untuk Anda selama {{ config('payment.deadline_minutes') }} menit.</p>
        </li>
        <li class="sm:border-l sm:border-pine/20 sm:pl-8">
            <span class="step-num">3</span>
            <h3 class="mt-3 text-lg font-semibold">Admin mengonfirmasi</h3>
            <p class="mt-2 text-sm leading-relaxed text-muted">Setelah pembayaran diverifikasi, jadwal terkunci dan tampil di riwayat Anda.</p>
        </li>
    </ol>
</section>

{{-- AJAKAN: sparing --}}
<section class="relative mt-28 overflow-hidden rounded-[14px] border-[1.5px] border-ink bg-pine p-8 text-white shadow-[6px_6px_0_#0F1F18] sm:p-12">
    <div class="pointer-events-none absolute -bottom-14 -right-14 w-2/3 max-w-md opacity-40 [--court-line:rgba(255,255,255,.35)]" aria-hidden="true">
        @include('partials.court-art', ['type' => 'badminton'])
    </div>
    <div class="relative grid items-end gap-8 md:grid-cols-[1fr_auto]">
        <div>
            <h2 class="font-display text-4xl sm:text-5xl">Belum punya lawan?</h2>
            <p class="mt-3 max-w-lg leading-relaxed text-white/85">Centang "Cari lawan sparing" saat memesan. Tim Anda tampil di Cari Lawan setelah pembayaran dikonfirmasi.</p>
        </div>
        <a href="{{ route('matchmaking.index') }}" class="btn btn-score">Buka Cari Lawan</a>
    </div>
</section>
@endsection
