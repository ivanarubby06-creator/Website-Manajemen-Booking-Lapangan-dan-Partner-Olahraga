{{-- Sobekan tiket: hari, tanggal, bulan, jam mulai. Butuh $booking (dengan court). --}}
<div class="stub {{ $booking->court->type === 'badminton' ? 'is-badminton' : '' }}">
    <span class="stub-dow">{{ $booking->booking_date->translatedFormat('D') }}</span>
    <span class="stub-day">{{ $booking->booking_date->format('d') }}</span>
    <span class="stub-mon">{{ $booking->booking_date->translatedFormat('M') }}</span>
    <span class="stub-time">{{ sprintf('%02d:00', $booking->start_hour) }}</span>
</div>
