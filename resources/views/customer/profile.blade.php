@extends('layouts.app')
@section('title', 'Profil Saya')
@section('content')
@php
    $badge = [
        'pending'   => 'bg-amber-100 text-amber-800',
        'approved'  => 'bg-green-100 text-green-800',
        'rejected'  => 'bg-red-100 text-red-800',
        'cancelled' => 'bg-slate-200 text-slate-600',
    ];
    $label = ['pending' => 'Menunggu bayar', 'approved' => 'Lunas', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'];
    $inputCls = 'w-full border rounded px-3 py-2';
@endphp

<h1 class="font-display text-4xl text-pine mb-5">Profil saya</h1>

{{-- Kartu identitas --}}
<div class="bg-white rounded-sm shadow-sm p-5 flex flex-wrap items-center gap-4 mb-6">
    <div class="w-14 h-14 rounded-full bg-pine text-score font-display text-3xl flex items-center justify-center">
        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
    </div>
    <div>
        <div class="font-semibold text-lg">{{ $user->name }}</div>
        <div class="text-sm text-slate-600">{{ $user->email }} &middot; {{ $user->phone ?: 'WhatsApp belum diisi' }}</div>
        <div class="text-xs text-slate-400">
            {{ $user->isAdmin() ? 'Pengelola' : 'Pelanggan' }} &middot; bergabung {{ $user->created_at?->translatedFormat('d F Y') }}
        </div>
    </div>
</div>

@unless($user->isAdmin())
{{-- Ringkasan --}}
<div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-8">
    @foreach([
        ['Total pesanan', $stats['total']],
        ['Disetujui', $stats['approved']],
        ['Menunggu', $stats['pending']],
        ['Sparing dibuka', $stats['sparing']],
        ['Total dibayar', 'Rp '.number_format($stats['spent'], 0, ',', '.')],
    ] as [$title, $value])
        <div class="bg-white rounded-sm shadow-sm p-4">
            <div class="text-xs text-slate-500">{{ $title }}</div>
            <div class="font-display text-2xl text-pine">{{ $value }}</div>
        </div>
    @endforeach
</div>
@endunless

<div class="grid lg:grid-cols-2 gap-6 mb-8">
    {{-- Ubah profil --}}
    <form method="POST" action="{{ route('profile.update') }}" class="bg-white rounded-sm shadow-sm p-5 space-y-4">
        @csrf @method('PATCH')
        <h2 class="font-display text-2xl text-pine">Data diri</h2>
        <div>
            <label class="block text-sm font-medium mb-1">Nama lengkap</label>
            <input name="name" value="{{ old('name', $user->name) }}" required class="{{ $inputCls }}">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Email</label>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="{{ $inputCls }}">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Nomor WhatsApp</label>
            <input name="phone" value="{{ old('phone', $user->phone) }}" placeholder="08xxxxxxxxxx" required class="{{ $inputCls }}">
        </div>
        <button class="bg-turf text-white font-semibold rounded px-4 py-2">Simpan profil</button>
    </form>

    {{-- Ganti kata sandi --}}
    <form method="POST" action="{{ route('profile.password') }}" class="bg-white rounded-sm shadow-sm p-5 space-y-4">
        @csrf @method('PUT')
        <h2 class="font-display text-2xl text-pine">Ganti kata sandi</h2>
        @if($errors->password->any())
            <div class="rounded border border-red-300 bg-red-50 text-red-800 px-3 py-2 text-sm">
                <ul class="list-disc ml-4">@foreach($errors->password->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif
        <div>
            <label class="block text-sm font-medium mb-1">Kata sandi lama</label>
            <input type="password" name="current_password" required class="{{ $inputCls }}">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Kata sandi baru</label>
            <input type="password" name="password" required class="{{ $inputCls }}">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Ulangi kata sandi baru</label>
            <input type="password" name="password_confirmation" required class="{{ $inputCls }}">
        </div>
        <button class="bg-pine text-white font-semibold rounded px-4 py-2">Ganti kata sandi</button>
    </form>
</div>

@unless($user->isAdmin())
{{-- Riwayat pesanan --}}
<div class="flex flex-wrap items-center justify-between gap-3 mb-3">
    <h2 class="font-display text-3xl text-pine">Riwayat pesanan</h2>
    <div class="flex flex-wrap gap-2 text-sm">
        <a href="{{ route('profile.show') }}" class="px-3 py-1 rounded-full {{ $status ? 'bg-white text-slate-600' : 'bg-pine text-white' }}">Semua</a>
        @foreach($label as $key => $text)
            <a href="{{ route('profile.show', ['status' => $key]) }}"
               class="px-3 py-1 rounded-full {{ $status === $key ? 'bg-pine text-white' : 'bg-white text-slate-600' }}">{{ $text }}</a>
        @endforeach
    </div>
</div>

<div class="bg-white rounded-sm shadow-sm overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-mist text-left text-slate-500">
            <tr>
                <th class="px-4 py-3">Kode</th>
                <th class="px-4 py-3">Lapangan</th>
                <th class="px-4 py-3">Tanggal &amp; jam</th>
                <th class="px-4 py-3 text-right">Total</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Sparing</th>
            </tr>
        </thead>
        <tbody>
        @forelse($history as $b)
            <tr class="border-t">
                <td class="px-4 py-3 text-xs text-slate-500">{{ $b->code }}</td>
                <td class="px-4 py-3 font-medium">{{ $b->court->name }}</td>
                <td class="px-4 py-3">{{ $b->booking_date->translatedFormat('d M Y') }}, {{ $b->time_range }}</td>
                <td class="px-4 py-3 text-right">Rp {{ number_format($b->total_price, 0, ',', '.') }}</td>
                <td class="px-4 py-3"><span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $badge[$b->status] ?? '' }}">{{ $label[$b->status] ?? $b->status }}</span></td>
                <td class="px-4 py-3">{{ $b->matchmaking ? $b->matchmaking->team_name : '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-6 text-slate-500">Tidak ada pesanan{{ $status ? ' dengan status ini' : '' }}. <a href="{{ route('home') }}" class="text-turf">Cari lapangan</a></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="text-xs text-slate-500 mt-2">Untuk mengunggah bukti bayar atau membatalkan pesanan, buka <a href="{{ route('bookings.index') }}" class="text-turf underline">Pesanan Saya</a>.</p>
@endunless
@endsection
