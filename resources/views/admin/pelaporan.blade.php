@extends('layouts.panel')
@section('title', 'Kepatuhan Pelaporan')
@section('heading', 'Kepatuhan Pelaporan')
@section('sub', 'Event terlaksana yang belum atau terlambat mengirim laporan.')
@section('content')
<div class="mb-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
  <div class="card"><span class="text-xs font-semibold uppercase text-gray-500">Event Terlaksana</span><p class="mt-1 text-2xl font-bold text-brand">{{ $ringkasan['total'] }}</p></div>
  <div class="card"><span class="text-xs font-semibold uppercase text-gray-500">Menunggu Verifikasi</span><p class="mt-1 text-2xl font-bold text-sky-600">{{ $ringkasan['menunggu'] }}</p></div>
  <div class="card"><span class="text-xs font-semibold uppercase text-gray-500">Belum Melapor</span><p class="mt-1 text-2xl font-bold text-amber-600">{{ $ringkasan['belum'] }}</p></div>
  <div class="card"><span class="text-xs font-semibold uppercase text-gray-500">Terlambat</span><p class="mt-1 text-2xl font-bold text-red-600">{{ $ringkasan['terlambat'] }}</p></div>
</div>
<div class="mb-4 flex flex-wrap gap-2 text-xs font-semibold"><a href="{{ route('admin.pelaporan') }}" class="rounded-full px-3 py-1.5 {{ ! $filter ? 'bg-brand text-white' : 'bg-white' }}">Semua</a>
  <a href="{{ route('admin.pelaporan', ['filter' => 'menunggu']) }}" class="rounded-full px-3 py-1.5 {{ $filter == 'menunggu' ? 'bg-brand text-white' : 'bg-white' }}">Menunggu verifikasi</a>
  <a href="{{ route('admin.pelaporan', ['filter' => 'belum']) }}" class="rounded-full px-3 py-1.5 {{ $filter == 'belum' ? 'bg-brand text-white' : 'bg-white' }}">Belum melapor</a>
  <a href="{{ route('admin.pelaporan', ['filter' => 'terlambat']) }}" class="rounded-full px-3 py-1.5 {{ $filter == 'terlambat' ? 'bg-brand text-white' : 'bg-white' }}">Terlambat</a></div>
<div class="card overflow-x-auto !p-0"><table class="min-w-full"><thead class="bg-gray-50"><tr><th class="th">Event</th><th class="th">Organizer</th><th class="th">Batas</th><th class="th">Keuangan</th><th class="th">Hasil Program</th><th class="th">Kepatuhan</th><th class="th text-right">Aksi</th></tr></thead>
<tbody class="divide-y divide-gray-100">@forelse($rows as $r)<tr><td class="td font-medium">{{ $r->event->judul }}</td><td class="td">{{ $r->event->organizer->nama_organisasi }}</td>
  <td class="td">{{ $r->event->batas_laporan?->format('d M Y') }}
    @if(! $r->lengkap && $r->event->batas_laporan)
      <span class="block text-[11px] {{ $r->terlambat ? 'text-red-600' : 'text-gray-500' }}">
        @if($r->terlambat)
          Lewat {{ (int) abs(now()->startOfDay()->diffInDays($r->event->batas_laporan)) }} hari
        @else
          {{ (int) abs(now()->startOfDay()->diffInDays($r->event->batas_laporan)) }} hari lagi
        @endif
      </span>
    @endif
  </td>
  <td class="td"><x-badge :s="$r->keuangan"/></td><td class="td"><x-badge :s="$r->hasil"/></td>
  <td class="td">@if($r->perlu_revisi)<x-badge s="Perlu Revisi"/>@elseif($r->event->status === 'Selesai')<x-badge s="Selesai"/>@elseif($r->lengkap)<span class="text-xs font-semibold text-emerald-700">Lengkap</span>@elseif($r->terlambat)<x-badge s="Terlambat"/>@else<x-badge s="Menunggu"/>@endif</td>
  <td class="td text-right"><div class="flex justify-end gap-2"><a href="{{ route('progress.show', $r->event) }}" class="btn btn-outline btn-sm !py-1 text-xs">Progres</a><a href="{{ route('admin.pelaporan.show', $r->event) }}" class="btn btn-outline btn-sm !py-1 text-xs">Inspeksi Laporan →</a></div></td></tr>
@empty<tr><td colspan="7" class="td py-8 text-center text-gray-500">Tidak ada data.</td></tr>@endforelse</tbody></table></div>
@endsection