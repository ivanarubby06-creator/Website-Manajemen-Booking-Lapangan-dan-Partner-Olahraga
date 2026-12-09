<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Profil akun untuk admin maupun pelanggan: ubah data diri dan ganti kata sandi
class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        // Pelanggan melihat ringkasan riwayat pesanannya sendiri (bisa difilter status)
        $bookings = collect();
        if (! $user->isAdmin()) {
            $bookings = Booking::with('court')
                ->where('user_id', $user->id)
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
                ->orderByDesc('booking_date')->orderByDesc('start_hour')
                ->limit(10)->get();
        }

        return view('account.profile', compact('user', 'bookings'));
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name'  => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => [Rule::requiredIf(! $user->isAdmin()), 'nullable', 'string', 'max:20'],
        ], [
            'email.unique'   => 'Email sudah dipakai akun lain.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
        ]);

        $user->update($data);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'min:6', 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'Kata sandi lama salah.',
            'password.confirmed'                => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.different'                => 'Kata sandi baru harus berbeda dari yang lama.',
            'password.min'                      => 'Kata sandi baru minimal 6 karakter.',
        ]);

        $request->user()->update(['password' => $request->password]);

        return back()->with('success', 'Kata sandi berhasil diganti.');
    }
}
