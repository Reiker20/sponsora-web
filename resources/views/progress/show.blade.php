@extends('layouts.panel')
@section('title', 'Progres Pendanaan & Laporan')
@section('crumb', 'Progres Event')
@section('heading', 'Progres Pendanaan & Laporan')
@section('sub', $event->judul)
@section('actions')
  <a href="{{ $kembali }}" class="btn btn-outline">← Kembali</a>
  <a href="{{ route('events.show', $event) }}" class="btn btn-primary">Halaman Event</a>
@endsection
@section('content')
@php
  $target = (int) $event->target_dana;
  $palet = ['bg-brand', 'bg-lime', 'bg-emerald-500', 'bg-sky-500', 'bg-amber-400', 'bg-fuchsia-500'];
  $pendana = $rows->where('valid', '>', 0)->values();
  $sisaLebar = 100;
@endphp

{{-- Ringkasan event --}}
<div class="card">
  <div class="flex flex-wrap items-center gap-2">
    <h2 class="text-lg font-bold text-brand">{{ $event->judul }}</h2><x-badge :s="$event->status"/>
  </div>
  <p class="mt-1 text-xs text-gray-500">{{ $event->category->nama_kategori ?? 'Umum' }} · {{ $event->organizer->nama_organisasi }} · {{ $event->tanggal_pelaksanaan->format('d M Y') }} · {{ $event->lokasi }}</p>
</div>

{{-- Angka ringkas --}}
<div class="mt-4 grid grid-cols-2 gap-4 lg:grid-cols-4">
  <x-stat label="Target Dana" :value="'Rp '.\App\Support\Money::number($target)"/>
  <x-stat label="Dana Tervalidasi" :value="'Rp '.\App\Support\Money::number($totalMasuk)" :sub="$persen.'% dari target'"/>
  <x-stat label="Menunggu Validasi" :value="'Rp '.\App\Support\Money::number($totalMenunggu)" sub="Bukti transfer belum divalidasi"/>
  <x-stat label="Sponsor Pendana" :value="$pendana->count().' sponsor'" :sub="'Sisa kebutuhan Rp '.\App\Support\Money::number($kebutuhan)"/>
</div>

{{-- Kontribusi per sponsor --}}
<div class="card mt-4">
  <div class="flex items-center justify-between text-sm">
    <p class="font-semibold">Kontribusi per Sponsor</p>
    <p class="text-xs font-semibold text-emerald-700">{{ $persen }}% tercapai</p>
  </div>
  <div class="mt-3 flex h-3 overflow-hidden rounded-full bg-gray-100">
    @foreach($pendana as $i => $r)
      @php $lebar = $target > 0 ? min($sisaLebar, round($r->valid / $target * 100, 2)) : 0; $sisaLebar -= $lebar; @endphp
      <div class="{{ $palet[$i % count($palet)] }}" style="width: {{ $lebar }}%" title="{{ $r->nama }}"></div>
    @endforeach
  </div>
  <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-xs text-gray-600">
    @forelse($pendana as $i => $r)
      <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full {{ $palet[$i % count($palet)] }}"></span>{{ $r->nama }} · Rp {{ \App\Support\Money::number($r->valid) }}</span>
    @empty
      <span class="text-gray-400">Belum ada dana yang tervalidasi.</span>
    @endforelse
  </div>
</div>

