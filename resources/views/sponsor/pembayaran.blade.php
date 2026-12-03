@extends('layouts.panel')
@section('title', 'Pembayaran Komitmen')
@section('crumb', 'Pembayaran Komitmen')
@section('heading', 'Pembayaran Escrow Komitmen')
@section('sub', 'Transfer ke rekening atau QRIS resmi platform Sponsora, lalu unggah bukti transfer untuk diverifikasi Admin.')
@section('actions')<a href="{{ route('sponsor.dashboard') }}" class="btn btn-outline">← Dashboard</a>@endsection
@section('content')
<div class="card">
  <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
    <div><p class="text-xs text-gray-500">Event</p><p class="font-semibold text-brand">{{ $commitment->event->judul }}</p>
      <p class="text-xs text-gray-500">{{ $commitment->event->organizer->nama_organisasi }}</p></div>
    <div class="sm:text-right">
      <p class="text-xs text-gray-500">Nominal komitmen</p>
      <p class="text-2xl font-bold text-brand">@rp($commitment->nominal)</p>
      <div class="mt-1 flex flex-wrap justify-end gap-1.5">
        <x-badge :s="$commitment->status_pembayaran ?? $commitment->status"/>
        @if($commitment->status_pembayaran === 'Terverifikasi' && $commitment->nominal > 0)
          <x-badge :s="$commitment->status_penyaluran"/>
        @endif
      </div>
    </div>
  </div>
</div>

@if($commitment->hasInvoice())
  <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
    <div>
      <p class="font-bold">Pembayaran Dikonfirmasi Admin — Invoice {{ $commitment->nomor_invoice }}</p>
      <p class="text-xs text-emerald-800 mt-0.5">
        @if($commitment->isDisbursed())
          Dana telah disalurkan Admin ke Organizer pada {{ $commitment->tanggal_penyaluran?->format('d M Y H:i') }}.
        @elseif($commitment->needsDisbursement())
          Dana aman di rekening bersama Sponsora &amp; sedang dalam proses penyaluran ke Organizer.
        @endif
      </p>
    </div>
    <div class="flex flex-wrap gap-2">
      <a href="{{ route('sponsor.inbox.show', $commitment) }}" class="btn btn-outline btn-sm">Buka Invoice</a>
      <a href="{{ route('sponsor.inbox.download', $commitment) }}" class="btn btn-primary btn-sm">Download PDF</a>
    </div>
  </div>
@endif

