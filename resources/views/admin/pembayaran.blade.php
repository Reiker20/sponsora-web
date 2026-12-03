@extends('layouts.panel')
@section('title', 'Verifikasi & Penyaluran Dana')
@section('crumb', 'Verifikasi & Penyaluran Dana')
@section('heading', 'Verifikasi & Penyaluran Dana (Escrow)')
@section('sub', 'Konfirmasi mutasi masuk dari Sponsor untuk menerbitkan Invoice resmi, lalu salurkan dana ke rekening/QRIS Organizer.')
@section('content')
<div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
  <x-stat label="Menunggu Verifikasi" :value="$stats['menunggu']"/>
  <x-stat label="Total Dana Terverifikasi" :value="'Rp '.\App\Support\Money::number($stats['terverifikasi'])"/>
  <x-stat label="Perlu Disalurkan" :value="$stats['perlu_disalurkan']" :sub="'Rp '.\App\Support\Money::number($stats['nominal_perlu_disalurkan'])"/>
  <x-stat label="Sudah Disalurkan" :value="'Rp '.\App\Support\Money::number($stats['sudah_disalurkan'])"/>
</div>

<div class="mb-4 mt-6 flex flex-wrap gap-2 text-xs font-semibold">
  @foreach(['Menunggu Verifikasi','Perlu Disalurkan','Sudah Disalurkan','Ditolak','Semua'] as $s)
    <a href="{{ route('admin.pembayaran', ['status' => $s]) }}" class="rounded-full px-3 py-1.5 {{ $status === $s ? 'bg-brand text-white' : 'bg-white' }}">{{ $s }}</a>
  @endforeach
</div>

