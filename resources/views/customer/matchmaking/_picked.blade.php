{{-- Kartu "Booking Saya" sisi pengaju: tim yang saya ajukan/pilih sebagai lawan (butuh $r = MatchRequest) --}}
@php
    $host    = $r->matchmaking;
    $b       = $host->booking;
    $status  = $r->status;
    $live    = in_array($status, ['pending', 'accepted'], true);
    $futsal  = $b->court->type === 'futsal';
    [$label, $cls] = match ($status) {
        'accepted' => ['Lawan terpasang', 'bg-green-100 text-green-800'],
        'pending'  => ['Menunggu persetujuan', 'bg-amber-100 text-amber-800'],
        'rejected' => ['Ditolak kapten', 'bg-red-100 text-red-700'],
        default    => ['Dibatalkan', 'bg-slate-200 text-slate-600'],
    };
@endphp
<article class="match-card {{ $futsal ? 'is-futsal' : 'is-badminton' }} {{ $live ? '' : 'opacity-70' }}">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <span class="chip-mine">Booking saya</span>
            <h3 class="font-display mt-2 text-2xl text-pine">{{ $status === 'accepted' ? 'Melawan' : 'Mengajukan ke' }} {{ $host->team_name }}
                <span class="text-xs font-semibold text-slate-500">level {{ $host->skill_level }}</span></h3>
            <p class="text-sm text-slate-600">{{ $b->court->name }} &middot; {{ $b->booking_date->translatedFormat('l, d F Y') }}, {{ $b->time_range }}</p>
            <p class="text-xs text-slate-400">sebagai tim {{ $r->team_name }}</p>
        </div>
        <span class="status-pill {{ $cls }}">{{ $label }}</span>
    </div>

    @if($status === 'pending')
        <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">Menunggu kapten tim memilih lawan. Tim lain juga bisa mengajukan sebelum ada yang disetujui.</p>
    @endif

    <div class="note-box mt-3 space-y-2 text-sm">
        <div>
            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Catatan dari tim lawan</span>
            <p class="text-slate-700">{{ $host->note ? '“' . $host->note . '”' : 'Tidak ada catatan.' }}</p>
        </div>
        @if($r->message)
            <div>
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pesan Anda</span>
                <p class="text-slate-700">“{{ $r->message }}”</p>
            </div>
        @endif
    </div>

    @if($live)
        <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
            <a href="{{ $r->host_whatsapp_link }}" target="_blank" rel="noopener" class="btn btn-primary !min-h-0 px-4 py-1.5">Hubungi kapten via WhatsApp</a>
            <form method="POST" action="{{ route('opponents.release', $r) }}" onsubmit="return confirm('Batalkan {{ $status === 'pending' ? 'pengajuan' : 'pilihan lawan' }} ini?')">
                @csrf @method('PATCH')
                <button class="rounded-lg border border-red-300 px-4 py-1.5 text-red-600 hover:bg-red-50">Batal</button>
            </form>
        </div>
    @endif
</article>
