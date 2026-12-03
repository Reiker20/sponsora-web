@if(in_array($c->status, ['Menunggu Tanggapan', 'Diterima'], true))
<div class="mt-4 rounded-xl border border-gray-100 bg-gray-50 p-3 text-sm" x-data="{ open: false }">
  <div class="flex flex-wrap items-center justify-between gap-2">
    <div>
      <p class="font-semibold text-gray-700">Pembayaran Escrow via Admin Sponsora</p>
      <p class="mt-0.5 text-xs text-gray-500">
        @if($c->status_pembayaran === 'Belum Dibayar')
          Silakan transfer dana ke rekening resmi Sponsora, lalu unggah bukti pembayarannya.
        @elseif($c->status_pembayaran === 'Menunggu Verifikasi')
          Bukti terkirim {{ $c->tanggal_bukti?->format('d M Y H:i') }}. Menunggu konfirmasi Admin Sponsora.
        @elseif($c->status_pembayaran === 'Terverifikasi')
          @if($c->hasInvoice())
            Pembayaran dikonfirmasi Admin ({{ $c->nomor_invoice }}).
            @if($c->hasNominalAdjustment())
              Disesuaikan dari @rp($c->nominal_klaim) menjadi @rp($c->nominal).
            @endif
            @if($c->isDisbursed())
              · Dana telah disalurkan ke Organizer.
            @elseif($c->needsDisbursement())
              · Menunggu penyaluran Admin ke Organizer.
            @endif
          @else
            Pembayaran sudah dikonfirmasi Admin.
          @endif
        @else
          Bukti pembayaran ditolak Admin{{ $c->catatan_admin ? ': “'.$c->catatan_admin.'”' : '' }}. Silakan unggah ulang bukti transfer.
        @endif
      </p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
      <x-badge :s="$c->status_pembayaran ?? 'Belum Dibayar'"/>
      @if($c->status_pembayaran === 'Terverifikasi' && $c->nominal > 0)
        <x-badge :s="$c->status_penyaluran"/>
      @endif
      @if($c->bukti_pembayaran)
        <a href="{{ route('files.show', ['pembayaran', $c->id]) }}" target="_blank" class="text-xs font-semibold text-brand underline">Lihat bukti</a>
      @endif
      @if($c->hasInvoice())
        <a href="{{ route('sponsor.inbox.show', $c) }}" class="btn btn-outline btn-sm">Buka Invoice</a>
        <a href="{{ route('sponsor.inbox.download', $c) }}" class="btn btn-primary btn-sm">Download PDF</a>
      @endif
      @if($c->canUploadProof())
        <button type="button" @click="open = !open" class="btn btn-primary btn-sm">
          {{ $c->status_pembayaran === 'Ditolak' ? 'Unggah Ulang Bukti' : 'Unggah Bukti Pembayaran' }}
        </button>
      @endif
      <a href="{{ route('sponsor.pembayaran', $c) }}" class="text-xs font-semibold text-brand hover:underline">
        Detail pembayaran →
      </a>
    </div>
  </div>

  @if($c->canUploadProof())
    <form x-show="open" x-cloak method="POST" action="{{ route('sponsor.komitmen.bukti', $c) }}" enctype="multipart/form-data" class="mt-3 grid gap-3 sm:grid-cols-3">
      @csrf
      <div class="sm:col-span-2">
        <label class="label">Bukti transfer ke rekening Admin Sponsora * <span class="font-normal text-gray-400">(PDF/JPG/PNG, maks 5 MB)</span></label>
        <input type="file" name="bukti" accept=".pdf,.jpg,.jpeg,.png" required class="input !p-2 text-xs">
      </div>
      <div>
        <label class="label">Catatan (opsional)</label>
        <input name="catatan_pembayaran" maxlength="300" class="input">
      </div>
      <div class="flex justify-end gap-2 sm:col-span-3">
        <button type="button" @click="open = false" class="btn btn-outline btn-sm">Batal</button>
        <button class="btn btn-primary btn-sm">Kirim Bukti ke Admin</button>
      </div>
    </form>
  @endif
</div>
@endif
