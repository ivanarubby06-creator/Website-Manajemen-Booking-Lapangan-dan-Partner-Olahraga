<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Zona waktu & bahasa tanggal: jam di grid jadwal ("Lewat"/"Kosong") dan
        // format tanggal berbahasa Indonesia. Tidak perlu mengubah config/app.php.
        date_default_timezone_set('Asia/Jakarta');
        config(['app.timezone' => 'Asia/Jakarta']);
        Carbon::setLocale('id');

        // Email "lupa kata sandi" berbahasa Indonesia
        ResetPassword::toMailUsing(function ($notifiable, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            return (new MailMessage)
                ->subject('Atur ulang kata sandi')
                ->greeting('Halo ' . $notifiable->name . ',')
                ->line('Ada permintaan atur ulang kata sandi untuk akun Anda.')
                ->action('Atur ulang kata sandi', $url)
                ->line('Tautan ini berlaku 60 menit. Abaikan email ini jika Anda tidak meminta atur ulang kata sandi.');
        });
    }
}
