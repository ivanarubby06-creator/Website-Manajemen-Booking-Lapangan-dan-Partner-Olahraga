@extends('layouts.app')
@section('title', $court->name)
@section('content')
@php
    $canBook   = auth()->check() && auth()->user()->role === 'user';
    $panelBg   = $court->type === 'badminton' ? 'bg-indoor' : 'bg-turf';
    $dateLabel = \Carbon\Carbon::parse($date)->translatedFormat('l, d F Y');
@endphp

<a href="{{ route('home') }}" class="text-sm font-medium text-turf hover:text-pine">Kembali ke semua lapangan</a>

<header class="mt-4 grid gap-6 border-b-[1.5px] border-ink pb-8 md:grid-cols-12 md:items-end">
    <div class="md:col-span-8">
        <span class="inline-flex rounded-sm {{ $panelBg }} px-2.5 py-1 text-xs font-medium text-white">{{ ucfirst($court->type) }}</span>
        <h1 class="font-display mt-4 text-5xl text-pine sm:text-6xl">{{ $court->name }}</h1>
        <p class="mt-3 max-w-xl text-lg text-muted">{{ $court->description }}</p>
    </div>
    <div class="md:col-span-4 md:text-right">
        <div class="font-display text-4xl text-pine">Rp {{ number_format($court->price_per_hour, 0, ',', '.') }}</div>
        <div class="mt-1 text-sm text-muted">per jam, buka {{ sprintf('%02d:00', $court->open_hour) }} sampai {{ sprintf('%02d:00', $court->close_hour) }}</div>
    </div>
</header>

{{-- Denah lapangan --}}
@if($court->image_url)
    <div class="mt-8 overflow-hidden {{ $panelBg }}">
        <img src="{{ $court->image_url }}" alt="Foto {{ $court->name }}" class="h-64 w-full object-cover sm:h-96">
    </div>
@else
    <div class="mt-8 {{ $panelBg }} p-8 sm:p-12">
        <div class="mx-auto max-w-2xl">
            @include('partials.court-art', ['type' => $court->type])
        </div>
    </div>
@endif

{{-- Pilih tanggal (form terpisah, karena tidak boleh bersarang dengan form pesanan) --}}
<form method="GET" class="mt-10 flex flex-wrap items-end gap-3">
    <div>
        <label for="tanggal" class="mb-1 block text-sm font-medium">Tanggal main</label>
        <input id="tanggal" type="date" name="date" value="{{ $date }}" min="{{ today()->toDateString() }}"
               onchange="this.form.submit()"
               class="tap rounded-sm border border-ink/20 bg-white px-3 py-2">
    </div>
    <noscript><button class="btn btn-line text-pine">Tampilkan jam</button></noscript>
    <p class="text-sm text-muted">{{ $dateLabel }}</p>
</form>