<div class="space-y-4" x-data="{ zoomQris: null, zoomTitle: '' }">
@forelse($payments as $p)
  @php
    $c = $p->commitment;
    $event = $c->event;
    $selisih = ! \App\Support\Money::equals($p->nominal_transfer, $c->nominal_klaim ?? $c->nominal);
  @endphp
  <div class="card" x-data="{tolak:false}">
    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
      <div class="min-w-0 space-y-1">
        <div class="flex flex-wrap items-center gap-2">
          <p class="font-semibold">{{ $c->sponsor->nama_perusahaan }}</p>
          <x-badge :s="$p->status"/>
          @if($p->isVerified() && $c->nominal > 0)
            <x-badge :s="$c->status_penyaluran"/>
          @endif
        </div>
        <p class="text-xs text-gray-500">Event: <b>{{ $event->judul }}</b> · Organizer: <b>{{ $event->organizer->nama_organisasi }}</b></p>
        <p class="text-xs text-gray-600">Pengirim <b>{{ $p->nama_pengirim }}</b> · tanggal {{ $p->tanggal_transfer->format('d M Y') }} · ke <b>{{ $p->rekening_tujuan }}</b></p>
        <div class="flex flex-wrap items-center gap-3 pt-1 text-xs">
          <a href="{{ $p->buktiUrl() }}" target="_blank" class="font-semibold text-brand underline">Lihat bukti transfer Sponsor</a>
          @if($c->hasInvoice())
            <span class="rounded-full bg-brand-50 px-2.5 py-0.5 font-semibold text-brand">Invoice: {{ $c->nomor_invoice }}</span>
          @endif
        </div>
        @if($selisih)
          <p class="mt-2 rounded-lg bg-amber-50 p-2 text-xs text-amber-800">Perhatian: nominal transfer berbeda dari klaim komitmen awal (@rp($c->nominal_klaim ?? $c->nominal)).</p>
        @endif
        @if($p->status !== 'Menunggu Verifikasi')
          <p class="mt-2 text-xs text-gray-500">
            Diverifikasi {{ $p->tanggal_verifikasi?->format('d M Y H:i') }} oleh {{ $p->verifier?->name ?? 'Admin' }}
            @if($p->nominal_tervalidasi !== null && ! \App\Support\Money::equals($p->nominal_tervalidasi, $p->nominal_transfer))
              · Disesuaikan menjadi <b>@rp($p->nominal_tervalidasi)</b>
            @endif
            @if($p->catatan_admin) — “{{ $p->catatan_admin }}”@endif
          </p>
        @endif
      </div>
      <div class="text-left sm:text-right">
        <p class="text-xs text-gray-500">{{ $p->isVerified() ? 'Nominal Terverifikasi' : 'Nominal Transfer' }}</p>
        <p class="text-xl font-bold text-brand">@rp($p->isVerified() ? $p->effectiveNominal() : $p->nominal_transfer)</p>
      </div>
    </div>

    {{-- Tahap 1: Verifikasi Dana Masuk oleh Admin + Penerbitan Invoice --}}
    @if($p->isPending())
      <div class="mt-4 space-y-3 border-t border-gray-100 pt-4">
        <form method="POST" action="{{ route('admin.pembayaran.verifikasi', $p) }}"
              class="grid gap-3 sm:grid-cols-3 items-end"
              data-confirm-kicker="Verifikasi Escrow Sponsora"
              data-confirm-title="Konfirmasi Dana Masuk &amp; Terbitkan Invoice?"
              data-confirm="Pastikan dana benar-benar telah masuk ke mutasi rekening platform Sponsora. Invoice resmi PDF akan otomatis diterbitkan ke Inbox Sponsor dan dana masuk ke antrean penyaluran Organizer."
              data-confirm-sponsor-label="Donatur (Sponsor)"
              data-confirm-sponsor="{{ $c->sponsor->nama_perusahaan }}"
              data-confirm-target="{{ $event->judul }} · {{ $event->organizer->nama_organisasi }}"
              data-confirm-nominal-input="nominal_tervalidasi"
              data-confirm-btn="Ya, Konfirmasi &amp; Kirim Invoice"
              data-confirm-variant="primary">
          @csrf
          <input type="hidden" name="status" value="Disetujui">
          <div>
            <label class="label">Nominal Terkonfirmasi (Rp) *</label>
            <input type="text" inputmode="decimal" data-money autocomplete="off" name="nominal_tervalidasi" value="{{ \App\Support\Money::input(old('nominal_tervalidasi', $p->nominal_transfer)) }}" required class="input !py-2 text-xs">
            <p class="mt-1 text-[10px] text-gray-500">Sesuaikan jika mutasi masuk berbeda (isi 0 jika bukti tidak sah).</p>
          </div>
          <div>
            <label class="label">Catatan Konfirmasi (opsional)</label>
            <input type="text" name="catatan" maxlength="500" value="{{ old('catatan') }}" placeholder="mis. Mutasi masuk sesuai rekening BCA Sponsora" class="input !py-2 text-xs">
          </div>
          <div class="flex flex-wrap gap-2 justify-end">
            <button class="btn btn-primary btn-sm">Konfirmasi &amp; Kirim Invoice</button>
            <button type="button" @click="tolak=!tolak" class="btn btn-outline btn-sm !text-red-600">Tolak</button>
          </div>
        </form>

        <form x-show="tolak" x-cloak method="POST" action="{{ route('admin.pembayaran.verifikasi', $p) }}" class="flex w-full flex-col gap-2 rounded-xl bg-red-50/60 p-3 sm:flex-row">@csrf
          <input type="hidden" name="status" value="Ditolak">
          <input name="catatan" required maxlength="500" class="input flex-1 !py-2 text-xs" placeholder="Alasan penolakan (wajib), mis. nominal tidak sesuai mutasi / foto buram">
          <button class="btn btn-primary btn-sm !bg-red-600 hover:!bg-red-700">Kirim Penolakan</button>
        </form>
      </div>

    {{-- Tahap 2: Penyaluran Dana dari Admin ke Rekening / QRIS Organizer --}}
    @elseif($p->isVerified() && $c->needsDisbursement())
      <div class="mt-4 rounded-xl border border-brand/15 bg-brand-50/50 p-4 space-y-3">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
          <div class="space-y-1 text-xs">
            <p class="font-bold text-brand uppercase tracking-wider">Tujuan Penyaluran Dana ke Organizer</p>
            <p class="font-semibold text-gray-800">{{ $event->organizer->nama_organisasi }}</p>
            @if($event->hasBankAccount())
              <div class="flex flex-wrap items-center gap-2">
                <span>{{ $event->nama_bank }} · <b>{{ $event->nomor_rekening }}</b> (a.n. {{ $event->atas_nama_rekening }})</span>
                <button type="button" onclick="navigator.clipboard?.writeText('{{ $event->nomor_rekening }}')" class="btn btn-outline btn-sm !py-0.5 !px-2 text-[11px]">Salin</button>
              </div>
            @endif
            @if($event->qris_url)
              <div class="pt-2">
                <p class="text-[11px] text-gray-600 font-semibold mb-1.5">QRIS Organizer (klik untuk perbesar):</p>
                <button type="button"
                        @click="zoomQris = '{{ $event->qris_url }}'; zoomTitle = 'QRIS {{ addslashes($event->organizer->nama_organisasi) }}'"
                        class="group block w-52 sm:w-60 rounded-xl border border-gray-200 bg-white p-2 text-center shadow-sm transition hover:border-brand">
                  <img src="{{ $event->qris_url }}" alt="QRIS {{ $event->judul }}" class="mx-auto w-full h-auto max-h-72 rounded-lg object-contain">
                  <span class="mt-1.5 inline-flex items-center gap-1 rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand group-hover:bg-brand group-hover:text-white transition">
                    🔍 Perbesar QRIS
                  </span>
                </button>
              </div>
            @endif
          </div>
          <div class="sm:text-right text-xs">
            <span class="text-gray-500">Nominal Wajib Disalurkan</span>
            <p class="text-lg font-bold text-brand">@rp($c->nominal)</p>
          </div>
        </div>

        <form method="POST" action="{{ route('admin.pembayaran.salurkan', $p) }}" enctype="multipart/form-data"
              class="grid gap-3 border-t border-brand/10 pt-3 sm:grid-cols-3 items-end"
              data-confirm-kicker="Penyaluran Dana Escrow"
              data-confirm-title="Salurkan Dana ke Rekening Organizer?"
              data-confirm="Pastikan dana telah ditransfer ke rekening atau QRIS Organizer dan bukti transfer yang diunggah sudah sesuai. Organizer serta Sponsor akan menerima notifikasi penyaluran."
              data-confirm-sponsor-label="Penerima (Organizer)"
              data-confirm-sponsor="{{ $event->organizer->nama_organisasi }}"
              data-confirm-target="{{ $event->hasBankAccount() ? $event->nama_bank.' · '.$event->nomor_rekening.' (a.n. '.$event->atas_nama_rekening.')' : 'QRIS Organizer · '.$event->judul }}"
              data-confirm-nominal="{{ $c->nominal }}"
              data-confirm-btn="Ya, Salurkan Dana"
              data-confirm-variant="primary">
          @csrf
          <div>
            <label class="label">Tanggal penyaluran *</label>
            <input type="date" name="tanggal_penyaluran" value="{{ old('tanggal_penyaluran', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required class="input !py-2 text-xs">
          </div>
          <div>
            <label class="label">Bukti transfer penyaluran (JPG/PNG/PDF) *</label>
            <input type="file" name="bukti_penyaluran" accept=".jpg,.jpeg,.png,.pdf" required class="input !p-2 text-xs">
          </div>
          <div>
            <label class="label">Catatan penyaluran (opsional)</label>
            <input type="text" name="catatan_penyaluran" maxlength="500" value="{{ old('catatan_penyaluran') }}" placeholder="mis. Ref transfer BCA #12345" class="input !py-2 text-xs">
          </div>
          <div class="sm:col-span-3 flex justify-end">
            <button class="btn btn-primary btn-sm">Salurkan Dana &amp; Unggah Bukti</button>
          </div>
        </form>
      </div>

    @elseif($p->isVerified() && $c->isDisbursed())
      <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 text-xs text-emerald-900">
        <div>
          <p class="font-semibold">Dana @rp($c->nominal_disalurkan) sudah disalurkan ke {{ $c->rekening_penyaluran }}</p>
          <p class="text-[11px] text-emerald-800">
            Disalurkan {{ $c->tanggal_penyaluran?->format('d M Y H:i') }} oleh {{ $c->disburser?->name ?? 'Admin' }}
            @if($c->catatan_penyaluran) · “{{ $c->catatan_penyaluran }}”@endif
          </p>
        </div>
        @if($c->bukti_penyaluran)
          <a href="{{ $c->buktiPenyaluranUrl() }}" target="_blank" class="font-semibold text-brand underline">Lihat bukti penyaluran</a>
        @endif
      </div>
    @endif
  </div>
