@extends('layouts.panel')
@section('title', $event->exists ? 'Ubah Proposal' : 'Buat Proposal')
@section('heading', $event->exists ? 'Ubah Proposal' : 'Buat Proposal')
@section('sub', 'Lengkapi data kegiatan. Proposal dapat disimpan sebagai Draft atau langsung diajukan untuk verifikasi Admin.')

@section('content')
@if($event->status === 'Perlu Revisi' && $event->verifications->first())
  <div class="mb-6 rounded-2xl border border-orange-200 bg-orange-50 p-4 text-xs text-orange-800">
    <p class="font-bold text-sm">Catatan Revisi dari Admin:</p>
    <p class="mt-1 text-sm bg-white/80 p-3 rounded-xl border border-orange-200">{{ $event->verifications->first()->catatan }}</p>
    <p class="mt-2 text-xs text-orange-700">Silakan sesuaikan data proposal Anda di bawah ini, lalu klik <b>Simpan &amp; Ajukan Verifikasi</b>.</p>
  </div>
@endif

<form method="POST" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-3"
      action="{{ $event->exists ? route('organizer.proposals.update', $event) : route('organizer.proposals.store') }}">
  @csrf
  @if($event->exists) @method('PUT') @endif

  <div class="card space-y-4 lg:col-span-2">
    <div>
      <label class="label">Nama kegiatan *</label>
      <input name="judul" value="{{ old('judul', $event->judul) }}" required class="input" placeholder="mis. Gerakan Pesisir Bersih 2026">
      @error('judul') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label class="label">Kategori *</label>
        <select name="category_id" required class="input">
          <option value="">Pilih kategori</option>
          @foreach($categories as $c)
            <option value="{{ $c->id }}" @selected(old('category_id', $event->category_id) == $c->id)>{{ $c->nama_kategori }}</option>
          @endforeach
        </select>
        @error('category_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
      </div>

      <div>
        <label class="label">Tanggal pelaksanaan *</label>
        <input type="date" name="tanggal_pelaksanaan" value="{{ old('tanggal_pelaksanaan', $event->tanggal_pelaksanaan?->format('Y-m-d')) }}" required class="input">
        @error('tanggal_pelaksanaan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
      </div>

      <div>
        <label class="label">Lokasi *</label>
        <input name="lokasi" value="{{ old('lokasi', $event->lokasi) }}" required class="input" placeholder="mis. Pantai Kenjeran, Surabaya">
        @error('lokasi') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
      </div>

      <div>
        <label class="label">Penerima manfaat</label>
        <input name="penerima_manfaat" value="{{ old('penerima_manfaat', $event->penerima_manfaat) }}" class="input" placeholder="mis. 1.200+ warga pesisir">
        @error('penerima_manfaat') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
      </div>
    </div>

    <div>
      <label class="label">Deskripsi kegiatan *</label>
      <textarea name="deskripsi" rows="6" required class="input" placeholder="Jelaskan latar belakang, tujuan, dan alur kegiatan secara lengkap...">{{ old('deskripsi', $event->deskripsi) }}</textarea>
      @error('deskripsi') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
      <label class="label">Benefit untuk sponsor *</label>
      <textarea name="benefit_sponsor" rows="4" required class="input" placeholder="Satu benefit per baris (mis. Logo di banner, publikasi media, booth aktivasi...)">{{ old('benefit_sponsor', $event->benefit_sponsor) }}</textarea>
      @error('benefit_sponsor') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="rounded-2xl border border-brand/15 bg-brand-50/40 p-4 space-y-4">
      <div>
        <h3 class="text-sm font-bold text-brand">Rekening / QRIS Tujuan Pencairan Dana dari Admin *</h3>
        <p class="mt-0.5 text-xs text-gray-600">Data ini bersifat <b>privat untuk Admin Sponsora</b> guna menyalurkan dana sponsor ke organisasi Anda (tidak ditampilkan ke publik/Sponsor). Wajib mengisi <b>minimal salah satu</b>: Rekening Bank <b>atau</b> Foto Kode QRIS.</p>
        @error('metode_pembayaran')
          <p class="mt-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700">{{ $message }}</p>
        @enderror
      </div>

      <div class="grid gap-4 sm:grid-cols-3">
        <div>
          <label class="label">Nama Bank</label>
          <input name="nama_bank" value="{{ old('nama_bank', $event->nama_bank) }}" class="input" placeholder="mis. BCA / Mandiri / BRI">
          @error('nama_bank') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
          <label class="label">Nomor Rekening</label>
          <input name="nomor_rekening" value="{{ old('nomor_rekening', $event->nomor_rekening) }}" class="input" placeholder="mis. 1234567890">
          @error('nomor_rekening') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
          <label class="label">Atas Nama Rekening</label>
          <input name="atas_nama_rekening" value="{{ old('atas_nama_rekening', $event->atas_nama_rekening) }}" class="input" placeholder="mis. Komunitas Aksi Muda">
          @error('atas_nama_rekening') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
      </div>

      <div class="border-t border-brand/10 pt-3">
        <label class="label">Foto Kode QRIS (JPG/PNG/WEBP, maks 2 MB)</label>
        @if($event->qris_url)
          <div class="mb-2 flex flex-wrap items-center gap-4">
            <img src="{{ $event->qris_url }}" alt="QRIS Proposal" class="h-32 w-32 rounded-xl border border-gray-200 bg-white object-contain p-1">
            <label class="inline-flex items-center gap-2 text-xs text-red-700">
              <input type="checkbox" name="hapus_qris" value="1" class="rounded" @checked(old('hapus_qris'))>
              Hapus foto QRIS saat ini
            </label>
          </div>
        @endif
        <input type="file" name="qris_image" accept="image/*" class="input !p-2 text-xs">
        @error('qris_image') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
      </div>
    </div>
  </div>

  <div class="space-y-6">
    <div class="card space-y-4">
      <div>
        <label class="label">Kebutuhan dana (Rp) *</label>
        <input type="text" inputmode="decimal" data-money autocomplete="off" name="target_dana" value="{{ \App\Support\Money::input(old('target_dana', $event->target_dana)) }}" required class="input" placeholder="mis. 50.000.000 atau 50.000.000,50">
        @error('target_dana') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
      </div>

      <div>
        <label class="label">Gambar sampul (JPG/PNG, maks 2 MB)</label>
        @if($event->cover_url)
          <img src="{{ $event->cover_url }}" class="mb-2 h-28 w-full rounded-xl object-cover">
        @endif
        <input type="file" name="cover" accept="image/*" class="input !p-2 text-xs">
        @error('cover') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
      </div>
    </div>

    <div class="card bg-brand-50 text-xs text-brand space-y-1">
      <p class="font-bold">Ketentuan Pengajuan:</p>
      <p>Proposal berstatus Draft atau Perlu Revisi dapat diubah kapan saja. Setelah diajukan, proposal akan ditinjau oleh Admin sebelum tampil di katalog publik.</p>
    </div>

    <div class="card space-y-3">
      <button type="submit" name="action" value="draft" class="btn btn-outline w-full">
        Simpan sebagai Draft
      </button>

      <button type="submit" name="action" value="ajukan" class="btn btn-primary w-full"
              @disabled(! auth()->user()->isVerified())
              data-confirm-kicker="Verifikasi Proposal"
              data-confirm-title="Simpan &amp; Ajukan Verifikasi?"
              data-confirm="Proposal akan disimpan dan langsung dikirim ke Admin Sponsora untuk ditinjau sebelum tayang di katalog publik."
              data-confirm-btn="Ya, Simpan &amp; Ajukan"
              data-confirm-variant="primary">
        Simpan &amp; Ajukan Verifikasi
      </button>

      @unless(auth()->user()->isVerified())
        <p class="text-[11px] text-amber-700 text-center">
          Akun Anda masih berstatus <b>{{ auth()->user()->status_verifikasi }}</b>. Anda dapat menyimpan sebagai Draft, namun tombol ajukan verifikasi aktif setelah akun disetujui Admin.
        </p>
      @endunless

      <a href="{{ route('organizer.proposals') }}" class="btn btn-outline w-full text-center !border-gray-200 !text-gray-600 hover:!bg-gray-50">
        Batal
      </a>
    </div>
  </div>
</form>
@endsection
