@php $flashBase = 'mb-6 flex items-start gap-3 rounded-sm border-l-4 bg-white px-4 py-3 text-sm shadow-sm'; @endphp
@if(session('success'))
    <div role="status" class="{{ $flashBase }} border-turf text-ink">
        <span class="mt-0.5 h-2 w-2 shrink-0 rounded-full bg-turf"></span>
        <span>{{ session('success') }}</span>
    </div>
@endif
@if(session('status'))
    <div role="status" class="{{ $flashBase }} border-indoor text-ink">
        <span class="mt-0.5 h-2 w-2 shrink-0 rounded-full bg-indoor"></span>
        <span>{{ session('status') }}</span>
    </div>
@endif
@if(session('demo_url'))
    <div role="status" class="{{ $flashBase }} border-score text-ink break-all">
        <span>
            Tautan atur ulang (berlaku 60 menit):<br>
            <a href="{{ session('demo_url') }}" class="font-medium underline underline-offset-4">{{ session('demo_url') }}</a>
        </span>
    </div>
@endif
@if(session('error'))
    <div role="alert" class="{{ $flashBase }} border-red-600 text-red-900">
        <span class="mt-0.5 h-2 w-2 shrink-0 rounded-full bg-red-600"></span>
        <span>{{ session('error') }}</span>
    </div>
@endif
@if($errors->any())
    <div role="alert" class="{{ $flashBase }} border-red-600 text-red-900">
        <ul class="list-disc space-y-1 pl-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif
