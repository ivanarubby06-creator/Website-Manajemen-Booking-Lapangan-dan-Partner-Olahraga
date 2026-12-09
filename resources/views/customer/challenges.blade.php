@extends('layouts.app')
@section('title', 'Tantangan Sparing')
@section('content')
<h1 class="font-display text-4xl text-pine mb-1">Tantangan sparing</h1>
<p class="text-slate-600 mb-6">Tim yang memilih Anda sebagai lawan, dan tim yang Anda pilih di <a href="{{ route('matchmaking.index') }}" class="text-turf underline">Lobby Sparing</a>.</p>

@php
    $badge = ['pending' => 'bg-amber-100 text-amber-800', 'accepted' => 'bg-green-100 text-green-800', 'rejected' => 'bg-red-100 text-red-800', 'cancelled' => 'bg-slate-200 text-slate-600'];
    $label = ['pending' => 'Menunggu', 'accepted' => 'Diterima', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'];
@endphp

{{-- Tantangan masuk: tim saya dipilih orang lain --}}
<section class="mb-8">
    <h2 class="font-display text-2xl text-pine mb-3">Tantangan masuk ({{ $incoming->where('status', 'pending')->count() }} menunggu)</h2>
    <div class="space-y-3">
    @forelse($incoming as $r)
        @php $b = $r->matchmaking->booking; @endphp
        <div class="bg-white rounded-sm shadow-sm p-5">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <div class="font-semibold">{{ $r->team_name }} <span class="text-xs text-slate-500">(level {{ $r->skill_level }})</span></div>
                    <div class="text-sm text-slate-600">menantang tim <b>{{ $r->matchmaking->team_name }}</b>, {{ $b->court->name }}, {{ $b->booking_date->translatedFormat('d M Y') }}, {{ $b->time_range }}</div>
                    @if($r->message)<p class="text-sm text-slate-500 mt-1">"{{ $r->message }}"</p>@endif
                </div>
                <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $badge[$r->status] }}">{{ $label[$r->status] }}</span>
            </div>

            <div class="mt-3 flex flex-wrap gap-2 items-center">
                @if($r->status === 'pending' && $r->matchmaking->status === 'open')
                    <form method="POST" action="{{ route('challenges.accept', $r) }}" onsubmit="return confirm('Jadikan {{ $r->team_name }} sebagai lawan? Tantangan lain akan ditolak otomatis.')">
                        @csrf @method('PATCH')
                        <button class="bg-turf text-white rounded px-4 py-1.5 text-sm font-semibold">Terima sebagai lawan</button>
                    </form>
                    <form method="POST" action="{{ route('challenges.reject', $r) }}">
                        @csrf @method('PATCH')
                        <button class="border border-red-300 text-red-600 rounded px-4 py-1.5 text-sm">Tolak</button>
                    </form>
                @elseif($r->status === 'accepted')
                    <a href="{{ $r->whatsapp_link }}" target="_blank" rel="noopener" class="bg-turf text-white rounded px-4 py-1.5 text-sm font-semibold">Hubungi kapten via WhatsApp</a>
                @endif
            </div>
        </div>
    @empty
        <p class="bg-white rounded p-5 text-sm text-slate-500">Belum ada tantangan masuk. Pastikan pesanan Anda sudah lunas dan opsi "Cari lawan sparing" aktif.</p>
    @endforelse
    </div>
</section>

{{-- Tantangan saya: tim yang saya pilih sebagai lawan --}}
<section>
    <h2 class="font-display text-2xl text-pine mb-3">Tantangan yang saya kirim</h2>
    <div class="space-y-3">
    @forelse($outgoing as $r)
        @php $b = $r->matchmaking->booking; @endphp
        <div class="bg-white rounded-sm shadow-sm p-5">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <div class="font-semibold">Melawan {{ $r->matchmaking->team_name }}</div>
                    <div class="text-sm text-slate-600">{{ $b->court->name }}, {{ $b->booking_date->translatedFormat('l, d F Y') }}, {{ $b->time_range }}</div>
                    <div class="text-xs text-slate-400">sebagai tim {{ $r->team_name }}</div>
                </div>
                <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $badge[$r->status] }}">{{ $label[$r->status] }}</span>
            </div>

            <div class="mt-3 flex flex-wrap gap-2 items-center">
                @if($r->status === 'pending')
                    <form method="POST" action="{{ route('challenges.cancel', $r) }}" onsubmit="return confirm('Batalkan tantangan ini?')">
                        @csrf @method('PATCH')
                        <button class="border border-red-300 text-red-600 rounded px-4 py-1.5 text-sm">Batalkan</button>
                    </form>
                @elseif($r->status === 'accepted')
                    <span class="text-sm text-green-700">Tantangan diterima. Hubungi kapten tim lawan untuk mengatur jadwal.</span>
                    <a href="{{ $r->matchmaking->whatsapp_link }}" target="_blank" rel="noopener" class="bg-turf text-white rounded px-4 py-1.5 text-sm font-semibold">Hubungi kapten via WhatsApp</a>
                @endif
            </div>
        </div>
    @empty
        <p class="bg-white rounded p-5 text-sm text-slate-500">Anda belum menantang tim mana pun. <a href="{{ route('matchmaking.index') }}" class="text-turf underline">Cari lawan sekarang</a></p>
    @endforelse
    </div>
</section>
@endsection
