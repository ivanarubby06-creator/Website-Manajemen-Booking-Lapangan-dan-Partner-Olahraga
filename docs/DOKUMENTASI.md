# Dokumentasi Sistem Informasi Penyewaan Lapangan Olahraga & Manajemen Matchmaking

Studi kasus: venue futsal dan badminton. Dibangun dengan Laravel (arsitektur MVC).
Diagram di bawah memakai Mermaid, tampil otomatis di GitHub, VS Code (ekstensi "Markdown Preview Mermaid Support"), atau salin ke https://mermaid.live untuk diekspor menjadi gambar.

## 1. Latar belakang singkat
Pemesanan lapangan secara manual (WhatsApp atau datang langsung) rawan jadwal bentrok, sulit direkap, dan tidak ada sarana mencari lawan tanding. Sistem ini menyediakan pemesanan mandiri dengan jadwal real-time, panel pengelolaan untuk admin, dan Lobby Sparing untuk menemukan lawan.

## 2. Aktor dan hak akses
| Aktor | Keterangan |
|---|---|
| Pengunjung (tamu) | Melihat katalog, jadwal, dan Lobby Sparing. Bisa daftar dan masuk. |
| Pelanggan (`user`) | Memesan lapangan, unggah bukti bayar, membatalkan pesanan Pending, membuka sparing. |
| Pengelola (`admin`) | Verifikasi pembayaran, kelola lapangan, blokir slot, lihat laporan pendapatan. |

| Fitur | Tamu | Pelanggan | Admin |
|---|:-:|:-:|:-:|
| Lihat katalog, jadwal, Lobby Sparing | v | v | v |
| Daftar / masuk | v | | |
| Pesan lapangan | | v | |
| Unggah bukti bayar, batalkan pesanan Pending | | v | |
| Buka / tutup sparing | | v | |
| Cari tim lawan dan memilihnya sebagai lawan, melepas lawan | | v | |
| Konfirmasi atau tolak pembayaran | | | v |
| CRUD lapangan, blokir slot | | | v |
| Laporan pendapatan | | | v |
| Ubah profil, ganti kata sandi | | v | v |
| Lupa kata sandi (atur ulang lewat email) | v | v | v |
| Tambah admin, reset kata sandi akun lain, ubah peran | | | v |

Hak akses dijaga oleh `RoleMiddleware` (`role:user`, `role:admin`) pada `routes/web.php`.

## 3. Kebutuhan fungsional
| Kode | Kebutuhan |
|---|---|
| F01 | Registrasi dan login, pengalihan otomatis berdasarkan role |
| F02 | Katalog lapangan dengan filter jenis (futsal / badminton) |
| F03 | Grid jam per tanggal dengan status Kosong, Terisi, Ditutup, Lewat |
| F04 | Pemesanan dengan durasi 1 sampai 3 jam, total harga otomatis |
| F05 | Pencegahan double booking (cek bentrok dalam transaksi database) |
| F06 | Unggah bukti pembayaran (JPG/PNG/PDF, maks 2 MB) |
| F07 | Verifikasi pembayaran oleh admin: Pending menjadi Approved atau Rejected |
| F08 | Pembatalan pesanan Pending oleh pelanggan, slot dilepas |
| F09 | Blokir slot oleh admin (perawatan, turnamen) |
| F10 | Matchmaking: centang "Cari lawan sparing", Lobby Sparing, tombol WhatsApp kapten |
| F11 | Dashboard admin: pendapatan, pesanan menunggu, jadwal hari ini, grafik 6 bulan |
| F12 | Laporan pendapatan per rentang tanggal dan per lapangan (bisa dicetak) |
| F13 | CRUD data lapangan (tarif, jam operasional, status aktif) |
| F15 | Profil akun (admin dan pelanggan): ubah nama, email, WhatsApp, dan ganti kata sandi (wajib kata sandi lama) |
| F16 | Lupa kata sandi: tautan di halaman masuk, email berisi tautan atur ulang (berlaku 60 menit) |
| F17 | Kelola akun oleh admin: tambah admin baru, reset kata sandi akun yang lupa, ubah peran (tidak bisa untuk akun sendiri) |
| F18 | Cari Lawan: cari tim (filter olahraga, level, status, tanggal, nama tim), pilih tim sebagai lawan secara langsung, tim yang sudah punya lawan tampil dengan keterangan "Sudah ada lawan", lawan bisa dilepas |
| F14 | Riwayat pemesanan pelanggan: tab Akan datang dan Riwayat, filter status, ringkasan (total pesanan, jam main, pengeluaran) |

## 4. Alur status pesanan
```mermaid
stateDiagram-v2
    [*] --> pending: Pelanggan memesan
    pending --> approved: Admin konfirmasi (wajib ada bukti bayar)
    pending --> rejected: Admin tolak
    pending --> cancelled: Pelanggan batalkan
    approved --> [*]
    rejected --> [*]: slot dilepas
    cancelled --> [*]: slot dilepas
```
Status `blocked` dipakai admin untuk menutup slot (tanpa pelanggan). Status `pending`, `approved`, dan `blocked` mengunci jam di grid.

## 4b. Alur memilih lawan
```mermaid
stateDiagram-v2
    [*] --> open: Booking Approved + opsi sparing aktif
    open --> matched: User lain menekan "Pilih sebagai lawan"
    matched --> open: Lawan dilepas / pencarian dibuka lagi
    matched --> [*]: Jadwal main lewat
```
Menu **Cari Lawan** menampilkan tim berstatus `open` (masih mencari) dan `matched` (sudah ada lawan, lengkap dengan nama tim lawannya). Memilih lawan langsung berlaku tanpa menunggu persetujuan. Jika dua orang memilih tim yang sama bersamaan, hanya yang pertama berhasil (transaksi dengan `lockForUpdate`), yang kedua mendapat pesan "Tim ini baru saja mendapat lawan".

## 5. Alur kerja (activity)
```mermaid
flowchart TD
    A[Pelanggan masuk] --> B[Pilih lapangan dan tanggal]
    B --> C{Ada jam kosong?}
    C -- Tidak --> B
    C -- Ya --> D[Pilih jam, durasi, opsi sparing]
    D --> E[Sistem cek bentrok dalam transaksi]
    E -- Bentrok --> D
    E -- Aman --> F[(Booking status Pending)]
    F --> G[Pelanggan unggah bukti bayar]
    G --> H{Admin verifikasi}
    H -- Tolak --> I[Rejected, slot dilepas]
    H -- Konfirmasi --> J[(Approved, slot terkunci)]
    J --> K{Sparing dicentang?}
    K -- Ya --> L[Tampil di Lobby Sparing + tombol WhatsApp]
    K -- Tidak --> M[Selesai]
```

## 6. Sequence: pemesanan dan konfirmasi
```mermaid
sequenceDiagram
    actor P as Pelanggan
    participant BC as BookingController
    participant DB as Database
    actor A as Admin
    participant DC as Admin/DashboardController
    P->>BC: POST /booking (court, tanggal, jam, durasi)
    BC->>DB: BEGIN, kunci baris court (lockForUpdate)
    BC->>DB: cek bentrok (Booking::hasConflict)
    alt bentrok
        BC-->>P: error "jadwal bentrok"
    else aman
        BC->>DB: INSERT bookings (pending) [+ matchmakings]
        BC-->>P: redirect Riwayat Booking
    end
    P->>BC: POST /booking/{id}/bukti
    A->>DC: PATCH /admin/pesanan/{id}/konfirmasi
    DC->>DB: UPDATE status = approved
```

## 7. ERD
```mermaid
erDiagram
    USERS ||--o{ BOOKINGS : memesan
    COURTS ||--o{ BOOKINGS : dipesan
    BOOKINGS ||--o| MATCHMAKINGS : membuka
    USERS ||--o{ MATCHMAKINGS : kapten
    MATCHMAKINGS ||--o{ MATCH_REQUESTS : dipilih
    USERS ||--o{ MATCH_REQUESTS : pemilih

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        string role "user | admin"
        string phone
    }
    COURTS {
        bigint id PK
        string name
        string type "futsal | badminton"
        text description
        int price_per_hour
        tinyint open_hour
        tinyint close_hour
        bool is_active
    }
    BOOKINGS {
        bigint id PK
        string code UK
        bigint user_id FK "null = slot diblokir"
        bigint court_id FK
        date booking_date
        tinyint start_hour
        tinyint duration
        int total_price
        string status "pending | approved | rejected | cancelled | blocked"
        bool find_opponent
        string notes
        string payment_proof
    }
    MATCH_REQUESTS {
        bigint id PK
        bigint matchmaking_id FK "tim yang dipilih"
        bigint challenger_id FK "user pemilih"
        string team_name "tim lawan"
        string skill_level "pemula | menengah | mahir"
        string whatsapp
        string message
        string status "accepted | cancelled"
    }
    MATCHMAKINGS {
        bigint id PK
        bigint booking_id FK
        bigint user_id FK
        string team_name
        string skill_level "pemula | menengah | mahir"
        string whatsapp
        string note
        string status "open | matched"
    }
```

## 8. Logika inti
**Cek bentrok jadwal.** Dua rentang jam bentrok bila `mulai_lama < selesai_baru` dan `selesai_lama > mulai_baru`. Contoh: booking 10 sampai 12 menolak 11 sampai 12, tetapi menerima 12 sampai 13. Pengecekan hanya memperhitungkan status `pending`, `approved`, `blocked`.

**Pencegahan double booking.** Pemesanan berjalan dalam `DB::transaction` dan mengunci baris lapangan (`lockForUpdate`), sehingga dua permintaan bersamaan untuk lapangan yang sama diproses bergantian.

**Lobby Sparing.** Hanya menampilkan sparing berstatus `open` yang booking-nya `approved` dan tanggalnya belum lewat. Tombol WhatsApp mengubah nomor `08xx` menjadi `628xx` pada tautan `wa.me`.

## 9. Struktur berkas utama
| Lapisan | Berkas |
|---|---|
| Route | `routes/web.php` |
| Middleware | `app/Http/Middleware/RoleMiddleware.php` |
| Controller | `AuthController`, `HomeController`, `BookingController`, `MatchmakingController`, `Admin/DashboardController`, `Admin/CourtController` |
| Model | `User`, `Court`, `Booking`, `Matchmaking` |
| View | `resources/views/{layouts,auth,customer,admin}` |
| Migrasi | `database/migrations/2026_11_12_00000*` |
| Tes | `tests/Feature/SewaLapanganTest.php` |
| Skrip database | `database/sewa_lapangan.sql` (MySQL/MariaDB, bisa di-import ke phpMyAdmin) |

## 10. Skenario pengujian (black-box)
Seluruh skenario (23) otomatis dijalankan dengan `php artisan test`. Kolom "Kode" sesuai komentar `T01` dan seterusnya di `tests/Feature/SewaLapanganTest.php`.

| Kode | Skenario | Masukan | Hasil yang diharapkan |
|---|---|---|---|
| T01 | Tamu memesan | POST /booking tanpa login | Diarahkan ke halaman masuk |
| T02 | Pelanggan memesan | Lapangan, besok, 10:00, 2 jam | Booking Pending, total Rp 200.000 |
| T03 | Double booking | Pesan 11:00 setelah 10 sampai 12 terisi | Ditolak, hanya 1 booking |
| T04 | Jam bersebelahan | Pesan 12:00 setelah 10 sampai 12 | Diterima |
| T05 | Di luar operasional | Mulai 21:00, 3 jam (tutup 22:00) | Ditolak |
| T06 | Opsi sparing | Centang sparing + data tim | Tercatat di `matchmakings` |
| T07 | Sparing tanpa data | Centang sparing, kolom kosong | Error validasi nama tim, WhatsApp, level |
| T08 | Pelanggan ke panel admin | GET /admin | 403 Forbidden |
| T09 | Admin ke dashboard | GET /admin | 200 OK |
| T10 | Admin memesan | POST /booking sebagai admin | 403 Forbidden |
| T11 | Unggah bukti | Berkas PDF 100 KB | Tersimpan di `payment_proof` |
| T12 | Konfirmasi tanpa bukti | PATCH konfirmasi | Ditolak, status tetap Pending |
| T13 | Konfirmasi dengan bukti | PATCH konfirmasi | Status Approved |
| T14 | Slot setelah ditolak | Pesan ulang jam yang sama | Diterima |
| T15 | Slot diblokir | Pelanggan memesan jam yang diblokir | Ditolak |
| T16 | Batalkan pesanan orang lain | PATCH batal | 403 Forbidden |
| T17 | Lobby sparing | Satu Approved, satu Pending | Hanya Approved tampil |
| T18 | Tautan WhatsApp | Nomor 081234567890 | Tautan `wa.me/6281234567890` |
| T19 | Detail lapangan | GET /lapangan/{id} | 200 OK |
| T20 | Pendaftaran | Daftar dengan `role=admin` | Tetap tersimpan sebagai `user` |
| T21 | Tab pesanan | Satu pesanan besok, satu pesanan 3 hari lalu | Besok di tab Akan datang, yang lama di tab Riwayat |
| T22 | Privasi riwayat | Pesanan milik user lain | Tidak tampil di riwayat user yang login |
| T23 | Filter riwayat | Filter status Ditolak | Hanya pesanan Ditolak yang tampil |

### Skenario akun dan kata sandi
Dijalankan otomatis oleh `tests/Feature/AkunTest.php`.

| Kode | Skenario | Hasil yang diharapkan |
|---|---|---|
| A01 | Tamu membuka /profil | Diarahkan ke halaman masuk |
| A02 | Admin dan pelanggan membuka /profil | 200 OK, ada form ganti kata sandi |
| A03 | Ubah nama, email, WhatsApp | Data tersimpan |
| A04 | Email sudah dipakai akun lain | Error validasi |
| A05 | Ganti kata sandi dengan sandi lama benar (user dan admin) | Kata sandi berubah |
| A06 | Sandi lama salah | Ditolak, kata sandi tetap |
| A07 | Riwayat di profil | Hanya pesanan milik sendiri |
| A08 | Halaman masuk | Ada tautan "Lupa kata sandi?" |
| A09 | Lupa sandi dengan email terdaftar | Email reset terkirim |
| A10 | Lupa sandi dengan email tak terdaftar | Respons netral, tidak ada email |
| A11 | Atur ulang dengan token valid | Kata sandi berubah, diarahkan ke masuk |
| A12 | Atur ulang dengan token palsu | Ditolak |
| A13 | Admin menambah admin | Akun baru berperan admin |
| A14 | Pelanggan membuka kelola pengguna / menambah admin | 403 Forbidden |
| A15 | Admin mereset kata sandi akun lain | Kata sandi berubah |
| A16 | Ubah peran | Akun lain bisa, akun sendiri ditolak |
| A17 | Daftar pengguna | Tampil untuk admin |

### Skenario Cari Lawan
Dijalankan otomatis oleh `tests/Feature/LawanTest.php`.

