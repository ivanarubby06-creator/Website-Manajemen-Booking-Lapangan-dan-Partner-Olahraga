<?php

use App\Http\Controllers\Admin\CourtController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MatchmakingController;
use App\Http\Controllers\MatchRequestController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/* ---------- Rute publik ---------- */
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/lapangan/{court}', [HomeController::class, 'show'])->name('courts.show');
Route::get('/sparing', [MatchmakingController::class, 'index'])->name('matchmaking.index');

/* ---------- Autentikasi ---------- */
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login']);
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register']);

    // Lupa kata sandi
    Route::get('/lupa-sandi', [PasswordResetController::class, 'showLinkForm'])->name('password.request');
    Route::post('/lupa-sandi', [PasswordResetController::class, 'sendLink'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-sandi/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-sandi', [PasswordResetController::class, 'reset'])->name('password.update');
});
Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/* ---------- Profil akun (admin & pelanggan): ubah data, ganti kata sandi ---------- */
Route::middleware('auth')->group(function () {
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'password'])->name('profile.password');
});

/* ---------- Rute khusus Pelanggan (role: user) ---------- */
Route::middleware(['auth', 'role:user'])->group(function () {
    Route::get('/pesanan-saya', [BookingController::class, 'index'])->name('bookings.index');
    Route::post('/booking', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/booking/{booking}/bayar', [BookingController::class, 'pay'])->name('bookings.pay');
    Route::post('/booking/{booking}/bukti', [BookingController::class, 'uploadProof'])->name('bookings.proof');
    Route::get('/booking/{booking}/bukti', [BookingController::class, 'showProof'])->name('bookings.proof.show');
    Route::patch('/booking/{booking}/batal', [BookingController::class, 'cancel'])->name('bookings.cancel');

    Route::post('/sparing/{booking}', [MatchmakingController::class, 'store'])->name('matchmaking.store');
    Route::patch('/sparing/{matchmaking}/selesai', [MatchmakingController::class, 'close'])->name('matchmaking.close');

    // Cari Lawan: pilih tim sebagai lawan, lihat lawan saya, lepas lawan, buka lagi pencarian
    Route::get('/lawan-saya', [MatchRequestController::class, 'index'])->name('opponents.index');
    Route::post('/sparing/{matchmaking}/pilih', [MatchRequestController::class, 'store'])->name('opponents.store');
    Route::patch('/lawan/{matchRequest}/lepas', [MatchRequestController::class, 'release'])->name('opponents.release');
    Route::patch('/lawan/{matchRequest}/setujui', [MatchRequestController::class, 'approve'])->name('opponents.approve');
    Route::patch('/lawan/{matchRequest}/tolak', [MatchRequestController::class, 'reject'])->name('opponents.reject');
    Route::patch('/sparing/{matchmaking}/buka-lagi', [MatchmakingController::class, 'reopen'])->name('matchmaking.reopen');
});

/* ---------- Rute khusus Pengelola (role: admin) ---------- */
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/pesanan', [DashboardController::class, 'bookings'])->name('bookings');
    Route::patch('/pesanan/{booking}/konfirmasi', [DashboardController::class, 'approve'])->name('bookings.approve');
    Route::patch('/pesanan/{booking}/tolak', [DashboardController::class, 'reject'])->name('bookings.reject');
    Route::get('/pesanan/{booking}/bukti', [DashboardController::class, 'proof'])->name('bookings.proof');

    Route::get('/blokir-slot', [DashboardController::class, 'blocks'])->name('blocks');
    Route::post('/blokir-slot', [DashboardController::class, 'storeBlock'])->name('blocks.store');
    Route::delete('/blokir-slot/{booking}', [DashboardController::class, 'destroyBlock'])->name('blocks.destroy');

    Route::get('/laporan', [DashboardController::class, 'report'])->name('report');

    // Kelola akun: tambah admin, reset kata sandi, ubah peran
    Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
    Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
    Route::patch('/pengguna/{user}/sandi', [UserController::class, 'resetPassword'])->name('users.password');
    Route::patch('/pengguna/{user}/peran', [UserController::class, 'toggleRole'])->name('users.role');

    Route::resource('lapangan', CourtController::class)
        ->parameters(['lapangan' => 'court'])
        ->except('show')
        ->names('courts');
});
