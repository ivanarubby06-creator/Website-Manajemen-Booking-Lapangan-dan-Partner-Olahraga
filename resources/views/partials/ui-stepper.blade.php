{{-- Progres. $steps = daftar label, $at = indeks langkah berjalan (yang sebelumnya selesai), $bad = gagal --}}
<ol class="stepper {{ ! empty($bad) ? 'is-bad' : '' }}" aria-label="Progres">
    @foreach($steps as $i => $label)
        <li class="{{ $i < $at ? 'done' : ($i === $at ? 'now' : '') }}" @if($i === $at) aria-current="step" @endif>
            <span class="dot">{{ $i < $at ? '✓' : $i + 1 }}</span>
            <span class="lbl">{{ $label }}</span>
        </li>
    @endforeach
</ol>
