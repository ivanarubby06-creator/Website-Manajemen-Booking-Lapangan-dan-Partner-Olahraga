@extends('layouts.app')
@section('title', 'Atur Ulang Kata Sandi')
@section('content')
<div class="max-w-sm mx-auto bg-white rounded-sm shadow-sm p-6">
    <h1 class="font-display text-3xl mb-4">Buat kata sandi baru</h1>
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label class="block text-sm font-medium mb-1">Email</label>
            <input type="email" name="email" value="{{ old('email', $email) }}" required class="w-full border rounded px-3 py-2 bg-mist">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Kata sandi baru</label>
            <input type="password" name="password" required minlength="6" class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Ulangi kata sandi baru</label>
            <input type="password" name="password_confirmation" required class="w-full border rounded px-3 py-2">
        </div>
        <button class="w-full bg-turf text-white font-semibold rounded py-2">Simpan kata sandi</button>
    </form>
</div>
@endsection
