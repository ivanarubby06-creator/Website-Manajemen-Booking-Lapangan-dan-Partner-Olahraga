<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matchmakings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('team_name');
            $table->string('skill_level', 15);                // pemula | menengah | mahir
            $table->string('whatsapp', 20);                   // nomor kapten tim
            $table->string('note')->nullable();
            $table->string('status', 10)->default('open');    // open | matched
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matchmakings');
    }
};
