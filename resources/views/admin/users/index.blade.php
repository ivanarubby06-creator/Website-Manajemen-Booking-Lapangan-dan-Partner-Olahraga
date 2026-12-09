@extends('layouts.admin')
@section('title', 'Pengguna & Admin')
@section('content')
<h1 class="font-display text-4xl text-pine mb-5">Pengguna &amp; admin</h1>

{{-- Tambah admin baru --}}
<form method="POST" action="{{ route('admin.users.store') }}" class="bg-white rounded-sm shadow-sm p-5 mb-6">
    @csrf
    <h2 class="font-display text-2xl text-pine mb-1">Tambah admin baru</h2>
    <p class="text-sm text-slate-500 mb-3">Isi kata sandi awal, lalu sampaikan ke yang bersangkutan. Dia bisa menggantinya sendiri lewat menu Profil.</p>
    <div class="grid sm:grid-cols-5 gap-3">
        <input name="name" value="{{ old('name') }}" placeholder="Nama" required class="border rounded px-3 py-2">
        <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" required class="border rounded px-3 py-2">
        <input name="phone" value="{{ old('phone') }}" placeholder="WhatsApp (opsional)" class="border rounded px-3 py-2">
        <input type="text" name="password" placeholder="Kata sandi awal" required minlength="6" class="border rounded px-3 py-2">
        <button class="bg-turf text-white font-semibold rounded px-4 py-2">Tambah admin</button>
    </div>
</form>

{{-- Cari / filter --}}
<form method="GET" class="flex flex-wrap items-center gap-3 mb-4">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama atau email" class="border rounded px-3 py-1.5 text-sm">
    <select name="role" onchange="this.form.submit()" class="border rounded px-3 py-1.5 text-sm">
        <option value="">Semua peran</option>
        <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>Admin</option>
        <option value="user" {{ request('role') == 'user' ? 'selected' : '' }}>Pelanggan</option>
    </select>
    <button class="border rounded px-3 py-1.5 text-sm bg-white">Cari</button>
</form>

<div class="bg-white rounded-sm shadow-sm overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="text-left text-slate-500 border-b">
            <tr><th class="p-3">Nama</th><th class="p-3">Email</th><th class="p-3">WhatsApp</th><th class="p-3">Peran</th><th class="p-3">Aksi</th></tr>
        </thead>
        <tbody>
        @foreach($users as $u)
            <tr class="border-b last:border-0 align-top">
                <td class="p-3 font-medium">{{ $u->name }} @if($u->id === auth()->id())<span class="text-xs text-slate-400">(Anda)</span>@endif</td>
                <td class="p-3">{{ $u->email }}</td>
                <td class="p-3">{{ $u->phone ?: '-' }}</td>
                <td class="p-3">
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $u->isAdmin() ? 'bg-score/20 text-amber-800' : 'bg-slate-100 text-slate-600' }}">{{ $u->isAdmin() ? 'Admin' : 'Pelanggan' }}</span>
                </td>
                <td class="p-3">
                    <div class="flex flex-wrap gap-3 items-start">
                        {{-- Reset kata sandi (lupa sandi) --}}
                        <details>
                            <summary class="cursor-pointer text-turf">Reset sandi</summary>
                            <form method="POST" action="{{ route('admin.users.password', $u) }}" class="mt-2 flex gap-2"
                                  onsubmit="return confirm('Reset kata sandi akun ini?')">
                                @csrf @method('PATCH')
                                <input type="text" name="password" placeholder="Sandi sementara" required minlength="6" class="border rounded px-2 py-1 w-36">
                                <button class="bg-pine text-white rounded px-3 py-1">Simpan</button>
                            </form>
                        </details>

                        {{-- Ubah peran (bukan untuk akun sendiri) --}}
                        @if($u->id !== auth()->id())
                            <form method="POST" action="{{ route('admin.users.role', $u) }}"
                                  onsubmit="return confirm('Ubah peran akun ini?')">
                                @csrf @method('PATCH')
                                <button class="text-slate-600 underline">{{ $u->isAdmin() ? 'Jadikan pelanggan' : 'Jadikan admin' }}</button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection
