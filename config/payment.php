<?php

// Pengaturan pembayaran. Ubah nomor rekening / e-wallet lewat .env
// tanpa menyentuh kode.
return [

    // Batas waktu bayar sejak pesanan dibuat (menit). Lewat dari ini dan
    // belum ada bukti bayar, pesanan kedaluwarsa dan jadwalnya kembali kosong.
    'deadline_minutes' => (int) env('PAYMENT_DEADLINE_MINUTES', 60),

    // Metode pembayaran yang ditawarkan ke pelanggan
    'methods' => [
        'bca' => [
            'label'   => 'Transfer BCA',
            'type'    => 'Transfer bank',
            'account' => env('PAYMENT_BCA_ACCOUNT', '1234567890'),
            'holder'  => env('PAYMENT_BCA_HOLDER', 'GOR Sewa Lapangan'),
            'steps'   => [
                'Buka m-BCA atau ATM BCA, pilih Transfer lalu ke rekening BCA.',
                'Masukkan nomor rekening di atas dan nominal sesuai total pesanan.',
                'Simpan struk, lalu unggah bukti transfernya di halaman ini.',
            ],
        ],
        'mandiri' => [
            'label'   => 'Transfer Mandiri',
            'type'    => 'Transfer bank',
            'account' => env('PAYMENT_MANDIRI_ACCOUNT', '1300012345678'),
            'holder'  => env('PAYMENT_MANDIRI_HOLDER', 'GOR Sewa Lapangan'),
            'steps'   => [
                'Buka Livin\' by Mandiri atau ATM Mandiri, pilih Transfer lalu ke rekening Mandiri.',
                'Masukkan nomor rekening di atas dan nominal sesuai total pesanan.',
                'Simpan bukti transaksi, lalu unggah di halaman ini.',
            ],
        ],
        'dana' => [
            'label'   => 'DANA',
            'type'    => 'E-wallet',
            'account' => env('PAYMENT_DANA_ACCOUNT', '081234567890'),
            'holder'  => env('PAYMENT_DANA_HOLDER', 'GOR Sewa Lapangan'),
            'steps'   => [
                'Buka aplikasi DANA, pilih Kirim lalu masukkan nomor tujuan di atas.',
                'Isi nominal sesuai total pesanan dan selesaikan dengan PIN.',
                'Ambil tangkapan layar bukti kirim, lalu unggah di halaman ini.',
            ],
        ],
    ],
];