@empty
  <p class="card text-center text-sm text-gray-500">Tidak ada pembayaran pada filter ini.</p>
@endforelse

  <template x-teleport="body">
    <div x-show="zoomQris" x-cloak
         class="fixed inset-0 z-[100] flex items-center justify-center bg-black/80 p-4 backdrop-blur-sm"
         @keydown.escape.window="zoomQris = null"
         @click.self="zoomQris = null">
      <div class="relative w-full max-w-lg rounded-3xl bg-white p-5 text-center shadow-2xl">
        <div class="flex items-center justify-between gap-3 border-b border-gray-100 pb-3">
          <div class="text-left">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-brand/70">Scan QRIS Pencairan Organizer</p>
            <p class="text-sm font-bold text-gray-900" x-text="zoomTitle"></p>
          </div>
          <button type="button" @click="zoomQris = null" class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-gray-100 text-xl leading-none text-gray-600 hover:bg-gray-200">×</button>
        </div>
        <div class="mt-4 rounded-2xl bg-gray-50 p-3">
          <img :src="zoomQris" alt="QRIS Organizer Diperbesar" class="mx-auto max-h-[75vh] w-auto max-w-full rounded-xl bg-white object-contain p-2 shadow-sm">
        </div>
        <div class="mt-4 flex justify-center gap-2">
          <a :href="zoomQris" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Buka Gambar Asli ↗</a>
          <button type="button" @click="zoomQris = null" class="btn btn-primary btn-sm">Tutup</button>
        </div>
      </div>
    </div>
  </template>
</div>
@endsection
