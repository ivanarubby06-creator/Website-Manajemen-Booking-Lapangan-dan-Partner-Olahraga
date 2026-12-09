<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Pilihan lawan: user memilih sebuah tim di menu Cari Lawan sebagai lawannya
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matchmaking_id')->constrained()->cascadeOnDelete(); // tim yang dipilih
            $table->foreignId('challenger_id')->constrained('users')->cascadeOnDelete(); // user pemilih
            $table->string('team_name');                       // nama tim pemilih (lawan)
            $table->string('skill_level', 15);                 // pemula | menengah | mahir
            $table->string('whatsapp', 20);                    // kontak kapten penantang
            $table->string('message')->nullable();             // pesan singkat
            $table->string('status', 10)->default('pending');  // accepted (lawan aktif) | cancelled (dilepas)
            $table->timestamps();

            $table->index(['matchmaking_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_requests');
    }
};
