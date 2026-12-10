# GOR Sewa Lapangan

Sistem Informasi Penyewaan Lapangan Olahraga & Manajemen Matchmaking untuk venue futsal dan badminton. Dibangun dengan **Laravel** (arsitektur MVC).

Pemesanan lapangan secara manual lewat WhatsApp atau datang langsung rawan jadwal bentrok dan sulit direkap. Aplikasi ini menyediakan pemesanan mandiri dengan jadwal real-time, panel pengelolaan untuk admin, dan fitur **Cari Lawan** agar tim bisa menemukan lawan sparing.

## Tim Pengembang

| Nama |
|---|
| Ivana Rubby Abigael |
| Elga Legianti |
| Rizki Sultan Afian |


## Fitur Utama

**Pelanggan**
- Katalog lapangan dengan filter jenis (futsal / badminton) dan grid jam per tanggal (Kosong, Terisi, Ditutup, Lewat)
- Pemesanan durasi 1 sampai 3 jam dengan total harga otomatis
- Anti double booking: pengecekan bentrok jadwal berjalan dalam transaksi database
- Pembayaran lewat BCA, Mandiri, atau DANA, lalu unggah bukti bayar (JPG/PNG/PDF)
- Batas waktu bayar (default 60 menit), pesanan yang lewat batas tanpa bukti otomatis kedaluwarsa dan jamnya kembali kosong
- Riwayat pesanan dengan tab Akan datang dan Riwayat, plus filter status
- Pembatalan pesanan yang masih Pending
- **Cari Lawan**: buka sparing saat memesan, cari tim lain (filter olahraga, level, status, tanggal, nama tim), pilih sebagai lawan, hubungi kapten lewat WhatsApp, lepas lawan atau buka lagi pencarian
- Profil akun, ganti kata sandi, dan lupa kata sandi

**Admin**
- Dashboard ringkasan: pendapatan, pesanan menunggu, jadwal hari ini, grafik 6 bulan
- Verifikasi pembayaran (konfirmasi hanya aktif setelah ada bukti bayar) atau tolak pesanan
- CRUD data lapangan: tarif, jam operasional, status aktif, dan foto lapangan
- Blokir slot untuk perawatan atau turnamen
- Laporan pendapatan per rentang tanggal dan per lapangan (bisa dicetak)
- Kelola pengguna: tambah admin, reset kata sandi akun yang lupa, ubah peran

## Teknologi

| Bagian | Yang dipakai |
|---|---|
| Backend | PHP 8.3+, Laravel 13 |
| Database | MySQL / MariaDB (SQLite juga bisa) |
| Tampilan | Blade, CSS Tailwind yang sudah dikompilasi di `public/css`, font lokal di `public/fonts` |
| Pengujian | PHPUnit lewat `php artisan test` |

Tampilan tidak membutuhkan `npm` maupun koneksi internet untuk memuat CSS dan font.

## Prasyarat

- PHP 8.3 atau lebih baru (ekstensi umum Laravel, termasuk `pdo_mysql` jika memakai MySQL)
- Composer
- MySQL / MariaDB (di Windows bisa lewat XAMPP)

## Cara Menjalankan

1. Pasang dependensi:
   ```bash
   composer install
   ```

2. Siapkan berkas environment:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Atur database di `.env`. Contoh untuk MySQL:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sewa_lapangan
   DB_USERNAME=root
   DB_PASSWORD=

   APP_TIMEZONE=Asia/Jakarta
   APP_LOCALE=id
   ```
   Buat database kosong bernama `sewa_lapangan` terlebih dahulu. Jika memilih SQLite, biarkan `DB_CONNECTION=sqlite` dan pastikan berkas `database/database.sqlite` ada.

4. Jalankan migrasi dan seeder, lalu tautkan folder penyimpanan:
   ```bash
   php artisan migrate:fresh --seed
   php artisan storage:link
   ```

5. Jalankan server:
   ```bash
   php artisan serve
   ```
   Buka http://127.0.0.1:8000

### Alternatif: import berkas SQL

`database/sewa_lapangan.sql` bisa di-import lewat phpMyAdmin (tab Import). Pakai **salah satu**: berkas ini **atau** `php artisan migrate:fresh --seed`, jangan keduanya. Jika memakai berkas SQL, atur di `.env`:

```env
DB_CONNECTION=mysql
DB_DATABASE=sewa_lapangan
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

Jangan jalankan `php artisan migrate` setelah import. Catatan lengkap ada di bagian atas berkas `.sql`.

## Akun Demo

Kata sandi semua akun: `password`

| Peran | Email |
|---|---|
| Admin | `admin@lapangan.test` |
| Pelanggan | `user@lapangan.test` |
| Pelanggan | `rani@lapangan.test` |
| Pelanggan | `dedi@lapangan.test` |

Seeder membuat 4 lapangan (2 futsal, 2 badminton), beberapa pesanan contoh (akan datang, selesai, ditolak, dibatalkan), tim sparing contoh, dan satu slot yang diblokir, sehingga halaman Cari Lawan dan Riwayat tidak kosong saat demo.

## Alur Demo Singkat

