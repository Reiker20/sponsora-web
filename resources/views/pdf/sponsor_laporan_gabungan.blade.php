@php
  $rp = fn (int|float $nominal): string => 'Rp ' . \App\Support\Money::number((float) $nominal);
  $badgeClass = function (?string $status): string {
      return match ($status) {
          'Diterima', 'Valid', 'Surplus', 'Seimbang', 'Selesai' => 'badge-success',
          'Perlu Revisi', 'Kurang Bukti', 'Defisit' => 'badge-warning',
          'Dikirim', 'Terverifikasi', 'Terlaksana', 'Dilaporkan' => 'badge-info',
          default => 'badge-muted',
      };
  };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>{{ $documentNumber }} — {{ $event->judul }}</title>
  <style>
    @page {
      margin: 16mm 16mm 22mm 16mm;
    }

    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      padding: 0;
      font-family: 'DejaVu Sans', sans-serif;
      font-size: 9.5pt;
      line-height: 1.48;
      color: #1F2937;
      background: #FFFFFF;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    .kop-wrapper {
      background-color: #17402F;
      color: #FFFFFF;
      border-radius: 6px;
      overflow: hidden;
      margin-bottom: 4px;
    }

    .kop-table td {
      padding: 14px 16px;
      vertical-align: middle;
    }

    .logo-box {
      display: inline-block;
      background: #FFFFFF;
      border-radius: 6px;
      padding: 5px 8px;
      vertical-align: middle;
    }

    .logo-box img {
      height: 36px;
      width: auto;
      display: block;
    }

    .kop-kicker {
      font-size: 7.5pt;
      font-weight: bold;
      letter-spacing: 1px;
      color: #C6E04A;
      text-transform: uppercase;
      margin: 0 0 2px 0;
    }

    .kop-title {
      font-size: 13.5pt;
      font-weight: bold;
      color: #FFFFFF;
      margin: 0;
      line-height: 1.25;
    }

    .kop-subtitle {
      font-size: 8.5pt;
      color: #DCE8DF;
      margin: 2px 0 0 0;
    }

    .doc-meta-box {
      text-align: right;
      border-left: 1px solid #2A5C46;
      padding-left: 14px;
    }

    .doc-meta-label {
      font-size: 7pt;
      color: #C6E04A;
      text-transform: uppercase;
      letter-spacing: 0.6px;
    }

    .doc-meta-value {
      font-size: 9.5pt;
      font-weight: bold;
      color: #FFFFFF;
      margin-bottom: 5px;
    }

    .doc-meta-date {
      font-size: 8pt;
      color: #E5EFE8;
    }

    .accent-bar {
      height: 4px;
      background-color: #C6E04A;
      border-radius: 2px;
      margin-bottom: 14px;
    }

    .box-card {
      border: 1px solid #DCE8DF;
      border-radius: 6px;
      margin-bottom: 12px;
      background-color: #FFFFFF;
    }

    .box-header {
      background-color: #EDF3EE;
      padding: 7px 12px;
      border-bottom: 1px solid #DCE8DF;
      font-size: 8.5pt;
      font-weight: bold;
      color: #17402F;
      text-transform: uppercase;
      letter-spacing: 0.4px;
    }

    .identity-table td {
      padding: 6px 10px;
      vertical-align: top;
      font-size: 8.8pt;
    }

    .label-muted {
      font-size: 7.5pt;
      color: #6B7280;
      text-transform: uppercase;
      letter-spacing: 0.3px;
      display: block;
      margin-bottom: 1px;
    }

    .value-strong {
      font-weight: bold;
      color: #111827;
    }

    .value-brand {
      font-weight: bold;
      color: #17402F;
    }

    .divider-right {
      border-right: 1px solid #E5E7EB;
    }

    .divider-top {
      border-top: 1px solid #E5E7EB;
    }

    .status-strip {
      margin-bottom: 16px;
    }

    .status-cell {
      width: 50%;
      border: 1px solid #DCE8DF;
      background-color: #FAFBF6;
      padding: 9px 12px;
      vertical-align: top;
    }

    .badge {
      display: inline-block;
      padding: 2px 8px;
      border-radius: 10px;
      font-size: 7.5pt;
      font-weight: bold;
      text-transform: uppercase;
      letter-spacing: 0.3px;
    }

    .badge-success {
      background-color: #DCFCE7;
      color: #166534;
      border: 1px solid #BBF7D0;
    }

    .badge-warning {
      background-color: #FEF3C7;
      color: #92400E;
      border: 1px solid #FDE68A;
    }

    .badge-info {
      background-color: #E0F2FE;
      color: #075985;
      border: 1px solid #BAE6FD;
    }

    .badge-muted {
      background-color: #F3F4F6;
      color: #4B5563;
      border: 1px solid #E5E7EB;
    }

    .section-banner {
      background-color: #17402F;
      color: #FFFFFF;
      padding: 8px 12px;
      border-left: 5px solid #C6E04A;
      font-size: 10.5pt;
      font-weight: bold;
      letter-spacing: 0.4px;
      margin: 14px 0 10px 0;
      page-break-after: avoid;
    }

    .section-sub {
      font-size: 7.8pt;
      font-weight: normal;
      color: #DCE8DF;
      display: block;
      margin-top: 1px;
    }

    .kpi-table {
      margin-bottom: 12px;
      border-collapse: separate;
      border-spacing: 6px 0;
      margin-left: -6px;
      margin-right: -6px;
      width: calc(100% + 12px);
    }

    .kpi-card {
      width: 25%;
      border: 1px solid #DCE8DF;
      background-color: #FAFBF6;
      padding: 8px 10px;
      vertical-align: top;
      border-radius: 5px;
    }

    .kpi-card-highlight {
      background-color: #EDF3EE;
      border-color: #B7D0BE;
    }

    .kpi-title {
      font-size: 7pt;
      font-weight: bold;
      color: #6B7280;
      text-transform: uppercase;
      letter-spacing: 0.3px;
    }

    .kpi-value {
      font-size: 11pt;
      font-weight: bold;
      color: #17402F;
      margin: 3px 0 2px 0;
    }

    .kpi-note {
      font-size: 7.2pt;
      color: #6B7280;
    }

    .finance-table {
      border: 1px solid #D1D5DB;
      margin-bottom: 12px;
    }

    .finance-table thead {
      display: table-header-group;
    }

    .finance-table tr {
      page-break-inside: avoid;
    }

    .finance-table th {
      background-color: #17402F;
      color: #FFFFFF;
      font-size: 7.8pt;
      font-weight: bold;
      text-transform: uppercase;
      letter-spacing: 0.3px;
      padding: 7px 7px;
      text-align: left;
      border: 1px solid #17402F;
    }

    .finance-table td {
      padding: 6px 7px;
      font-size: 8.3pt;
      border: 1px solid #E5E7EB;
      vertical-align: top;
    }

    .finance-table tbody tr:nth-child(even) {
      background-color: #FAFBF6;
    }

    .finance-table tfoot td {
      background-color: #EDF3EE;
      font-weight: bold;
      color: #17402F;
      border: 1px solid #CBD5E1;
      padding: 7px 7px;
      font-size: 8.6pt;
    }

    .text-right {
      text-align: right;
    }

    .text-center {
      text-align: center;
    }

    .notice-empty {
      border: 1px dashed #CBD5E1;
      background-color: #F9FAFB;
      padding: 14px;
      text-align: center;
      color: #4B5563;
      font-size: 8.8pt;
      border-radius: 6px;
      margin-bottom: 12px;
    }

    .review-note-box {
      border: 1px solid #DCE8DF;
      background-color: #EDF3EE;
      padding: 9px 12px;
      border-radius: 5px;
      margin-bottom: 12px;
      font-size: 8.6pt;
      page-break-inside: avoid;
    }

    .narrative-block {
      border-left: 3px solid #17402F;
      background-color: #FAFBF6;
      padding: 9px 12px;
      margin-bottom: 10px;
      border-top: 1px solid #E5E7EB;
      border-right: 1px solid #E5E7EB;
      border-bottom: 1px solid #E5E7EB;
    }

    .narrative-heading {
      font-size: 8.8pt;
      font-weight: bold;
      color: #17402F;
      margin: 0 0 4px 0;
      text-transform: uppercase;
      letter-spacing: 0.3px;
      page-break-after: avoid;
    }

    .narrative-body {
      font-size: 9pt;
      color: #1F2937;
      margin: 0;
      line-height: 1.55;
    }

    .signoff-box {
      margin-top: 16px;
      border: 1px solid #CBD5E1;
      border-radius: 6px;
      page-break-inside: avoid;
    }

    .signoff-table td {
      width: 50%;
      padding: 12px 14px;
      vertical-align: top;
      font-size: 8.5pt;
    }

    .stamp-pill {
      display: inline-block;
      margin-top: 8px;
      padding: 4px 10px;
      border: 1px solid #17402F;
      color: #17402F;
      background-color: #EDF3EE;
      font-size: 7.5pt;
      font-weight: bold;
      border-radius: 4px;
      text-transform: uppercase;
      letter-spacing: 0.4px;
    }

    .disclaimer {
      background-color: #F9FAFB;
      border-top: 1px solid #E5E7EB;
      padding: 8px 14px;
      font-size: 7.6pt;
      color: #6B7280;
    }
  </style>
