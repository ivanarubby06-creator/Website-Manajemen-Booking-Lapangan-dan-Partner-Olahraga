<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Booking extends Model
{
    // Status yang "memakan" slot jadwal
    public const ACTIVE = ['pending', 'approved', 'blocked'];

    protected $fillable = [
        'code', 'user_id', 'court_id', 'booking_date', 'start_hour',
        'duration', 'total_price', 'status', 'find_opponent', 'notes',
        'payment_proof', 'payment_method', 'payment_expires_at',
    ];

    protected $casts = [
        'booking_date'       => 'date',
        'find_opponent'      => 'boolean',
        'payment_expires_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function court()
    {
        return $this->belongsTo(Court::class);
    }

    public function matchmaking()
    {
        return $this->hasOne(Matchmaking::class);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Pesanan yang masih menahan slot jadwal.
     * Pending yang sudah lewat batas bayar (dan belum ada bukti) TIDAK menahan slot,
     * sehingga jamnya kembali bisa dipesan. Pesanan tanpa batas waktu (null) tetap menahan.
     */
    public function scopeHoldingSlot($query)
    {
        return $query->where(function ($q) {
            $q->where('status', '!=', 'pending')
              ->orWhereNull('payment_expires_at')
              ->orWhereNotNull('payment_proof')
              ->orWhere('payment_expires_at', '>', now());
        });
    }

    // Pending, belum ada bukti, dan batas bayar sudah lewat
    public function isPaymentExpired(): bool
    {
        return $this->status === 'pending'
            && ! $this->payment_proof
            && $this->payment_expires_at !== null
            && $this->payment_expires_at->isPast();
    }

    // Tanggal main sudah lewat (dihitung per hari, hari ini belum dianggap lewat)
    public function isPlayDatePast(): bool
    {
        return $this->booking_date !== null && $this->booking_date->lt(today());
    }

    // Pelanggan masih bisa membayar atau mengunggah bukti
    public function canPay(): bool
    {
        return $this->status === 'pending'
            && ! $this->payment_proof
            && ! $this->isPaymentExpired()
            && ! $this->isPlayDatePast();
    }

    /**
     * Status untuk ditampilkan (kolom status di database tidak diubah).
     * Tanggal main lewat: approved -> 'selesai'; pending/rejected/cancelled -> 'batal'
     * (pemblokiran admin 'blocked' tetap apa adanya). Tanggal belum lewat: 'kedaluwarsa'
     * jika batas bayar habis, selain itu status asli.
     */
    public function getDisplayStatusAttribute(): string
    {
        if ($this->isPlayDatePast() && $this->status !== 'blocked') {
            return $this->status === 'approved' ? 'selesai' : 'batal';
        }

        if ($this->isPaymentExpired()) {
            return 'kedaluwarsa';
        }

        return $this->status;
    }

    /**
     * Filter status untuk daftar: nilai status asli, atau 'selesai' / 'batal'
     * (turunan dari tanggal main yang sudah lewat).
     */
    public function scopeStatusFilter($query, ?string $value)
    {
        return match ($value) {
            null, ''  => $query,
            'selesai' => $query->where('status', 'approved')->whereDate('booking_date', '<', today()),
            'batal'   => $query->whereIn('status', ['pending', 'rejected', 'cancelled'])->whereDate('booking_date', '<', today()),
            default   => $query->where('status', $value),
        };
    }

    public function getEndHourAttribute(): int
    {
        return $this->start_hour + $this->duration;
    }

    // URL publik berkas bukti pembayaran (null jika belum diunggah)
    public function getPaymentProofUrlAttribute(): ?string
    {
        return $this->payment_proof ? Storage::disk('public')->url($this->payment_proof) : null;
    }

    public function getPaymentMethodLabelAttribute(): ?string
    {
        return $this->payment_method
            ? config("payment.methods.{$this->payment_method}.label", $this->payment_method)
            : null;
    }

    public function getTimeRangeAttribute(): string
    {
        return sprintf('%02d:00 - %02d:00', $this->start_hour, $this->end_hour);
    }

    /**
     * Cek bentrok jadwal: dua rentang jam bentrok jika
     * mulai_lama < selesai_baru DAN selesai_lama > mulai_baru.
     */
    public static function hasConflict(int $courtId, string $date, int $start, int $duration): bool
    {
        $end = $start + $duration;

        return static::where('court_id', $courtId)
            ->whereDate('booking_date', $date)
            ->whereIn('status', self::ACTIVE)
            ->holdingSlot()
            ->where('start_hour', '<', $end)
            ->whereRaw('(start_hour + duration) > ?', [$start])
            ->exists();
    }
}