{{-- Aliran dana per sponsor --}}
<div class="card mt-4 !p-0">
  <div class="border-b border-gray-100 px-5 py-4">
    <h3 class="font-semibold">Aliran Dana per Sponsor</h3>
    <p class="text-xs text-gray-500">Dari bukti transfer yang diunggah sampai dana tercatat dan invoice terbit.</p>
  </div>
  <div class="overflow-x-auto">
    <table class="min-w-full">
      <thead class="bg-gray-50">
        <tr>
          <th class="th">Sponsor</th><th class="th">Tahap</th>
          @if($isStaff)<th class="th text-right">Klaim Sponsor</th>@endif
          <th class="th text-right">Tervalidasi</th><th class="th text-right">Porsi</th><th class="th">Status</th><th class="th">Invoice</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100">
        @forelse($rows as $r)
          @php $langkah = [['Bukti', $r->langkah['bukti']], ['Verifikasi Admin', $r->langkah['validasi']], ['Invoice', $r->langkah['invoice']], ['Disalurkan', $r->langkah['penyaluran']]]; @endphp
          <tr class="{{ $r->milik_saya ? 'bg-lime/10' : '' }}">
            <td class="td font-medium">{{ $r->nama }}@if($r->milik_saya) <span class="ml-1 rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-semibold text-brand">Anda</span>@endif</td>
            <td class="td">
              <div class="flex flex-wrap items-center gap-1 text-[10px] font-semibold">
                @foreach($langkah as [$label, $ok])
                  <span class="rounded-full px-2 py-0.5 {{ $ok ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-400' }}">{{ $ok ? '✓' : '○' }} {{ $label }}</span>
                @endforeach
              </div>
            </td>
            @if($isStaff)
              <td class="td text-right">Rp {{ \App\Support\Money::number($r->klaim) }}@if($r->disesuaikan)<p class="text-[10px] text-amber-600">disesuaikan Admin</p>@endif</td>
            @endif
            <td class="td text-right font-semibold">{{ $r->valid > 0 ? 'Rp '.\App\Support\Money::number($r->valid) : '—' }}</td>
            <td class="td text-right">{{ $r->valid > 0 ? $r->porsi.'%' : '—' }}</td>
            <td class="td"><x-badge :s="$r->status_dana"/></td>
            <td class="td text-xs">{{ $r->nomor_invoice ?? '—' }}</td>
          </tr>
        @empty
          <tr><td colspan="{{ $isStaff ? 7 : 6 }}" class="td py-8 text-center text-gray-500">Belum ada sponsor yang mendanai event ini.</td></tr>
        @endforelse
      </tbody>
      @if($rows->isNotEmpty())
        <tfoot class="bg-gray-50 text-sm font-semibold">
          <tr>
            <td class="td" colspan="{{ $isStaff ? 3 : 2 }}">Total dana tervalidasi</td>
            <td class="td text-right">Rp {{ \App\Support\Money::number($totalMasuk) }}</td>
            <td class="td text-right">{{ $persen }}%</td>
            <td class="td" colspan="2">dari target Rp {{ \App\Support\Money::number($target) }}</td>
          </tr>
        </tfoot>
      @endif
    </table>
  </div>
</div>

{{-- Status laporan --}}
<div class="mt-6 flex flex-wrap items-center justify-between gap-2">
  <h3 class="text-lg font-semibold">Status Laporan</h3>
  @if($urlLaporan)<a href="{{ $urlLaporan }}" class="btn btn-lime btn-sm">Buka Laporan Lengkap →</a>@endif
