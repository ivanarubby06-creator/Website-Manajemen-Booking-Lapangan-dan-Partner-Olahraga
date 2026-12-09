-- ============================================================================
--  Upgrade fitur pembayaran untuk database yang sudah ada (MySQL / MariaDB)
--  Jalankan sekali di phpMyAdmin pada database sewa_lapangan.
--  Tidak perlu dijalankan jika memakai `php artisan migrate` (migrasi sudah mengerjakannya).
-- ============================================================================
USE sewa_lapangan;

ALTER TABLE bookings
  ADD COLUMN payment_method VARCHAR(20) NULL AFTER payment_proof,
  ADD COLUMN payment_expires_at TIMESTAMP NULL DEFAULT NULL AFTER payment_method;