| Kode | Skenario | Hasil yang diharapkan |
|---|---|---|
| L01 | Filter futsal / badminton | Hanya tim olahraga terpilih yang tampil |
| L02 | Filter level dan cari nama tim | Hasil sesuai filter |
| L03 | Memilih tim sebagai lawan | Langsung terpasang, tim berstatus matched |
| L04 | Memilih tim sendiri | Ditolak |
| L05 | Tim yang sudah punya lawan dipilih orang kedua | Ditolak, lawan pertama tetap |
| L06 | Tamu atau admin memilih lawan | Tamu ke halaman masuk, admin 403 |
| L07 | Tim yang sudah ada lawan | Tetap tampil dengan keterangan "Sudah ada lawan" dan nama lawannya |
| L08 | Filter status | Hanya "Masih cari lawan" atau hanya "Sudah ada lawan" |
| L09 | Pemilih melepas pilihannya | Tim kembali mencari lawan |
| L10 | Pemilik tim membuka lagi pencarian | Tim kembali open, lawan lama dilepas |
| L11 | Orang lain melepas atau membuka lagi | 403 Forbidden |
| L12 | Dipilih orang lain setelah dilepas | Diterima |
| L13 | Tim dengan jadwal yang sudah lewat | Tidak bisa dipilih |
| L14 | Halaman Lawan Saya | Menampilkan sisi pemilik tim dan sisi pemilih |
| L15 | Tautan WhatsApp kedua kapten | Format `wa.me/62...` |
| L16 | Isian WhatsApp | Tidak terisi otomatis dari profil |
| L17 | Tandai manual lalu buka lagi | Status matched lalu open |

Pengujian manual yang disarankan untuk demo: buka dua browser (satu pelanggan, satu admin), pesan jam yang sama di keduanya dan tunjukkan bahwa pesanan kedua ditolak.

## 11. Panduan pengguna
**Pelanggan**
1. Daftar atau masuk, lalu pilih lapangan di beranda.
2. Pilih tanggal, klik jam yang kosong, pilih durasi.
3. Centang "Cari lawan sparing" bila perlu (isi nama tim, level, WhatsApp), lalu klik Pesan sekarang.
4. Buka Riwayat Booking, transfer sesuai total, lalu Unggah bukti bayar.
5. Tunggu status berubah menjadi Approved. Tim yang membuka sparing otomatis tampil di Lobby Sparing.
6. Untuk mencari lawan: buka menu **Cari Lawan**, filter olahraga/level/status/tanggal, lalu klik **Pilih sebagai lawan** pada tim yang Anda mau. Isi nama tim dan nomor WhatsApp kapten (diketik sendiri, tidak terisi otomatis).
7. Tim yang sudah punya lawan tetap tampil dengan keterangan **Sudah ada lawan** dan nama tim lawannya, jadi tidak bisa dipilih lagi. Menu **Lawan Saya** menampilkan status tim Anda, tombol WhatsApp ke kapten lawan, serta tombol untuk melepas lawan jika batal.
8. Pada Riwayat Booking, tab **Akan datang** berisi jadwal yang belum lewat, tab **Riwayat** berisi pesanan selesai, ditolak, dibatalkan, atau kedaluwarsa (bisa difilter berdasarkan status).

**Admin**
1. Masuk dengan akun admin, buka Ringkasan.
2. Pada Pesanan menunggu, klik Lihat bukti, lalu Konfirmasi Pembayaran (atau Tolak).
3. Kelola tarif dan jam operasional di Data Lapangan.
4. Tutup jam tertentu di Blokir Slot.
5. Lihat dan cetak rekap di Laporan Pendapatan.

## 12. Batasan dan pengembangan lanjut
- Pembayaran masih transfer manual yang diverifikasi admin. Pengembangan: integrasi payment gateway (Midtrans/Xendit) dengan konfirmasi otomatis.
- Durasi per pesanan dibatasi 1 sampai 3 jam.
- Notifikasi (email atau WhatsApp otomatis) belum ada.
- Sistem rating tim dan riwayat pertandingan pada Lobby Sparing.
