@extends($user->isAdmin() ? 'layouts.admin' : 'layouts.app')
@section('title', 'Profil')
@section('content')
<h1 class="font-display text-4xl text-pine mb-1">Profil saya</h1>
<p class="text-sm text-slate-500 mb-6">Peran: <b>{{ $user->isAdmin() ? 'Admin / Pengelola' : 'Pelanggan' }}</b></p>

<div class="grid lg:grid-cols-2 gap-6 max-w-4xl">
    {{-- Data diri --}}
    <section class="bg-white rounded-sm shadow-sm p-5">
        <h2 class="font-display text-2xl text-pine mb-3">Data diri</h2>
        <form method="POST" action="{{ route('profile.update') }}" class="space-y-3">
            @csrf @method('PUT')
            <div>
                <label class="block text-sm font-medium mb-1">Nama</label>
                <input name="name" value="{{ old('name', $user->name) }}" required class="w-full border rounded px-3 py-2">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full border rounded px-3 py-2">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Nomor WhatsApp</label>
                <input name="phone" value="{{ old('phone', $user->phone) }}" class="w-full border rounded px-3 py-2">
            </div>
            <button class="bg-turf text-white font-semibold rounded px-5 py-2">Simpan profil</button>
        </form>
    </section>

    {{-- Ganti kata sandi --}}
    <section class="bg-white rounded-sm shadow-sm p-5">
        <h2 class="font-display text-2xl text-pine mb-3">Ganti kata sandi</h2>
        <form method="POST" action="{{ route('profile.password') }}" class="space-y-3">
            @csrf @method('PUT')
            <div>
                <label class="block text-sm font-medium mb-1">Kata sandi lama</label>
                <input type="password" name="current_password" required class="w-full border rounded px-3 py-2">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Kata sandi baru</label>
                <input type="password" name="password" required minlength="6" class="w-full border rounded px-3 py-2">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Ulangi kata sandi baru</label>
                <input type="password" name="password_confirmation" required class="w-full border rounded px-3 py-2">
            </div>
            <button class="bg-pine text-white font-semibold rounded px-5 py-2">Ganti kata sandi</button>
        </form>
    </section>
</div>

{{-- Riwayat pemesanan (khusus pelanggan) --}}
@unless($user->isAdmin())
<section class="bg-white rounded-sm shadow-sm p-5 mt-6 max-w-4xl">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
        <h2 class="font-display text-2xl text-pine">Riwayat pemesanan terbaru</h2>
        <form method="GET">
            <select name="status" onchange="this.form.submit()" class="border rounded px-3 py-1.5 text-sm">
                <option value="">Semua status</option>
                @foreach(['pending' => 'Menunggu bayar', 'approved' => 'Lunas', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'] as $v => $l)
                    <option value="{{ $v }}" {{ request('status') == $v ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
        </form>
    </div>

    @forelse($bookings as $b)
        <div class="border-t py-2 text-sm flex flex-wrap justify-between gap-2">
            <span>{{ $b->booking_date->translatedFormat('d M Y') }}, {{ $b->time_range }}, {{ $b->court->name }}</span>
            <span class="text-slate-500">{{ ucfirst($b->status) }}, Rp {{ number_format($b->total_price, 0, ',', '.') }}</span>
        </div>
    @empty
        <p class="text-sm text-slate-500">Belum ada pesanan.</p>
    @endforelse

    <a href="{{ route('bookings.index', ['tab' => 'history']) }}" class="inline-block mt-3 text-sm text-turf underline">Lihat semua riwayat</a>
</section>
@endunless
@endsection
