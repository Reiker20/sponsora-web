@extends('layouts.panel')
@section('title', 'Kelola Laporan - ' . $event->judul)
@section('crumb', 'Laporan Pertanggungjawaban')
@section('heading', $event->judul)
@section('sub', 'Laporan Pertanggungjawaban Pasca-Kegiatan untuk Sponsor')

@section('actions')
  <a href="{{ route('organizer.laporan.index') }}" class="btn btn-outline btn-sm">← Kembali ke Daftar Laporan</a>
@endsection

@section('content')
<div x-data="{
  tab: '{{ ($errors->hasAny(['berkas_laporan', 'ringkasan', 'capaian_hasil', 'kendala', 'dokumentasi', 'metode_pelaporan']) || old('metode_pelaporan')) ? 'hasil' : 'keuangan' }}',
  previewUrl: null,
  previewTitle: '',
  modalOpen: false,
  openPreview(url, title) {
    this.previewUrl = url;
    this.previewTitle = title;
    this.modalOpen = true;
  }
}">
  {{-- Header Info Event --}}
  <div class="card mb-6 grid gap-4 bg-white sm:grid-cols-2 lg:grid-cols-4">
    <div>
      <span class="text-xs text-gray-500">Kategori Event</span>
      <p class="font-bold text-brand">{{ $event->category->nama_kategori }}</p>
    </div>
    <div>
      <span class="text-xs text-gray-500">Tanggal Terlaksana</span>
      <p class="font-bold text-gray-800">{{ ($event->tanggal_selesai ?? $event->tanggal_pelaksanaan)->format('d M Y') }}</p>
    </div>
    <div>
      <span class="text-xs text-gray-500">Batas Waktu Pelaporan</span>
      <p class="font-bold text-amber-700">{{ $event->batas_laporan ? $event->batas_laporan->format('d M Y') : '14 Hari Pasca-Event' }}</p>
    </div>
    <div>
      <span class="text-xs text-gray-500">Total Dana Sponsorship</span>
      <p class="text-lg font-bold text-brand">@rp($event->dana_terkumpul)</p>
    </div>
  </div>

  {{-- Tab Navigasi Laporan --}}
  <div class="mb-6 flex gap-2 border-b border-gray-200 text-sm font-semibold">
    <button type="button" @click="tab = 'keuangan'"
            :class="tab === 'keuangan' ? 'border-brand text-brand border-b-2' : 'text-gray-500 hover:text-gray-700'"
            class="flex items-center gap-2 pb-3 px-3 transition">
      <span>1. Laporan Keuangan Transparan</span>
      @if($keuangan) <x-badge :s="$keuangan->status"/> @endif
    </button>
    <button type="button" @click="tab = 'hasil'"
            :class="tab === 'hasil' ? 'border-brand text-brand border-b-2' : 'text-gray-500 hover:text-gray-700'"
            class="flex items-center gap-2 pb-3 px-3 transition">
      <span>2. Laporan Hasil Program</span>
      @if($hasil) <x-badge :s="$hasil->status"/> @endif
    </button>
  </div>

  {{-- ==================== TAB 1: LAPORAN KEUANGAN ==================== --}}
  <div x-show="tab === 'keuangan'" class="space-y-6">
    @if($keuangan && $keuangan->isPendingAdmin())
      <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900 space-y-1">
        <p class="font-bold text-sm">⏳ Menunggu Verifikasi Admin Sponsora</p>
        <p>Laporan keuangan Anda sedang diperiksa oleh Admin (kelengkapan bukti nota &amp; rincian pengeluaran) dan akan diteruskan otomatis ke Sponsor setelah disetujui.</p>
      </div>
    @elseif($keuangan && $keuangan->isRejectedByAdmin())
      <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-900 space-y-1.5">
        <p class="font-bold text-sm">⚠️ Admin Meminta Perbaikan Laporan Keuangan</p>
        @if($keuangan->catatan_admin)
          <p class="rounded-xl border border-rose-200 bg-white p-3 text-sm text-gray-800">{{ $keuangan->catatan_admin }}</p>
        @endif
        <p class="text-[11px] text-rose-700">
          Diperiksa oleh {{ $keuangan->verifier?->name ?? 'Admin' }}
          @if($keuangan->verified_at) · {{ $keuangan->verified_at->format('d M Y H:i') }} @endif
        </p>
      </div>
    @endif

    {{-- Catatan Revisi dari Sponsor (Jika Ada) --}}
    @if($keuangan && $keuangan->status === 'Perlu Revisi')
      <div class="rounded-2xl border border-orange-200 bg-orange-50 p-4 text-xs text-orange-800 space-y-2">
        <p class="font-bold text-sm">Catatan Perbaikan dari Sponsor:</p>
        @foreach($keuangan->reviews->where('status', 'Perlu Revisi') as $rev)
          <div class="rounded-xl border border-orange-200 bg-white p-3">
            <span class="font-bold text-gray-800">{{ $rev->sponsor->nama_perusahaan }}:</span>
            <p class="mt-1 text-gray-700">{{ $rev->catatan }}</p>
          </div>
        @endforeach
      </div>
    @endif

    {{-- SCRUM-76: Catatan Pemeriksaan Nota dari Admin --}}
    @php
      $itemAdminFlag = $keuangan
          ? $keuangan->items->filter->isFlaggedByAdmin()
          : collect();
    @endphp

    @if($itemAdminFlag->isNotEmpty())
      <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800 space-y-2 mb-4">
        <p class="font-bold text-sm">
          Admin menemukan {{ $itemAdminFlag->count() }} pos yang perlu diperbaiki:
        </p>
        @foreach($itemAdminFlag as $it)
          <div class="rounded-xl border border-rose-200 bg-white p-3">
            <span class="font-bold text-gray-800">{{ $it->uraian }}</span>
            <span class="ml-1 rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold">
              {{ $it->status_admin }}
            </span>
            @if($it->catatan_admin)
              <p class="mt-1 text-gray-700">{{ $it->catatan_admin }}</p>
            @endif
          </div>
        @endforeach
      </div>
    @endif

    @php
      $isKeuanganEditable = ! $keuangan || $keuangan->isEditable();
      $danaTerkumpul = (float) $event->dana_terkumpul;

      $oldItems = old('items');
      if (is_array($oldItems) && count($oldItems) > 0) {
          $initialRows = array_map(function ($item) use ($keuangan) {
              $itemId = !empty($item['id']) ? (int) $item['id'] : null;
              $existingItem = $itemId && $keuangan ? $keuangan->items->firstWhere('id', $itemId) : null;
              $reviews = $existingItem ? $existingItem->reviews->map(fn ($r) => [
                  'sponsor_nama' => $r->sponsor?->nama_perusahaan ?? 'Sponsor',
                  'status' => $r->status,
                  'catatan' => $r->catatan,
              ])->values()->all() : [];

              return [
                  'uraian' => $item['uraian'] ?? '',
                  'nominal' => \App\Support\Money::input($item['nominal'] ?? ''),
                  'bukti_lama' => $item['bukti_lama'] ?? null,
                  'id' => $itemId,
                  'admin_status' => $existingItem?->status_admin,
                  'admin_catatan' => $existingItem?->catatan_admin,
                  'reviews' => $reviews,
              ];
          }, array_values($oldItems));
      } elseif ($rows->isNotEmpty()) {
          // SCRUM-76: sertakan hasil pemeriksaan Admin pada setiap baris.
          // Lookup dari relasi item agar tetap berfungsi meskipun controller belum
          // menambahkan admin_status dan admin_catatan ke $rows.
          $initialRows = $rows->map(function ($row) use ($keuangan) {
              $existingItem = !empty($row['id']) && $keuangan
                  ? $keuangan->items->firstWhere('id', $row['id'])
                  : null;

              return array_merge($row, [
                  'admin_status' => $existingItem?->status_admin,
                  'admin_catatan' => $existingItem?->catatan_admin,
              ]);
          })->toArray();
      } else {
          $initialRows = [[
              'uraian' => '',
              'nominal' => '',
              'bukti_lama' => null,
              'id' => null,
              'admin_status' => null,
              'admin_catatan' => null,
              'reviews' => [],
          ]];
      }
    @endphp

    {{-- Form Laporan Keuangan dengan Alpine.js untuk Kalkulasi Otomatis --}}
    <div x-data="{
      danaMasuk: {{ $danaTerkumpul }},
      rows: {{ json_encode($initialRows) }},
      tambahBaris() {
        this.rows.push({
          uraian: '',
          nominal: '',
          bukti_lama: null,
          id: null,
          admin_status: null,
          admin_catatan: null,
          reviews: []
        });
      },
      hapusBaris(idx) {
        if (this.rows.length > 1) {
          this.rows.splice(idx, 1);
        }
      },
      hasActionableReview(row) {
        return (Array.isArray(row.reviews) &&
          row.reviews.some(r => r.status === 'Perlu Revisi' || r.status === 'Kurang Bukti'))
          || row.admin_status === 'Perlu Revisi'
          || row.admin_status === 'Kurang Bukti';
      },
      totalPengeluaran() {
        return this.rows.reduce((acc, row) => acc + Money.parse(row.nominal), 0);
      },
      sisaDana() {
        return this.danaMasuk - this.totalPengeluaran();
      },
      formatRupiah(num) {
        return Money.rupiah(num);
      }
    }">
      {{-- 3 Kartu Ringkasan Realokasi Dana --}}
      <div class="grid gap-4 sm:grid-cols-3 mb-6">
        <div class="card bg-brand-50/50 border border-brand/10">
          <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Dana Masuk</span>
          <p class="text-2xl font-bold text-brand mt-1" x-text="formatRupiah(danaMasuk)"></p>
          <span class="text-[11px] text-gray-500 mt-1 block">Akumulasi komitmen sponsor diterima</span>
        </div>

        <div class="card bg-white border border-gray-100">
          <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Pengeluaran Aktual</span>
          <p class="text-2xl font-bold text-gray-800 mt-1" x-text="formatRupiah(totalPengeluaran())"></p>
          <span class="text-[11px] text-gray-500 mt-1 block">Penjumlahan seluruh pos nota di bawah</span>
        </div>

        <div class="card border" :class="sisaDana() >= 0 ? 'bg-emerald-50/50 border-emerald-200' : 'bg-red-50/50 border-red-200'">
          <span class="text-xs font-semibold uppercase tracking-wider" :class="sisaDana() >= 0 ? 'text-emerald-700' : 'text-red-700'">
            <span x-text="sisaDana() >= 0 ? 'Sisa Dana (Surplus)' : 'Defisit Dana (Kurang)'"></span>
          </span>
          <p class="text-2xl font-bold mt-1" :class="sisaDana() >= 0 ? 'text-emerald-700' : 'text-red-700'"
             x-text="formatRupiah(Math.abs(sisaDana()))"></p>
          <span class="text-[11px] mt-1 block" :class="sisaDana() >= 0 ? 'text-emerald-600' : 'text-red-600'">
            <template x-if="sisaDana() > 0"><span>Sisa dana aman / surplus</span></template>
            <template x-if="sisaDana() < 0"><span>Defisit ditanggung kas panitia</span></template>
            <template x-if="sisaDana() === 0"><span>Pengeluaran tepat seimbang</span></template>
          </span>
        </div>
      </div>

      {{-- Formulir / Tabel Baris Pengeluaran --}}
      @if($isKeuanganEditable)
        <form method="POST" action="{{ route('organizer.laporan.keuangan', $event) }}" enctype="multipart/form-data" class="space-y-6">
          @csrf
          <div class="card overflow-hidden !p-0">
            <div class="border-b border-gray-100 bg-gray-50/80 px-4 py-3 flex items-center justify-between">
              <div>
                <h3 class="font-bold text-gray-800 text-sm">Rincian Pos Pengeluaran &amp; Bukti Nota</h3>
                <p class="text-xs text-gray-500">Wajib sertakan uraian dana keluar, nominal, dan bukti nota/kwitansi pengalokasian dana. Nota dapat diunggah sebagai <b>foto (JPG/JPEG/PNG)</b> atau <b>berkas PDF</b>, maksimal 5 MB per nota.</p>
              </div>
              <button type="button" @click="tambahBaris()" class="btn btn-outline btn-sm">
                + Tambah Pos Pengeluaran
              </button>
            </div>

            <div class="p-4 space-y-3">
              <template x-for="(row, idx) in rows" :key="row.id ? 'item-' + row.id : 'row-' + idx">
                <div class="rounded-xl border p-3.5 shadow-sm space-y-3 transition"
                     :class="hasActionableReview(row) ? 'border-amber-300 bg-amber-50/20 ring-1 ring-amber-200' : 'border-gray-200 bg-white'">

                  {{-- Pemeriksaan Admin per Item (SCRUM-76) --}}
                  <template x-if="row.admin_status && row.admin_status !== 'Belum Diperiksa'">
                    <div class="flex flex-wrap items-center gap-2 rounded-lg border px-3 py-1.5 text-xs"
                         :class="row.admin_status === 'Valid'
                           ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                           : (row.admin_status === 'Kurang Bukti'
                             ? 'border-amber-200 bg-amber-50 text-amber-800'
                             : 'border-rose-200 bg-rose-50 text-rose-800')">
                      <span class="font-bold text-gray-800">Admin:</span>
                      <span class="font-bold"
                            x-text="row.admin_status === 'Valid'
                              ? '✅ Valid'
                              : (row.admin_status === 'Kurang Bukti'
                                ? '⚠️ Kurang Bukti'
                                : '❌ Perlu Revisi')">
                      </span>
                      <template x-if="row.admin_catatan">
                        <span class="italic text-gray-700" x-text="'“' + row.admin_catatan + '”'"></span>
                      </template>
                    </div>
                  </template>

                  {{-- Evaluasi Sponsor per Item (Jika Ada Catatan Review) --}}
                  <template x-if="row.reviews && row.reviews.length > 0">
                    <div class="space-y-1.5 pb-2.5 border-b border-gray-100">
                      <div class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Tanggapan Sponsor pada Pos Ini:</div>
                      <template x-for="(rev, rIdx) in row.reviews" :key="rIdx">
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg px-3 py-1.5 text-xs"
                             :class="{
                               'bg-rose-50 text-rose-800 border border-rose-200': rev.status === 'Perlu Revisi',
                               'bg-amber-50 text-amber-800 border border-amber-200': rev.status === 'Kurang Bukti',
                               'bg-emerald-50 text-emerald-800 border border-emerald-200': rev.status === 'Valid'
                             }">
                          <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-bold text-gray-800" x-text="rev.sponsor_nama + ':'"></span>
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold"
                                  :class="{
                                    'bg-rose-200/70 text-rose-900': rev.status === 'Perlu Revisi',
                                    'bg-amber-200/70 text-amber-900': rev.status === 'Kurang Bukti',
                                    'bg-emerald-200/70 text-emerald-900': rev.status === 'Valid'
                                  }"
                                  x-text="rev.status === 'Valid' ? '✅ Valid' : (rev.status === 'Kurang Bukti' ? '⚠️ Kurang Bukti' : '❌ Perlu Revisi')">
                            </span>
                            <template x-if="rev.catatan">
                              <span class="italic text-gray-700 font-medium ml-1" x-text="'“' + rev.catatan + '”'"></span>
                            </template>
                          </div>
                          <template x-if="rev.status !== 'Valid'">
                            <span class="text-[10px] font-semibold text-amber-700 bg-amber-100/70 rounded px-1.5 py-0.5">
                              Perlu Diperbaiki
                            </span>
                          </template>
                        </div>
                      </template>
                    </div>
                  </template>

                  <div class="grid gap-3 sm:grid-cols-12 items-start">
                    {{-- Pos Pengeluaran --}}
                    <div class="sm:col-span-5">
                      <label class="label">Pos / Uraian Pengeluaran *</label>
                      <input type="text" :name="'items[' + idx + '][uraian]'" x-model="row.uraian" required
                             placeholder="Contoh: Konsumsi 50 Relawan & Panitia" class="input">
                      <input type="hidden" :name="'items[' + idx + '][bukti_lama]'" :value="row.bukti_lama">
                      <input type="hidden" :name="'items[' + idx + '][id]'" :value="row.id">
                    </div>

                    {{-- Nominal --}}
                    <div class="sm:col-span-3">
                      <label class="label">Nominal Aktual (Rp) *</label>
                      <input type="text" inputmode="decimal" data-money autocomplete="off" :name="'items[' + idx + '][nominal]'" x-model="row.nominal" required
                             placeholder="Contoh: 1.500.000 atau 1.500.000,50" class="input">
                    </div>

                    {{-- Unggah Bukti Nota / Foto --}}
                    <div class="sm:col-span-3">
                      <label class="label">
                        Bukti Foto / Nota *
                        <template x-if="hasActionableReview(row)">
                          <span class="text-[11px] font-normal text-amber-600 block">(Unggah nota baru jika diminta revisi)</span>
                        </template>
                      </label>
                      <input type="file" :name="'items[' + idx + '][bukti]'" accept="image/jpeg,image/png,application/pdf"
                             class="input !p-1.5 text-xs">
                      <p class="mt-1 text-[11px] text-gray-500">Format nota: JPG, JPEG, PNG, atau PDF (maks 5 MB).</p>
                      <template x-if="row.bukti_lama && row.id">
                        <div class="mt-1 flex items-center gap-1.5">
                          <button type="button" @click="openPreview('/berkas/bukti/' + row.id, row.uraian)"
                                  class="text-[11px] font-semibold text-brand underline">
                            📄 Lihat Bukti Tersimpan
                          </button>
                        </div>
                      </template>
                    </div>

                    {{-- Tombol Hapus Baris --}}
                    <div class="sm:col-span-1 pt-6 text-right">
                      <button type="button" @click="hapusBaris(idx)" :disabled="rows.length <= 1"
                              class="text-red-500 hover:text-red-700 disabled:opacity-30 p-2 text-sm" title="Hapus Pos">
                        ✕
                      </button>
                    </div>
                  </div>
                </div>
              </template>
            </div>

            {{-- Footer Tabel --}}
            <div class="border-t border-gray-100 bg-gray-50/50 p-4 flex flex-wrap items-center justify-between gap-3">
              <button type="button" @click="tambahBaris()" class="btn btn-outline btn-sm">
                + Tambah Pos Pengeluaran
              </button>

              <div class="flex items-center gap-2">
                <button type="submit" name="aksi" value="draft" class="btn btn-outline btn-sm">
                  Simpan Draft
                </button>
                <button type="submit" name="aksi" value="kirim" class="btn btn-primary btn-sm"
                        data-confirm-kicker="Laporan Keuangan"
                        data-confirm-title="Ajukan Verifikasi Admin untuk Laporan Keuangan?"
                        data-confirm="Laporan keuangan beserta seluruh bukti nota akan diperiksa oleh Admin Sponsora terlebih dahulu sebelum diteruskan ke Sponsor."
                        data-confirm-sponsor-label="Kegiatan"
                        data-confirm-sponsor="{{ $event->judul }}"
                        data-confirm-btn="Ya, Ajukan Verifikasi"
                        data-confirm-variant="primary">
                  Ajukan Verifikasi Admin →
                </button>
              </div>
            </div>
          </div>
        </form>
      @else
        {{-- Tampilan Read-Only jika Laporan Sudah Dikirim / Diterima --}}
        <div class="card overflow-hidden !p-0">
          <div class="border-b border-gray-100 bg-gray-50 px-4 py-3 flex items-center justify-between">
            <h3 class="font-bold text-gray-800 text-sm">Daftar Pengeluaran Terkirim</h3>
            <x-badge :s="$keuangan->status"/>
          </div>

          <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 text-sm">
              <thead class="bg-gray-50 text-xs font-semibold text-gray-600 uppercase">
                <tr>
                  <th class="th">No</th>
                  <th class="th">Pos / Uraian Pengeluaran</th>
                  <th class="th text-right">Nominal</th>
                  <th class="th text-center">Bukti Nota / Kwitansi</th>
                  <th class="th">Evaluasi Sponsor per Item</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100">
                @foreach($keuangan->items as $idx => $item)
                  <tr>
                    <td class="td font-medium text-gray-400">{{ $idx + 1 }}</td>
                    <td class="td font-semibold text-gray-900">{{ $item->uraian }}</td>
                    <td class="td text-right font-bold text-brand">@rp($item->nominal)</td>
                    <td class="td text-center">
                      @if($item->bukti_berkas)
                        <button type="button" @click="openPreview('{{ $item->buktiUrl() }}', '{{ addslashes($item->uraian) }}')"
                                class="btn btn-outline btn-sm !py-1 text-xs">
                          🔎 Lihat Nota
                        </button>
                      @else
                        <span class="text-xs text-gray-400">Tidak ada berkas</span>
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
                        <span class="text-xs text-gray-400 italic">Belum ada evaluasi</span>
                      @endif

                      {{-- SCRUM-76: hasil pemeriksaan Admin pada tabel read-only --}}
                      @if($item->isCheckedByAdmin())
                        <div class="mt-2 flex flex-wrap items-center gap-1.5 text-xs">
                          <span class="font-semibold text-gray-700">Admin:</span>
                          <span class="rounded-full px-2 py-0.5 text-[10px] font-bold
                            {{ $item->status_admin === 'Valid'
                              ? 'bg-emerald-100 text-emerald-800'
                              : ($item->status_admin === 'Kurang Bukti'
                                ? 'bg-amber-100 text-amber-800'
                                : 'bg-rose-100 text-rose-800') }}">
                            {{ $item->status_admin }}
                          </span>
                          @if($item->catatan_admin)
                            <span class="text-[11px] italic text-gray-600">
                              "{{ $item->catatan_admin }}"
                            </span>
                          @endif
                        </div>
                      @endif
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      @endif
    </div>
  </div>

  {{-- ==================== TAB 2: LAPORAN HASIL PROGRAM ==================== --}}
  <div x-show="tab === 'hasil'" class="space-y-6">
    @php
      $isHasilEditable = ! $hasil || $hasil->isEditable();
    @endphp

    @if($hasil && $hasil->isPendingAdmin())
      <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900 space-y-1">
        <p class="font-bold text-sm">⏳ Menunggu Verifikasi Admin Sponsora</p>
        <p>Laporan hasil program Anda sedang diperiksa oleh Admin dan akan diteruskan otomatis ke Sponsor setelah disetujui.</p>
      </div>
    @elseif($hasil && $hasil->isRejectedByAdmin())
      <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-900 space-y-1.5">
        <p class="font-bold text-sm">⚠️ Admin Meminta Perbaikan Laporan Hasil Program</p>
        @if($hasil->catatan_admin)
          <p class="rounded-xl border border-rose-200 bg-white p-3 text-sm text-gray-800">{{ $hasil->catatan_admin }}</p>
        @endif
        <p class="text-[11px] text-rose-700">
          Diperiksa oleh {{ $hasil->verifier?->name ?? 'Admin' }}
          @if($hasil->verified_at) · {{ $hasil->verified_at->format('d M Y H:i') }} @endif
        </p>
      </div>
    @endif

    {{-- Catatan revisi dan tanggapan Sponsor untuk laporan hasil program --}}
    @if($hasil && $hasil->reviews->isNotEmpty())
      @if($hasil->status === 'Perlu Revisi')
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
          <p class="font-bold">Sponsor meminta revisi laporan hasil program:</p>
          <ul class="mt-2 list-disc space-y-1 pl-5">
            @foreach($hasil->reviews->where('status', 'Perlu Revisi') as $rev)
              <li><b>{{ $rev->sponsor?->nama_perusahaan ?? 'Sponsor' }}:</b> {{ $rev->catatan }}</li>
            @endforeach
          </ul>
          <p class="mt-2 text-xs">Perbaiki laporan di bawah, lalu kirim ulang ke Sponsor.</p>
        </div>
      @endif
      <div class="card">
        <h3 class="text-sm font-bold text-gray-800">Tanggapan Sponsor</h3>
        <div class="mt-3 divide-y divide-gray-100 text-sm">
          @foreach($hasil->reviews as $rev)
            <div class="flex flex-wrap items-center gap-2 py-2">
              <span class="font-semibold">{{ $rev->sponsor?->nama_perusahaan ?? 'Sponsor' }}</span>
              <x-badge :s="$rev->status"/>
              @if($rev->catatan)<span class="italic text-gray-600">“{{ $rev->catatan }}”</span>@endif
              <span class="ml-auto text-xs text-gray-400">{{ $rev->tanggal_tanggapan?->format('d M Y') }}</span>
            </div>
          @endforeach
        </div>
      </div>
    @endif

    @if($isHasilEditable)
      @php
        $initialMetode = old('metode_pelaporan', ($hasil && ($hasil->metode_pelaporan === 'dokumen' || filled($hasil->berkas_laporan)))
            ? 'dokumen'
            : ($hasil && (filled($hasil->ringkasan) || filled($hasil->capaian_hasil) || filled($hasil->berkas_dokumentasi))
                ? 'form'
                : 'dokumen'));
      @endphp
      <form method="POST" action="{{ route('organizer.laporan.hasil', $event) }}" enctype="multipart/form-data"
            x-data="{ metode: '{{ $initialMetode }}' }" class="card space-y-5">
        @csrf
        <input type="hidden" name="metode_pelaporan" :value="metode">

        {{-- Pilihan Metode Pelaporan --}}
        <div class="rounded-xl border border-gray-200 bg-gray-50/80 p-3 space-y-2">
          <p class="text-xs font-semibold text-gray-600">Pilih Metode Penyampaian Laporan Hasil Program:</p>
          <div class="grid gap-2 sm:grid-cols-2">
            <button type="button" @click="metode = 'dokumen'"
                    :class="metode === 'dokumen'
                      ? 'border-brand bg-white text-brand ring-1 ring-brand shadow-sm'
                      : 'border-gray-200 bg-white/60 text-gray-600 hover:bg-white'"
                    class="flex items-start gap-2.5 rounded-xl border px-3.5 py-2.5 text-left transition">
              <span class="text-base leading-none mt-0.5">📄</span>
              <div>
                <span class="block text-sm font-bold">Unggah Dokumen Laporan (PDF)</span>
                <span class="block text-[11px] font-normal opacity-80">Cocok jika panitia sudah memiliki file LPJ/Laporan PDF utuh (maks. 10 MB).</span>
              </div>
            </button>
            <button type="button" @click="metode = 'form'"
                    :class="metode === 'form'
                      ? 'border-brand bg-white text-brand ring-1 ring-brand shadow-sm'
                      : 'border-gray-200 bg-white/60 text-gray-600 hover:bg-white'"
                    class="flex items-start gap-2.5 rounded-xl border px-3.5 py-2.5 text-left transition">
              <span class="text-base leading-none mt-0.5">✍️</span>
              <div>
                <span class="block text-sm font-bold">Tulis Langsung di Form Web</span>
                <span class="block text-[11px] font-normal opacity-80">Isi ringkasan pelaksanaan, capaian hasil, dan kendala langsung di portal.</span>
              </div>
            </button>
          </div>
        </div>

        {{-- MODE 1: UNGGAH DOKUMEN PDF --}}
        <div x-show="metode === 'dokumen'" x-cloak class="space-y-4">
          <div class="rounded-xl border border-dashed border-brand/30 bg-brand-50/30 p-4 space-y-3">
            <div>
              <label class="label">Dokumen Laporan Hasil Program / LPJ (PDF, maks 10 MB) *</label>
              <p class="text-xs text-gray-500">Unggah dokumen LPJ atau laporan hasil kegiatan lengkap dalam format PDF. Sponsor dapat langsung membaca dan mengunduh dokumen ini.</p>
            </div>

            @if($hasil?->berkas_laporan)
              <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-white px-3.5 py-2.5">
                <div class="min-w-0">
                  <p class="text-xs font-bold text-emerald-800 truncate">
                    ✅ {{ $hasil->berkas_laporan_nama ?? basename($hasil->berkas_laporan) }}
                  </p>
                  <p class="text-[11px] text-gray-500">
                    Berkas tersimpan
                    @if($hasil->formattedLaporanSize()) · {{ $hasil->formattedLaporanSize() }} @endif
                  </p>
                </div>
                <div class="flex items-center gap-2">
                  <button type="button"
                          @click="openPreview('{{ route('files.show', ['jenis' => 'laporan_hasil', 'id' => $hasil->id]) }}', 'Laporan Hasil Program')"
                          class="btn btn-outline btn-sm !py-1 text-xs">
                    🔎 Pratinjau PDF
                  </button>
                  <a href="{{ route('files.show', ['jenis' => 'laporan_hasil', 'id' => $hasil->id, 'download' => 1]) }}"
                     class="btn btn-outline btn-sm !py-1 text-xs">
                    ⬇️ Unduh PDF
                  </a>
                </div>
              </div>
            @endif

            <input type="file" name="berkas_laporan" accept="application/pdf"
                   :disabled="metode !== 'dokumen'" class="input !p-2 text-xs bg-white">
            @error('berkas_laporan') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
          </div>

          <div>
            <label class="label">Catatan / Ringkasan Pengantar untuk Sponsor (Opsional)</label>
            <textarea name="ringkasan" rows="3" :disabled="metode !== 'dokumen'" class="input"
                      placeholder="Tambahkan pengantar singkat atau poin highlight untuk Sponsor jika diperlukan...">{{ old('ringkasan', $hasil?->ringkasan) }}</textarea>
            @error('ringkasan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
          </div>
        </div>

        {{-- MODE 2: TULIS LANGSUNG DI FORM WEB --}}
        <div x-show="metode === 'form'" x-cloak class="space-y-4">
          <div>
            <label class="label">Ringkasan Pelaksanaan Program *</label>
            <textarea name="ringkasan" rows="4" :disabled="metode !== 'form'" class="input"
                      placeholder="Jelaskan secara garis besar bagaimana kegiatan berlangsung...">{{ old('ringkasan', $hasil?->ringkasan) }}</textarea>
            @error('ringkasan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
          </div>

          <div>
            <label class="label">Capaian Hasil &amp; Dampak Positif *</label>
            <textarea name="capaian_hasil" rows="4" :disabled="metode !== 'form'" class="input"
                      placeholder="Uraikan jumlah penerima manfaat, target output yang tercapai...">{{ old('capaian_hasil', $hasil?->capaian_hasil) }}</textarea>
            @error('capaian_hasil') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
          </div>

          <div>
            <label class="label">Evaluasi &amp; Kendala Lapangan (Opsional)</label>
            <textarea name="kendala" rows="3" :disabled="metode !== 'form'" class="input"
                      placeholder="Catatan kendala yang dialami serta solusinya...">{{ old('kendala', $hasil?->kendala) }}</textarea>
            @error('kendala') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
          </div>

          <div>
            <label class="label">Unggah Berkas Dokumentasi Program (PDF/JPG/PNG maks 5 MB)</label>
            @if($hasil?->berkas_dokumentasi)
              <div class="mb-2">
                <button type="button" @click="openPreview('{{ route('files.show', ['jenis' => 'dokumentasi', 'id' => $hasil->id]) }}', 'Dokumentasi Program')"
                        class="text-xs font-semibold text-brand underline">
                  📄 Lihat Berkas Dokumentasi Tersimpan
                </button>
              </div>
            @endif
            <input type="file" name="dokumentasi" accept="image/jpeg,image/png,application/pdf"
                   :disabled="metode !== 'form'" class="input !p-2 text-xs">
            @error('dokumentasi') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
          </div>
        </div>

        <div class="pt-4 border-t border-gray-100 flex justify-end gap-2">
          <button type="submit" name="aksi" value="draft" class="btn btn-outline btn-sm">Simpan Draft</button>
          <button type="submit" name="aksi" value="kirim" class="btn btn-primary btn-sm"
                  data-confirm-kicker="Laporan Hasil Program"
                  data-confirm-title="Ajukan Verifikasi Admin untuk Laporan Hasil?"
                  data-confirm="Laporan hasil program dan dokumentasi kegiatan akan diperiksa oleh Admin Sponsora terlebih dahulu sebelum diteruskan ke Sponsor."
                  data-confirm-sponsor-label="Kegiatan"
                  data-confirm-sponsor="{{ $event->judul }}"
                  data-confirm-btn="Ya, Ajukan Verifikasi"
                  data-confirm-variant="primary">
            Ajukan Verifikasi Admin →
          </button>
        </div>
      </form>
    @else
      @if($hasil->isDocumentMode())
        <div class="card space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
            <div class="flex items-center gap-2">
              <h3 class="font-bold text-gray-800">Laporan Hasil Program</h3>
              <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand">Dokumen PDF</span>
            </div>
            <x-badge :s="$hasil->status"/>
          </div>

          @if(filled($hasil->ringkasan))
            <div>
              <span class="text-xs font-semibold text-gray-500">Catatan / Ringkasan Pengantar:</span>
              <p class="mt-1 text-sm text-gray-800 whitespace-pre-line">{{ $hasil->ringkasan }}</p>
            </div>
          @endif

          @if($hasil->berkas_laporan)
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-200 bg-gray-50 p-3.5">
              <div class="min-w-0">
                <p class="text-sm font-bold text-gray-800 truncate">
                  📄 {{ $hasil->berkas_laporan_nama ?? basename($hasil->berkas_laporan) }}
                </p>
                <p class="text-xs text-gray-500">
                  Dokumen Laporan Hasil Program (PDF)
                  @if($hasil->formattedLaporanSize()) · {{ $hasil->formattedLaporanSize() }} @endif
                </p>
              </div>
              <div class="flex items-center gap-2">
                <button type="button"
                        @click="openPreview('{{ route('files.show', ['jenis' => 'laporan_hasil', 'id' => $hasil->id]) }}', 'Laporan Hasil Program')"
                        class="btn btn-outline btn-sm">
                  🔎 Pratinjau Layar Penuh
                </button>
                <a href="{{ route('files.show', ['jenis' => 'laporan_hasil', 'id' => $hasil->id, 'download' => 1]) }}"
                   class="btn btn-primary btn-sm">
                  ⬇️ Unduh PDF
                </a>
              </div>
            </div>

            <iframe src="{{ route('files.show', ['jenis' => 'laporan_hasil', 'id' => $hasil->id]) }}"
                    class="w-full h-[520px] rounded-xl border border-gray-200 bg-gray-50"></iframe>
          @endif
        </div>
      @else
        <div class="card space-y-4">
          <div class="flex items-center justify-between border-b border-gray-100 pb-3">
            <h3 class="font-bold text-gray-800">Laporan Hasil Program</h3>
            <x-badge :s="$hasil->status"/>
          </div>
          <div>
            <span class="text-xs font-semibold text-gray-500">Ringkasan Pelaksanaan:</span>
            <p class="mt-1 text-sm text-gray-800 whitespace-pre-line">{{ $hasil->ringkasan }}</p>
          </div>
          <div>
            <span class="text-xs font-semibold text-gray-500">Capaian Hasil:</span>
            <p class="mt-1 text-sm text-gray-800 whitespace-pre-line">{{ $hasil->capaian_hasil }}</p>
          </div>
          @if($hasil->kendala)
            <div>
              <span class="text-xs font-semibold text-gray-500">Kendala Lapangan:</span>
              <p class="mt-1 text-sm text-gray-800 whitespace-pre-line">{{ $hasil->kendala }}</p>
            </div>
          @endif
          @if($hasil->berkas_dokumentasi)
            <div class="pt-2">
              <button type="button" @click="openPreview('{{ route('files.show', ['jenis' => 'dokumentasi', 'id' => $hasil->id]) }}', 'Dokumentasi Program')"
                      class="btn btn-outline btn-sm">
                📄 Buka Berkas Dokumentasi
              </button>
            </div>
          @endif
        </div>
      @endif
    @endif
  </div>

  {{-- Modal Pratinjau Bukti Foto / Nota --}}
  <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
    <div @click.outside="modalOpen = false" class="relative max-h-[90vh] max-w-3xl w-full rounded-2xl bg-white p-4 shadow-2xl overflow-hidden flex flex-col">
      <div class="flex items-center justify-between border-b border-gray-100 pb-2 mb-3">
        <h4 class="font-bold text-sm text-gray-800" x-text="previewTitle"></h4>
        <button type="button" @click="modalOpen = false" class="text-gray-400 hover:text-gray-600 text-xl font-bold">✕</button>
      </div>
      <div class="flex-1 overflow-auto flex items-center justify-center bg-gray-50 rounded-xl p-2 min-h-[300px]">
        <template x-if="previewUrl">
          <iframe :src="previewUrl" class="w-full h-[65vh] rounded-lg border-0"></iframe>
        </template>
      </div>
      <div class="mt-3 flex justify-end">
        <a :href="previewUrl" target="_blank" class="btn btn-outline btn-sm">Buka di Tab Baru ↗</a>
      </div>
    </div>
  </div>
</div>
@endsection