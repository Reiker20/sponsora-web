
@extends('layouts.panel')
@section('title', 'Inspeksi Laporan - ' . $event->judul)
@section('crumb', 'Kepatuhan Pelaporan')
@section('heading', 'Inspeksi Laporan: ' . $event->judul)
@section('sub', 'Inspeksi transparansi realisasi keuangan dan kepatuhan pelaporan hasil kegiatan.')

@section('actions')
  <a href="{{ route('admin.pelaporan') }}" class="btn btn-outline btn-sm">← Kembali ke Kepatuhan</a>
@endsection

@section('content')
<div x-data="{
  tab: '{{ old('_report_jenis') === 'hasil_program' && $errors->any() ? 'hasil' : 'keuangan' }}',
  previewUrl: null,
  previewTitle: '',
  modalOpen: false,
  openPreview(url, title) {
    this.previewUrl = url;
    this.previewTitle = title;
    this.modalOpen = true;
  }
}">
  {{-- Header Ringkasan Event & Kepatuhan --}}
  <div class="card mb-6 grid gap-4 bg-white sm:grid-cols-2 lg:grid-cols-4">
    <div>
      <span class="text-xs text-gray-500">Penyelenggara (Organizer)</span>
      <p class="font-bold text-gray-800">{{ $event->organizer->nama_organisasi }}</p>
      <p class="text-xs text-gray-500 mt-0.5">{{ $event->organizer->user?->name }} · {{ $event->organizer->kontak }}</p>
    </div>
    <div>
      <span class="text-xs text-gray-500">Kategori &amp; Pelaksanaan</span>
      <p class="font-bold text-brand">{{ $event->category->nama_kategori }}</p>
      <p class="text-xs text-gray-500 mt-0.5">{{ $event->tanggal_pelaksanaan->format('d M Y') }} · {{ $event->lokasi }}</p>
    </div>
    <div>
      <span class="text-xs text-gray-500">Batas Waktu Pelaporan</span>
      <p class="font-bold text-gray-800">{{ $event->batas_laporan?->format('d M Y') ?? '-' }}</p>
      <div class="mt-1">
        @if($keuangan?->needsRevision() || $hasil?->needsRevision())
          <x-badge s="Perlu Revisi"/>
        @elseif($event->status === 'Selesai')
          <x-badge s="Selesai"/>
        @elseif($keuangan?->isDeliveredWithoutRevision() && $hasil?->isDeliveredWithoutRevision())
          <span class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">✅ Lengkap</span>
        @elseif($isTerlambat)
          <x-badge s="Terlambat"/>
        @else
          <x-badge s="Menunggu"/>
        @endif
      </div>
    </div>
    <div>
      <span class="text-xs text-gray-500">Total Dana Sponsorship</span>
      <p class="text-lg font-bold text-brand">@rp($event->dana_terkumpul)</p>
      <span class="text-[11px] text-gray-500 block mt-0.5">{{ $jumlahSponsor }} Sponsor pendana</span>
    </div>
  </div>

  {{-- 3 Kartu Ringkasan Realokasi Keuangan --}}
  <div class="grid gap-4 sm:grid-cols-3 mb-6">
    <div class="card bg-brand-50/50 border border-brand/10">
      <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Dana Masuk</span>
      <p class="text-2xl font-bold text-brand mt-1">@rp($event->dana_terkumpul)</p>
      <span class="text-[11px] text-gray-500 mt-1 block">Akumulasi komitmen sponsor diterima</span>
    </div>

    <div class="card bg-white border border-gray-100">
      <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Realisasi Pengeluaran</span>
      <p class="text-2xl font-bold text-gray-800 mt-1">@rp($keuangan ? $keuangan->totalPengeluaran() : 0)</p>
      <span class="text-[11px] text-gray-500 mt-1 block">
        {{ $keuangan ? $keuangan->items->count() . ' pos pengeluaran tercatat' : 'Belum dilaporkan' }}
      </span>
    </div>

    @php
      $sisa = $keuangan ? $keuangan->sisaDana() : 0;
      $statusSisa = $keuangan ? $keuangan->statusSisaDana() : 'Belum Ada Data';
    @endphp
    <div class="card border {{ $sisa >= 0 ? 'bg-emerald-50/50 border-emerald-200' : 'bg-red-50/50 border-red-200' }}">
      <span class="text-xs font-semibold uppercase tracking-wider {{ $sisa >= 0 ? 'text-emerald-700' : 'text-red-700' }}">
        {{ $sisa >= 0 ? 'Sisa Dana (Surplus)' : 'Defisit Dana (Kurang)' }}
      </span>
      <p class="text-2xl font-bold mt-1 {{ $sisa >= 0 ? 'text-emerald-700' : 'text-red-700' }}">
        @rp(abs($sisa))
      </p>
      <span class="text-[11px] mt-1 block {{ $sisa >= 0 ? 'text-emerald-600' : 'text-red-600' }}">
        Status Neraca: <strong>{{ $statusSisa }}</strong>
      </span>
    </div>
  </div>

  {{-- SCRUM-76: Ringkasan Audit Nota & Peringatan --}}
  @if($keuangan)
    @if($errors->has('status_admin') || $errors->has('catatan_admin'))
      <div class="mb-4 rounded-2xl border border-red-200 bg-red-50 p-4 text-xs text-red-800">
        @foreach(array_merge($errors->get('status_admin'), $errors->get('catatan_admin')) as $msg)
          <p>{{ $msg }}</p>
        @endforeach
      </div>
    @endif

    <div class="card mb-6 bg-white">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="text-sm font-bold text-gray-800">Pemeriksaan Nota oleh Admin</h3>
          <p class="text-xs text-gray-500">
            {{ $ringkasanAudit->diperiksa }} dari {{ $ringkasanAudit->total }} pos sudah diperiksa ·
            <span class="text-emerald-700 font-semibold">{{ $ringkasanAudit->valid }} valid</span> ·
            <span class="text-rose-700 font-semibold">{{ $ringkasanAudit->bermasalah }} bermasalah</span> ·
            {{ $ringkasanAudit->belum }} belum diperiksa
          </p>
        </div>
        @if($ringkasanAudit->selesai && $ringkasanAudit->bermasalah === 0)
          <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">✅ Seluruh nota terverifikasi</span>
        @elseif($ringkasanAudit->bermasalah > 0)
          <span class="rounded-full bg-rose-100 px-3 py-1 text-xs font-bold text-rose-800">❌ {{ $ringkasanAudit->bermasalah }} pos menunggu perbaikan Organizer</span>
        @endif
      </div>

      @if($ringkasanAudit->total > 0)
        <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-gray-100">
          <progress
            class="block h-2 w-full overflow-hidden rounded-full accent-brand"
            value="{{ round($ringkasanAudit->diperiksa / $ringkasanAudit->total * 100) }}"
            max="100">
          </progress>
        </div>

        <p class="mt-2 text-[11px] text-gray-500">
          Nominal valid: <strong>@rp($ringkasanAudit->nominal_valid)</strong> dari @rp($keuangan->totalPengeluaran())
          @if($ringkasanAudit->nominal_bermasalah > 0)
            · Nominal bermasalah: <strong class="text-rose-700">@rp($ringkasanAudit->nominal_bermasalah)</strong>
          @endif
        </p>
      @endif

      @if($peringatan->isNotEmpty())
        <ul class="mt-3 space-y-1 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
          @foreach($peringatan as $w)
            <li>⚠️ {{ $w }}</li>
          @endforeach
        </ul>
      @endif
    </div>
  @endif

  {{-- Tab Navigasi Laporan --}}
  <div class="mb-6 flex gap-2 border-b border-gray-200 text-sm font-semibold">
    <button type="button" @click="tab = 'keuangan'"
            :class="tab === 'keuangan' ? 'border-brand text-brand border-b-2' : 'text-gray-500 hover:text-gray-700'"
            class="flex items-center gap-2 pb-3 px-3 transition">
      <span>1. Laporan Keuangan Transparan</span>
      @if($keuangan) <x-badge :s="$keuangan->status"/> @else <span class="text-xs text-gray-400">(Belum Ada)</span> @endif
    </button>

    <button type="button" @click="tab = 'hasil'"
            :class="tab === 'hasil' ? 'border-brand text-brand border-b-2' : 'text-gray-500 hover:text-gray-700'"
            class="flex items-center gap-2 pb-3 px-3 transition">
      <span>2. Laporan Hasil Program</span>
      @if($hasil) <x-badge :s="$hasil->status"/> @else <span class="text-xs text-gray-400">(Belum Ada)</span> @endif
    </button>

    <button type="button" @click="tab = 'sponsor'"
            :class="tab === 'sponsor' ? 'border-brand text-brand border-b-2' : 'text-gray-500 hover:text-gray-700'"
            class="flex items-center gap-2 pb-3 px-3 transition">
      <span>3. Sponsor &amp; Rekonsiliasi Dana ({{ $jumlahSponsor }})</span>
    </button>
  </div>

  {{-- ==================== TAB 1: LAPORAN KEUANGAN ==================== --}}
  <div x-show="tab === 'keuangan'" class="space-y-6">
    @if($keuangan)

      {{-- Evaluasi Sponsor Umum --}}
      @if($keuangan->reviews->isNotEmpty())
        <div class="rounded-2xl border border-blue-200 bg-blue-50/70 p-4 text-xs text-blue-900 space-y-2">
          <p class="font-bold text-sm">Evaluasi Keseluruhan dari Sponsor:</p>
          <div class="grid gap-2 sm:grid-cols-2">
            @foreach($keuangan->reviews as $rev)
              <div class="rounded-xl border border-blue-200 bg-white p-3 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                  <span class="font-bold text-gray-800">{{ $rev->sponsor?->nama_perusahaan }}:</span>
                  <x-badge :s="$rev->status"/>
                </div>
                @if($rev->catatan)
                  <p class="mt-1 text-gray-600 italic">"{{ $rev->catatan }}"</p>
                @endif
              </div>
            @endforeach
          </div>
        </div>
      @endif

      {{-- Tabel Rincian Pengeluaran & Nota --}}
      <div class="card overflow-hidden !p-0">
        <div class="border-b border-gray-100 bg-gray-50 px-4 py-3 flex items-center justify-between">
          <h3 class="font-bold text-gray-800 text-sm">Rincian Pos Pengeluaran &amp; Verifikasi Nota</h3>
          <span class="text-xs text-gray-500">Tercatat: {{ $keuangan->items->count() }} pos</span>
        </div>

        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-100 text-sm">
            <thead class="bg-gray-50 text-xs font-semibold text-gray-600 uppercase">
              <tr>
                <th class="th">No</th>
                <th class="th">Pos / Uraian Pengeluaran</th>
                <th class="th text-right">Nominal</th>
                <th class="th text-center">Bukti Nota</th>
                <th class="th">Evaluasi Sponsor per Item</th>
                <th class="th">Pemeriksaan Admin</th>
              </tr>
            </thead>

            <tbody class="divide-y divide-gray-100">
              @forelse($keuangan->items as $idx => $item)
                <tr>
                  <td class="td font-medium text-gray-400">{{ $idx + 1 }}</td>

                  <td class="td font-semibold text-gray-900">
                    {{ $item->uraian }}
                    @php $info = $itemInfo[$item->id] ?? null; @endphp

                    @if($info)
                      <div class="mt-1 flex flex-wrap gap-1 font-normal">
                        @if($info->tanpa_nota)
                          <span class="rounded bg-red-100 px-1.5 py-0.5 text-[10px] font-semibold text-red-700">Tanpa nota</span>
                        @endif

                        @if($jumlahSponsor > 1 && $info->konflik)
                          <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">Penilaian Sponsor berbeda</span>
                        @endif

                        @if($jumlahSponsor > 1 && $info->belum_dinilai > 0)
                          <span class="rounded bg-gray-100 px-1.5 py-0.5 text-[10px] font-semibold text-gray-600">{{ $info->belum_dinilai }} Sponsor belum menilai</span>
                        @endif
                      </div>
                    @endif
                  </td>

                  <td class="td text-right font-bold text-brand">@rp($item->nominal)</td>

                  <td class="td text-center">
                    @if($item->bukti_berkas)
                      <button type="button" @click="openPreview('{{ $item->buktiUrl() }}', '{{ addslashes($item->uraian) }}')"
                              class="btn btn-outline btn-sm !py-1 text-xs">
                        🔎 Lihat Nota
                      </button>
                    @else
                      <span class="text-xs text-gray-400 italic">Tidak ada berkas</span>
                    @endif
                  </td>

                  <td class="td">
                    @if($item->reviews->isNotEmpty())
                      <div class="space-y-1">
                        @foreach($item->reviews as $rev)
                          <div class="flex flex-wrap items-center gap-1.5 text-xs">
                            <span class="font-semibold text-gray-700">{{ $rev->sponsor?->nama_perusahaan }}:</span>

                            @if($rev->status === 'Valid')
                              <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">✅ Valid</span>
                            @elseif($rev->status === 'Kurang Bukti')
                              <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">⚠️ Kurang Bukti</span>
                            @else
                              <span class="rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-800">❌ Perlu Revisi</span>
                            @endif

                            @if($rev->catatan)
                              <span class="text-[11px] text-gray-600 italic">"{{ $rev->catatan }}"</span>
                            @endif
                          </div>
                        @endforeach
                      </div>
                    @else
                      <span class="text-xs text-gray-400 italic">Belum dievaluasi sponsor</span>
                    @endif
                  </td>

                  {{-- Pemeriksaan Admin --}}
                  <td class="td min-w-[230px]"
                      x-data="{ open: {{ (string) old('_item') === (string) $item->id && $errors->any() ? 'true' : 'false' }} }">

                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                      @if($item->status_admin === 'Valid')
                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">✅ Valid</span>
                      @elseif($item->status_admin === 'Kurang Bukti')
                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">⚠️ Kurang Bukti</span>
                      @elseif($item->status_admin === 'Perlu Revisi')
                        <span class="rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-800">❌ Perlu Revisi</span>
                      @else
                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-bold text-gray-600">Belum diperiksa</span>
                      @endif

                      @if($keuangan->status !== 'Draft')
                        <button type="button" @click="open = !open"
                                class="text-[11px] font-semibold text-brand hover:underline"
                                x-text="open ? 'Tutup' : '{{ $item->isCheckedByAdmin() ? 'Ubah' : 'Periksa' }}'">
                        </button>
                      @endif
                    </div>

                    @if($item->catatan_admin)
                      <p class="mt-1 text-[11px] italic text-gray-600">"{{ $item->catatan_admin }}"</p>
                    @endif

                    @if($item->tanggal_diperiksa)
                      <p class="mt-0.5 text-[10px] text-gray-400">
                        {{ $item->pemeriksa?->name ?? 'Admin' }} · {{ $item->tanggal_diperiksa->format('d M Y H:i') }}
                      </p>
                    @endif

                    @if($keuangan->status !== 'Draft')
                      <form x-show="open" x-cloak method="POST"
                            action="{{ route('admin.pelaporan.item', [$event, $item]) }}"
                            class="mt-2 space-y-1.5">
                        @csrf
                        <input type="hidden" name="_item" value="{{ $item->id }}">

                        <select name="status_admin" class="input !py-1 text-xs" required>
                          @foreach(['Valid' => 'Valid — nota sesuai', 'Kurang Bukti' => 'Kurang Bukti', 'Perlu Revisi' => 'Perlu Revisi'] as $val => $lbl)
                            <option value="{{ $val }}" @selected((string) old('_item') === (string) $item->id ? old('status_admin') === $val : $item->status_admin === $val)>
                              {{ $lbl }}
                            </option>
                          @endforeach
                        </select>

                        <input type="text" name="catatan_admin" maxlength="500"
                               class="input !py-1 text-xs"
                               placeholder="Catatan (wajib jika tidak valid)"
                               value="{{ (string) old('_item') === (string) $item->id ? old('catatan_admin') : $item->catatan_admin }}">

                        <button type="submit" class="btn btn-primary btn-sm !py-1 text-xs">
                          Simpan Pemeriksaan
                        </button>
                      </form>
                    @endif
                  </td>
                </tr>

              @empty
                <tr>
                  <td colspan="6" class="td py-8 text-center text-gray-500">Tidak ada rincian pos pengeluaran.</td>
                </tr>
              @endforelse
            </tbody>

            <tfoot class="bg-gray-50/80 font-bold text-gray-900 border-t border-gray-200">
              <tr>
                <td colspan="2" class="td text-right">Total Pengeluaran Aktual:</td>
                <td class="td text-right text-brand">@rp($keuangan->totalPengeluaran())</td>
                <td colspan="3" class="td"></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      {{-- Panel Keputusan Verifikasi Admin untuk Laporan Keuangan --}}
      @if($keuangan->status !== 'Draft')
        <form method="POST" action="{{ route('admin.pelaporan.verifikasi', [$event, $keuangan]) }}" class="card bg-white space-y-4">
          @csrf
          <input type="hidden" name="_report_jenis" value="keuangan">
          <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
            <div>
              <h3 class="text-sm font-bold text-gray-800">Keputusan Verifikasi Admin (Laporan Keuangan)</h3>
              <p class="text-xs text-gray-500">Laporan baru diteruskan ke Sponsor setelah disetujui Admin.</p>
            </div>
            <x-badge :s="$keuangan->status"/>
          </div>

          @if($keuangan->verified_at)
            <p class="text-xs text-gray-500">
              Keputusan terakhir: <strong>{{ $keuangan->status_verifikasi_admin }}</strong> oleh {{ $keuangan->verifier?->name ?? 'Admin' }} ({{ $keuangan->verified_at->format('d M Y H:i') }})
            </p>
          @endif

          <div class="flex flex-wrap gap-3 text-sm font-semibold">
            <label class="flex items-center gap-2 cursor-pointer rounded-xl border border-emerald-200 bg-emerald-50/60 px-4 py-2.5 hover:bg-emerald-50">
              <input type="radio" name="keputusan" value="Disetujui" required
                     {{ old('_report_jenis') === 'keuangan' ? (old('keputusan') === 'Disetujui' ? 'checked' : '') : ($keuangan->status_verifikasi_admin === 'Disetujui' ? 'checked' : '') }}
                     class="text-brand focus:ring-brand">
              <span class="text-emerald-800">✅ Setujui &amp; Teruskan ke Sponsor</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer rounded-xl border border-rose-200 bg-rose-50/60 px-4 py-2.5 hover:bg-rose-50">
              <input type="radio" name="keputusan" value="Perlu Revisi"
                     {{ old('_report_jenis') === 'keuangan' ? (old('keputusan') === 'Perlu Revisi' ? 'checked' : '') : ($keuangan->status_verifikasi_admin === 'Perlu Revisi' ? 'checked' : '') }}
                     class="text-brand focus:ring-brand">
              <span class="text-rose-800">⚠️ Kembalikan ke Organizer (Perlu Revisi)</span>
            </label>
          </div>
          @if(old('_report_jenis') === 'keuangan')
            @error('keputusan') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
          @endif

          <div>
            <label class="label">Catatan Pemeriksaan Admin (Wajib diisi jika dikembalikan untuk revisi)</label>
            <textarea name="catatan_admin" rows="3" class="input"
                      placeholder="Tuliskan catatan pemeriksaan atau alasan perbaikan untuk Organizer...">{{ old('_report_jenis') === 'keuangan' ? old('catatan_admin') : $keuangan->catatan_admin }}</textarea>
            @if(old('_report_jenis') === 'keuangan')
              @error('catatan_admin') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            @endif
          </div>

          <div class="flex justify-end">
            <button type="submit" class="btn btn-primary btn-sm">Simpan Keputusan Laporan Keuangan</button>
          </div>
        </form>
      @endif

    @else
      <div class="card py-12 text-center text-gray-500 bg-white">
        <p class="text-base font-semibold text-gray-700">Laporan Keuangan Belum Disusun</p>
        <p class="text-xs text-gray-400 mt-1">Pihak penyelenggara (Organizer) belum mengirimkan rincian laporan keuangan untuk kegiatan ini.</p>
      </div>
    @endif
  </div>

  {{-- ==================== TAB 2: LAPORAN HASIL PROGRAM ==================== --}}
  <div x-show="tab === 'hasil'" class="space-y-6">
    @if($hasil)

      {{-- Evaluasi Sponsor Umum --}}
      @if($hasil->reviews->isNotEmpty())
        <div class="rounded-2xl border border-blue-200 bg-blue-50/70 p-4 text-xs text-blue-900 space-y-2">
          <p class="font-bold text-sm">Evaluasi Keseluruhan dari Sponsor:</p>
          <div class="grid gap-2 sm:grid-cols-2">
            @foreach($hasil->reviews as $rev)
              <div class="rounded-xl border border-blue-200 bg-white p-3 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                  <span class="font-bold text-gray-800">{{ $rev->sponsor?->nama_perusahaan }}:</span>
                  <x-badge :s="$rev->status"/>
                </div>

                @if($rev->catatan)
                  <p class="mt-1 text-gray-600 italic">"{{ $rev->catatan }}"</p>
                @endif
              </div>
            @endforeach
          </div>
        </div>
      @endif

      @if($hasil->isDocumentMode())
        <div class="card space-y-5 bg-white">
          <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
            <div class="flex items-center gap-2">
              <h3 class="font-bold text-gray-800 text-sm">Dokumentasi &amp; Hasil Capaian Acara</h3>
              <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand">Dokumen PDF Resmi</span>
            </div>
            <x-badge :s="$hasil->status"/>
          </div>

          @if(filled($hasil->ringkasan))
            <div>
              <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Ringkasan / Catatan Pengantar</span>
              <p class="mt-1 whitespace-pre-line text-sm text-gray-800">{{ $hasil->ringkasan }}</p>
            </div>
          @endif

          @if($hasil->berkas_laporan)
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-200 bg-gray-50 p-3.5">
              <div class="min-w-0">
                <span class="text-sm font-bold text-gray-800 block truncate">
                  📄 {{ $hasil->berkas_laporan_nama ?? basename($hasil->berkas_laporan) }}
                </span>
                <span class="text-xs text-gray-500">
                  Dokumen Laporan Hasil Program (PDF)
                  @if($hasil->formattedLaporanSize()) · {{ $hasil->formattedLaporanSize() }} @endif
                </span>
              </div>

              <div class="flex items-center gap-2">
                <button type="button"
                        @click="openPreview('{{ route('files.show', ['jenis' => 'laporan_hasil', 'id' => $hasil->id]) }}', 'Laporan Hasil Program')"
                        class="btn btn-outline btn-sm">
                  🔎 Pratinjau Modal
                </button>
                <a href="{{ route('files.show', ['jenis' => 'laporan_hasil', 'id' => $hasil->id, 'download' => 1]) }}"
                   class="btn btn-primary btn-sm">
                  ⬇️ Unduh PDF
                </a>
              </div>
            </div>

            <iframe src="{{ route('files.show', ['jenis' => 'laporan_hasil', 'id' => $hasil->id]) }}"
                    class="w-full h-[480px] rounded-xl border border-gray-200 bg-gray-50"></iframe>
          @endif
        </div>
      @else
        <div class="card space-y-5 bg-white">
          <div class="flex items-center justify-between border-b border-gray-100 pb-3">
            <h3 class="font-bold text-gray-800 text-sm">Dokumentasi &amp; Hasil Capaian Acara</h3>
            <x-badge :s="$hasil->status"/>
          </div>

          <div>
            <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Ringkasan Pelaksanaan</span>
            <p class="mt-1 whitespace-pre-line text-sm text-gray-800">{{ $hasil->ringkasan ?: '-' }}</p>
          </div>

          <div>
            <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Capaian Hasil Program</span>
            <p class="mt-1 whitespace-pre-line text-sm text-gray-800">{{ $hasil->capaian_hasil ?: '-' }}</p>
          </div>

          <div>
            <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Kendala &amp; Evaluasi Lapangan</span>
            <p class="mt-1 whitespace-pre-line text-sm text-gray-800">{{ $hasil->kendala ?: 'Tidak ada kendala yang dilaporkan.' }}</p>
          </div>

          @if($hasil->berkas_dokumentasi)
            <div class="pt-3 border-t border-gray-100 flex items-center justify-between">
              <div>
                <span class="text-xs font-semibold text-gray-500 block">Berkas Dokumentasi Lampiran</span>
                <span class="text-xs text-gray-400">Foto / Berkas laporan komprehensif</span>
              </div>

              <button type="button"
                      @click="openPreview('{{ route('files.show', ['jenis' => 'dokumentasi', 'id' => $hasil->id]) }}', 'Dokumentasi Program')"
                      class="btn btn-outline btn-sm">
                📄 Buka Berkas Dokumentasi
              </button>
            </div>
          @endif
        </div>
      @endif

      {{-- Panel Keputusan Verifikasi Admin untuk Laporan Hasil Program --}}
      @if($hasil->status !== 'Draft')
        <form method="POST" action="{{ route('admin.pelaporan.verifikasi', [$event, $hasil]) }}" class="card bg-white space-y-4">
          @csrf
          <input type="hidden" name="_report_jenis" value="hasil_program">
          <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
            <div>
              <h3 class="text-sm font-bold text-gray-800">Keputusan Verifikasi Admin (Laporan Hasil Program)</h3>
              <p class="text-xs text-gray-500">Periksa kesesuaian dokumen PDF LPJ atau capaian program sebelum diteruskan ke Sponsor.</p>
            </div>
            <x-badge :s="$hasil->status"/>
          </div>

          @if($hasil->verified_at)
            <p class="text-xs text-gray-500">
              Keputusan terakhir: <strong>{{ $hasil->status_verifikasi_admin }}</strong> oleh {{ $hasil->verifier?->name ?? 'Admin' }} ({{ $hasil->verified_at->format('d M Y H:i') }})
            </p>
          @endif

          <div class="flex flex-wrap gap-3 text-sm font-semibold">
            <label class="flex items-center gap-2 cursor-pointer rounded-xl border border-emerald-200 bg-emerald-50/60 px-4 py-2.5 hover:bg-emerald-50">
              <input type="radio" name="keputusan" value="Disetujui" required
                     {{ old('_report_jenis') === 'hasil_program' ? (old('keputusan') === 'Disetujui' ? 'checked' : '') : ($hasil->status_verifikasi_admin === 'Disetujui' ? 'checked' : '') }}
                     class="text-brand focus:ring-brand">
              <span class="text-emerald-800">✅ Setujui &amp; Teruskan ke Sponsor</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer rounded-xl border border-rose-200 bg-rose-50/60 px-4 py-2.5 hover:bg-rose-50">
              <input type="radio" name="keputusan" value="Perlu Revisi"
                     {{ old('_report_jenis') === 'hasil_program' ? (old('keputusan') === 'Perlu Revisi' ? 'checked' : '') : ($hasil->status_verifikasi_admin === 'Perlu Revisi' ? 'checked' : '') }}
                     class="text-brand focus:ring-brand">
              <span class="text-rose-800">⚠️ Kembalikan ke Organizer (Perlu Revisi)</span>
            </label>
          </div>
          @if(old('_report_jenis') === 'hasil_program')
            @error('keputusan') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
          @endif

          <div>
            <label class="label">Catatan Pemeriksaan Admin (Wajib diisi jika dikembalikan untuk revisi)</label>
            <textarea name="catatan_admin" rows="3" class="input"
                      placeholder="Tuliskan catatan pemeriksaan atau alasan perbaikan untuk Organizer...">{{ old('_report_jenis') === 'hasil_program' ? old('catatan_admin') : $hasil->catatan_admin }}</textarea>
            @if(old('_report_jenis') === 'hasil_program')
              @error('catatan_admin') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            @endif
          </div>

          <div class="flex justify-end">
            <button type="submit" class="btn btn-primary btn-sm">Simpan Keputusan Hasil Program</button>
          </div>
        </form>
      @endif

    @else
      <div class="card py-12 text-center text-gray-500 bg-white">
        <p class="text-base font-semibold text-gray-700">Laporan Hasil Program Belum Disusun</p>
        <p class="text-xs text-gray-400 mt-1">Pihak penyelenggara (Organizer) belum mengirimkan ringkasan capaian hasil program untuk kegiatan ini.</p>
      </div>
    @endif
  </div>

  {{-- ==================== TAB 3: SPONSOR PENDANA & REKONSILIASI DANA ==================== --}}
  <div x-show="tab === 'sponsor'" class="space-y-6">
    <div class="card overflow-hidden !p-0 bg-white">
      <div class="border-b border-gray-100 bg-gray-50 px-4 py-3">
        <h3 class="font-bold text-gray-800 text-sm">Rekonsiliasi Dana per Sponsor</h3>
        <p class="text-xs text-gray-500">
          Porsi tiap Sponsor dihitung dari nominal komitmen yang diterima. Alokasi pengeluaran adalah estimasi proporsional
          dari total realisasi, sebagai acuan pertanggungjawaban dana bersama.
        </p>
      </div>

      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-100 text-sm">
          <thead class="bg-gray-50 text-xs font-semibold text-gray-600 uppercase">
            <tr>
              <th class="th">No</th>
              <th class="th">Perusahaan Sponsor</th>
              <th class="th">Bentuk Dukungan</th>
              <th class="th text-right">Komitmen</th>
              <th class="th text-right">Porsi</th>
              <th class="th text-right">Dana Terkonfirmasi</th>
              <th class="th text-right">Alokasi Pengeluaran</th>
              <th class="th">Penilaian Pos</th>
              <th class="th text-center">Tanggapan Keuangan</th>
              <th class="th text-center">Tanggapan Hasil</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-gray-100">
            @forelse($sponsorRows as $idx => $r)
              @php
                $revK = $keuangan?->reviews->firstWhere('sponsor_id', $r->sponsor->id);
                $revH = $hasil?->reviews->firstWhere('sponsor_id', $r->sponsor->id);
              @endphp

              <tr>
                <td class="td font-medium text-gray-400">{{ $idx + 1 }}</td>

                <td class="td">
                  <p class="font-semibold text-gray-900">{{ $r->sponsor->nama_perusahaan }}</p>
                  <p class="text-xs text-gray-500">{{ $r->sponsor->user?->name }} · {{ $r->sponsor->kontak }}</p>
                </td>

                <td class="td">{{ $r->bentuk }}</td>
                <td class="td text-right font-bold text-brand">@rp($r->nominal)</td>

                <td class="td text-right">
                  {{ rtrim(rtrim(number_format($r->porsi, 1, ',', '.'), '0'), ',') }}%
                </td>

                <td class="td text-right">
                  @rp($r->terkonfirmasi)
                  @if($r->terkonfirmasi < $r->nominal)
                    <span class="block text-[10px] font-semibold text-amber-700">
                      Kurang @rp($r->nominal - $r->terkonfirmasi)
                    </span>
                  @endif
                </td>

                <td class="td text-right">@rp($r->alokasi)</td>

                <td class="td text-xs">
                  @if($r->item_total === 0)
                    <span class="text-gray-400 italic">Belum ada pos</span>
                  @else
                    <span class="text-emerald-700 font-semibold">{{ $r->item_valid }} valid</span> ·
                    <span class="text-rose-700 font-semibold">{{ $r->item_masalah }} bermasalah</span> ·
                    <span class="text-gray-500">{{ $r->item_belum }} belum</span>
                  @endif
                </td>

                <td class="td text-center">
                  @if($revK)
                    <x-badge :s="$revK->status"/>
                  @else
                    <span class="text-xs text-gray-400 italic">Belum menanggapi</span>
                  @endif
                </td>

                <td class="td text-center">
                  @if($revH)
                    <x-badge :s="$revH->status"/>
                  @else
                    <span class="text-xs text-gray-400 italic">Belum menanggapi</span>
                  @endif
                </td>
              </tr>

            @empty
              <tr>
                <td colspan="10" class="td py-8 text-center text-gray-500">Tidak ada komitmen sponsor yang diterima.</td>
              </tr>
            @endforelse
          </tbody>

          @if($sponsorRows->isNotEmpty())
            <tfoot class="bg-gray-50/80 font-bold text-gray-900 border-t border-gray-200">
              <tr>
                <td colspan="3" class="td text-right">Total:</td>
                <td class="td text-right text-brand">@rp($sponsorRows->sum('nominal'))</td>
                <td class="td text-right">100%</td>
                <td class="td text-right">@rp($danaTerkonfirmasi)</td>
                <td class="td text-right">@rp($keuangan ? $keuangan->totalPengeluaran() : 0)</td>
                <td colspan="3" class="td"></td>
              </tr>
            </tfoot>
          @endif
        </table>
      </div>
    </div>
  </div>

  {{-- Modal In-Page Preview Berkas / Nota --}}
  <div x-show="modalOpen" x-cloak
       class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
    <div @click.outside="modalOpen = false"
         class="relative max-h-[90vh] max-w-4xl w-full rounded-2xl bg-white p-4 shadow-2xl overflow-hidden flex flex-col">
      <div class="flex items-center justify-between border-b border-gray-100 pb-2 mb-3">
        <h4 class="font-bold text-sm text-gray-800" x-text="previewTitle"></h4>
        <button type="button" @click="modalOpen = false"
                class="text-gray-400 hover:text-gray-600 text-xl font-bold">✕</button>
      </div>

      <div class="flex-1 overflow-auto flex items-center justify-center bg-gray-50 rounded-xl p-2 min-h-[350px]">
        <template x-if="previewUrl">
          <iframe :src="previewUrl" class="w-full h-[68vh] rounded-lg border-0"></iframe>
        </template>
      </div>

      <div class="mt-3 flex justify-end gap-2">
        <button type="button" @click="modalOpen = false" class="btn btn-outline btn-sm">Tutup</button>
        <a :href="previewUrl" target="_blank" class="btn btn-primary btn-sm">Buka di Tab Baru ↗</a>
      </div>
    </div>
  </div>
</div>
@endsection
