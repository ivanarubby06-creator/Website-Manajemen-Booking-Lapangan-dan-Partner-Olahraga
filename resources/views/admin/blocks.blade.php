@extends('layouts.admin')
@section('title', 'Blokir Slot')
@section('content')
<h1 class="font-display text-4xl text-pine mb-5">Blokir slot</h1>
<p class="text-slate-600 text-sm mb-4">Tutup jam tertentu untuk perawatan, turnamen, atau pemakaian internal. Jam yang diblokir tidak bisa dipesan pelanggan.</p>

<form method="POST" action="{{ route('admin.blocks.store') }}" class="bg-white rounded-sm shadow-sm p-5 grid sm:grid-cols-5 gap-3 mb-6">
    @csrf
    <select name="court_id" class="border rounded px-3 py-2 sm:col-span-2">
        @foreach($courts as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
    </select>
    <input type="date" name="booking_date" min="{{ today()->toDateString() }}" value="{{ old('booking_date', today()->toDateString()) }}" required class="border rounded px-3 py-2">
    <input type="number" name="start_hour" min="0" max="23" placeholder="Jam mulai" value="{{ old('start_hour') }}" required class="border rounded px-3 py-2">
    <input type="number" name="duration" min="1" max="12" placeholder="Durasi (jam)" value="{{ old('duration', 1) }}" required class="border rounded px-3 py-2">
    <input name="notes" placeholder="Alasan (mis. perawatan lantai)" value="{{ old('notes') }}" class="border rounded px-3 py-2 sm:col-span-4">
    <button class="bg-turf text-white font-semibold rounded px-4 py-2">Blokir</button>
</form>

<div class="bg-white rounded-sm shadow-sm p-5">
    <h2 class="font-display text-2xl text-pine mb-3">Blokir aktif</h2>
    @forelse($blocks as $b)
        <div class="border-t py-2 flex items-center justify-between text-sm">
            <div>{{ $b->court->name }}, {{ $b->booking_date->format('d M Y') }}, {{ $b->time_range }}
                <span class="text-slate-500">{{ $b->notes ? '(' . $b->notes . ')' : '' }}</span></div>
            <form method="POST" action="{{ route('admin.blocks.destroy', $b) }}">@csrf @method('DELETE')
                <button class="text-red-600">Buka blokir</button></form>
        </div>
    @empty
        <p class="text-sm text-slate-500">Tidak ada slot yang diblokir.</p>
    @endforelse
</div>
@endsection