</head>
<body>
  {{-- ==================== KOP DOKUMEN RESMI ==================== --}}
  <div class="kop-wrapper">
    <table class="kop-table">
      <tr>
        @if($logoDataUri)
          <td style="width: 62px; padding-right: 6px;">
            <span class="logo-box">
              <img src="{{ $logoDataUri }}" alt="Logo Sponsora">
            </span>
          </td>
        @endif
        <td>
          <p class="kop-kicker">Dokumen Resmi Pertanggungjawaban Sponsorship CSR</p>
          <h1 class="kop-title">LAPORAN KEUANGAN &amp; HASIL PROGRAM</h1>
          <p class="kop-subtitle">Platform Kemitraan Sponsorship Transparan — Sponsora</p>
        </td>
        <td style="width: 175px;" class="doc-meta-box">
          <div class="doc-meta-label">No. Dokumen Resmi</div>
          <div class="doc-meta-value">{{ $documentNumber }}</div>
          <div class="doc-meta-label">Tanggal Cetak</div>
          <div class="doc-meta-date">{{ $printedAt }}</div>
        </td>
      </tr>
    </table>
  </div>
  <div class="accent-bar"></div>

  {{-- ==================== IDENTITAS KEGIATAN & PARA PIHAK ==================== --}}
  <div class="box-card">
    <div class="box-header">Identitas Kegiatan &amp; Informasi Kemitraan</div>
    <table class="identity-table">
      <tr>
        <td colspan="2" style="padding-bottom: 4px;">
          <span class="label-muted">Nama Kegiatan / Program</span>
          <span class="value-brand" style="font-size: 10.5pt;">{{ $event->judul }}</span>
        </td>
      </tr>
      <tr>
        <td class="divider-top divider-right" style="width: 50%;">
          <table style="width: 100%;">
            <tr>
              <td style="padding: 2px 0; width: 42%;"><span class="label-muted">Kategori</span></td>
              <td style="padding: 2px 0;"><strong>{{ $event->category?->nama_kategori ?? '-' }}</strong></td>
            </tr>
            <tr>
              <td style="padding: 2px 0;"><span class="label-muted">Lokasi</span></td>
              <td style="padding: 2px 0;">{{ $event->lokasi ?? '-' }}</td>
            </tr>
            <tr>
              <td style="padding: 2px 0;"><span class="label-muted">Pelaksanaan</span></td>
              <td style="padding: 2px 0;">{{ $event->tanggal_pelaksanaan?->format('d M Y') ?? '-' }}</td>
            </tr>
            <tr>
              <td style="padding: 2px 0;"><span class="label-muted">Status Event</span></td>
              <td style="padding: 2px 0;"><span class="badge {{ $badgeClass($event->status) }}">{{ $event->status }}</span></td>
            </tr>
          </table>
        </td>
        <td class="divider-top" style="width: 50%;">
          <table style="width: 100%;">
            <tr>
              <td style="padding: 2px 0; width: 48%;"><span class="label-muted">Target Pendanaan</span></td>
              <td style="padding: 2px 0;">{{ $rp($event->target_dana ?? 0) }}</td>
            </tr>
            <tr>
              <td style="padding: 2px 0;"><span class="label-muted">Total Dana Terkumpul</span></td>
              <td style="padding: 2px 0;"><strong class="value-brand">{{ $rp($totalDanaMasuk) }}</strong></td>
            </tr>
            <tr>
              <td style="padding: 2px 0;"><span class="label-muted">Komitmen Dana Anda</span></td>
              <td style="padding: 2px 0;"><strong class="value-brand">{{ $rp($kontribusiNominal) }}</strong> ({{ $kontribusiPersen }}%)</td>
            </tr>
            <tr>
              <td style="padding: 2px 0;"><span class="label-muted">Bentuk Dukungan</span></td>
              <td style="padding: 2px 0;">{{ $myCommitment->bentuk_dukungan ?: 'Dana Tunai' }}</td>
            </tr>
          </table>
        </td>
      </tr>
      <tr>
        <td class="divider-top divider-right" style="width: 50%; background-color: #FAFBF6;">
          <span class="label-muted">Penyelenggara (Organizer)</span>
          <div class="value-strong">{{ $organizer?->nama_organisasi ?? '-' }}</div>
          <div style="font-size: 8.2pt; color: #4B5563;">
            Jenis: {{ $organizer?->jenis ?? '-' }} · Kontak: {{ $organizer?->kontak ?? '-' }}
          </div>
          @if($organizer?->alamat)
            <div style="font-size: 8pt; color: #6B7280;">Alamat: {{ $organizer->alamat }}</div>
          @endif
        </td>
        <td class="divider-top" style="width: 50%; background-color: #FAFBF6;">
          <span class="label-muted">Mitra Sponsor (Penerima Laporan)</span>
          <div class="value-strong">{{ $sponsor->nama_perusahaan }}</div>
          <div style="font-size: 8.2pt; color: #4B5563;">
            @if($sponsor->nib) NIB: {{ $sponsor->nib }} · @endif
            Kontak: {{ $sponsor->kontak ?? '-' }}
          </div>
          @if($sponsor->alamat)
            <div style="font-size: 8pt; color: #6B7280;">Alamat: {{ $sponsor->alamat }}</div>
          @endif
        </td>
      </tr>
    </table>
  </div>

  {{-- ==================== RINGKASAN STATUS VERIFIKASI ==================== --}}
  <table class="status-strip">
    <tr>
      <td class="status-cell" style="border-right: none;">
        <span class="label-muted">1. Status Laporan Keuangan Transparan</span>
        @if($keuangan)
          <div style="margin-top: 3px;">
            <span class="badge {{ $badgeClass($keuangan->status) }}">{{ $keuangan->status }}</span>
            <span style="font-size: 8pt; color: #4B5563; margin-left: 6px;">
              Dikirim: {{ $keuangan->tanggal_kirim?->format('d M Y H:i') ?? '-' }}
            </span>
          </div>
          <div style="font-size: 8pt; color: #374151; margin-top: 3px;">
            Keputusan Anda:
            <strong>{{ $reviewKeuangan?->status ?? 'Menunggu Peninjauan' }}</strong>
            @if($reviewKeuangan?->tanggal_tanggapan)
              ({{ $reviewKeuangan->tanggal_tanggapan->format('d M Y') }})
            @endif
          </div>
        @else
          <div style="margin-top: 3px;"><span class="badge badge-muted">Belum Dikirim</span></div>
        @endif
      </td>
      <td class="status-cell">
        <span class="label-muted">2. Status Laporan Hasil Program</span>
        @if($hasil)
          <div style="margin-top: 3px;">
            <span class="badge {{ $badgeClass($hasil->status) }}">{{ $hasil->status }}</span>
            <span style="font-size: 8pt; color: #4B5563; margin-left: 6px;">
              Dikirim: {{ $hasil->tanggal_kirim?->format('d M Y H:i') ?? '-' }}
            </span>
          </div>
          <div style="font-size: 8pt; color: #374151; margin-top: 3px;">
            Keputusan Anda:
            <strong>{{ $reviewHasil?->status ?? 'Menunggu Peninjauan' }}</strong>
            @if($reviewHasil?->tanggal_tanggapan)
              ({{ $reviewHasil->tanggal_tanggapan->format('d M Y') }})
            @endif
          </div>
        @else
          <div style="margin-top: 3px;"><span class="badge badge-muted">Belum Dikirim</span></div>
        @endif
      </td>
    </tr>
  </table>

  {{-- ==================== BAGIAN I: LAPORAN KEUANGAN TRANSPARAN ==================== --}}
  <div class="section-banner">
    BAGIAN I — LAPORAN KEUANGAN TRANSPARAN
    <span class="section-sub">Rekapitulasi dana sponsorship yang terkumpul, realisasi pengeluaran panitia, dan status pemeriksaan bukti nota.</span>
  </div>

  @if(! $keuangan)
    <div class="notice-empty">
      <strong>Laporan Keuangan Belum Tersedia.</strong><br>
      Laporan keuangan belum dikirimkan oleh pihak Penyelenggara hingga tanggal cetak dokumen ini ({{ $printedAt }}).
    </div>
  @else
    <table class="kpi-table">
      <tr>
        <td class="kpi-card kpi-card-highlight">
          <div class="kpi-title">Total Dana Masuk</div>
          <div class="kpi-value">{{ $rp($totalDanaMasuk) }}</div>
          <div class="kpi-note">Dari seluruh sponsor yang disetujui</div>
        </td>
        <td class="kpi-card">
          <div class="kpi-title">Total Pengeluaran</div>
          <div class="kpi-value" style="color: #111827;">{{ $rp($totalPengeluaran) }}</div>
          <div class="kpi-note">{{ $keuangan->items->count() }} pos rincian terlampir</div>
        </td>
        <td class="kpi-card">
          <div class="kpi-title">{{ $sisaDana >= 0 ? 'Sisa Dana (Surplus)' : 'Defisit Dana' }}</div>
          <div class="kpi-value" style="color: {{ $sisaDana >= 0 ? '#166534' : '#991B1B' }};">
            {{ $sisaDana >= 0 ? '+' : '-' }}{{ $rp(abs($sisaDana)) }}
          </div>
          <div class="kpi-note">Status: {{ $statusSisaDana }}</div>
        </td>
        <td class="kpi-card">
          <div class="kpi-title">Status Laporan</div>
          <div style="margin: 5px 0 3px 0;">
            <span class="badge {{ $badgeClass($keuangan->status) }}">{{ $keuangan->status }}</span>
          </div>
          <div class="kpi-note">
            Keputusan Anda: <strong>{{ $reviewKeuangan?->status ?? 'Belum Ditanggapi' }}</strong>
          </div>
        </td>
      </tr>
    </table>

    <table class="finance-table">
      <thead>
        <tr>
          <th style="width: 28px;" class="text-center">No</th>
          <th>Pos / Uraian Pengeluaran</th>
          <th style="width: 98px;" class="text-right">Nominal</th>
          <th style="width: 66px;" class="text-center">Bukti Nota</th>
          <th style="width: 82px;" class="text-center">Verif. Sponsor</th>
          <th style="width: 84px;" class="text-center">Verif. Admin</th>
          <th style="width: 115px;">Catatan</th>
        </tr>
      </thead>
      <tbody>
        @forelse($keuangan->items as $idx => $item)
          @php
            $itemRev = $item->reviews->first();
            $sponsorItemStatus = $itemRev?->status ?? 'Belum Dinilai';
            $adminItemStatus = $item->status_admin ?? 'Belum Diperiksa';
            $catatanGabung = collect([
                $itemRev?->catatan ? 'Sponsor: ' . $itemRev->catatan : null,
                $item->catatan_admin ? 'Admin: ' . $item->catatan_admin : null,
            ])->filter()->implode(' | ');
          @endphp
          <tr>
            <td class="text-center" style="color: #6B7280;">{{ $idx + 1 }}</td>
            <td><strong>{{ $item->uraian }}</strong></td>
            <td class="text-right" style="font-weight: bold; color: #17402F;">{{ $rp($item->nominal) }}</td>
            <td class="text-center">
              @if($item->bukti_berkas)
                <span class="badge badge-success">Terlampir</span>
              @else
                <span class="badge badge-warning">Tidak Ada</span>
              @endif
            </td>
            <td class="text-center">
              <span class="badge {{ $badgeClass($sponsorItemStatus) }}">{{ $sponsorItemStatus }}</span>
            </td>
            <td class="text-center">
              <span class="badge {{ $badgeClass($adminItemStatus) }}">{{ $adminItemStatus }}</span>
            </td>
            <td style="font-size: 7.8pt; color: #4B5563;">
              {{ $catatanGabung !== '' ? $catatanGabung : '-' }}
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="7" class="text-center" style="color: #6B7280; padding: 12px;">
              Belum ada rincian pos pengeluaran yang tercatat.
            </td>
          </tr>
        @endforelse
      </tbody>
      <tfoot>
        <tr>
          <td colspan="2" class="text-right">TOTAL REALISASI PENGELUARAN PANITIA</td>
          <td class="text-right">{{ $rp($totalPengeluaran) }}</td>
          <td colspan="4" style="font-weight: normal; font-size: 7.8pt; color: #374151;">
            Selisih terhadap Dana Masuk:
            <strong>{{ $sisaDana >= 0 ? '+' : '-' }}{{ $rp(abs($sisaDana)) }} ({{ $statusSisaDana }})</strong>
          </td>
        </tr>
      </tfoot>
    </table>

    @if($reviewKeuangan?->catatan)
      <div class="review-note-box">
        <strong style="color: #17402F;">Catatan &amp; Rekomendasi Sponsor (Laporan Keuangan):</strong><br>
        {!! nl2br(e($reviewKeuangan->catatan)) !!}
      </div>
    @endif
  @endif

  {{-- ==================== BAGIAN II: LAPORAN HASIL PROGRAM ==================== --}}
  <div class="section-banner">
    BAGIAN II — LAPORAN HASIL PROGRAM
    <span class="section-sub">Laporan pelaksanaan kegiatan, capaian hasil, dampak bagi penerima manfaat, serta evaluasi kendala lapangan.</span>
  </div>

  @if(! $hasil)
    <div class="notice-empty">
      <strong>Laporan Hasil Program Belum Tersedia.</strong><br>
      Laporan hasil program belum dikirimkan oleh pihak Penyelenggara hingga tanggal cetak dokumen ini ({{ $printedAt }}).
    </div>
  @elseif($hasil->isDocumentMode())
    <div class="narrative-block">
      <div class="narrative-heading">2.1 Dokumen Laporan Hasil Program (PDF Resmi)</div>
      <p class="narrative-body">
        @if($hasil->berkas_laporan)
          <span class="badge badge-success">Dokumen PDF Terlampir</span>
          <span style="margin-left: 6px; font-size: 8.6pt; color: #1F2937;">
            <strong>{{ $hasil->berkas_laporan_nama ?? basename($hasil->berkas_laporan) }}</strong>
            @if($hasil->formattedLaporanSize()) ({{ $hasil->formattedLaporanSize() }}) @endif
          </span>
          <br>
          <span style="font-size: 8.2pt; color: #4B5563;">
            Laporan hasil program disampaikan sebagai dokumen PDF lengkap oleh pihak penyelenggara dan dapat diakses atau diunduh secara privat melalui portal Sponsora.
          </span>
        @else
          <span class="badge badge-muted">Dokumen PDF Belum Tersedia</span>
        @endif
      </p>
    </div>

    @if(filled($hasil->ringkasan))
      <div class="narrative-block">
        <div class="narrative-heading">2.2 Catatan / Ringkasan Pengantar Penyelenggara</div>
        <p class="narrative-body">{!! nl2br(e($hasil->ringkasan)) !!}</p>
      </div>
    @endif

    @if($reviewHasil?->catatan)
      <div class="review-note-box">
        <strong style="color: #17402F;">Catatan Evaluasi Sponsor (Laporan Hasil Program):</strong><br>
        {!! nl2br(e($reviewHasil->catatan)) !!}
      </div>
    @endif
  @else
    <div class="narrative-block">
      <div class="narrative-heading">2.1 Ringkasan Pelaksanaan</div>
      <p class="narrative-body">{!! nl2br(e($hasil->ringkasan ?: '-')) !!}</p>
    </div>

    <div class="narrative-block">
      <div class="narrative-heading">2.2 Capaian Hasil &amp; Dampak Program</div>
      <p class="narrative-body">{!! nl2br(e($hasil->capaian_hasil ?: '-')) !!}</p>
    </div>

    @if(filled($hasil->kendala))
      <div class="narrative-block">
        <div class="narrative-heading">2.3 Evaluasi &amp; Kendala Pelaksanaan</div>
        <p class="narrative-body">{!! nl2br(e($hasil->kendala)) !!}</p>
      </div>
    @endif

    <div class="narrative-block">
      <div class="narrative-heading">2.4 Berkas Dokumentasi Program</div>
      <p class="narrative-body">
        @if($hasil->berkas_dokumentasi)
          <span class="badge badge-success">Tersedia di Sistem</span>
          <span style="margin-left: 6px; font-size: 8.4pt; color: #374151;">
            Berkas terlampir: <strong>{{ basename($hasil->berkas_dokumentasi) }}</strong> (dapat diakses secara privat melalui portal Sponsora).
          </span>
        @else
          <span class="badge badge-muted">Tidak Ada Berkas Terlampir</span>
        @endif
      </p>
    </div>

    @if($reviewHasil?->catatan)
      <div class="review-note-box">
        <strong style="color: #17402F;">Catatan Evaluasi Sponsor (Laporan Hasil Program):</strong><br>
        {!! nl2br(e($reviewHasil->catatan)) !!}
      </div>
    @endif
  @endif

  {{-- ==================== BAGIAN III: LEMBAR PENGESAHAN ELEKTRONIK ==================== --}}
  <div class="signoff-box">
    <div class="box-header">Bagian III — Lembar Pengesahan &amp; Jejak Verifikasi Elektronik</div>
    <table class="signoff-table">
      <tr>
        <td class="divider-right">
          <span class="label-muted">Disusun &amp; Dilaporkan Oleh (Penyelenggara)</span>
          <div class="value-strong" style="margin-top: 2px;">{{ $organizer?->nama_organisasi ?? '-' }}</div>
          <div style="font-size: 8.2pt; color: #4B5563;">Penanggung Jawab: {{ $organizerUserName }}</div>
          <div style="font-size: 8pt; color: #6B7280; margin-top: 4px;">
            Pengiriman Keuangan: {{ $keuangan?->tanggal_kirim?->format('d M Y H:i') ?? 'Belum dikirim' }}<br>
            Pengiriman Hasil Program: {{ $hasil?->tanggal_kirim?->format('d M Y H:i') ?? 'Belum dikirim' }}
          </div>
          <span class="stamp-pill">Terkirim Secara Elektronik</span>
        </td>
        <td>
          <span class="label-muted">Ditinjau &amp; Diverifikasi Oleh (Mitra Sponsor)</span>
          <div class="value-strong" style="margin-top: 2px;">{{ $sponsor->nama_perusahaan }}</div>
          <div style="font-size: 8.2pt; color: #4B5563;">Perwakilan Sponsor: {{ $sponsorUserName }}</div>
          <div style="font-size: 8pt; color: #6B7280; margin-top: 4px;">
            Tanggapan Keuangan: {{ $reviewKeuangan ? ($reviewKeuangan->status . ' (' . ($reviewKeuangan->tanggal_tanggapan?->format('d M Y H:i') ?? '-') . ')') : 'Menunggu peninjauan' }}<br>
            Tanggapan Hasil Program: {{ $reviewHasil ? ($reviewHasil->status . ' (' . ($reviewHasil->tanggal_tanggapan?->format('d M Y H:i') ?? '-') . ')') : 'Menunggu peninjauan' }}
          </div>
          <span class="stamp-pill">Arsip Resmi Mitra Sponsor</span>
        </td>
      </tr>
    </table>
    <div class="disclaimer">
      Dokumen pertanggungjawaban ini diterbitkan secara otomatis dan sah oleh sistem <strong>Sponsora</strong> berdasarkan data aktual laporan penyelenggara, pemeriksaan nota, serta jejak verifikasi sponsor pada tanggal <strong>{{ $printedAt }}</strong>.
    </div>
  </div>
</body>
</html>
