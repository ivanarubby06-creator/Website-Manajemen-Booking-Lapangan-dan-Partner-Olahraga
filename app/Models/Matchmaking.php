<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Matchmaking extends Model
{
    protected $fillable = [
        'booking_id', 'user_id', 'team_name', 'skill_level',
        'whatsapp', 'note', 'status',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Semua pilihan lawan untuk tim ini (aktif maupun yang sudah dilepas)
    public function requests()
    {
        return $this->hasMany(MatchRequest::class);
    }

    // Pengajuan lawan yang masih menunggu persetujuan kapten (status pending)
    public function pendingRequests()
    {
        return $this->hasMany(MatchRequest::class)->where('status', 'pending')->latest();
    }

    // Lawan yang sedang aktif (status accepted)
    public function acceptedRequest()
    {
        return $this->hasOne(MatchRequest::class)->where('status', 'accepted');
    }

    /**
     * Tautan WhatsApp langsung ke kapten tim.
     * Nomor 08xx diubah menjadi format internasional 628xx.
     */
    public function getWhatsappLinkAttribute(): string
    {
        $number = preg_replace('/\D/', '', $this->whatsapp);
        if (str_starts_with($number, '0')) {
            $number = '62' . substr($number, 1);
        }

        $court = $this->booking->court->name;
        $text  = "Halo kapten {$this->team_name}, saya lihat info sparing di lapangan {$court}. Masih cari lawan?";

        return 'https://wa.me/' . $number . '?text=' . urlencode($text);
    }
}
