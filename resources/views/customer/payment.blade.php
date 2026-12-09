@extends('layouts.app')
@section('title', 'Pembayaran ' . $booking->code)
@section('content')
@php
    $expired       = $booking->isPaymentExpired();
    $waitingVerify = $booking->status === 'pending' && $booking->payment_proof;
    $isPast        = $booking->isPlayDatePast();
    $canUpload     = $booking->status === 'pending' && ! $expired && ! $isPast;
    $total         = number_format($booking->total_price, 0, ',', '.');
    $dateLabel     = $booking->booking_date->translatedFormat('l, d F Y');
@endphp

<a href="{{ route('bookings.index') }}" class="text-sm font-medium text-turf hover:text-pine">Kembali ke riwayat booking</a>

<header class="mt-4 border-b-2 border-pine pb-8">
    <h1 class="font-display text-5xl text-pine sm:text-6xl">Pembayaran</h1>
    <p class="mt-3 text-muted">Kode booking <span class="font-semibold text-ink">{{ $booking->code }}</span></p>
</header>

<div class="mt-10 grid gap-8 lg:grid-cols-12">

    {{-- KIRI: total dan status --}}
    <aside class="space-y-6 lg:col-span-5">
        <div class="bg-pine p-6 text-white sm:p-8">
            <div class="text-sm text-white/75">Total yang dibayar</div>
            <div class="font-display mt-2 text-5xl">Rp {{ $total }}</div>
            <dl class="mt-6 space-y-3 border-t border-white/15 pt-5 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-white/75">Lapangan</dt><dd class="text-right font-medium">{{ $booking->court->name }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-white/75">Tanggal</dt><dd class="text-right font-medium">{{ $dateLabel }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-white/75">Jam main</dt><dd class="text-right font-medium">{{ $booking->time_range }} ({{ $booking->duration }} jam)</dd></div>
            </dl>
        </div>

        @if($booking->status === 'approved')
            <div class="border-l-4 border-turf bg-white p-6">
                <div class="font-semibold text-pine">Pembayaran terverifikasi</div>
                <p class="mt-2 text-sm text-muted">Pembayaran sudah diverifikasi admin. Tidak perlu bayar lagi.</p>
            </div>
        @elseif($isPast)
            <div class="border-l-4 border-ink/30 bg-white p-6">
                <div class="font-semibold text-ink">Tanggal main sudah lewat</div>
                <p class="mt-2 text-sm text-muted">Pesanan ini tidak lagi menerima pembayaran.</p>
            </div>
        @elseif($waitingVerify)
            <div class="border-l-4 border-indoor bg-white p-6">
                <div class="font-semibold text-ink">Menunggu verifikasi admin</div>
                <p class="mt-2 text-sm text-muted">Bukti sudah diterima. Jam ini ditahan untuk Anda sampai admin memeriksanya.</p>
                <a href="{{ route('bookings.proof.show', $booking) }}" target="_blank" rel="noopener" class="mt-3 inline-block text-sm font-medium text-turf underline underline-offset-4">Lihat bukti yang dikirim</a>
            </div>
        @elseif($canUpload)
            <div class="border-l-4 border-score bg-white p-6">
                <div class="text-sm text-muted">Bayar sebelum</div>
                @if($booking->payment_expires_at)
                    <div class="font-display mt-1 text-4xl text-ink" data-deadline="{{ $booking->payment_expires_at->toIso8601String() }}"><span data-countdown>--:--</span></div>
                    <p class="mt-2 text-sm text-muted">Pukul {{ $booking->payment_expires_at->translatedFormat('H:i') }}, {{ $booking->payment_expires_at->translatedFormat('d M Y') }}. Lewat dari itu, pesanan kedaluwarsa dan jam kembali tersedia.</p>
                @else
                    <p class="mt-2 text-sm text-muted">Bayar sebelum batas waktu habis.</p>
                @endif
            </div>
        @elseif($expired)
            <div class="border-l-4 border-red-600 bg-white p-6">
                <div class="font-semibold text-red-900">Waktu pembayaran habis</div>
                <p class="mt-2 text-sm text-muted">Pesanan ini kedaluwarsa dan jamnya kembali tersedia. Pilih ulang jam di halaman lapangan.</p>
                <a href="{{ route('home') }}" class="mt-3 inline-block text-sm font-medium text-turf underline underline-offset-4">Lihat lapangan</a>
            </div>
        @else
            <div class="border-l-4 border-ink/30 bg-white p-6">
                <div class="font-semibold">Pesanan {{ $booking->status === 'rejected' ? 'ditolak' : 'dibatalkan' }}</div>
                <p class="mt-2 text-sm text-muted">Tidak ada pembayaran yang perlu dilakukan untuk pesanan ini.</p>
            </div>
        @endif
    </aside>

    {{-- KANAN: metode dan unggah bukti --}}
    <section class="lg:col-span-7">
        @if($canUpload)
            <form method="POST" action="{{ route('bookings.proof', $booking) }}" enctype="multipart/form-data" class="space-y-10">
                @csrf

                <fieldset>
                    <legend class="font-display text-2xl text-pine">Cara bayar</legend>
                    <p class="mt-2 text-sm text-muted">Transfer ke nomor di bawah dengan nominal yang sama dengan total.</p>

                    <div class="mt-5 grid gap-4">
                        @foreach($methods as $key => $m)
                            <div class="method-group bg-white p-5 ring-1 ring-ink/10">
                                <input type="radio" id="metode-{{ $key }}" name="payment_method" value="{{ $key }}"
                                       class="method-input sr-only" {{ $selected === $key ? 'checked' : '' }}>
                                <label for="metode-{{ $key }}" class="block cursor-pointer">
                                    <span class="block font-semibold text-ink">{{ $m['label'] }}</span>
                                    <span class="block text-sm text-muted">{{ $m['type'] }}, a.n. {{ $m['holder'] }}</span>
                                </label>

                                <div class="mt-3 flex flex-wrap items-center gap-3">
                                    <span class="font-display text-2xl tracking-wide text-pine">{{ $m['account'] }}</span>
                                    <button type="button" data-copy="{{ $m['account'] }}"
                                            class="tap rounded-sm px-3 py-1.5 text-xs font-semibold text-pine ring-1 ring-pine/30 hover:bg-pine hover:text-white">Salin nomor</button>
                                </div>

                                <ol class="method-steps mt-4 list-decimal space-y-1.5 pl-5 text-sm leading-relaxed text-ink/80">
                                    @foreach($m['steps'] as $step)
                                        <li>{{ $step }}</li>
                                    @endforeach
                                </ol>
                            </div>
                        @endforeach
                    </div>
                </fieldset>

                <fieldset>
                    <legend class="font-display text-2xl text-pine">Unggah bukti bayar</legend>
                    <p class="mt-2 text-sm text-muted">Foto atau tangkapan layar berformat JPG, PNG, atau PDF, maksimal 2 MB.</p>

                    <label for="proof" class="dropzone mt-5 flex cursor-pointer flex-col items-center justify-center gap-1 border-2 border-dashed border-pine/30 bg-white px-6 py-10 text-center transition-colors hover:border-pine">
                        <span class="font-semibold text-pine">Pilih berkas bukti</span>
                        <span class="text-sm text-muted" data-file-name>Belum ada berkas dipilih</span>
                        <input id="proof" type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" {{ $booking->payment_proof ? '' : 'required' }} class="sr-only" data-file-input>
                    </label>

                    <button class="btn btn-primary mt-6 w-full sm:w-auto sm:px-10">{{ $booking->payment_proof ? 'Ganti bukti pembayaran' : 'Kirim bukti pembayaran' }}</button>
                    <p class="mt-3 text-xs text-muted">Admin memverifikasi bukti Anda. Status berubah menjadi Lunas setelah dikonfirmasi.</p>
                </fieldset>
            </form>
        @else
            <div class="bg-white p-8 text-sm text-muted">
                @if($booking->status === 'approved')
                    Bukti pembayaran Anda sudah diverifikasi admin.
                @elseif($isPast)
                    Tanggal main sudah lewat, jadi bukti tidak bisa dikirim lagi.
                @elseif($expired)
                    Batas waktu pembayaran sudah lewat, jadi bukti tidak bisa dikirim lagi.
                @else
                    Pesanan ini tidak lagi menerima pembayaran.
                @endif
            </div>
        @endif
    </section>
</div>
@endsection
