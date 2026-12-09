<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Metode bayar yang dipilih pelanggan dan batas waktu bayar pesanan.
// payment_expires_at = null berarti pesanan tidak punya batas waktu
// (data lama, atau sudah ada bukti bayar sehingga menunggu verifikasi).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('payment_method', 20)->nullable()->after('payment_proof');
            $table->timestamp('payment_expires_at')->nullable()->after('payment_method');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['payment_method', 'payment_expires_at']);
        });
    }
};
