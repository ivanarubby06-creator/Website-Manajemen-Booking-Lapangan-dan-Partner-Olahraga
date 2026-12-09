-- ============================================================================
--  Database: sewa_lapangan
--  Sistem Informasi Penyewaan Lapangan Olahraga & Manajemen Matchmaking
--  Target : MySQL 5.7+ / MariaDB 10.4+ (bawaan XAMPP). Mesin InnoDB, utf8mb4.
--
--  CARA IMPORT (phpMyAdmin): buka tab "Import", pilih berkas ini, klik Go.
--  Skrip ini membuat database + 5 tabel aplikasi + data contoh.
--
--  PILIH SALAH SATU, jangan keduanya:
--    A) Pakai Laravel:  php artisan migrate:fresh --seed   (tidak perlu berkas ini)
--    B) Pakai berkas ini lalu jalankan aplikasi di atasnya. Di .env set:
--         DB_CONNECTION=mysql
--         DB_DATABASE=sewa_lapangan
--         SESSION_DRIVER=file
--         CACHE_STORE=file
--         QUEUE_CONNECTION=sync
--       (karena berkas ini tidak memuat tabel sessions/cache/jobs bawaan Laravel
--        dan tabel migrations, jangan jalankan php artisan migrate setelah import.)
--
--  Akun demo (kata sandi: password)
--    admin@lapangan.test (admin)
--    user@lapangan.test, rani@lapangan.test, dedi@lapangan.test (pelanggan)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS sewa_lapangan
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sewa_lapangan;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS match_requests;
DROP TABLE IF EXISTS matchmakings;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS courts;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------------
-- Tabel users: akun pelanggan dan admin
-- ---------------------------------------------------------------------------
CREATE TABLE users (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name              VARCHAR(255) NOT NULL,
  email             VARCHAR(255) NOT NULL,
  email_verified_at TIMESTAMP NULL DEFAULT NULL,
  password          VARCHAR(255) NOT NULL,
  role              VARCHAR(10)  NOT NULL DEFAULT 'user',   -- user | admin
  phone             VARCHAR(20)  NULL,
  remember_token    VARCHAR(100) NULL,
  created_at        TIMESTAMP NULL DEFAULT NULL,
  updated_at        TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY users_email_unique (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Tabel courts: data lapangan
-- ---------------------------------------------------------------------------
CREATE TABLE courts (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name           VARCHAR(255) NOT NULL,
  type           VARCHAR(20)  NOT NULL,                      -- futsal | badminton
  description    TEXT NULL,
  price_per_hour INT UNSIGNED NOT NULL,                      -- tarif per jam (Rupiah)
  open_hour      TINYINT UNSIGNED NOT NULL DEFAULT 8,        -- jam buka
  close_hour     TINYINT UNSIGNED NOT NULL DEFAULT 22,       -- jam tutup
  is_active      TINYINT(1) NOT NULL DEFAULT 1,
  created_at     TIMESTAMP NULL DEFAULT NULL,
  updated_at     TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Tabel bookings: pemesanan (user_id NULL = slot diblokir admin)
-- ---------------------------------------------------------------------------
CREATE TABLE bookings (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code          VARCHAR(20) NOT NULL,
  user_id       BIGINT UNSIGNED NULL,
  court_id      BIGINT UNSIGNED NOT NULL,
  booking_date  DATE NOT NULL,
  start_hour    TINYINT UNSIGNED NOT NULL,                   -- jam mulai
  duration      TINYINT UNSIGNED NOT NULL DEFAULT 1,         -- durasi (jam)
  total_price   INT UNSIGNED NOT NULL DEFAULT 0,
  status        VARCHAR(15) NOT NULL DEFAULT 'pending',      -- pending|approved|rejected|cancelled|blocked
  find_opponent TINYINT(1) NOT NULL DEFAULT 0,
  notes         VARCHAR(255) NULL,
  payment_proof VARCHAR(255) NULL,                           -- path berkas bukti bayar
  payment_method VARCHAR(20) NULL,                           -- bca|mandiri|dana
  payment_expires_at TIMESTAMP NULL DEFAULT NULL,              -- batas waktu bayar (NULL = tanpa batas)
  created_at    TIMESTAMP NULL DEFAULT NULL,
  updated_at    TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY bookings_code_unique (code),
  KEY bookings_court_id_booking_date_index (court_id, booking_date),
  KEY bookings_user_id_foreign (user_id),
  CONSTRAINT bookings_user_id_foreign  FOREIGN KEY (user_id)  REFERENCES users (id)  ON DELETE SET NULL,
  CONSTRAINT bookings_court_id_foreign FOREIGN KEY (court_id) REFERENCES courts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Tabel matchmakings: info sparing / pencarian lawan
-- ---------------------------------------------------------------------------
CREATE TABLE matchmakings (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id  BIGINT UNSIGNED NOT NULL,
  user_id     BIGINT UNSIGNED NOT NULL,
  team_name   VARCHAR(255) NOT NULL,
  skill_level VARCHAR(15)  NOT NULL,                         -- pemula | menengah | mahir
  whatsapp    VARCHAR(20)  NOT NULL,
  note        VARCHAR(255) NULL,
  status      VARCHAR(10)  NOT NULL DEFAULT 'open',          -- open | matched
  created_at  TIMESTAMP NULL DEFAULT NULL,
  updated_at  TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY matchmakings_booking_id_foreign (booking_id),
  KEY matchmakings_user_id_foreign (user_id),
  CONSTRAINT matchmakings_booking_id_foreign FOREIGN KEY (booking_id) REFERENCES bookings (id) ON DELETE CASCADE,
  CONSTRAINT matchmakings_user_id_foreign    FOREIGN KEY (user_id)    REFERENCES users (id)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Tabel match_requests: pilihan lawan (user memilih sebuah tim di menu Cari Lawan)
-- ---------------------------------------------------------------------------
CREATE TABLE match_requests (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  matchmaking_id BIGINT UNSIGNED NOT NULL,                   -- tim yang dipilih sebagai lawan
  challenger_id  BIGINT UNSIGNED NOT NULL,                   -- user pemilih
  team_name      VARCHAR(255) NOT NULL,                      -- nama tim pemilih (lawan)
  skill_level    VARCHAR(15)  NOT NULL,                      -- pemula | menengah | mahir
  whatsapp       VARCHAR(20)  NOT NULL,
  message        VARCHAR(255) NULL,
  status         VARCHAR(10)  NOT NULL DEFAULT 'accepted',   -- accepted (lawan aktif) | cancelled (dilepas)
  created_at     TIMESTAMP NULL DEFAULT NULL,
  updated_at     TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY match_requests_matchmaking_id_status_index (matchmaking_id, status),
  KEY match_requests_challenger_id_foreign (challenger_id),
  CONSTRAINT match_requests_matchmaking_id_foreign FOREIGN KEY (matchmaking_id) REFERENCES matchmakings (id) ON DELETE CASCADE,
  CONSTRAINT match_requests_challenger_id_foreign  FOREIGN KEY (challenger_id)  REFERENCES users (id)        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================================================================
-- DATA CONTOH (tanggal dihitung relatif terhadap hari import)
-- ===========================================================================
INSERT INTO users (id, name, email, password, role, phone, created_at, updated_at) VALUES
 (1, 'Admin Venue',  'admin@lapangan.test', '$2y$12$B02CKBCjR7sKV1PYVojLke33EfmKSy.T8mZ.Vi/eno5adVtQP295K', 'admin', '081200000001', NOW(), NOW()),
 (2, 'Budi Santoso', 'user@lapangan.test',  '$2y$12$B02CKBCjR7sKV1PYVojLke33EfmKSy.T8mZ.Vi/eno5adVtQP295K', 'user',  '081200000002', NOW(), NOW()),
 (3, 'Rani Putri',    'rani@lapangan.test',  '$2y$12$B02CKBCjR7sKV1PYVojLke33EfmKSy.T8mZ.Vi/eno5adVtQP295K', 'user',  '081200000003', NOW(), NOW()),
 (4, 'Dedi Pratama',  'dedi@lapangan.test',  '$2y$12$B02CKBCjR7sKV1PYVojLke33EfmKSy.T8mZ.Vi/eno5adVtQP295K', 'user',  '081200000004', NOW(), NOW());

INSERT INTO courts (id, name, type, description, price_per_hour, open_hour, close_hour, is_active, created_at, updated_at) VALUES
 (1, 'Futsal A (Vinyl)',     'futsal',    'Lantai vinyl, ukuran standar, lampu LED, ada kantin.', 150000, 8, 23, 1, NOW(), NOW()),
 (2, 'Futsal B (Sintetis)',  'futsal',    'Rumput sintetis, cocok untuk latihan rutin.',          120000, 8, 23, 1, NOW(), NOW()),
 (3, 'Badminton 1',          'badminton', 'Karpet standar BWF, pencahayaan anti silau.',           50000, 8, 22, 1, NOW(), NOW()),
 (4, 'Badminton 2',          'badminton', 'Karpet standar BWF, dekat ruang ganti.',                50000, 8, 22, 1, NOW(), NOW());

-- Riwayat pemesanan user demo: akan datang (id 1, 6), selesai (2, 3), ditolak (4), dibatalkan (5)
-- plus 1 slot diblokir admin (id 7)
INSERT INTO bookings (id, code, user_id, court_id, booking_date, start_hour, duration, total_price, status, find_opponent, notes, payment_proof, created_at, updated_at) VALUES
 (1, 'BK-DEMO-0001', 2,    1, DATE_ADD(CURDATE(), INTERVAL 1 DAY),   19, 2, 300000, 'approved',  1, NULL,               'payment-proofs/demo.pdf', NOW(), NOW()),
 (2, 'BK-DEMO-0002', 2,    3, DATE_SUB(CURDATE(), INTERVAL 14 DAY),  19, 1,  50000, 'approved',  0, NULL,               'payment-proofs/demo.pdf', DATE_SUB(NOW(), INTERVAL 16 DAY), NOW()),
 (3, 'BK-DEMO-0003', 2,    2, DATE_SUB(CURDATE(), INTERVAL 9 DAY),   20, 2, 240000, 'approved',  0, NULL,               'payment-proofs/demo.pdf', DATE_SUB(NOW(), INTERVAL 11 DAY), NOW()),
 (4, 'BK-DEMO-0004', 2,    1, DATE_SUB(CURDATE(), INTERVAL 5 DAY),   16, 1, 150000, 'rejected',  0, NULL,               NULL,                      DATE_SUB(NOW(), INTERVAL 7 DAY),  NOW()),
 (5, 'BK-DEMO-0005', 2,    4, DATE_SUB(CURDATE(), INTERVAL 3 DAY),   10, 1,  50000, 'cancelled', 0, NULL,               NULL,                      DATE_SUB(NOW(), INTERVAL 5 DAY),  NOW()),
 (6, 'BK-DEMO-0006', 2,    1, DATE_ADD(CURDATE(), INTERVAL 3 DAY),   20, 2, 300000, 'pending',   0, NULL,               NULL,                      NOW(), NOW()),
 (8, 'BK-DEMO-0007', 3,    4, DATE_ADD(CURDATE(), INTERVAL 1 DAY),   20, 1,  50000, 'approved',  1, NULL,               'payment-proofs/demo.pdf', NOW(), NOW()),
 (9, 'BK-DEMO-0008', 4,    2, DATE_ADD(CURDATE(), INTERVAL 1 DAY),   19, 2, 240000, 'approved',  1, NULL,               'payment-proofs/demo.pdf', NOW(), NOW()),
 (10,'BK-DEMO-0009', 3,    3, DATE_ADD(CURDATE(), INTERVAL 1 DAY),   16, 1,  50000, 'approved',  1, NULL,               'payment-proofs/demo.pdf', NOW(), NOW()),
 (7, 'BL-DEMO-0001', NULL, 3, DATE_ADD(CURDATE(), INTERVAL 2 DAY),    8, 3,      0, 'blocked',   0, 'Perawatan lantai', NULL,                      NOW(), NOW());

INSERT INTO matchmakings (booking_id, user_id, team_name, skill_level, whatsapp, note, status, created_at, updated_at) VALUES
 (1, 2, 'FC Kampus Raya', 'menengah', '081200000002', 'Cari lawan seimbang, main santai.', 'open', NOW(), NOW()),
 (8, 3, 'Smash Squad',    'mahir',    '081200000003', 'Ganda campuran, cari lawan yang kompetitif.', 'open',    NOW(), NOW()),
 (9, 4, 'Garuda Muda',    'menengah', '081200000004', 'Siap main santai, kami 5 orang.',             'open',    NOW(), NOW()),
 (10,3, 'Netting Pro',    'mahir',    '081200000003', NULL,                                          'matched', NOW(), NOW());

-- Netting Pro (id 4) sudah punya lawan: tim Shuttle Kings milik Dedi
INSERT INTO match_requests (matchmaking_id, challenger_id, team_name, skill_level, whatsapp, message, status, created_at, updated_at) VALUES
 (4, 4, 'Shuttle Kings', 'mahir', '081200000004', 'Siap adu cepat.', 'accepted', NOW(), NOW());
