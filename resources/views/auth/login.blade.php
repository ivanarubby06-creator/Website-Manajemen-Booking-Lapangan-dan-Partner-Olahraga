@extends('layouts.app')
@section('title', 'Masuk')
@section('content')
<div class="grid gap-0 lg:grid-cols-12">
    <div class="relative flex min-h-[16rem] flex-col justify-end overflow-hidden bg-pine p-8 text-white sm:p-10 lg:col-span-5">
        <div class="pointer-events-none absolute -right-16 -top-10 w-2/3 opacity-40 [--court-line:rgba(255,255,255,.35)]" aria-hidden="true">
            @include('partials.court-art', ['type' => 'futsal'])
        </div>
        <p class="relative font-display text-3xl leading-tight sm:text-4xl">Pesanan dan tim sparing Anda tersimpan di satu akun.</p>
    </div>

    <div class="bg-white p-8 sm:p-10 lg:col-span-7">
        <h1 class="font-display text-4xl text-pine">Masuk</h1>
        <p class="mt-2 text-sm text-muted">Belum punya akun? <a href="{{ route('register') }}" class="font-medium text-turf underline underline-offset-4">Daftar sekarang</a></p>

        <form method="POST" action="{{ route('login') }}" class="mt-8 max-w-sm space-y-5">
            @csrf
            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="tap w-full rounded-sm border border-ink/20 px-3 py-2.5">
            </div>
            <div>
                <label for="password" class="mb-1.5 block text-sm font-medium">Kata sandi</label>
                <input id="password" type="password" name="password" required autocomplete="current-password" class="tap w-full rounded-sm border border-ink/20 px-3 py-2.5">
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                <label class="tap flex items-center gap-2"><input type="checkbox" name="remember" class="h-4 w-4 accent-[#17704A]"> Ingat saya</label>
                <a href="{{ route('password.request') }}" class="font-medium text-turf underline underline-offset-4">Lupa kata sandi?</a>
            </div>
            <button class="btn btn-primary w-full">Masuk</button>
        </form>
    </div>
</div>
@endsection