1. Masuk sebagai pelanggan, pilih lapangan, pesan jam besok selama 2 jam, centang **Cari lawan sparing**.
2. Buka Riwayat Booking, klik **Bayar sekarang**, pilih metode, lalu unggah bukti bayar.
3. Di browser lain, masuk sebagai admin, buka pesanan menunggu, lalu **Konfirmasi Pembayaran**.
4. Kembali ke akun pelanggan, buka **Cari Lawan**: tim muncul dan bisa dipilih sebagai lawan.
5. Coba pesan jam yang sama sekali lagi: pesanan ditolak (anti double booking).
6. Di panel admin, tunjukkan Blokir Slot, Data Lapangan, Laporan Pendapatan, dan Pengguna & Admin.

## Konfigurasi

**Pembayaran** ada di `config/payment.php`. Nomor rekening dan nama penerima bisa diganti lewat `.env`:

```env
PAYMENT_DEADLINE_MINUTES=60
PAYMENT_BCA_ACCOUNT=1234567890
PAYMENT_BCA_HOLDER="GOR Sewa Lapangan"
PAYMENT_MANDIRI_ACCOUNT=1300012345678
PAYMENT_MANDIRI_HOLDER="GOR Sewa Lapangan"
PAYMENT_DANA_ACCOUNT=081234567890
PAYMENT_DANA_HOLDER="GOR Sewa Lapangan"
```

**Lupa kata sandi** punya dua mode:
- *Mode demo*: aktif otomatis jika `APP_ENV=local` dan `MAIL_MAILER=log`. Tautan atur ulang langsung tampil di layar tanpa email asli.
- *Email asli*: isi pengaturan SMTP di `.env`, lalu jalankan `php artisan config:clear`. Untuk Gmail dibutuhkan "Sandi Aplikasi" Google.
  ```env
  MAIL_MAILER=smtp
  MAIL_HOST=smtp.gmail.com
  MAIL_PORT=587
  MAIL_USERNAME=emailkamu@gmail.com
  MAIL_PASSWORD=sandi-aplikasi-16-karakter
  MAIL_FROM_ADDRESS=emailkamu@gmail.com
  MAIL_FROM_NAME="GOR Sewa Lapangan"
  ```

**Berkas unggahan** tersimpan di `storage/app/public` (`payment-proofs` untuk bukti bayar, `courts` untuk foto lapangan). Jalankan `php artisan storage:link` agar bisa diakses. Foto lapangan: JPG/PNG/WEBP maksimal 3 MB. Tanpa foto, halaman pelanggan memakai denah SVG.

## Pengujian

```bash
php artisan test
```

Tes otomatis ada di `tests/Feature`:

| Berkas | Cakupan |
|---|---|
| `SewaLapanganTest.php` | Pemesanan, double booking, hak akses, bukti bayar, Lobby Sparing |
| `PembayaranTest.php` | Metode dan alur pembayaran |
| `StatusPesananTest.php` | Status pesanan dan kedaluwarsa |
| `AkunTest.php` | Profil, ganti dan lupa kata sandi, kelola pengguna |
| `ProfilTest.php` | Halaman profil |
| `LawanTest.php` | Fitur Cari Lawan |
| `FotoLapanganTest.php` | Unggah foto lapangan |

## Struktur Proyek

```
app/
  Http/Controllers/
    Admin/            CourtController, DashboardController, UserController
    AuthController, BookingController, HomeController,
    MatchmakingController, MatchRequestController,
    PasswordResetController, ProfileController
  Http/Middleware/    RoleMiddleware (role:admin / role:user)
  Models/             User, Court, Booking, Matchmaking, MatchRequest
config/payment.php    Pengaturan metode pembayaran
database/
  migrations/         Skema tabel
  seeders/            Data demo
  sewa_lapangan.sql   Skrip MySQL/MariaDB siap import
docs/DOKUMENTASI.md   Dokumentasi lengkap sistem
resources/views/      layouts, auth, customer, admin, partials
routes/web.php        Seluruh rute
tests/Feature/        Tes otomatis
```

## Hak Akses

| Peran | Akses |
|---|---|
| Tamu | Lihat katalog, jadwal, dan Cari Lawan. Bisa daftar dan masuk. |
| Pelanggan (`user`) | Memesan, bayar, membatalkan, membuka sparing, memilih lawan |
| Admin (`admin`) | Verifikasi pembayaran, kelola lapangan, blokir slot, laporan, kelola pengguna |

Hak akses dijaga oleh `RoleMiddleware` pada `routes/web.php`. Pendaftaran publik selalu membuat akun berperan `user`.

## Dokumentasi Lengkap

Lihat [`docs/DOKUMENTASI.md`](docs/DOKUMENTASI.md) untuk kebutuhan fungsional, diagram alur status, sequence, ERD, logika inti, skenario uji, dan panduan pengguna.

## Batasan dan Pengembangan Lanjut

- Pembayaran masih transfer manual yang diverifikasi admin. Pengembangan: integrasi payment gateway (Midtrans/Xendit) dengan konfirmasi otomatis.
- Durasi per pesanan dibatasi 1 sampai 3 jam.
- Notifikasi otomatis (email atau WhatsApp) belum ada.
- Sistem rating tim dan riwayat pertandingan pada Cari Lawan.
- Data demo memakai bukti bayar fiktif (`demo.pdf`), sehingga tautan "Lihat bukti" pada data demo tidak akan membuka berkas.
