@extends('layouts.panel')
@section('title', 'Komitmen Masuk')
@section('heading', 'Komitmen & Penyaluran Dana Masuk')
@section('sub', 'Pantau status verifikasi pembayaran Sponsor oleh Admin dan penyaluran dana ke rekening organisasi Anda.')

@section('content')
<div class="grid grid-cols-1 gap-4 sm:grid-cols-3 mb-6">
  <x-stat label="Menunggu Verifikasi Admin" :value="'Rp '.\App\Support\Money::number($stats['menunggu_admin'])"/>
  <x-stat label="Terkonfirmasi (Siap Disalurkan)" :value="'Rp '.\App\Support\Money::number($stats['siap_disalurkan'])"/>
  <x-stat label="Sudah Disalurkan ke Kami" :value="'Rp '.\App\Support\Money::number($stats['sudah_disalurkan'])"/>
</div>

<div class="mb-4 flex flex-wrap gap-2 text-xs font-semibold">
    <a href="{{ route('organizer.komitmen') }}"
       class="rounded-full px-3 py-1.5 {{ ! request('status') ? 'bg-brand text-white' : 'bg-white' }}">
        Semua
    </a>
    @foreach(['Menunggu Tanggapan','Diterima'] as $s)
        <a href="{{ route('organizer.komitmen', ['status' => $s]) }}"
           class="rounded-full px-3 py-1.5 {{ request('status') == $s ? 'bg-brand text-white' : 'bg-white' }}">
            {{ $s }}
        </a>
    @endforeach
</div>
<div class="space-y-3">
@forelse($commitments as $c)
    <div class="card">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
            <div>
                <p class="font-semibold">
                    {{ $c->sponsor->nama_perusahaan }}
                    <x-badge :s="$c->status"/>
                </p>

                <p class="text-xs text-gray-500">
                    Untuk: {{ $c->event->judul }}
                    · {{ $c->tanggal_pengajuan->format('d M Y') }}
                    · {{ $c->bentuk_dukungan }}
                </p>

                @if($c->catatan)
                    <p class="mt-2 rounded-lg bg-gray-50 p-2 text-sm">
                        “{{ $c->catatan }}”
                    </p>
                @endif
            </div>

            <div class="text-left sm:text-right">
                <p class="text-xs text-gray-500">
                    {{ $c->status_pembayaran === 'Terverifikasi' ? 'Nominal Terkonfirmasi Admin' : 'Nominal Klaim Sponsor' }}
                </p>
                <p class="text-xl font-bold text-brand">
                    @rp($c->nominal)
                </p>
                @if($c->hasNominalAdjustment())
                    <p class="text-[11px] text-amber-700">
                        Klaim awal: @rp($c->nominal_klaim)
                    </p>
                @endif
            </div>
        </div>

        {{-- Status Escrow Admin & Penyaluran ke Organizer --}}
        <div class="mt-3 rounded-xl bg-gray-50 p-3 text-xs space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-semibold text-gray-600">Verifikasi Escrow Admin:</span>
                <x-badge :s="$c->status_pembayaran ?? 'Belum Dibayar'"/>

                @if($c->status_pembayaran === 'Menunggu Verifikasi')
                    <span class="text-gray-500">· Admin sedang memeriksa bukti transfer Sponsor pada rekening bersama.</span>
                @elseif($c->status_pembayaran === 'Ditolak')
                    <span class="text-red-700">· Bukti transfer ditolak Admin. Menunggu Sponsor mengunggah ulang bukti yang benar.</span>
                @elseif($c->hasInvoice())
                    <span class="font-semibold text-brand">· Invoice Sponsor: {{ $c->nomor_invoice }}</span>
                    <span class="text-gray-500">· dikonfirmasi {{ $c->tanggal_validasi?->format('d M Y H:i') }}</span>
                @endif
            </div>

            @if($c->status_pembayaran === 'Terverifikasi' && $c->nominal > 0)
                <div class="border-t border-gray-200 pt-2 flex flex-wrap items-center justify-between gap-2">
                    <div class="space-y-0.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-gray-700">Status Penyaluran ke Rekening Anda:</span>
                            <x-badge :s="$c->status_penyaluran"/>
                        </div>
                        @if($c->isDisbursed())
                            <p class="text-emerald-800">
                                Disalurkan @rp($c->nominal_disalurkan) pada {{ $c->tanggal_penyaluran?->format('d M Y H:i') }}
                                oleh {{ $c->disburser?->name ?? 'Admin Sponsora' }} ke <b>{{ $c->rekening_penyaluran }}</b>.
                                @if($c->catatan_penyaluran) — “{{ $c->catatan_penyaluran }}”@endif
                            </p>
                        @else
                            <p class="text-amber-800">Dana sudah aman di rekening bersama Sponsora dan sedang diproses Admin untuk ditransfer ke rekening/QRIS event Anda.</p>
                        @endif
                    </div>

                    @if($c->isDisbursed() && $c->bukti_penyaluran)
                        <a href="{{ $c->buktiPenyaluranUrl() }}" target="_blank" class="btn btn-outline btn-sm">
                            Lihat bukti penyaluran
                        </a>
                    @endif
                </div>
            @elseif($c->status_pembayaran === 'Terverifikasi' && $c->nominal === 0)
                <p class="border-t border-gray-200 pt-2 text-red-700">
                    Admin menetapkan nominal valid Rp 0 sehingga tidak ada dana yang disalurkan.
                </p>
            @endif
        </div>

    </div>
@empty
    <p class="card text-center text-sm text-gray-500">
        Belum ada komitmen masuk.
    </p>
@endforelse
</div>
@endsection
