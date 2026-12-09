@extends('layouts.admin')
@section('title', 'Data Lapangan')
@section('content')
<div class="flex items-center justify-between mb-5">
    <h1 class="font-display text-4xl text-pine">Data lapangan</h1>
    <a href="{{ route('admin.courts.create') }}" class="bg-turf text-white rounded px-4 py-2 text-sm font-semibold">Tambah lapangan</a>
</div>

<div class="bg-white rounded-sm shadow-sm overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="text-left text-slate-500 border-b">
            <tr><th class="p-3">Foto</th><th class="p-3">Nama</th><th class="p-3">Jenis</th><th class="p-3">Tarif/jam</th><th class="p-3">Operasional</th><th class="p-3">Status</th><th class="p-3"></th></tr>
        </thead>
        <tbody>
        @foreach($courts as $c)
            <tr class="border-b last:border-0">
                <td class="p-3">
                    @if($c->image_url)
                        <img src="{{ $c->image_url }}" alt="Foto {{ $c->name }}" class="h-12 w-20 rounded-sm object-cover">
                    @else
                        <span class="text-xs text-slate-500">Belum ada foto</span>
                    @endif
                </td>
                <td class="p-3 font-medium">{{ $c->name }}</td>
                <td class="p-3">{{ ucfirst($c->type) }}</td>
                <td class="p-3">Rp {{ number_format($c->price_per_hour, 0, ',', '.') }}</td>
                <td class="p-3">{{ sprintf('%02d:00', $c->open_hour) }} - {{ sprintf('%02d:00', $c->close_hour) }}</td>
                <td class="p-3">{{ $c->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                <td class="p-3 flex gap-3">
                    <a href="{{ route('admin.courts.edit', $c) }}" class="text-turf">Ubah</a>
                    <form method="POST" action="{{ route('admin.courts.destroy', $c) }}" onsubmit="return confirm('Hapus lapangan beserta seluruh pesanannya?')">
                        @csrf @method('DELETE')<button class="text-red-600">Hapus</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