</div>
<div class="mt-3 grid gap-4 lg:grid-cols-3">
  @foreach(['keuangan' => 'Laporan Keuangan', 'hasil' => 'Laporan Hasil Program'] as $k => $judul)
    @php $l = $ringkasLaporan[$k]; @endphp
    <div class="card">
      <p class="text-xs text-gray-500">{{ $judul }}</p>
      <div class="mt-1 flex items-center gap-2"><x-badge :s="$l['status']"/>@if($l['tanggal'])<span class="text-xs text-gray-400">{{ $l['tanggal']->format('d M Y') }}</span>@endif</div>
      <p class="mt-2 text-xs text-gray-600">{{ $l['respon'] }} dari {{ $l['total'] }} sponsor sudah menanggapi</p>
    </div>
  @endforeach
  @php
    $kelasBatas = $perluRevisi
        ? 'border-orange-200 bg-orange-50 text-orange-800'
        : ($terlambat
            ? 'border-red-200 bg-red-50 text-red-700'
            : ($lengkap ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-amber-200 bg-amber-50 text-amber-800'));
  @endphp
  <div class="rounded-2xl border p-5 text-sm {{ $kelasBatas }}">
    <p class="text-xs font-semibold uppercase opacity-70">Batas Pelaporan</p>
    @if($event->batas_laporan)
      <p class="mt-1 text-lg font-bold">{{ $event->batas_laporan->format('d M Y') }}</p>
      <p class="mt-1 text-xs">
        @if($perluRevisi) Ada laporan yang perlu direvisi oleh Organizer.
        @elseif($event->status === 'Selesai') Seluruh laporan telah disetujui sponsor.
        @elseif($lengkap) Kedua laporan sudah terkirim.
        @elseif($terlambat) Pelaporan terlambat, laporan belum lengkap.
        @elseif($sisaHariLaporan !== null) {{ $sisaHariLaporan }} hari lagi sampai batas pelaporan.
        @endif
      </p>
    @else
      <p class="mt-1 text-sm">Dibuka setelah event ditandai terlaksana.</p>
    @endif
  </div>
</div>

{{-- Tanggapan per sponsor --}}
<div class="card mt-4 !p-0">
  <div class="border-b border-gray-100 px-5 py-4">
    <h3 class="font-semibold">Tanggapan Laporan per Sponsor</h3>
    <p class="text-xs text-gray-500">Status tanggapan setiap Sponsor yang dananya sudah tervalidasi.</p>
  </div>
  <div class="overflow-x-auto">
    <table class="min-w-full">
      <thead class="bg-gray-50"><tr><th class="th">Sponsor</th><th class="th">Laporan Keuangan</th><th class="th">Laporan Hasil Program</th></tr></thead>
      <tbody class="divide-y divide-gray-100">
        @forelse($rows->filter(fn ($r) => $r->valid > 0) as $r)
          <tr class="{{ $r->milik_saya ? 'bg-lime/10' : '' }}">
            <td class="td font-medium">{{ $r->nama }}</td>
            @foreach(['keuangan', 'hasil'] as $jenis)
              @php $t = $r->{$jenis}; @endphp
              <td class="td">
                @if($t)
                  <x-badge :s="$t['status']"/>
                  @if($t['status'] === 'Perlu Revisi' && $t['catatan'])<p class="mt-1 text-[11px] italic text-rose-700">“{{ $t['catatan'] }}”</p>@endif
                @else
                  —
                @endif
              </td>
            @endforeach
          </tr>
        @empty
          <tr><td colspan="3" class="td py-6 text-center text-gray-500">Belum ada sponsor dengan dana tervalidasi.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

{{-- Aliran dana keluar --}}
@if($pengeluaran !== null)
  <div class="card mt-4">
    <h3 class="font-semibold">Aliran Dana Keluar</h3>
    <div class="mt-3 grid gap-4 text-sm sm:grid-cols-3">
      <div><p class="text-xs text-gray-500">Dana masuk (tervalidasi)</p><p class="text-lg font-bold text-brand">Rp {{ \App\Support\Money::number($totalMasuk) }}</p></div>
      <div><p class="text-xs text-gray-500">Pengeluaran dilaporkan</p><p class="text-lg font-bold">Rp {{ \App\Support\Money::number($pengeluaran) }}</p></div>
      <div>
        <p class="text-xs text-gray-500">Sisa dana</p>
        <p class="text-lg font-bold {{ $sisaDana < 0 ? 'text-red-600' : 'text-emerald-700' }}">Rp {{ \App\Support\Money::number($sisaDana) }}</p>
        <p class="text-xs text-gray-500">{{ $sisaDana > 0 ? 'Surplus' : ($sisaDana < 0 ? 'Defisit' : 'Seimbang') }}</p>
      </div>
    </div>
  </div>
@endif

{{-- Linimasa --}}
<div class="card mt-4">
  <h3 class="font-semibold">Linimasa</h3>
  <ol class="mt-3 space-y-3">
    @foreach($milestones as [$label, $selesai, $tanggal])
      <li class="flex items-start gap-3 text-sm">
        <span class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full text-[11px] font-bold {{ $selesai ? 'bg-emerald-500 text-white' : 'bg-gray-200 text-gray-400' }}">{{ $selesai ? '✓' : '' }}</span>
        <div>
          <p class="{{ $selesai ? 'font-semibold text-gray-800' : 'text-gray-400' }}">{{ $label }}</p>
          @if($selesai && $tanggal)<p class="text-xs text-gray-400">{{ $tanggal->format('d M Y') }}</p>@endif
        </div>
      </li>
    @endforeach
  </ol>
</div>
@endsection