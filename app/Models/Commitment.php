<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Commitment extends Model
{
    protected $fillable = [
        'event_id', 'sponsor_id', 'nominal', 'nominal_klaim', 'nominal_tervalidasi',
        'bentuk_dukungan', 'catatan', 'catatan_organizer', 'nominal_usulan', 'status',
        'status_pembayaran', 'bukti_pembayaran', 'catatan_pembayaran', 'tanggal_bukti',
        'nomor_invoice', 'tanggal_validasi', 'validated_by', 'catatan_admin',
        'status_penyaluran', 'nominal_disalurkan', 'rekening_penyaluran',
        'bukti_penyaluran', 'tanggal_penyaluran', 'disalurkan_oleh', 'catatan_penyaluran',
        'tanggal_pengajuan',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
        'nominal_klaim' => 'decimal:2',
        'nominal_tervalidasi' => 'decimal:2',
        'nominal_disalurkan' => 'decimal:2',
        'tanggal_pengajuan' => 'datetime',
        'tanggal_bukti' => 'datetime',
        'tanggal_validasi' => 'datetime',
        'tanggal_penyaluran' => 'datetime',
    ];

    public function event()         { return $this->belongsTo(Event::class); }
    public function sponsor()       { return $this->belongsTo(SponsorProfile::class, 'sponsor_id'); }
    public function payments()      { return $this->hasMany(Payment::class); }
    public function latestPayment() { return $this->hasOne(Payment::class)->latestOfMany(); }
    public function validator()     { return $this->belongsTo(User::class, 'validated_by'); }
    public function disburser()     { return $this->belongsTo(User::class, 'disalurkan_oleh'); }

    /** Sponsor boleh mengunggah/mengganti bukti bila pembayaran belum disahkan dan tidak ada antrean menunggu verifikasi Admin. */
    public function canUploadProof(): bool
    {
        return in_array($this->status, ['Menunggu Tanggapan', 'Diterima'], true)
            && $this->status_pembayaran !== 'Terverifikasi'
            && ! $this->hasInvoice()
            && ! $this->payments()->whereIn('status', ['Menunggu Verifikasi', 'Terverifikasi'])->exists();
    }

    public function hasInvoice(): bool
    {
        return $this->status_pembayaran === 'Terverifikasi' && filled($this->nomor_invoice);
    }

    public function needsDisbursement(): bool
    {
        return $this->status_pembayaran === 'Terverifikasi'
            && $this->nominal > 0
            && $this->status_penyaluran === 'Menunggu Penyaluran';
    }

    public function isDisbursed(): bool
    {
        return $this->status_penyaluran === 'Disalurkan';
    }

    public function buktiPenyaluranUrl(): string
    {
        return route('files.show', ['jenis' => 'penyaluran', 'id' => $this->id]);
    }

    public function hasNominalAdjustment(): bool
    {
        return $this->nominal_klaim !== null
            && $this->nominal_tervalidasi !== null
            && ! \App\Support\Money::equals($this->nominal_klaim, $this->nominal_tervalidasi);
    }
}
