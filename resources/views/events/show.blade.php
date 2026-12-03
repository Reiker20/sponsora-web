@extends('layouts.site')
@section('title', $event->judul)
@section('content')
@php $u = auth()->user(); $sukses = session('komitmen_sukses'); @endphp
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
  <a href="{{ route('events.index') }}" class="text-sm text-gray-500 hover:text-brand">← Kembali ke katalog</a>
  <div class="mt-6 grid gap-8 lg:grid-cols-3">
    <div class="lg:col-span-2">
      <x-cover :event="$event" class="h-64 rounded-2xl shadow sm:h-96"/>
      <div class="mt-5 flex flex-wrap items-center gap-3 text-sm font-medium text-gray-600">
        <span class="inline-flex items-center gap-1.5 text-brand">🛡 Organizer Terverifikasi</span><span>•</span><span>{{ $event->organizer->nama_organisasi }}</span>
        <x-badge :s="$event->status"/></div>
      <h1 class="mt-4 text-3xl font-bold text-gray-900 sm:text-4xl">{{ $event->judul }}</h1>
      <p class="mt-4 text-lg text-gray-500">{{ \Illuminate\Support\Str::limit($event->deskripsi, 170) }}</p>
      <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="card"><p class="text-xs text-gray-500">Pelaksanaan</p><p class="mt-1 font-bold text-brand">{{ $event->tanggal_pelaksanaan->translatedFormat('d F Y') }}</p></div>
        <div class="card"><p class="text-xs text-gray-500">Penerima manfaat</p><p class="mt-1 font-bold text-brand">{{ $event->penerima_manfaat ?: '-' }}</p></div>
        <div class="card"><p class="text-xs text-gray-500">Lokasi</p><p class="mt-1 font-bold text-brand">{{ $event->lokasi }}</p></div>
      </div>
      <h2 class="mt-8 text-xl font-semibold">Tentang Kegiatan</h2>
      <p class="mt-3 whitespace-pre-line leading-relaxed text-gray-600">{{ $event->deskripsi }}</p>
      <h2 class="mt-8 text-xl font-semibold">Benefit untuk Sponsor</h2>
      <p class="mt-3 whitespace-pre-line leading-relaxed text-gray-600">{{ $event->benefit_sponsor }}</p>
    </div>

    <aside class="self-start lg:sticky lg:top-24">
      <div class="card p-6 shadow-lg">
        <p class="text-sm text-gray-500">Dana Terkumpul</p>
        <p class="text-3xl font-bold">@rp($event->dana_terkumpul)</p>
        <p class="text-xs text-gray-500">dari target @rp($event->target_dana)</p>
        <p class="mt-3 text-right text-xs font-semibold text-emerald-700">{{ $event->progress }}%</p>
        <div class="h-2 rounded-full bg-gray-100"><div class="h-2 rounded-full bg-lime" style="width: {{ $event->progress }}%"></div></div>
        <div class="mt-4 flex justify-between border-t border-gray-100 pt-4">
          <div><p class="text-lg font-bold text-brand">{{ $event->mitra_count }}</p><p class="text-xs text-gray-500">Mitra Sponsor</p></div>
          <div class="text-right"><p class="text-lg font-bold text-brand">{{ $event->sisa_hari }} Hari</p><p class="text-xs text-gray-500">Tersisa</p></div>
        </div>

        @php
          $bisaLihatProgres = $u && $event->isPublic() && (
              $u->isAdmin()
              || ($u->isOrganizer() && $u->organizerProfile?->id === $event->organizer_id)
              || ($u->isSponsor() && $myCommitment && ($myCommitment->status === 'Menunggu Tanggapan' || $myCommitment->nominal > 0))
          );
        @endphp
        @if($bisaLihatProgres)
          <a href="{{ route('progress.show', $event) }}" class="mt-4 block rounded-xl border border-brand/20 bg-brand-50 px-4 py-2.5 text-center text-sm font-semibold text-brand transition hover:bg-brand hover:text-white">Lihat Progres Dana &amp; Laporan →</a>
        @endif

        {{-- ===== finish   ===== --}}
        <div class="mt-5 border-t border-gray-100 pt-5">
          {{-- ===== SPONSOR: Checkout Escrow ke Rekening / QRIS Admin Sponsora ===== --}}
        @if($u?->isSponsor())
          @if($myCommitment && in_array($myCommitment->status, ['Menunggu Tanggapan','Diterima']))
            <div class="rounded-xl bg-brand-50 p-4 text-center text-sm space-y-2">
              <p class="font-semibold text-brand">Donasi / Komitmen Anda</p>
              <p class="text-lg font-bold">@rp($myCommitment->nominal)</p>
              <div class="flex flex-wrap justify-center gap-1.5">
                <x-badge :s="$myCommitment->status_pembayaran ?? $myCommitment->status"/>
                @if($myCommitment->status_pembayaran === 'Terverifikasi' && $myCommitment->nominal > 0)
                  <x-badge :s="$myCommitment->status_penyaluran"/>
                @endif
              </div>

              @if($myCommitment->hasInvoice())
                <p class="text-xs text-emerald-700 font-medium">
                  Invoice {{ $myCommitment->nomor_invoice }} terbit setelah konfirmasi Admin Sponsora.
                </p>
                @if($myCommitment->isDisbursed())
                  <p class="text-[11px] text-emerald-800">
                    Dana telah disalurkan Admin ke Organizer ({{ $myCommitment->tanggal_penyaluran?->format('d M Y') }}).
                  </p>
                @elseif($myCommitment->needsDisbursement())
                  <p class="text-[11px] text-amber-800">
                    Dana aman di rekening bersama Sponsora &amp; sedang dalam proses penyaluran ke Organizer.
                  </p>
                @endif
                <div class="flex flex-col gap-2 pt-1">
                  <a href="{{ route('sponsor.inbox.show', $myCommitment) }}" class="btn btn-primary btn-sm">Lihat &amp; Download Invoice</a>
                </div>
              @elseif($myCommitment->status_pembayaran === 'Ditolak')
                <div class="rounded-lg border border-red-200 bg-red-50 p-2.5 text-xs text-red-700 text-left">
                  <p class="font-semibold">Bukti transfer ditolak Admin:</p>
                  <p>{{ $myCommitment->catatan_admin ?? 'Silakan unggah ulang bukti transfer yang valid.' }}</p>
                </div>
                <a href="{{ route('sponsor.pembayaran', $myCommitment) }}" class="btn btn-primary btn-sm mt-2">Unggah Ulang Bukti Transfer</a>
              @elseif($myCommitment->bukti_pembayaran)
                <p class="text-xs text-amber-800">Bukti transfer terkirim. Menunggu verifikasi Admin Platform Sponsora.</p>
                <a href="{{ route('files.show', ['pembayaran', $myCommitment->id]) }}" target="_blank" class="inline-block text-xs font-semibold text-brand underline">Lihat bukti transfer</a>
              @else
                <a href="{{ route('sponsor.pembayaran', $myCommitment) }}" class="btn btn-primary btn-sm mt-2">Transfer &amp; Unggah Bukti</a>
              @endif
              <a href="{{ route('sponsor.dashboard') }}" class="mt-2 block text-xs font-semibold text-brand underline">Lihat di dashboard</a>
            </div>

          @elseif(! $event->acceptsCommitments())
            <div class="rounded-xl bg-gray-100 p-4 text-center text-sm text-gray-600">Event ini tidak lagi menerima komitmen.</div>
          @elseif(! $u->isVerified())
            <div class="rounded-xl bg-amber-50 p-4 text-center text-sm text-amber-700">Akun Anda berstatus <b>{{ $u->status_verifikasi }}</b>. Donasi dapat dilakukan setelah Admin menyetujui akun.</div>
          @else
            @php $defaultBankId = old('bank_account_id', $platformAccounts->first()?->id ?? ''); @endphp
            <div x-data="{
              open: {{ ($sukses || $errors->any()) ? 'true' : 'false' }},
              step: {{ $sukses ? 3 : 1 }},
              {{-- nominal: '{{ old('nominal', '') }}', --}}
              nominal: '{{ \App\Support\Money::input(old('nominal', '')) }}',
              bentuk: '{{ old('bentuk_dukungan', 'Dana Tunai') }}',
              bankId: '{{ $defaultBankId }}',
              buktiNama: '',
              setuju: false,
              copied: '',
              zoomQris: null,
              zoomTitle: '',
              salin(teks, id) {
                navigator.clipboard?.writeText(teks);
                this.copied = id;
                setTimeout(() => { if (this.copied === id) this.copied = ''; }, 1800);
              }
            }">
              <div class="mb-4 rounded-xl border border-brand/15 bg-brand-50/70 p-3.5 text-xs space-y-3">
                <div class="flex items-start gap-2">
                  <span class="text-base leading-none">🛡️</span>
                  <div>
                    <p class="font-bold text-brand">Pembayaran Aman via Perantara Resmi Sponsora</p>
                    <p class="text-[11px] text-gray-600 mt-0.5">Dana ditransfer ke rekening bersama Admin Sponsora terlebih dahulu, diverifikasi, baru disalurkan ke Organizer.</p>
                  </div>
                </div>

                @forelse($platformAccounts as $acc)
                  <div class="rounded-xl bg-white p-3 border border-gray-100 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                      <div>
                        <p class="font-semibold text-gray-800">{{ $acc->nama_bank }}</p>
                        @if($acc->hasBankNumber())
                          <p class="text-sm font-bold tracking-wide text-brand">{{ $acc->nomor_rekening }}</p>
                        @endif
                        <p class="text-[11px] text-gray-500">a.n. {{ $acc->atas_nama }}</p>
                      </div>
                      @if($acc->hasBankNumber())
                        <button type="button" @click="salin('{{ $acc->nomor_rekening }}', 'side-{{ $acc->id }}')" class="btn btn-outline btn-sm !py-1 !px-2.5 text-[11px]">
                          <span x-text="copied === 'side-{{ $acc->id }}' ? 'Tersalin ✓' : 'Salin'">Salin</span>
                        </button>
                      @endif
                    </div>

                    @if($acc->qris_url)
                      <div class="border-t border-gray-100 pt-2.5 text-center">
                        <p class="mb-2 text-[11px] font-semibold text-gray-700">QRIS Resmi Sponsora</p>
                        <button type="button"
                                @click="zoomQris = '{{ $acc->qris_url }}'; zoomTitle = '{{ addslashes($acc->label()) }}'"
                                class="group mx-auto block w-full max-w-[270px] rounded-xl border border-gray-200 bg-white p-2 shadow-sm transition hover:border-brand focus:outline-none">
                          <img src="{{ $acc->qris_url }}" alt="QRIS {{ $acc->nama_bank }}" class="mx-auto w-full h-auto max-h-80 rounded-lg object-contain">
                          <span class="mt-2 inline-flex items-center gap-1 rounded-full bg-brand-50 px-3 py-1 text-[11px] font-semibold text-brand transition group-hover:bg-brand group-hover:text-white">
                            🔍 Klik untuk perbesar QRIS
                          </span>
                        </button>
                      </div>
                    @endif
                  </div>
                @empty
                  <p class="rounded-lg bg-amber-50 p-2 text-amber-800">Admin belum mengaktifkan rekening tujuan platform.</p>
                @endforelse
              </div>

              <button type="button" @click="open=true; step=1" @disabled($platformAccounts->isEmpty()) class="btn btn-primary w-full !py-3.5 !text-base disabled:opacity-50">Danai Event Ini →</button>
              <p class="mt-3 text-center text-[11px] leading-5 text-gray-500">Transfer ke Rekening atau QRIS Resmi Sponsora di atas, lalu input nominal &amp; unggah bukti transfernya.</p>

              {{-- Modal Checkout Pembayaran (Teleport ke body agar berada di atas header sticky & tidak terpotong) --}}
              <template x-teleport="body">
                <div x-show="open" x-cloak
                     class="fixed inset-0 z-[90] overflow-y-auto bg-black/60 backdrop-blur-[2px]"
                     @keydown.escape.window="if (zoomQris) { zoomQris = null } else { open = false }">
                  <div class="flex min-h-full items-start justify-center p-4 py-6 sm:items-center sm:p-6"
                       @click.self="open = false">
                    <div class="w-full rounded-3xl bg-white p-5 sm:p-6 shadow-2xl transition-all"
                         :class="step === 1 ? 'max-w-3xl' : 'max-w-lg'">
                      <div class="flex items-start justify-between gap-4">
                        <div>
                          <p class="text-xs font-semibold uppercase text-brand/60">Escrow Sponsora · Donasi &amp; Bukti Transfer</p>
                          <h3 class="text-xl font-bold text-brand">Berikan Dukunganmu</h3>
                        </div>
                        <button type="button" @click="open=false" aria-label="Tutup" class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-gray-100 text-xl leading-none text-gray-500 transition hover:bg-gray-200 hover:text-gray-800">×</button>
                      </div>
                      <div class="mt-4 grid grid-cols-3 gap-2"><template x-for="i in 3"><div class="h-1.5 rounded-full" :class="i<=step ? 'bg-lime' : 'bg-gray-200'"></div></template></div>

                      @if($errors->any())
                        <div class="mt-3 rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-700">
                          <ul class="list-disc pl-4 space-y-0.5">
                            @foreach($errors->all() as $err)
                              <li>{{ $err }}</li>
                            @endforeach
                          </ul>
                        </div>
                      @endif

                      <form method="POST" action="{{ route('sponsor.komitmen.store', $event) }}" enctype="multipart/form-data" class="mt-5">@csrf
                        <div x-show="step===1" class="grid gap-5 md:grid-cols-12 items-start">
                          {{-- Kolom Kiri: Rekening & QRIS Besar Sesuai Pilihan --}}
                          <div class="md:col-span-5 rounded-2xl border border-brand/10 bg-brand-50/70 p-4 text-xs space-y-3">
                            <div>
                              <p class="font-bold text-brand">Tujuan Transfer Resmi Sponsora</p>
                              <p class="text-[11px] text-gray-600 mt-0.5">Scan QRIS atau salin nomor rekening berikut:</p>
                            </div>

                            @foreach($platformAccounts as $acc)
                              <div x-show="String(bankId) === '{{ $acc->id }}'" class="rounded-xl bg-white p-3 shadow-sm border border-gray-100 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                  <div>
                                    <p class="font-bold text-sm text-gray-800">{{ $acc->nama_bank }}{{ $acc->hasBankNumber() ? ' · '.$acc->nomor_rekening : ' (QRIS)' }}</p>
                                    <p class="text-[11px] text-gray-500">a.n. {{ $acc->atas_nama }}</p>
                                  </div>
                                  @if($acc->hasBankNumber())
                                    <button type="button" @click="salin('{{ $acc->nomor_rekening }}', 'modal-{{ $acc->id }}')" class="btn btn-outline btn-sm !py-1 !px-2.5 text-[11px]">
                                      <span x-text="copied === 'modal-{{ $acc->id }}' ? 'Tersalin ✓' : 'Salin'">Salin</span>
                                    </button>
                                  @endif
                                </div>

                                @if($acc->qris_url)
                                  <div class="border-t border-gray-100 pt-3 text-center">
                                    <button type="button"
                                            @click="zoomQris = '{{ $acc->qris_url }}'; zoomTitle = '{{ addslashes($acc->label()) }}'"
                                            class="group mx-auto block w-full rounded-xl border border-gray-200 bg-white p-2 transition hover:border-brand focus:outline-none">
                                      <img src="{{ $acc->qris_url }}" alt="QRIS {{ $acc->nama_bank }}" class="mx-auto w-full h-auto max-h-72 rounded-lg object-contain">
                                      <span class="mt-2 inline-flex items-center gap-1 rounded-full bg-brand-50 px-3 py-1 text-[11px] font-semibold text-brand transition group-hover:bg-brand group-hover:text-white">
                                        🔍 Perbesar QRIS Layar Penuh
                                      </span>
                                    </button>
                                  </div>
                                @else
                                  <p class="rounded-lg bg-gray-50 p-2.5 text-[11px] text-gray-500 text-center">
                                    Metode ini menggunakan transfer nomor rekening bank di atas.
                                  </p>
                                @endif
                              </div>
                            @endforeach
                          </div>

                          {{-- Kolom Kanan: Form Detail Pembayaran --}}
                          <div class="md:col-span-7 space-y-3.5">
                            <div>
                              <label class="label">Rekening / QRIS Sponsora yang Anda gunakan *</label>
                              <select name="bank_account_id" x-model="bankId" required class="input">
                                @foreach($platformAccounts as $acc)
                                  <option value="{{ $acc->id }}">{{ $acc->label() }}</option>
                                @endforeach
                              </select>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                              <div>
                                <label class="label">Nama pengirim (sesuai rekening)</label>
                                <input name="nama_pengirim" value="{{ old('nama_pengirim', $u->displayName()) }}" maxlength="100" class="input">
                              </div>
                              <div>
                                <label class="label">Tanggal transfer</label>
                                <input type="date" name="tanggal_transfer" value="{{ old('tanggal_transfer', now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="input">
                              </div>
                            </div>

                            {{-- <div><label class="label">Nominal donasi yang ditransfer (Rp) *</label><input type="number" name="nominal" x-model="nominal" min="10000" step="1" required class="input" placeholder="mis. 5000000"></div> --}}
                            <div>
                                <label class="label">Nominal donasi yang ditransfer (Rp) *</label>
                                <input
                                    type="text"
                                    inputmode="decimal"
                                    data-money
                                    autocomplete="off"
                                    name="nominal"
                                    x-model="nominal"
                                    required
                                    class="input"
                                    placeholder="mis. 5.000.000 atau 5.000.000,50"
                                >
                            </div>
                            <div><label class="label">Unggah bukti transfer (JPG/PNG/PDF, maks 5 MB) *</label><input type="file" name="bukti_pembayaran" accept=".jpg,.jpeg,.png,.pdf" required @change="buktiNama = $event.target.files[0]?.name || ''" class="input !p-2 text-xs"></div>
                            <div><label class="label">Bentuk dukungan</label><select name="bentuk_dukungan" x-model="bentuk" class="input"><option>Dana Tunai</option><option>Barang</option><option>Jasa / Layanan</option><option>Lainnya</option></select></div>
                            <div><label class="label">Catatan tambahan (opsional)</label><textarea name="catatan" rows="2" maxlength="500" class="input" placeholder="mis. Transfer atas nama PT ... pukul 14:15">{{ old('catatan') }}</textarea></div>
                            <div class="flex items-center justify-between gap-2 pt-1">
                              <span class="text-[11px] text-gray-500" x-show="!bankId || !nominal || Money.parse(nominal) < 10000 || !buktiNama">Pilih rekening tujuan, isi nominal (min. Rp 10.000), &amp; unggah bukti transfer.</span>
                              <button type="button" class="btn btn-primary ml-auto shrink-0" :disabled="!bankId || !nominal || Money.parse(nominal) < 10000 || !buktiNama" @click="step=2">Lanjut →</button>
                            </div>
                          </div>
                        </div>

                        <div x-show="step===2" x-cloak class="space-y-4">
                          <div class="rounded-xl border border-gray-100 p-4 text-sm"><p class="text-xs text-gray-500">Ringkasan klaim donasi via Escrow Sponsora</p>
                            <p class="mt-1 text-2xl font-bold text-brand" x-text="Money.rupiah(Money.parse(nominal))"></p><p class="text-gray-600" x-text="bentuk"></p></div>
                          <div class="rounded-xl bg-amber-50 p-3 text-xs text-amber-800">
                            <b>Admin Sponsora</b> akan memeriksa mutasi pada rekening platform, menerbitkan <b>Invoice resmi ke Inbox Anda</b> jika sudah sesuai, lalu menyalurkan dana kepada <b>{{ $event->organizer->nama_organisasi }}</b>.
                          </div>
                          <label class="flex items-start gap-2 text-sm"><input type="checkbox" x-model="setuju" class="mt-1 rounded"> Saya menyatakan telah mentransfer ke rekening resmi Sponsora dan bukti transfer yang diunggah benar.</label>
                          <div class="flex justify-between"><button type="button" class="btn btn-outline" @click="step=1">Kembali</button><button class="btn btn-primary" :disabled="!setuju">Kirim Donasi &amp; Bukti</button></div>
                        </div>
                      </form>

                      <div x-show="step===3" x-cloak class="py-6 text-center">
                        <div class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-lime text-2xl text-brand">✓</div>
                        <h4 class="mt-4 text-lg font-bold text-brand">Donasi &amp; Bukti Transfer Terkirim</h4>
                        <p class="mt-1 text-sm text-gray-500">Klaim sebesar @rp((int) $sukses) sedang menunggu konfirmasi Admin Sponsora. Invoice resmi akan dikirim ke Inbox Anda setelah dana terverifikasi.</p>
                        <div class="mt-5 flex justify-center gap-2"><a href="{{ route('sponsor.dashboard') }}" class="btn btn-primary btn-sm">Lihat Dashboard</a><button type="button" @click="open=false" class="btn btn-outline btn-sm">Tutup</button></div>
                      </div>
                    </div>
                  </div>
                </div>
              </template>

              {{-- Lightbox Perbesar QRIS Layar Penuh (Teleport ke body di atas semua layer) --}}
              <template x-teleport="body">
                <div x-show="zoomQris" x-cloak
                     class="fixed inset-0 z-[100] flex items-center justify-center bg-black/80 p-4 backdrop-blur-sm"
                     @click.self="zoomQris = null">
                  <div class="relative w-full max-w-lg rounded-3xl bg-white p-5 text-center shadow-2xl">
                    <div class="flex items-center justify-between gap-3 border-b border-gray-100 pb-3">
                      <div class="text-left">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-brand/70">Scan QRIS Resmi Sponsora</p>
                        <p class="text-sm font-bold text-gray-900" x-text="zoomTitle"></p>
                      </div>
                      <button type="button" @click="zoomQris = null" class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-gray-100 text-xl leading-none text-gray-600 hover:bg-gray-200">×</button>
                    </div>
                    <div class="mt-4 rounded-2xl bg-gray-50 p-3">
                      <img :src="zoomQris" alt="QRIS Diperbesar" class="mx-auto max-h-[75vh] w-auto max-w-full rounded-xl bg-white object-contain p-2 shadow-sm">
                    </div>
                    <div class="mt-4 flex justify-center gap-2">
                      <a :href="zoomQris" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Buka Gambar Asli ↗</a>
                      <button type="button" @click="zoomQris = null" class="btn btn-primary btn-sm">Tutup</button>
                    </div>
                  </div>
                </div>
              </template>
            </div>
          @endif

        {{-- ===== ORGANIZER ===== --}}
        @elseif($u?->isOrganizer())
          @if($u->organizerProfile?->id === $event->organizer_id)
            <div class="rounded-2xl bg-brand-50 p-5 space-y-3">
              <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-brand">Status Proposal Anda</span>
                <x-badge :s="$event->status"/>
              </div>

              @if($event->status === 'Perlu Revisi')
                @if($event->verifications->first()?->catatan)
                  <div class="rounded-xl border border-orange-200 bg-orange-50 p-3 text-xs text-orange-800">
                    <p class="font-bold">Catatan Perbaikan dari Admin:</p>
                    <p class="mt-1">{{ $event->verifications->first()->catatan }}</p>
                  </div>
                @endif
              @elseif($event->status === 'Menunggu Verifikasi')
                <p class="text-xs text-amber-800 italic">Proposal ini sedang dalam antrean verifikasi Admin sebelum tampil di katalog publik.</p>
              @elseif($event->status === 'Draft')
                <p class="text-xs text-gray-600">Proposal ini masih berstatus Draft dan belum dipublikasikan ke katalog.</p>
              @elseif($event->status === 'Terverifikasi')
                <p class="text-xs text-emerald-800 font-medium">✓ Proposal aktif dan dapat menerima pendanaan dari Sponsor melalui rekening bersama Sponsora.</p>
              @endif

              <div class="flex flex-col gap-2 pt-2">
                @if($event->isEditable())
                  <a href="{{ route('organizer.proposals.edit', $event) }}" class="btn btn-outline w-full text-center">Ubah Proposal</a>
                  <form method="POST" action="{{ route('organizer.proposals.ajukan', $event) }}"
                        data-confirm-kicker="Verifikasi Proposal"
                        data-confirm-title="Ajukan Proposal ke Admin?"
                        data-confirm="Setelah diajukan, proposal akan dikunci sementara dan ditinjau oleh Admin Sponsora sebelum tayang di katalog publik."
                        data-confirm-sponsor-label="Judul Kegiatan"
                        data-confirm-sponsor="{{ $event->judul }}"
                        data-confirm-btn="Ya, Ajukan Verifikasi"
                        data-confirm-variant="primary">
                    @csrf
                    <button class="btn btn-primary w-full" @disabled(! $u->isVerified())>
                      Ajukan Verifikasi Admin
                    </button>
                  </form>
                  @unless($u->isVerified())
                    <p class="text-[11px] text-amber-700 text-center">Akun Anda masih berstatus <b>{{ $u->status_verifikasi }}</b>. Proposal baru dapat diajukan setelah akun disetujui Admin.</p>
                  @endunless
                @elseif($event->status === 'Terverifikasi')
                  <form method="POST" action="{{ route('organizer.proposals.selesai', $event) }}"
                        data-confirm-kicker="Penyelesaian Kegiatan"
                        data-confirm-title="Tandai Kegiatan Telah Selesai?"
                        data-confirm="Kegiatan tidak lagi menerima komitmen baru dari Sponsor dan kewajiban pelaporan pertanggungjawaban (batas 14 hari) akan segera dibuka."
                        data-confirm-sponsor-label="Judul Kegiatan"
                        data-confirm-sponsor="{{ $event->judul }}"
                        data-confirm-btn="Ya, Tandai Selesai"
                        data-confirm-variant="lime">
                    @csrf
                    <button class="btn btn-lime w-full">Tandai Event Selesai</button>
                  </form>
                @elseif(in_array($event->status, ['Selesai', 'Dilaporkan']))
                  <a href="{{ route('organizer.laporan.show', $event) }}" class="btn btn-lime w-full text-center">Buka Laporan Pertanggungjawaban</a>
                @endif
              </div>
            </div>
          @else
            <div class="rounded-2xl bg-gray-100 p-5 text-center"><p class="text-sm font-bold text-brand">Tampilan Organizer</p>
              <p class="mt-1 text-xs text-gray-500">Akun Organizer dapat melihat progres pendanaan tetapi tidak dapat mendanai event ini.</p></div>
          @endif
        @elseif($u?->isAdmin())
          <div class="rounded-2xl bg-gray-100 p-5 text-center"><p class="text-sm font-bold text-brand">Tampilan Admin</p>
            <a href="{{ route('admin.proposal.show', $event) }}" class="mt-2 inline-block text-xs font-semibold text-brand underline">Buka di panel verifikasi</a></div>
        @else
          <a href="{{ route('login', ['role' => 'sponsor']) }}" class="btn btn-primary w-full !py-3.5">Masuk sebagai Sponsor untuk Mendanai</a>
          <p class="mt-3 text-center text-[11px] text-gray-500">Belum punya akun? <a href="{{ route('register', ['role' => 'sponsor']) }}" class="font-semibold text-brand underline">Daftar</a></p>
        @endif
        </div>
      </div>
    </aside>
  </div>
</div>
@endsection
