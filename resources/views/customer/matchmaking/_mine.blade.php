{{-- Kartu "Booking Saya": tim milik saya (butuh $m = Matchmaking) --}}
@php
    $b       = $m->booking;
    $lawan   = $m->acceptedRequest;
    $matched = $m->status === 'matched';
    $futsal  = $b->court->type === 'futsal';
    $antre   = $matched ? collect() : $m->pendingRequests;
    [$label, $cls] = match (true) {
        $b->status === 'rejected'                          => ['Ditolak admin', 'bg-red-100 text-red-700'],
        $b->status === 'pending' && $b->isPaymentExpired() => ['Kedaluwarsa', 'bg-slate-200 text-slate-600'],
        $b->status === 'pending'                           => ['Menunggu verifikasi', 'bg-amber-100 text-amber-800'],
        default                                            => ['Terverifikasi', 'bg-green-100 text-green-800'],
    };
@endphp
<article class="match-card {{ $futsal ? 'is-futsal' : 'is-badminton' }}">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <span class="chip-mine">Booking saya</span>
            <h3 class="font-display mt-2 text-2xl text-pine">{{ $m->team_name }}
                <span class="text-xs font-semibold text-slate-500">level {{ $m->skill_level }}</span></h3>
            <p class="text-sm text-slate-600">{{ $b->court->name }} &middot; {{ $b->booking_date->translatedFormat('l, d F Y') }}, {{ $b->time_range }}</p>
        </div>
        <div class="flex flex-col items-end gap-1.5">
            <span class="status-pill {{ $cls }}">{{ $label }}</span>
            @if($b->status === 'approved')
                <span class="status-pill {{ $matched ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ $matched ? 'Sudah ada lawan' : ($antre->isNotEmpty() ? 'Ada pengajuan lawan' : 'Masih cari lawan') }}
                </span>
            @endif
        </div>
    </div>

    @if($b->status === 'pending' && ! $b->isPaymentExpired())
        <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">
            {{ $b->payment_proof ? 'Bukti bayar sudah dikirim, tunggu admin memverifikasi. Tim Anda tampil di daftar lawan setelah terverifikasi.' : 'Selesaikan pembayaran agar admin bisa memverifikasi. Tim Anda tampil di daftar lawan setelah terverifikasi.' }}
        </p>
    @endif

    @if($matched)
        <div class="note-box mt-3">
            @if($lawan)
                <div class="text-sm">Lawan: <b>{{ $lawan->team_name }}</b> <span class="text-slate-500">(level {{ $lawan->skill_level }})</span></div>
                <div class="mt-1 text-sm">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Catatan dari lawan</span>
                    <p class="text-slate-700">{{ $lawan->message ? '“' . $lawan->message . '”' : 'Lawan tidak meninggalkan catatan.' }}</p>
                </div>
            @else
                <div class="text-sm text-slate-600">Lawan didapat di luar aplikasi.</div>
            @endif
        </div>
    @endif

    {{-- Pengajuan lawan yang masuk: kapten memilih satu --}}
    @if($antre->isNotEmpty())
        <div class="mt-3">
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $antre->count() }} tim mengajukan jadi lawan</div>
            <ul class="mt-2 space-y-2">
                @foreach($antre as $q)
                    <li class="note-box">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                            <span><b>{{ $q->team_name }}</b> <span class="text-slate-500">(level {{ $q->skill_level }})</span></span>
                            <a href="{{ $q->whatsapp_link }}" target="_blank" rel="noopener" class="text-turf underline">WhatsApp</a>
                        </div>
                        <p class="mt-1 text-sm text-slate-700">{{ $q->message ? '“' . $q->message . '”' : 'Tanpa catatan.' }}</p>
                        <div class="mt-2 flex gap-2 text-sm">
                            <form method="POST" action="{{ route('opponents.approve', $q) }}" onsubmit="return confirm('Setujui tim ini sebagai lawan? Pengajuan lain akan otomatis ditolak.')">
                                @csrf @method('PATCH')
                                <button class="btn btn-primary !min-h-0 px-4 py-1">Setujui</button>
                            </form>
                            <form method="POST" action="{{ route('opponents.reject', $q) }}">
                                @csrf @method('PATCH')
                                <button class="rounded-lg border border-slate-300 px-4 py-1 text-slate-600 hover:bg-slate-50">Tolak</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
        @if($matched && $lawan)
            <a href="{{ $lawan->whatsapp_link }}" target="_blank" rel="noopener" class="btn btn-primary !min-h-0 px-4 py-1.5">Hubungi kapten lawan</a>
        @endif

        @if($b->canPay())
            <a href="{{ route('bookings.pay', $b) }}" class="btn btn-score !min-h-0 px-4 py-1.5">Bayar sekarang</a>
        @endif

        @if($matched)
            <form method="POST" action="{{ route('matchmaking.reopen', $m) }}" onsubmit="return confirm('Buka lagi pencarian lawan? Lawan saat ini akan dilepas.')">
                @csrf @method('PATCH')
                <button class="rounded-lg border border-slate-300 px-4 py-1.5 text-slate-600 hover:bg-slate-50">Buka lagi pencarian</button>
            </form>
        @elseif($b->status === 'approved')
            <form method="POST" action="{{ route('matchmaking.close', $m) }}">
                @csrf @method('PATCH')
                <button class="text-slate-600 underline">Sudah dapat lawan (di luar aplikasi)</button>
            </form>
        @endif

        @if($b->status === 'pending')
            <form method="POST" action="{{ route('bookings.cancel', $b) }}" onsubmit="return confirm('Batalkan booking ini? Jam akan kembali tersedia.')">
                @csrf @method('PATCH')
                <button class="rounded-lg border border-red-300 px-4 py-1.5 text-red-600 hover:bg-red-50">Batal</button>
            </form>
        @endif
    </div>
</article>
