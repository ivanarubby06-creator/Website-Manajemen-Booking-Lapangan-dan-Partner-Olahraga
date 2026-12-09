@extends('layouts.app')
@section('title', 'Cari Lawan')
@section('content')
<div class="page-banner mb-6">
    <h1 class="font-display text-4xl sm:text-5xl">Cari lawan sparing</h1>
    <p class="mt-2 max-w-xl text-white/80">Tim yang sedang mencari lawan tampil di sini. Kapten memilih satu tim dari pengajuan yang masuk.</p>
</div>

{{-- BOOKING SAYA: paling atas --}}
@if($mine->isNotEmpty() || $picked->isNotEmpty())
<section class="mb-8" aria-labelledby="booking-saya">
    <h2 id="booking-saya" class="font-display mb-3 text-2xl text-pine">Booking saya</h2>
    <div class="grid gap-4 md:grid-cols-2">
        @foreach($mine as $m) @include('customer.matchmaking._mine', ['m' => $m]) @endforeach
        @foreach($picked as $r) @include('customer.matchmaking._picked', ['r' => $r]) @endforeach
    </div>
</section>
@endif

<h2 class="font-display mb-3 text-2xl text-pine">Tim lain yang mencari lawan</h2>

{{-- Pencarian & filter --}}
<form method="GET" class="bg-white rounded-sm shadow-sm p-4 mb-6 grid sm:grid-cols-2 lg:grid-cols-6 gap-3 text-sm">
    <select name="type" class="border rounded px-3 py-2">
        <option value="">Semua olahraga</option>
        <option value="futsal" {{ request('type') == 'futsal' ? 'selected' : '' }}>Futsal</option>
        <option value="badminton" {{ request('type') == 'badminton' ? 'selected' : '' }}>Badminton</option>
    </select>
    <select name="level" class="border rounded px-3 py-2">
        <option value="">Semua level</option>
        @foreach(['pemula' => 'Pemula', 'menengah' => 'Menengah', 'mahir' => 'Mahir'] as $v => $l)
            <option value="{{ $v }}" {{ request('level') == $v ? 'selected' : '' }}>{{ $l }}</option>
        @endforeach
    </select>
    <select name="status" class="border rounded px-3 py-2">
        <option value="">Semua status</option>
        <option value="open" {{ request('status') == 'open' ? 'selected' : '' }}>Masih cari lawan</option>
        <option value="matched" {{ request('status') == 'matched' ? 'selected' : '' }}>Sudah ada lawan</option>
    </select>
    <input type="date" name="date" value="{{ request('date') }}" min="{{ today()->toDateString() }}" class="border rounded px-3 py-2">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama tim" class="border rounded px-3 py-2">
    <div class="flex gap-2">
        <button class="flex-1 bg-turf text-white font-semibold rounded px-3 py-2">Cari</button>
        <a href="{{ route('matchmaking.index') }}" class="border rounded px-3 py-2 text-center">Reset</a>
    </div>
</form>

@php $isUser = auth()->check() && auth()->user()->role === 'user'; @endphp

<div class="grid md:grid-cols-2 gap-4">
@forelse($matches as $m)
    @php
        $own     = auth()->check() && $m->user_id === auth()->id();
        $matched = $m->status === 'matched';
        $lawan   = $m->acceptedRequest;
    @endphp
    <div class="match-card {{ $m->booking->court->type == 'futsal' ? 'is-futsal' : 'is-badminton' }} flex flex-col {{ $matched ? 'opacity-90' : '' }}">
        <div class="flex items-start justify-between gap-2">
            <div>
                <div class="font-display text-2xl text-pine">{{ $m->team_name }}</div>
                <div class="text-sm text-slate-600">{{ $m->booking->court->name }}
                    <span class="text-xs px-2 py-0.5 rounded-full {{ $m->booking->court->type == 'futsal' ? 'bg-green-100 text-green-800' : 'bg-sky-100 text-sky-800' }}">{{ ucfirst($m->booking->court->type) }}</span>
                </div>
            </div>
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-score/20 text-amber-800">{{ ucfirst($m->skill_level) }}</span>
        </div>

        <div class="mt-3 text-sm">{{ $m->booking->booking_date->translatedFormat('l, d F Y') }}, {{ $m->booking->time_range }}</div>
        @if($m->note)<p class="text-sm text-slate-500 mt-1">"{{ $m->note }}"</p>@endif

        <div class="mt-4 space-y-2">
            @if($matched)
                {{-- Keterangan: sudah ada lawan --}}
                <div class="rounded bg-slate-100 text-slate-700 py-2 px-3 text-sm text-center">
                    <b>Sudah ada lawan</b>
                    @if($lawan) , melawan <b>{{ $lawan->team_name }}</b> ({{ $lawan->skill_level }}) @endif
                </div>
                @if($own)
                    <a href="{{ route('opponents.index') }}" class="block text-center text-sm text-turf underline">Tim Anda, kelola di Lawan Saya</a>
                @endif
            @elseif($own)
                <a href="{{ route('opponents.index') }}" class="block text-center bg-mist text-pine font-semibold rounded py-2">Tim Anda, masih mencari lawan</a>
            @elseif($isUser && $applied->contains($m->id))
                <a href="#booking-saya" class="block rounded bg-amber-50 py-2 px-3 text-center text-sm text-amber-900">Pengajuan Anda menunggu persetujuan kapten</a>
            @elseif($isUser)
                @if($m->pending_requests_count > 0)
                    <div class="text-center text-xs font-semibold text-amber-800">{{ $m->pending_requests_count }} tim sudah mengajukan, Anda masih bisa ikut</div>
                @endif
                <details>
                    <summary class="cursor-pointer text-center bg-turf text-white font-semibold rounded py-2 list-none">Ajukan jadi lawan</summary>
                    <form method="POST" action="{{ route('opponents.store', $m) }}" class="mt-3 grid gap-2 text-sm">
                        @csrf
                        <input name="team_name" placeholder="Nama tim Anda" required class="border rounded px-3 py-2">
                        <select name="skill_level" class="border rounded px-3 py-2">
                            <option value="pemula">Pemula</option>
                            <option value="menengah" selected>Menengah</option>
                            <option value="mahir">Mahir</option>
                        </select>
                        <input name="whatsapp" placeholder="No. WhatsApp kapten (08xxxxxxxxxx)" inputmode="tel" autocomplete="off" required class="border rounded px-3 py-2">
                        <input name="message" placeholder="Pesan singkat (opsional)" class="border rounded px-3 py-2">
                        <button class="bg-pine text-white font-semibold rounded py-2">Kirim pengajuan</button>
                    </form>
                </details>
            @elseif(! auth()->check())
                <a href="{{ route('login') }}" class="block text-center bg-turf text-white font-semibold rounded py-2">Masuk untuk mengajukan diri</a>
            @endif

            @unless($matched)
                <a href="{{ $m->whatsapp_link }}" target="_blank" rel="noopener" class="block text-center text-sm text-turf underline">Atau hubungi kapten via WhatsApp</a>
            @endunless
        </div>
    </div>
@empty
    <p class="md:col-span-2 bg-white rounded p-6 text-slate-500">Tidak ada tim yang cocok dengan pencarian ini. Coba ubah filter, atau pesan lapangan dan centang "Cari lawan sparing" supaya tim Anda tampil di sini.</p>
@endforelse
</div>
@endsection
