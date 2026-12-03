<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    protected $fillable = ['event_id', 'jenis', 'ringkasan', 'capaian_hasil', 'kendala', 'berkas_dokumentasi', 'status', 'tanggal_kirim'];
    protected $casts = ['tanggal_kirim' => 'datetime'];

    public function event()   { return $this->belongsTo(Event::class); }
    public function items()   { return $this->hasMany(ReportItem::class); }
    public function reviews() { return $this->hasMany(ReportReview::class); }

    public function isEditable(): bool { return in_array($this->status, ['Draft', 'Perlu Revisi'], true); }
    public function isSent(): bool     { return $this->status !== 'Draft'; }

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
    }
}