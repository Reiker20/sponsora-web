<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    protected $fillable = [
        'event_id',
        'jenis',
        'metode_pelaporan',
        'ringkasan',
        'capaian_hasil',
        'kendala',
        'berkas_dokumentasi',
        'berkas_laporan',
        'berkas_laporan_nama',
        'berkas_laporan_ukuran',
        'status',
        'status_verifikasi_admin',
        'catatan_admin',
        'verified_by',
        'verified_at',
        'tanggal_kirim',
    ];

    protected $casts = [
        'tanggal_kirim' => 'datetime',
        'verified_at' => 'datetime',
        'berkas_laporan_ukuran' => 'integer',
    ];

    public function event()    { return $this->belongsTo(Event::class); }
    public function items()    { return $this->hasMany(ReportItem::class); }
    public function reviews()  { return $this->hasMany(ReportReview::class); }
    public function verifier() { return $this->belongsTo(User::class, 'verified_by'); }

    public function isEditable(): bool        { return in_array($this->status, ['Draft', 'Perlu Revisi'], true); }
    public function isPendingAdmin(): bool    { return $this->status === 'Menunggu Verifikasi'; }
    public function isSubmitted(): bool       { return $this->status !== 'Draft'; }
    public function isDocumentMode(): bool    { return $this->metode_pelaporan === 'dokumen'; }
    public function needsRevision(): bool     { return $this->status === 'Perlu Revisi'; }
    public function isApprovedBySponsors(): bool { return $this->status === 'Diterima'; }
    public function isDeliveredWithoutRevision(): bool { return $this->isSent() && ! $this->needsRevision(); }

    public function isRejectedByAdmin(): bool
    {
        return $this->status === 'Perlu Revisi'
            && $this->status_verifikasi_admin === 'Perlu Revisi';
    }

    /** Hanya true apabila sudah disetujui Admin dan berhak dilihat/ditinjau Sponsor. */
    public function isSent(): bool
    {
        if (in_array($this->status, ['Draft', 'Menunggu Verifikasi'], true)) {
            return false;
        }

        if ($this->isRejectedByAdmin()) {
            return false;
        }

        return true;
    }

    public function formattedLaporanSize(): ?string
    {
        if (! $this->berkas_laporan_ukuran) {
            return null;
        }

        if ($this->berkas_laporan_ukuran < 1048576) {
            return number_format($this->berkas_laporan_ukuran / 1024, 0, ',', '.') . ' KB';
        }

        return number_format($this->berkas_laporan_ukuran / 1048576, 2, ',', '.') . ' MB';
    }

    // public function totalPengeluaran(): int
    // {
    //     return (int) ($this->items ? $this->items->sum('nominal') : $this->items()->sum('nominal'));
    // }
    public function totalPengeluaran(): float
    {
        return (float) ($this->items ? $this->items->sum('nominal') : $this->items()->sum('nominal'));
    }

    public function sisaDana(): float
    {
        $danaMasuk = (float) ($this->event?->dana_terkumpul ?? 0);
        return $danaMasuk - $this->totalPengeluaran();
    }

    // public function sisaDana(): int
    // {
    //     $danaMasuk = (int) ($this->event?->dana_terkumpul ?? 0);
    //     return $danaMasuk - $this->totalPengeluaran();
    // }

    public function statusSisaDana(): string
    {
        $sisa = $this->sisaDana();
        if ($sisa > 0) {
            return 'Surplus';
        }
        if ($sisa < 0) {
            return 'Defisit';
        }
        return 'Seimbang';
    }

    /** Status laporan mengikuti tanggapan seluruh sponsor yang mendanai event. */
    public function refreshStatusFromReviews(): void
    {
        $sponsorIds = $this->event->acceptedSponsorIds();
        $reviews = $this->reviews()->get();

        $adminFlagged = $this->jenis === 'keuangan'
            && $this->items()->whereIn('status_admin', ['Kurang Bukti', 'Perlu Revisi'])->exists();

        if ($adminFlagged || $reviews->contains('status', 'Perlu Revisi')) {
            $status = 'Perlu Revisi';
        } elseif ($sponsorIds->isNotEmpty() && $sponsorIds->every(fn ($id) => $reviews->where('sponsor_id', $id)->where('status', 'Diterima')->isNotEmpty())) {
            $status = 'Diterima';
        } else {
            $status = 'Dikirim';
        }
        $this->update(['status' => $status]);
        $this->event?->fresh()?->syncReportingStatus();
    }
}