<div class="mt-6 grid gap-6 lg:grid-cols-2" x-data="{ zoomQris: null, zoomTitle: '' }">
  {{-- Instruksi transfer ke Admin --}}
  <div class="card">
    <h2 class="font-semibold text-brand">1. Transfer ke rekening / QRIS resmi platform</h2>
    <p class="mt-1 text-xs text-gray-500">Dana tidak dikirim langsung ke Organizer. Admin akan memverifikasi mutasi dana masuk, menerbitkan Invoice resmi, lalu menyalurkannya ke Organizer.</p>
    <div class="mt-4 space-y-3">
      @forelse($accounts as $a)
        <div class="rounded-xl border border-gray-100 bg-brand-50 p-4 space-y-2.5">
          <p class="text-sm font-semibold">{{ $a->nama_bank }}</p>
          @if($a->hasBankNumber())
            <p class="text-xl font-bold tracking-wide text-brand">{{ $a->nomor_rekening }}</p>
          @endif
          <p class="text-sm text-gray-600">a.n. {{ $a->atas_nama }}</p>
          @if($a->catatan)<p class="text-xs text-gray-500">{{ $a->catatan }}</p>@endif
          @if($a->qris_url)
            <div class="pt-1">
              <button type="button"
                      @click="zoomQris = '{{ $a->qris_url }}'; zoomTitle = '{{ addslashes($a->label()) }}'"
                      class="group block w-full max-w-[280px] rounded-xl border border-gray-200 bg-white p-2.5 text-center shadow-sm transition hover:border-brand">
                <img src="{{ $a->qris_url }}" alt="QRIS {{ $a->nama_bank }}" class="mx-auto w-full h-auto max-h-80 rounded-lg object-contain">
                <span class="mt-2 inline-flex items-center gap-1 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand transition group-hover:bg-brand group-hover:text-white">
                  🔍 Klik untuk perbesar QRIS
                </span>
              </button>
            </div>
          @endif
        </div>
      @empty
        <p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-800">Admin belum menetapkan rekening tujuan. Silakan coba lagi nanti.</p>
      @endforelse
    </div>
  </div>

  <template x-teleport="body">
    <div x-show="zoomQris" x-cloak
         class="fixed inset-0 z-[100] flex items-center justify-center bg-black/80 p-4 backdrop-blur-sm"
         @keydown.escape.window="zoomQris = null"
         @click.self="zoomQris = null">
      <div class="relative w-full max-w-lg rounded-3xl bg-white p-5 text-center shadow-2xl">
        <div class="flex items-center justify-between gap-3 border-b border-gray-100 pb-3">
          <div class="text-left">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-brand/70">Scan QRIS Resmi Sponsora</p>
            <p class="text-sm font-bold text-gray-900" x-text="zoomTitle"></p>
          </div>
          <button type="button" @click="zoomQris = null" class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-gray-100 text-xl leading-none text-gray-600 hover:bg-gray-200">×</button>
        </div>
        <div class="mt-4 rounded-2xl bg-gray-50 p-3">
          <img :src="zoomQris" alt="QRIS Diperbesar" class="mx-auto max-h-[75vh] w-auto max-w-full rounded-xl bg-white object-contain p-2 shadow-sm">
        </div>
        <div class="mt-4 flex justify-center gap-2">
          <a :href="zoomQris" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Buka Gambar Asli ↗</a>
          <button type="button" @click="zoomQris = null" class="btn btn-primary btn-sm">Tutup</button>
        </div>
      </div>
    </div>
  </template>

  {{-- Form unggah / unggah ulang bukti --}}
  <div class="card">
    <h2 class="font-semibold text-brand">2. Unggah bukti transfer</h2>
    @if($commitment->canUploadProof() && $accounts->isNotEmpty())
      <form method="POST" action="{{ route('sponsor.pembayaran.store', $commitment) }}" enctype="multipart/form-data" class="mt-4 space-y-3">@csrf
        <div><label class="label">Rekening / QRIS Sponsora yang Anda gunakan</label>
          <select name="bank_account_id" required class="input">@foreach($accounts as $a)<option value="{{ $a->id }}" @selected(old('bank_account_id') == $a->id)>{{ $a->label() }}</option>@endforeach</select></div>
        <div><label class="label">Nama pengirim (sesuai rekening Anda)</label><input name="nama_pengirim" value="{{ old('nama_pengirim', auth()->user()->displayName()) }}" required maxlength="100" class="input"></div>
        <div class="grid gap-3 sm:grid-cols-2">
          <div>
              <label class="label">Nominal transfer (Rp)</label>
              <input type="text" inputmode="decimal" data-money autocomplete="off" name="nominal_transfer" value="{{ \App\Support\Money::input(old('nominal_transfer', $commitment->nominal)) }}" required class="input">
          </div>
          <div><label class="label">Tanggal transfer</label><input type="date" name="tanggal_transfer" value="{{ old('tanggal_transfer', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required class="input"></div>
        </div>
        <div><label class="label">Bukti transfer (JPG/PNG/PDF, maks 5 MB)</label><input type="file" name="bukti_transfer" accept=".jpg,.jpeg,.png,.pdf" required class="input"></div>
        <button class="btn btn-primary w-full">Kirim Bukti Transfer ke Admin</button>
      </form>
    @elseif($commitment->status_pembayaran === 'Terverifikasi')
      <p class="mt-3 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800">Pembayaran sudah dikonfirmasi Admin dan Invoice telah terbit.</p>
    @else
      <p class="mt-3 rounded-xl bg-amber-50 p-3 text-sm text-amber-800">Bukti transfer sudah dikirim dan sedang dalam antrean verifikasi Admin Sponsora.</p>
    @endif
  </div>
</div>

{{-- Riwayat pembayaran --}}
<h2 class="mb-3 mt-8 text-lg font-semibold">Riwayat Pembayaran</h2>
<div class="space-y-3">
  @forelse($commitment->payments as $p)
    <div class="card">
      <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-start">
        <div>
          <p class="font-semibold">@rp($p->nominal_transfer) <x-badge :s="$p->status"/></p>
          <p class="text-xs text-gray-500">{{ $p->tanggal_transfer->format('d M Y') }} · pengirim {{ $p->nama_pengirim }} · ke {{ $p->rekening_tujuan }}</p>
          <a href="{{ $p->buktiUrl() }}" target="_blank" class="mt-1 inline-block text-xs font-semibold text-brand underline">Lihat bukti transfer</a>
          @if($p->status === 'Ditolak' && $p->catatan_admin)<p class="mt-2 rounded-lg bg-red-50 p-2 text-xs text-red-700">Catatan Admin: {{ $p->catatan_admin }}. Silakan transfer/unggah ulang bukti yang benar.</p>@endif
        </div>
      </div>
    </div>
  @empty
    <p class="card text-center text-sm text-gray-500">Belum ada bukti transfer yang diunggah.</p>
  @endforelse
</div>
@endsection
