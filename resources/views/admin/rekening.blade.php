@extends('layouts.panel')
@section('title', 'Rekening & QRIS Tujuan Transfer')
@section('crumb', 'Rekening Tujuan Transfer')
@section('heading', 'Rekening & QRIS Tujuan Platform')
@section('sub', 'Rekening & QRIS resmi milik Admin Sponsora yang ditampilkan kepada Sponsor sebagai perantara (escrow).')
@section('content')
@if($errors->any())
  <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-700">
    <ul class="list-disc pl-4 space-y-0.5">
      @foreach($errors->all() as $err)
        <li>{{ $err }}</li>
      @endforeach
    </ul>
  </div>
@endif

<div class="grid gap-6 lg:grid-cols-3">
  <div class="card lg:col-span-1 h-fit">
    <h2 class="font-semibold text-brand">Tambah Rekening / QRIS</h2>
    <p class="mt-1 text-xs text-gray-500">Isi nomor rekening bank, unggah foto QRIS, atau lengkapi keduanya.</p>
    <form method="POST" action="{{ route('admin.rekening.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3">@csrf
      <div><label class="label">Nama bank / kanal *</label><input name="nama_bank" value="{{ old('nama_bank') }}" required maxlength="50" class="input" placeholder="mis. BCA / QRIS Sponsora"></div>
      <div><label class="label">Nomor rekening (opsional jika QRIS saja)</label><input name="nomor_rekening" value="{{ old('nomor_rekening') }}" maxlength="30" class="input" placeholder="mis. 1234567890"></div>
      <div><label class="label">Atas nama *</label><input name="atas_nama" value="{{ old('atas_nama') }}" required maxlength="100" class="input" placeholder="mis. Sponsora Platform"></div>
      <div><label class="label">Foto QRIS (JPG/PNG/WEBP, maks 2 MB)</label><input type="file" name="qris_image" accept="image/*" class="input !p-2 text-xs"></div>
      <div><label class="label">Catatan (opsional)</label><input name="catatan" value="{{ old('catatan') }}" maxlength="255" class="input"></div>
      <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" checked class="rounded"> Tampilkan ke Sponsor</label>
      <button class="btn btn-primary w-full">Simpan Rekening / QRIS</button>
    </form>
  </div>

  <div class="space-y-3 lg:col-span-2">
    @forelse($accounts as $a)
      <div class="card" x-data="{edit:false}">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
          <div class="space-y-1">
            <p class="font-semibold">{{ $a->nama_bank }}{{ $a->hasBankNumber() ? ' — '.$a->nomor_rekening : ' (QRIS)' }}
              <span class="ml-1 inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $a->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">{{ $a->is_active ? 'Aktif' : 'Nonaktif' }}</span></p>
            <p class="text-sm text-gray-600">a.n. {{ $a->atas_nama }}</p>
            @if($a->catatan)<p class="text-xs text-gray-500">{{ $a->catatan }}</p>@endif
            @if($a->qris_url)
              <div class="pt-2">
                <a href="{{ $a->qris_url }}" target="_blank" rel="noopener" class="inline-block rounded-xl border border-gray-200 bg-white p-2 shadow-sm transition hover:border-brand" title="Klik untuk buka ukuran penuh">
                  <img src="{{ $a->qris_url }}" alt="QRIS {{ $a->nama_bank }}" class="w-48 h-auto max-h-64 rounded-lg object-contain">
                </a>
              </div>
            @endif
          </div>
          <div class="flex flex-wrap gap-2">
            <button type="button" @click="edit=!edit" class="btn btn-outline btn-sm">Ubah</button>
            <form method="POST" action="{{ route('admin.rekening.toggle', $a) }}">@csrf<button class="btn btn-outline btn-sm">{{ $a->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
            <form method="POST" action="{{ route('admin.rekening.destroy', $a) }}"
                  data-confirm-kicker="Manajemen Rekening Platform"
                  data-confirm-title="Hapus Rekening / QRIS Ini?"
                  data-confirm="Rekening ini tidak akan lagi ditampilkan sebagai tujuan transfer Sponsor."
                  data-confirm-sponsor-label="Rekening / Kanal"
                  data-confirm-sponsor="{{ $a->label() }}"
                  data-confirm-btn="Ya, Hapus Rekening"
                  data-confirm-variant="danger">@csrf @method('DELETE')<button class="btn btn-outline btn-sm !text-red-600">Hapus</button></form>
          </div>
        </div>

        <form x-show="edit" x-cloak method="POST" action="{{ route('admin.rekening.update', $a) }}" enctype="multipart/form-data" class="mt-4 grid gap-3 border-t border-gray-100 pt-4 sm:grid-cols-2">@csrf @method('PUT')
          <div><label class="label">Nama bank / kanal</label><input name="nama_bank" value="{{ $a->nama_bank }}" required maxlength="50" class="input"></div>
          <div><label class="label">Nomor rekening</label><input name="nomor_rekening" value="{{ $a->nomor_rekening }}" maxlength="30" class="input"></div>
          <div><label class="label">Atas nama</label><input name="atas_nama" value="{{ $a->atas_nama }}" required maxlength="100" class="input"></div>
          <div><label class="label">Catatan</label><input name="catatan" value="{{ $a->catatan }}" maxlength="255" class="input"></div>
          <div class="sm:col-span-2">
            <label class="label">Ganti Foto QRIS (opsional)</label>
            <input type="file" name="qris_image" accept="image/*" class="input !p-2 text-xs">
            @if($a->qris_url)
              <label class="mt-2 inline-flex items-center gap-2 text-xs text-red-700">
                <input type="checkbox" name="hapus_qris" value="1" class="rounded"> Hapus foto QRIS saat ini
              </label>
            @endif
          </div>
          <div class="sm:col-span-2 flex justify-end"><button class="btn btn-primary btn-sm">Simpan Perubahan</button></div>
        </form>
      </div>
    @empty
      <p class="card text-center text-sm text-gray-500">Belum ada rekening tujuan. Sponsor belum bisa melihat instruksi transfer.</p>
    @endforelse
  </div>
</div>
@endsection
