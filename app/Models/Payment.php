<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'commitment_id', 'bank_account_id', 'rekening_tujuan', 'nama_pengirim', 'nominal_transfer',
        'nominal_tervalidasi', 'tanggal_transfer', 'bukti_transfer', 'status', 'catatan_admin',
        'verified_by', 'tanggal_verifikasi',
    ];

    protected $casts = [
        'tanggal_transfer' => 'date',
        'nominal_transfer' => 'decimal:2',
        'nominal_tervalidasi' => 'decimal:2',
        'tanggal_verifikasi' => 'datetime',
    ];

    public function commitment()  { return $this->belongsTo(Commitment::class); }
    public function bankAccount() { return $this->belongsTo(BankAccount::class); }
    public function verifier()    { return $this->belongsTo(User::class, 'verified_by'); }

    public function isPending(): bool  { return $this->status === 'Menunggu Verifikasi'; }
    public function isVerified(): bool { return $this->status === 'Terverifikasi'; }

    public function effectiveNominal(): float
    {
        return (float) ($this->nominal_tervalidasi ?? $this->nominal_transfer);
    }

    public function buktiUrl(): string
    {
        return route('files.show', ['jenis' => 'transfer', 'id' => $this->id]);
    }
}
