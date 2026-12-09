@extends('layouts.app')
@section('title', 'Lupa Kata Sandi')
@section('content')
<div class="max-w-sm mx-auto bg-white rounded-sm shadow-sm p-6">
    <h1 class="font-display text-3xl mb-2">Lupa kata sandi</h1>
    <p class="text-sm text-slate-600 mb-4">Masukkan email akun Anda. Kami akan kirim tautan untuk membuat kata sandi baru.</p>
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-medium mb-1">Email</label>
            <input type="email" name="email" value="{{ old('email') }}" required class="w-full border rounded px-3 py-2">
        </div>
        <button class="w-full bg-turf text-white font-semibold rounded py-2">Kirim tautan</button>
    </form>
    <p class="text-sm text-slate-500 mt-4">Ingat kata sandi? <a href="{{ route('login') }}" class="text-turf font-medium">Masuk</a></p>
    <p class="text-xs text-slate-400 mt-3">Tidak ada email yang masuk? Hubungi admin untuk atur ulang kata sandi.</p>
</div>
@endsection
