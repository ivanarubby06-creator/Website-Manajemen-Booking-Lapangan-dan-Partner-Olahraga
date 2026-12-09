{{-- Level tim: tiga batang. Pemakaian: @include('partials.ui-level', ['level' => $m->skill_level]) --}}
@php $n = ['pemula' => 1, 'menengah' => 2, 'mahir' => 3][$level] ?? 1; @endphp
<span class="lvl" role="img" aria-label="Level {{ $level }}"><i class="{{ $n >= 1 ? 'on' : '' }}"></i><i class="{{ $n >= 2 ? 'on' : '' }}"></i><i class="{{ $n >= 3 ? 'on' : '' }}"></i><span>{{ ucfirst($level) }}</span></span>
