@extends('layouts.app')
@section('title', 'Lawan Saya')
@section('content')
<h1 class="font-display text-4xl text-pine mb-1">Lawan saya</h1>
<p class="text-slate-600 mb-6">Status lawan untuk tim Anda, pengajuan yang masuk, dan tim yang Anda ajukan di menu <a href="{{ route('matchmaking.index') }}" class="text-turf underline">Cari Lawan</a>.</p>

{{-- Tim saya (booking yang sudah Approved) --}}
<section class="mb-8">
    <h2 class="font-display text-2xl text-pine mb-3">Tim saya</h2>
    <div class="grid gap-4 md:grid-cols-2">
    @forelse($teams as $m)
        @include('customer.matchmaking._mine', ['m' => $m])
    @empty
        <p class="md:col-span-2 bg-white rounded-xl p-5 text-sm text-slate-500">Belum ada tim. Pesan lapangan, centang "Cari lawan sparing", dan tunggu pesanan dikonfirmasi admin.</p>
    @endforelse
    </div>
</section>

{{-- Tim lawan yang saya pilih --}}
<section>
    <h2 class="font-display text-2xl text-pine mb-3">Pengajuan saya</h2>
    <div class="grid gap-4 md:grid-cols-2">
    @forelse($picked as $r)
        @include('customer.matchmaking._picked', ['r' => $r])
    @empty
        <p class="md:col-span-2 bg-white rounded-xl p-5 text-sm text-slate-500">Anda belum memilih lawan. <a href="{{ route('matchmaking.index') }}" class="text-turf underline">Cari lawan sekarang</a></p>
    @endforelse
    </div>
</section>
@endsection
