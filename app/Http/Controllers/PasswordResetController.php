<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    private const NETRAL = 'Jika email terdaftar, tautan atur ulang sudah dikirim. Cek kotak masuk Anda.';

    public function showLinkForm()
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        // MODE DEMO: lingkungan lokal + MAIL_MAILER=log (belum ada SMTP).
        // Tautan reset langsung ditampilkan di layar supaya bisa didemokan tanpa email asli.
        if (app()->environment('local') && config('mail.default') === 'log') {
            $user = User::where('email', $request->email)->first();

            if ($user) {
                $token = Password::createToken($user);

                return back()
                    ->with('status', 'Mode demo (email belum dikonfigurasi): pakai tautan di bawah untuk mengatur ulang kata sandi.')
                    ->with('demo_url', route('password.reset', ['token' => $token, 'email' => $user->email]));
            }

            return back()->with('status', self::NETRAL);
        }

        // Normal: kirim email berisi tautan (kedaluwarsa 60 menit). Respons selalu sama
        // agar orang luar tidak bisa menebak email mana yang terdaftar.
        Password::sendResetLink($request->only('email'));

        return back()->with('status', self::NETRAL);
    }

    public function showResetForm(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token'    => ['required'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'min:6', 'confirmed'],
        ], [
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min'       => 'Kata sandi minimal 6 karakter.',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password])->setRememberToken(Str::random(60));
                $user->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');
        }

        $pesan = match ($status) {
            Password::INVALID_TOKEN    => 'Tautan tidak valid atau sudah kedaluwarsa. Minta tautan baru.',
            Password::INVALID_USER     => 'Email tidak terdaftar.',
            Password::RESET_THROTTLED  => 'Terlalu sering mencoba. Tunggu sebentar lalu ulangi.',
            default                    => 'Gagal mengatur ulang kata sandi.',
        };

        return back()->withInput($request->only('email'))->withErrors(['email' => $pesan]);
    }
}
