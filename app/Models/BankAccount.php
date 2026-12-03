<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Rekening & QRIS tujuan transfer resmi milik platform Sponsora (dikelola Admin). */
class BankAccount extends Model
{
    protected $fillable = ['nama_bank', 'nomor_rekening', 'atas_nama', 'qris_image', 'catatan', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function hasBankNumber(): bool
    {
        return filled($this->nomor_rekening);
    }

    public function getQrisUrlAttribute(): ?string
    {
        if (! $this->qris_image) {
            return null;
        }

        if (str_starts_with($this->qris_image, 'http://') || str_starts_with($this->qris_image, 'https://')) {
            return $this->qris_image;
        }

        return asset('storage/' . $this->qris_image);
    }

    /** Teks ringkas, mis. "BCA 1234567890 a.n. Sponsora Platform" atau "QRIS Resmi a.n. Sponsora Platform". */
    public function label(): string
    {
        $detail = $this->hasBankNumber() ? "{$this->nama_bank} {$this->nomor_rekening}" : "{$this->nama_bank} (QRIS)";

        return "{$detail} a.n. {$this->atas_nama}";
    }
}
