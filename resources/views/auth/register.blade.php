@extends('layouts.app')
@section('title', 'Daftar')
@section('content')
<div class="grid gap-0 lg:grid-cols-12">
    <div class="relative flex min-h-[16rem] flex-col justify-end overflow-hidden bg-pine p-8 text-white sm:p-10 lg:col-span-5">
        <div class="pointer-events-none absolute -bottom-12 -left-12 w-2/3 opacity-40 [--court-line:rgba(255,255,255,.35)]" aria-hidden="true">
            @include('partials.court-art', ['type' => 'badminton'])
        </div>
        <p class="relative font-display text-3xl leading-tight sm:text-4xl">Buat akun untuk memesan lapangan dan mencari lawan.</p>
    </div>

    <div class="bg-white p-8 sm:p-10 lg:col-span-7">
        <h1 class="font-display text-4xl text-pine">Buat akun</h1>
        <p class="mt-2 text-sm text-muted">Sudah punya akun? <a href="{{ route('login') }}" class="font-medium text-turf underline underline-offset-4">Masuk</a></p>

        <form method="POST" action="{{ route('register') }}" class="mt-8 grid max-w-xl gap-5 sm:grid-cols-2">
            @csrf
            <div class="sm:col-span-2">
                <label for="name" class="mb-1.5 block text-sm font-medium">Nama lengkap</label>
                <input id="name" name="name" value="{{ old('name') }}" required autocomplete="name" class="tap w-full rounded-sm border border-ink/20 px-3 py-2.5">
            </div>
            <div class="sm:col-span-2">
                <label for="email" class="mb-1.5 block text-sm font-medium">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="tap w-full rounded-sm border border-ink/20 px-3 py-2.5">
            </div>
            <div class="sm:col-span-2">
                <label for="phone" class="mb-1.5 block text-sm font-medium">Nomor WhatsApp</label>
                <input id="phone" name="phone" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx" required inputmode="tel" autocomplete="tel" class="tap w-full rounded-sm border border-ink/20 px-3 py-2.5">
            </div>
            <div>
                <label for="password" class="mb-1.5 block text-sm font-medium">Kata sandi</label>
                <input id="password" type="password" name="password" required autocomplete="new-password" class="tap w-full rounded-sm border border-ink/20 px-3 py-2.5">
            </div>
            <div>
                <label for="password_confirmation" class="mb-1.5 block text-sm font-medium">Ulangi kata sandi</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="tap w-full rounded-sm border border-ink/20 px-3 py-2.5">
            </div>
            <div class="sm:col-span-2">
                <button class="btn btn-primary w-full sm:w-auto sm:px-10">Daftar</button>
            </div>
        </form>
    </div>
</div>
@endsection
