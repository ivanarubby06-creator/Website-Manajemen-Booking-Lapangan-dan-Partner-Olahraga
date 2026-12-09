<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun demo (kata sandi: password)
        User::create(['name' => 'Admin Venue', 'email' => 'admin@lapangan.test', 'password' => 'password', 'role' => 'admin', 'phone' => '081200000001']);
        $user = User::create(['name' => 'Budi Santoso', 'email' => 'user@lapangan.test', 'password' => 'password', 'role' => 'user', 'phone' => '081200000002']);

        $futsalA = Court::create(['name' => 'Futsal A (Vinyl)', 'type' => 'futsal', 'price_per_hour' => 150000, 'open_hour' => 8, 'close_hour' => 23, 'description' => 'Lantai vinyl, ukuran standar, lampu LED, ada kantin.']);
        $futsalB = Court::create(['name' => 'Futsal B (Sintetis)', 'type' => 'futsal', 'price_per_hour' => 120000, 'open_hour' => 8, 'close_hour' => 23, 'description' => 'Rumput sintetis, cocok untuk latihan rutin.']);
        $bad1 = Court::create(['name' => 'Badminton 1', 'type' => 'badminton', 'price_per_hour' => 50000, 'open_hour' => 8, 'close_hour' => 22, 'description' => 'Karpet standar BWF, pencahayaan anti silau.']);
        $bad2 = Court::create(['name' => 'Badminton 2', 'type' => 'badminton', 'price_per_hour' => 50000, 'open_hour' => 8, 'close_hour' => 22, 'description' => 'Karpet standar BWF, dekat ruang ganti.']);

        // Helper kecil untuk membuat pesanan contoh milik user demo
        $make = function (string $code, Court $court, int $dayOffset, int $hour, int $dur, string $status, bool $proof, bool $opp = false) use ($user) {
            return Booking::create([
                'code' => $code, 'user_id' => $user->id, 'court_id' => $court->id,
                'booking_date' => today()->addDays($dayOffset), 'start_hour' => $hour, 'duration' => $dur,
                'total_price' => $court->price_per_hour * $dur, 'status' => $status,
                'find_opponent' => $opp, 'payment_proof' => $proof ? 'payment-proofs/demo.pdf' : null,
            ]);
        };

        // Akan datang: Approved (dengan sparing) dan Pending
        $upcoming = $make('BK-DEMO-0001', $futsalA, 1, 19, 2, 'approved', true, true);
        $upcoming->matchmaking()->create([
            'user_id' => $user->id, 'team_name' => 'FC Kampus Raya', 'skill_level' => 'menengah',
            'whatsapp' => '081200000002', 'note' => 'Cari lawan seimbang, main santai.',
        ]);
        $make('BK-DEMO-0006', $futsalA, 3, 20, 2, 'pending', false);

        // Riwayat: selesai, ditolak, dibatalkan
        $make('BK-DEMO-0002', $bad1, -14, 19, 1, 'approved', true);
        $make('BK-DEMO-0003', $futsalB, -9, 20, 2, 'approved', true);
        $make('BK-DEMO-0004', $futsalA, -5, 16, 1, 'rejected', false);
        $make('BK-DEMO-0005', $bad2, -3, 10, 1, 'cancelled', false);

        // Tim lain di menu Cari Lawan (untuk demo fitur "pilih lawan")
        $rani = User::create(['name' => 'Rani Putri', 'email' => 'rani@lapangan.test', 'password' => 'password', 'role' => 'user', 'phone' => '081200000003']);
        $dedi = User::create(['name' => 'Dedi Pratama', 'email' => 'dedi@lapangan.test', 'password' => 'password', 'role' => 'user', 'phone' => '081200000004']);

        // Rani: badminton, level mahir, sedang mencari lawan
        $raniBooking = Booking::create([
            'code' => 'BK-DEMO-0007', 'user_id' => $rani->id, 'court_id' => $bad2->id,
            'booking_date' => today()->addDay(), 'start_hour' => 20, 'duration' => 1,
            'total_price' => $bad2->price_per_hour, 'status' => 'approved', 'find_opponent' => true,
            'payment_proof' => 'payment-proofs/demo.pdf',
        ]);
        $raniBooking->matchmaking()->create([
            'user_id' => $rani->id, 'team_name' => 'Smash Squad', 'skill_level' => 'mahir',
            'whatsapp' => '081200000003', 'note' => 'Ganda campuran, cari lawan yang kompetitif.',
        ]);

        // Dedi: tim futsal yang masih mencari lawan (bisa dipilih Budi di menu Cari Lawan)
        $dediBooking = Booking::create([
            'code' => 'BK-DEMO-0008', 'user_id' => $dedi->id, 'court_id' => $futsalB->id,
            'booking_date' => today()->addDay(), 'start_hour' => 19, 'duration' => 2,
            'total_price' => $futsalB->price_per_hour * 2, 'status' => 'approved', 'find_opponent' => true,
            'payment_proof' => 'payment-proofs/demo.pdf',
        ]);
        $dediBooking->matchmaking()->create([
            'user_id' => $dedi->id, 'team_name' => 'Garuda Muda', 'skill_level' => 'menengah',
            'whatsapp' => '081200000004', 'note' => 'Siap main santai, kami 5 orang.',
        ]);

        // Rani: tim badminton yang SUDAH punya lawan (contoh keterangan "Sudah ada lawan")
        $raniBooking2 = Booking::create([
            'code' => 'BK-DEMO-0009', 'user_id' => $rani->id, 'court_id' => $bad1->id,
            'booking_date' => today()->addDay(), 'start_hour' => 16, 'duration' => 1,
            'total_price' => $bad1->price_per_hour, 'status' => 'approved', 'find_opponent' => true,
            'payment_proof' => 'payment-proofs/demo.pdf',
        ]);
        $netting = $raniBooking2->matchmaking()->create([
            'user_id' => $rani->id, 'team_name' => 'Netting Pro', 'skill_level' => 'mahir',
            'whatsapp' => '081200000003', 'status' => 'matched',
        ]);
        $netting->requests()->create([
            'challenger_id' => $dedi->id, 'team_name' => 'Shuttle Kings', 'skill_level' => 'mahir',
            'whatsapp' => '081200000004', 'message' => 'Siap adu cepat.', 'status' => 'accepted',
        ]);

        // Contoh slot yang diblokir admin
        Booking::create([
            'code' => 'BL-DEMO-0001', 'user_id' => null, 'court_id' => $bad1->id,
            'booking_date' => today()->addDays(2), 'start_hour' => 8, 'duration' => 3,
            'total_price' => 0, 'status' => 'blocked', 'notes' => 'Perawatan lantai',
        ]);
    }
}
