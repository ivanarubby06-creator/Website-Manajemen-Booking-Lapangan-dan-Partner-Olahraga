{{-- Avatar inisial dengan warna tetap per nama. Pemakaian: @include('partials.ui-avatar', ['name' => $q->team_name]) --}}
@php
    $pal = ['#D6F23C', '#FFB59E', '#B7E3FF', '#FFD9A0', '#C9F2D3', '#E3C8FF'];
    $bg  = $pal[abs(crc32($name)) % count($pal)];
@endphp
<span class="avatar" style="background:{{ $bg }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>
