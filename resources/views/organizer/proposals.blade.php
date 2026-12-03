@extends('layouts.panel')
@section('title', 'Proposal Saya')
@section('heading', 'Proposal Saya')
@section('sub', 'Kelola seluruh proposal event Anda.')
@section('actions')<a href="{{ route('organizer.proposals.create') }}" class="btn btn-primary">+ Buat Proposal</a>@endsection

@section('content')
@unless(auth()->user()->isVerified())
  <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800">
    <p class="font-semibold">Akun Anda masih berstatus: {{ auth()->user()->status_verifikasi }}.</p>
    <p class="mt-0.5">Anda dapat membuat dan menyimpan proposal sebagai Draft. Pengajuan proposal untuk diverifikasi dan dipublikasikan ke katalog sponsor baru dapat dilakukan setelah akun disetujui oleh Admin.</p>
  </div>
@endunless

<div class="mb-4 flex flex-wrap gap-2 text-xs font-semibold">
  <a href="{{ route('organizer.proposals') }}" class="rounded-full px-3 py-1.5 {{ ! request('status') ? 'bg-brand text-white' : 'bg-white' }}">Semua</a>
  @foreach(['Draft','Menunggu Verifikasi','Perlu Revisi','Terverifikasi','Selesai','Dilaporkan'] as $s)
    <a href="{{ route('organizer.proposals', ['status' => $s]) }}" class="rounded-full px-3 py-1.5 {{ request('status') == $s ? 'bg-brand text-white' : 'bg-white' }}">{{ $s }}</a>
  @endforeach
</div>

<div class="space-y-3">
@forelse($events as $e)
  <div class="card flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
    <div class="min-w-0">
      <div class="flex flex-wrap items-center gap-2">
        <h3 class="font-semibold text-brand">{{ $e->judul }}</h3>
        <x-badge :s="$e->status"/>
      </div>
      <p class="mt-1 text-xs text-gray-500">
        {{ $e->category->nama_kategori }} · {{ $e->tanggal_pelaksanaan->format('d M Y') }} · Target @rp($e->target_dana) · Terkumpul @rp($e->dana_terkumpul)
      </p>

      @if($e->status === 'Perlu Revisi' && $e->verifications->first())
        <div class="mt-2 rounded-lg border border-orange-200 bg-orange-50 p-2 text-xs text-orange-800">
          <p class="font-bold">Catatan Perbaikan dari Admin:</p>
          <p class="mt-0.5">{{ $e->verifications->first()->catatan }}</p>
        </div>
      @elseif($e->status === 'Menunggu Verifikasi')
        <p class="mt-1 text-xs text-amber-700 italic">Proposal sedang ditinjau oleh Admin sebelum dipublikasikan ke katalog.</p>
      @endif
    </div>

    <div class="flex flex-wrap items-center gap-2">
      <a href="{{ route('events.show', $e) }}" class="btn btn-outline btn-sm">Detail</a>
      @if($e->isPublic())<a href="{{ route('progress.show', $e) }}" class="btn btn-outline btn-sm">Progres</a>@endif

      @if($e->isEditable())
        <a href="{{ route('organizer.proposals.edit', $e) }}" class="btn btn-outline btn-sm">Ubah</a>

        <form method="POST" action="{{ route('organizer.proposals.ajukan', $e) }}"
              data-confirm-kicker="Verifikasi Proposal"
              data-confirm-title="Ajukan Proposal ke Admin?"
              data-confirm="Proposal akan dikirim ke antrean verifikasi Admin sebelum ditayangkan di katalog publik."
              data-confirm-sponsor-label="Judul Kegiatan"
              data-confirm-sponsor="{{ $e->judul }}"
              data-confirm-btn="Ya, Ajukan Verifikasi"
              data-confirm-variant="primary">
          @csrf
          <button class="btn btn-primary btn-sm" @disabled(! auth()->user()->isVerified()) title="{{ ! auth()->user()->isVerified() ? 'Akun Anda belum disetujui Admin' : 'Ajukan untuk verifikasi' }}">
            Ajukan Verifikasi
          </button>
        </form>

        <form method="POST" action="{{ route('organizer.proposals.destroy', $e) }}"
              data-confirm-kicker="Hapus Proposal"
              data-confirm-title="Hapus Proposal Ini?"
              data-confirm="Proposal yang dihapus tidak dapat dikembalikan."
              data-confirm-sponsor-label="Judul Proposal"
              data-confirm-sponsor="{{ $e->judul }}"
              data-confirm-btn="Ya, Hapus Proposal"
              data-confirm-variant="danger">
          @csrf
          @method('DELETE')
          <button class="btn btn-danger btn-sm">Hapus</button>
        </form>
      @endif

      @if($e->status === 'Terverifikasi')
        <form method="POST" action="{{ route('organizer.proposals.selesai', $e) }}"
              data-confirm-kicker="Penyelesaian Kegiatan"
              data-confirm-title="Tandai Kegiatan Telah Selesai?"
              data-confirm="Event tidak lagi menerima komitmen baru dan kewajiban pelaporan pertanggungjawaban akan dibuka."
              data-confirm-sponsor-label="Judul Kegiatan"
              data-confirm-sponsor="{{ $e->judul }}"
              data-confirm-btn="Ya, Tandai Selesai"
              data-confirm-variant="lime">
          @csrf
          <button class="btn btn-lime btn-sm">Tandai Selesai</button>
        </form>
      @endif

      @if(in_array($e->status, ['Selesai','Dilaporkan']))
        <a href="{{ route('organizer.laporan.show', $e) }}" class="btn btn-lime btn-sm">Laporan</a>
      @endif
    </div>
  </div>
@empty
  <p class="card text-center text-sm text-gray-500">Belum ada proposal. Mulai dengan membuat proposal baru.</p>
@endforelse
</div>
@endsection
