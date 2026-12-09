@extends('layouts.admin')
@section('title', $court->exists ? 'Ubah Lapangan' : 'Tambah Lapangan')
@section('content')
<h1 class="font-display text-4xl text-pine mb-5">{{ $court->exists ? 'Ubah lapangan' : 'Tambah lapangan' }}</h1>

<form method="POST" action="{{ $court->exists ? route('admin.courts.update', $court) : route('admin.courts.store') }}"
      enctype="multipart/form-data"
      class="bg-white rounded-sm shadow-sm p-6 grid sm:grid-cols-2 gap-4 max-w-2xl">
    @csrf
    @if($court->exists) @method('PUT') @endif

    <div class="sm:col-span-2">
        <label class="block text-sm font-medium mb-1">Nama lapangan</label>
        <input name="name" value="{{ old('name', $court->name) }}" required class="w-full border rounded px-3 py-2">
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Jenis</label>
        <select name="type" class="w-full border rounded px-3 py-2">
            @foreach(['futsal' => 'Futsal', 'badminton' => 'Badminton'] as $v => $l)
                <option value="{{ $v }}" {{ old('type', $court->type) == $v ? 'selected' : '' }}>{{ $l }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Tarif per jam (Rp)</label>
        <input type="number" name="price_per_hour" value="{{ old('price_per_hour', $court->price_per_hour) }}" min="0" required class="w-full border rounded px-3 py-2">
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Jam buka</label>
        <input type="number" name="open_hour" value="{{ old('open_hour', $court->open_hour) }}" min="0" max="23" required class="w-full border rounded px-3 py-2">
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Jam tutup</label>
        <input type="number" name="close_hour" value="{{ old('close_hour', $court->close_hour) }}" min="1" max="24" required class="w-full border rounded px-3 py-2">
    </div>
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium mb-1">Deskripsi</label>
        <textarea name="description" rows="3" class="w-full border rounded px-3 py-2">{{ old('description', $court->description) }}</textarea>
    </div>
    <div class="sm:col-span-2">
        <label for="image" class="block text-sm font-medium mb-1">Foto lapangan</label>
        @if($court->image_url)
            <div class="mb-3 flex items-start gap-4">
                <img src="{{ $court->image_url }}" alt="Foto {{ $court->name }} saat ini" class="h-28 w-44 rounded border object-cover">
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="remove_image" value="1"> Hapus foto
                </label>
            </div>
        @endif
        <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" class="w-full border rounded px-3 py-2 text-sm">
        <p class="mt-1 text-xs text-slate-500">{{ $court->image_url ? 'Pilih berkas baru untuk mengganti foto. ' : '' }}Format JPG, PNG, atau WEBP, maksimal 3 MB. Jika kosong, denah lapangan dipakai di halaman pelanggan.</p>
        @error('image') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>
    <label class="sm:col-span-2 flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $court->is_active) ? 'checked' : '' }}> Tampilkan di katalog
    </label>
    <div class="sm:col-span-2 flex gap-3">
        <button class="bg-turf text-white font-semibold rounded px-5 py-2">Simpan</button>
        <a href="{{ route('admin.courts.index') }}" class="px-5 py-2 border rounded">Batal</a>
    </div>
</form>
@endsection
