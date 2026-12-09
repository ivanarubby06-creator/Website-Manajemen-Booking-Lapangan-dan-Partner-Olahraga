<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Pilihan lawan: user memilih sebuah tim di menu "Cari Lawan" sebagai lawannya.
// status: pending = menunggu persetujuan kapten | accepted = lawan aktif
//         | rejected = ditolak kapten | cancelled = dibatalkan pengaju
class MatchRequest extends Model
{
    protected $fillable = [
        'matchmaking_id', 'challenger_id', 'team_name', 'skill_level',
        'whatsapp', 'message', 'status',
    ];

    public function matchmaking()
    {
        return $this->belongsTo(Matchmaking::class);
    }

    // User yang memilih tim tersebut sebagai lawannya
    public function challenger()
    {
        return $this->belongsTo(User::class, 'challenger_id');
    }

    // WhatsApp ke kapten tim lawan (dipakai pemilik tim)
    public function getWhatsappLinkAttribute(): string
    {
        $court = $this->matchmaking->booking->court->name;

        return self::waLink(
            $this->whatsapp,
            "Halo kapten {$this->team_name}, tim {$this->matchmaking->team_name} sudah tercatat sebagai lawan Anda di {$court}. Silakan atur jadwal dan detailnya."
        );
    }

    // WhatsApp ke kapten tim yang dipilih (dipakai pemilih)
    public function getHostWhatsappLinkAttribute(): string
    {
        $court = $this->matchmaking->booking->court->name;

        return self::waLink(
            $this->matchmaking->whatsapp,
            "Halo kapten {$this->matchmaking->team_name}, tim {$this->team_name} sudah memilih tim Anda sebagai lawan di {$court}. Silakan atur jadwal dan detailnya."
        );
    }

    private static function waLink(string $phone, string $text): string
    {
        $number = preg_replace('/\D/', '', $phone);
        if (str_starts_with($number, '0')) {
            $number = '62' . substr($number, 1);
        }

        return 'https://wa.me/' . $number . '?text=' . urlencode($text);
    }
}
