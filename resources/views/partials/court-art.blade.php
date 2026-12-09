{{-- Denah lapangan dari atas. Pemakaian: @include('partials.court-art', ['type' => 'futsal'])
     Opsi 'draw' => true menambahkan pathLength agar garis bisa digambar bertahap (hero beranda). --}}
@php $pl = ! empty($draw) ? ' pathLength="1"' : ''; @endphp
@if(($type ?? 'futsal') === 'badminton')
<svg class="court-art court-art--badminton" viewBox="0 0 440 200" aria-hidden="true" focusable="false">
    {{-- Garis luar dan garis ganda --}}
    <rect class="ln" x="20" y="20" width="400" height="160"/>
    <rect class="ln" x="43" y="20" width="354" height="160"/>
    {{-- Garis servis pendek dan tengah --}}
    <line class="ln" x1="79" y1="20" x2="79" y2="180"/>
    <line class="ln" x1="361" y1="20" x2="361" y2="180"/>
    <line class="ln ln-serve" x1="79" y1="100" x2="220" y2="100"/>
    <line class="ln ln-serve" x1="220" y1="100" x2="361" y2="100"/>
    {{-- Net --}}
    <line class="ln ln-dash" x1="220" y1="10" x2="220" y2="190"/>
</svg>
@else
<svg class="court-art court-art--futsal" viewBox="0 0 400 200" aria-hidden="true" focusable="false">
    {{-- Garis tepi --}}
    <rect class="ln" x="16" y="16" width="368" height="168"{!! $pl !!}/>
    {{-- Garis tengah dan lingkaran tengah --}}
    <line class="ln" x1="200" y1="16" x2="200" y2="184"{!! $pl !!}/>
    <circle class="ln ln-ring" cx="200" cy="100" r="28"{!! $pl !!}/>
    <circle class="ln-dot" cx="200" cy="100" r="2.5"/>
    {{-- Kotak penalti --}}
    <rect class="ln ln-box-l" x="16" y="58" width="48" height="84"{!! $pl !!}/>
    <rect class="ln ln-box-r" x="336" y="58" width="48" height="84"{!! $pl !!}/>
    {{-- Gawang --}}
    <rect class="ln" x="8" y="82" width="8" height="36"{!! $pl !!}/>
    <rect class="ln" x="384" y="82" width="8" height="36"{!! $pl !!}/>
</svg>
@endif
