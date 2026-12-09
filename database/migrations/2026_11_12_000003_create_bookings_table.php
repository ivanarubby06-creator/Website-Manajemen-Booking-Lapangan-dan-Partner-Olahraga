<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();             // kode booking, mis. BK-20261112-AB12
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // null = slot diblokir admin
            $table->foreignId('court_id')->constrained()->cascadeOnDelete();
            $table->date('booking_date');
            $table->unsignedTinyInteger('start_hour');        // jam mulai (0-23)
            $table->unsignedTinyInteger('duration')->default(1); // durasi dalam jam
            $table->unsignedInteger('total_price')->default(0);
            // pending | approved | rejected | cancelled | blocked
            $table->string('status', 15)->default('pending');
            $table->boolean('find_opponent')->default(false);
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['court_id', 'booking_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
