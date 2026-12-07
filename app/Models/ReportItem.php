<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportItem extends Model
{
    protected $fillable = [
        'report_id', 'uraian', 'nominal', 'bukti_berkas',
        'status_admin', 'catatan_admin', 'diperiksa_oleh', 'tanggal_diperiksa',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
        'tanggal_diperiksa' => 'datetime',
    ];

    public function report()
    {
        return $this->belongsTo(Report::class);
    }

    public function reviews()
    {
        return $this->hasMany(ReportItemReview::class);
    }

    public function pemeriksa()
    {
        return $this->belongsTo(User::class, 'diperiksa_oleh');
    }

    /** SCRUM-76: hasil pemeriksaan Admin atas nota & rincian pos ini. */
    public function isCheckedByAdmin(): bool
    {
        return $this->status_admin !== 'Belum Diperiksa';
    }

    public function isFlaggedByAdmin(): bool
    {
        return in_array($this->status_admin, ['Kurang Bukti', 'Perlu Revisi'], true);
    }

    /** Perubahan uraian/nominal/nota oleh Organizer membatalkan hasil pemeriksaan Admin sebelumnya. */
    public function resetAdminVerification(): void
    {
        $this->forceFill([
            'status_admin' => 'Belum Diperiksa',
            'catatan_admin' => null,
            'diperiksa_oleh' => null,
            'tanggal_diperiksa' => null,
        ]);
    }

    public function reviewForSponsor(int $sponsorId): ?ReportItemReview
    {
        return $this->reviews->firstWhere('sponsor_id', $sponsorId)
            ?? $this->reviews()->where('sponsor_id', $sponsorId)->first();
    }

    public function buktiUrl(): ?string
    {
        if (! $this->bukti_berkas) {
            return null;
        }

        return route('files.show', ['jenis' => 'bukti', 'id' => $this->id]);
    }
}