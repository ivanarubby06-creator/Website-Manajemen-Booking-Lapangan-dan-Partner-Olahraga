<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Court extends Model
{
    protected $fillable = [
        'name', 'type', 'description', 'price_per_hour',
        'open_hour', 'close_hour', 'is_active', 'image',
    ];

    protected $casts = ['is_active' => 'boolean'];

    // URL publik foto lapangan dari disk public (null jika belum ada foto)
    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Membangun daftar slot per jam untuk satu tanggal beserta statusnya.
     * Status: free | taken | blocked | past
     * Slot "taken" mencakup booking Pending + Approved, jadi jam yang baru
     * dipesan langsung tertutup (status ketersediaan real-time).
     */
    public function slotsFor(string $date): array
    {
        $bookings = $this->bookings()
            ->whereDate('booking_date', $date)
            ->whereIn('status', Booking::ACTIVE)
            ->holdingSlot()   // pending yang kedaluwarsa tidak menutup jam
            ->get();

        $slots = [];
        for ($h = $this->open_hour; $h < $this->close_hour; $h++) {
            $status = 'free';

            // Slot sudah lewat (khusus hari ini / tanggal lampau)
            if (Carbon::parse($date)->setTime($h, 0)->isPast()) {
                $status = 'past';
            }

            // Cek apakah jam ini tercakup oleh booking aktif
            foreach ($bookings as $b) {
                if ($h >= $b->start_hour && $h < $b->start_hour + $b->duration) {
                    $status = $b->status === 'blocked' ? 'blocked' : 'taken';
                    break;
                }
            }

            $slots[] = [
                'hour'   => $h,
                'label'  => sprintf('%02d:00', $h),
                'status' => $status,
            ];
        }

        return $slots;
    }
}