<form id="bookingForm" method="POST" action="{{ route('bookings.store') }}" data-price="{{ $court->price_per_hour }}"
      class="mt-6 grid gap-8 lg:grid-cols-12">
    @csrf
    <input type="hidden" name="court_id" value="{{ $court->id }}">
    <input type="hidden" name="booking_date" value="{{ $date }}">

    {{-- Kolom kiri: jam --}}
    <fieldset class="bg-white p-6 lg:col-span-7">
        <legend class="font-display text-2xl text-pine">Pilih jam mulai</legend>

        <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-xs text-muted">
            <span class="flex items-center gap-2"><span class="inline-block h-3 w-3 border border-pine/40 bg-white"></span>Kosong</span>
            <span class="flex items-center gap-2"><span class="inline-block h-3 w-3 bg-slate-300"></span>Terisi</span>
            <span class="flex items-center gap-2"><span class="inline-block h-3 w-3 bg-amber-200"></span>Ditutup</span>
            <span class="flex items-center gap-2"><span class="inline-block h-3 w-3 bg-slate-100"></span>Lewat</span>
        </div>

        <div class="mt-5 grid grid-cols-3 gap-2 sm:grid-cols-4">
            @foreach($slots as $s)
                @php $free = $s['status'] === 'free'; @endphp
                <label class="block">
                    <input type="radio" name="start_hour" value="{{ $s['hour'] }}" class="peer sr-only"
                           {{ $free && $canBook ? '' : 'disabled' }} {{ old('start_hour') == $s['hour'] ? 'checked' : '' }}>
                    <span class="slot tap block cursor-pointer select-none rounded-sm border px-2 py-3 text-center transition-colors
                        @if($free) bg-white border-pine/25 hover:border-pine peer-checked:border-ink peer-checked:bg-ink peer-checked:text-score peer-focus-visible:ring-2 peer-focus-visible:ring-turf peer-focus-visible:ring-offset-2
                        @elseif($s['status'] === 'blocked') cursor-not-allowed bg-amber-100 border-amber-200 text-amber-800
                        @elseif($s['status'] === 'past') cursor-not-allowed bg-slate-100 border-slate-100 text-slate-400
                        @else cursor-not-allowed bg-slate-300 border-slate-300 text-slate-600 @endif">
                        <span class="font-display block text-lg leading-tight">{{ $s['label'] }}</span>
                        <span class="block text-[11px] font-medium">
                            @if($free) Kosong
                            @elseif($s['status'] === 'blocked') Ditutup
                            @elseif($s['status'] === 'past') Lewat
                            @else Terisi @endif
                        </span>
                    </span>
                </label>
            @endforeach
        </div>

        @guest
            <p class="mt-6 bg-mist p-4 text-sm">Untuk memesan, <a class="font-medium text-turf underline underline-offset-4" href="{{ route('login') }}">masuk</a> atau <a class="font-medium text-turf underline underline-offset-4" href="{{ route('register') }}">daftar</a> dulu.</p>
        @endguest
        @if(auth()->check() && !$canBook)
            <p class="mt-6 bg-mist p-4 text-sm">Akun admin hanya bisa melihat jadwal. Gunakan menu Blokir Slot untuk menutup jam.</p>
        @endif
    </fieldset>

    {{-- Kolom kanan: ringkasan, durasi, dan sparing --}}
    <aside class="lg:col-span-5">
        <div class="summary-ticket p-6 lg:sticky lg:top-24">
            <h2 class="font-display text-2xl text-pine">Ringkasan pesanan</h2>

            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-muted">Lapangan</dt><dd class="text-right font-medium">{{ $court->name }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">Tanggal</dt><dd class="text-right font-medium">{{ $dateLabel }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">Jam main</dt><dd class="text-right font-medium" data-summary-time>Pilih jam mulai</dd></div>
            </dl>

            @if($canBook)
                <div class="mt-5">
                    <label for="duration" class="mb-1 block text-sm font-medium">Durasi</label>
                    <select id="duration" name="duration" class="tap w-full rounded-sm border border-ink/20 bg-white px-3 py-2">
                        @foreach([1, 2, 3] as $d)
                            <option value="{{ $d }}" {{ old('duration', 1) == $d ? 'selected' : '' }}>{{ $d }} jam, Rp {{ number_format($court->price_per_hour * $d, 0, ',', '.') }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="perf" aria-hidden="true"></div>
                <div>
                    <label class="tap flex items-center gap-3 text-sm font-medium">
                        <input type="checkbox" name="find_opponent" value="1" id="findOpp" class="h-4 w-4 accent-[#17704A]" {{ old('find_opponent') ? 'checked' : '' }}>
                        Cari lawan sparing
                    </label>

                    {{-- Kolom tambahan muncul jika opsi sparing dicentang --}}
                    <div id="oppFields" class="mt-4 grid gap-3 text-sm {{ old('find_opponent') ? '' : 'hidden' }}">
                        <input name="team_name" value="{{ old('team_name') }}" placeholder="Nama tim" class="tap rounded-sm border border-ink/20 px-3 py-2">
                        <select name="skill_level" class="tap rounded-sm border border-ink/20 bg-white px-3 py-2">
                            @foreach(['pemula' => 'Pemula', 'menengah' => 'Menengah', 'mahir' => 'Mahir'] as $v => $l)
                                <option value="{{ $v }}" {{ old('skill_level') == $v ? 'selected' : '' }}>{{ $l }}</option>
                            @endforeach
                        </select>
                        <input name="whatsapp" value="{{ old('whatsapp') }}" placeholder="No. WhatsApp kapten (08xxxxxxxxxx)" inputmode="tel" autocomplete="off" class="tap rounded-sm border border-ink/20 px-3 py-2">
                        <input name="note" value="{{ old('note') }}" placeholder="Catatan (opsional)" class="tap rounded-sm border border-ink/20 px-3 py-2">
                    </div>
                </div>

                <div class="perf" aria-hidden="true"></div>
                <div class="flex items-baseline justify-between gap-4">
                    <span class="font-semibold">Total</span>
                    <span class="mono text-3xl font-medium text-pine" data-summary-total>Rp {{ number_format($court->price_per_hour, 0, ',', '.') }}</span>
                </div>

                <button class="btn btn-primary mt-6 w-full">Pesan sekarang</button>
                <p class="mt-3 text-center text-xs text-muted">Setelah memesan, Anda diarahkan ke halaman pembayaran.</p>
            @endif
        </div>
    </aside>
</form>
@endsection
