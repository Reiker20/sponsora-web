<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Builder;

class Event extends Model
{
    public const POST_EVENT_STATUSES = ['Terlaksana', 'Dilaporkan', 'Selesai'];

    protected $fillable = [
        'organizer_id', 'category_id', 'judul', 'deskripsi', 'lokasi', 'penerima_manfaat', 'tanggal_pelaksanaan',
        'target_dana', 'benefit_sponsor', 'cover', 'nama_bank', 'nomor_rekening', 'atas_nama_rekening', 'qris_image',
        'status', 'tanggal_selesai', 'batas_laporan',
    ];

    protected $casts = [
        'tanggal_pelaksanaan' => 'date', 
        'tanggal_selesai' => 'date', 
        'batas_laporan' => 'date', 
        'target_dana' => 'decimal:2',
    ];

    public function organizer()     { return $this->belongsTo(OrganizerProfile::class, 'organizer_id'); }
    public function category()      { return $this->belongsTo(Category::class); }
    public function verifications() { return $this->hasMany(EventVerification::class)->latest(); }
    public function commitments()   { return $this->hasMany(Commitment::class); }
    public function reports()       { return $this->hasMany(Report::class); }

    // public function scopeCatalog($q) { return $q->where('status', 'Terverifikasi'); }
    public function scopeCatalog(Builder $q): Builder { return $q->where('status', 'Terverifikasi'); }

    /** Tambahkan kolom dana_sum & mitra_count agar tidak N+1 */
    public function scopeWithFunding(Builder $q): Builder
    {
        return $q->withSum(['commitments as dana_sum' => fn ($c) => $c->where('status', 'Diterima')], 'nominal')
                ->withCount(['commitments as mitra_count' => fn ($c) => $c->where('status', 'Diterima')->where('nominal', '>', 0)]);
    }

    public function getDanaTerkumpulAttribute(): float
    {
        return (float) ($this->attributes['dana_sum'] ?? $this->commitments()->where('status', 'Diterima')->sum('nominal'));
    }

    /** Dana yang sudah dicek Admin (bukti transfer Terverifikasi). */
    public function getDanaTerverifikasiAttribute(): float
    {
        return (float) Payment::where('status', 'Terverifikasi')
            ->whereHas('commitment', fn ($q) => $q->where('event_id', $this->id))
            ->get()
            ->sum(fn (Payment $p) => $p->effectiveNominal());
    }

    public function getMitraCountAttribute(): int
    {
        return (int) ($this->attributes['mitra_count'] ?? $this->commitments()->where('status', 'Diterima')->where('nominal', '>', 0)->count());
    }

    public function getProgressAttribute(): int
    {
        return $this->target_dana > 0 ? min(100, (int) round((float) $this->dana_terkumpul / (float) $this->target_dana * 100)) : 0;
        // return $this->target_dana > 0 ? min(100, (int) round($this->dana_terkumpul / $this->target_dana * 100)) : 0;
    }

    public function getSisaHariAttribute(): int
    {
        return max(0, (int) now()->startOfDay()->diffInDays($this->tanggal_pelaksanaan, false));
    }

    public function getCoverUrlAttribute(): ?string
    {
        if (! $this->cover) {
            return null;
        }

        if (str_starts_with($this->cover, 'http://') || str_starts_with($this->cover, 'https://')) {
            return $this->cover;
        }

        return asset('storage/'.$this->cover);
    }

    public function getQrisUrlAttribute(): ?string
    {
        if (! $this->qris_image) {
            return null;
        }

        if (str_starts_with($this->qris_image, 'http://') || str_starts_with($this->qris_image, 'https://')) {
            return $this->qris_image;
        }

        return asset('storage/'.$this->qris_image);
    }

    public function hasBankAccount(): bool
    {
        return filled($this->nama_bank) && filled($this->nomor_rekening);
    }

    public function hasPaymentMethod(): bool
    {
        return $this->hasBankAccount() || filled($this->qris_image);
    }

    public function isEditable(): bool        { return in_array($this->status, ['Draft', 'Perlu Revisi'], true); }
    public function acceptsCommitments(): bool { return $this->status === 'Terverifikasi'; }
    public function isInReportingCycle(): bool { return in_array($this->status, self::POST_EVENT_STATUSES, true); }
    public function isPublic(): bool          { return in_array($this->status, ['Terverifikasi', ...self::POST_EVENT_STATUSES], true); }

    /** Menyelaraskan status pasca-pelaksanaan event (Terlaksana / Dilaporkan / Selesai) berdasarkan status laporan. */
    public function syncReportingStatus(): void
    {
        if (! $this->isInReportingCycle()) {
            return;
        }

        $reports = $this->reports()->get();
        $keuangan = $reports->firstWhere('jenis', 'keuangan');
        $hasil = $reports->firstWhere('jenis', 'hasil_program');

        if ($keuangan?->isApprovedBySponsors() && $hasil?->isApprovedBySponsors()) {
            $nextStatus = 'Selesai';
        } elseif ($keuangan?->isDeliveredWithoutRevision() && $hasil?->isDeliveredWithoutRevision()) {
            $nextStatus = 'Dilaporkan';
        } else {
            $nextStatus = 'Terlaksana';
        }

        if ($this->status !== $nextStatus) {
            $this->update(['status' => $nextStatus]);
        }
    }

    public function acceptedSponsorIds()
    {
        return $this->commitments()->where('status', 'Diterima')->where('nominal', '>', 0)->pluck('sponsor_id')->unique();
    }

    public function report(string $jenis): ?Report
    {
        return $this->reports->firstWhere('jenis', $jenis) ?? $this->reports()->where('jenis', $jenis)->first();
    }
    
}
