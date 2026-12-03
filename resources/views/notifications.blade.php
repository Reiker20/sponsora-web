@extends('layouts.panel')
@section('title', 'Pusat Notifikasi')
@section('crumb', 'Pusat Notifikasi')
@section('heading', 'Pusat Notifikasi')
@section('sub', 'Pembaruan terkini seputar pembayaran escrow, invoice, proposal, dan pelaporan kegiatan.')

@section('actions')
  <a href="{{ route(auth()->user()->role . '.dashboard') }}" class="btn btn-outline btn-sm">← Kembali ke Dasbor</a>
@endsection

@section('content')
<div class="space-y-3">
  @forelse($items as $n)
    @php
      $isUnread = $unread->contains($n->id);
      $lower = \Illuminate\Support\Str::lower($n->pesan);
      $isInvoiceOrFund = str_contains($lower, 'invoice') || str_contains($lower, 'dana') || str_contains($lower, 'transfer') || str_contains($lower, 'disalurkan');
      $isRejected = str_contains($lower, 'ditolak') || str_contains($lower, 'revisi');
    @endphp
    <a href="{{ $n->url ?: '#' }}"
       class="card group flex items-start justify-between gap-4 transition hover:border-brand/30 hover:shadow-md {{ $isUnread ? '!border-brand/25 !bg-brand-50/40' : '' }}">
      <div class="flex min-w-0 items-start gap-3.5">
        <div class="mt-0.5 grid h-10 w-10 shrink-0 place-items-center rounded-2xl {{ $isRejected ? 'bg-red-50 text-red-600' : ($isInvoiceOrFund ? 'bg-emerald-50 text-emerald-700' : 'bg-brand-50 text-brand') }}">
          @if($isRejected)
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/>
            </svg>
          @elseif($isInvoiceOrFund)
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/>
            </svg>
          @else
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/>
            </svg>
          @endif
        </div>

        <div class="min-w-0 flex-1">
          <div class="flex flex-wrap items-center gap-2">
            @if($isUnread)
              <span class="inline-flex items-center gap-1 rounded-full bg-lime px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-brand">Baru</span>
            @endif
            <span class="text-xs text-gray-400">{{ $n->created_at->diffForHumans() }} · {{ $n->created_at->format('d M Y H:i') }}</span>
          </div>
          <p class="mt-1 text-sm leading-relaxed {{ $isUnread ? 'font-semibold text-gray-900' : 'text-gray-700' }}">{{ $n->pesan }}</p>
        </div>
      </div>

      @if($n->url)
        <span class="hidden shrink-0 self-center rounded-xl bg-gray-50 px-3 py-1.5 text-xs font-semibold text-brand transition group-hover:bg-brand group-hover:text-white sm:inline-block">
          Buka →
        </span>
      @endif
    </a>
  @empty
    <div class="card py-14 text-center">
      <div class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-brand-50 text-brand">
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
          <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/>
        </svg>
      </div>
      <p class="mt-3 text-sm font-semibold text-gray-700">Belum ada notifikasi</p>
      <p class="mt-1 text-xs text-gray-400">Seluruh aktivitas verifikasi dana, invoice, dan laporan akan muncul di sini.</p>
    </div>
  @endforelse

  <div class="mt-4">{{ $items->links() }}</div>
</div>
@endsection
