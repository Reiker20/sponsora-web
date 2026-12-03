{{-- Global Custom Confirmation Modal (menggantikan window.confirm bawaan browser) --}}
<div x-data="{
  open: false,
  submitting: false,
  kicker: 'Konfirmasi Tindakan',
  title: 'Lanjutkan Tindakan Ini?',
  message: '',
  btnText: 'Ya, Lanjutkan',
  cancelText: 'Batal',
  variant: 'primary',
  sponsorLabel: 'Pihak Terkait',
  sponsor: '',
  target: '',
  nominal: '',
  pendingForm: null,
  pendingSubmitter: null,

  formatRupiah(val) {
    if (val === '' || val === null || val === undefined) return '';
    const num = window.Money ? window.Money.parse(val) : Number(val);
    if (!Number.isFinite(num)) return '';
    return window.Money ? window.Money.rupiah(num) : 'Rp ' + num.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  },

  openFromEvent(detail) {
    const { form, submitter, source } = detail;
    this.pendingForm = form;
    this.pendingSubmitter = submitter || null;
    this.submitting = false;

    this.variant = source.dataset.confirmVariant || 'primary';
    this.kicker = source.dataset.confirmKicker || (this.variant === 'danger' ? 'Konfirmasi Penghapusan' : 'Konfirmasi Sistem Sponsora');
    this.title = source.dataset.confirmTitle || 'Lanjutkan Tindakan Ini?';
    this.message = source.dataset.confirm || '';
    this.btnText = source.dataset.confirmBtn || 'Ya, Lanjutkan';
    this.cancelText = source.dataset.confirmCancel || 'Batal';
    this.sponsorLabel = source.dataset.confirmSponsorLabel || 'Pihak Terkait';
    this.sponsor = source.dataset.confirmSponsor || '';
    this.target = source.dataset.confirmTarget || '';

    let rawNominal = source.dataset.confirmNominal || '';
    if (source.dataset.confirmNominalInput && form) {
      const inputEl = form.querySelector(`[name='${source.dataset.confirmNominalInput}']`);
      if (inputEl && inputEl.value !== '') {
        rawNominal = inputEl.value;
      }
    }
    this.nominal = rawNominal !== '' ? this.formatRupiah(rawNominal) : '';
    this.open = true;
  },

  close() {
    if (this.submitting) return;
    this.open = false;
    this.pendingForm = null;
    this.pendingSubmitter = null;
  },

  proceed() {
    if (!this.pendingForm || this.submitting) return;
    this.submitting = true;
    const f = this.pendingForm;
    const sub = this.pendingSubmitter;
    f.dataset.confirmBypass = '1';

    if (typeof f.requestSubmit === 'function') {
      if (sub && f.contains(sub)) {
        f.requestSubmit(sub);
      } else {
        f.requestSubmit();
      }
    } else {
      if (sub && sub.name) {
        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = sub.name;
        hidden.value = sub.value;
        f.appendChild(hidden);
      }
      f.submit();
    }
  }
}"
@sponsora-confirm.window="openFromEvent($event.detail)"
@keydown.escape.window="if (open) close()"
x-show="open"
x-cloak
class="fixed inset-0 z-[110] overflow-y-auto bg-gray-950/60 backdrop-blur-[3px]"
x-transition:enter="transition ease-out duration-200"
x-transition:enter-start="opacity-0"
x-transition:enter-end="opacity-100"
x-transition:leave="transition ease-in duration-150"
x-transition:leave-start="opacity-100"
x-transition:leave-end="opacity-0">
  <div class="flex min-h-full items-center justify-center p-4 sm:p-6" @click.self="close()">
    <div x-show="open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-2 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-2 scale-95"
         class="relative w-full max-w-md overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-2xl">

      {{-- Top Accent Strip --}}
      <div class="h-1.5 w-full"
           :class="{
             'bg-gradient-to-r from-brand via-emerald-600 to-lime': variant === 'primary',
             'bg-gradient-to-r from-lime via-emerald-400 to-brand': variant === 'lime',
             'bg-gradient-to-r from-red-600 via-rose-500 to-orange-400': variant === 'danger'
           }"></div>

      <div class="p-6">
        {{-- Header Icon & Title --}}
        <div class="flex items-start gap-4">
          <div class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl ring-8"
               :class="{
                 'bg-brand-50 text-brand ring-brand-50/50': variant === 'primary',
                 'bg-lime/30 text-brand ring-lime/15': variant === 'lime',
                 'bg-red-50 text-red-600 ring-red-50/60': variant === 'danger'
               }">
            {{-- Shield / Check Icon (Primary & Lime) --}}
            <svg x-show="variant !== 'danger'" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/>
            </svg>
            {{-- Warning / Trash Icon (Danger) --}}
            <svg x-show="variant === 'danger'" x-cloak class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/>
            </svg>
          </div>

          <div class="min-w-0 flex-1">
            <p class="text-[11px] font-bold uppercase tracking-wider"
               :class="variant === 'danger' ? 'text-red-600' : 'text-brand/70'"
               x-text="kicker"></p>
            <h3 class="mt-0.5 text-lg font-bold leading-snug text-gray-900" x-text="title"></h3>
          </div>

          <button type="button" @click="close()" :disabled="submitting" aria-label="Tutup"
                  class="grid h-8 w-8 shrink-0 place-items-center rounded-full text-lg leading-none text-gray-400 transition hover:bg-gray-100 hover:text-gray-700">
            ×
          </button>
        </div>

        {{--Contextual Transaction / Entity Summary Box --}}
        <template x-if="sponsor || target || nominal">
          <div class="mt-4 rounded-2xl border border-brand/10 bg-brand-50/50 p-3.5 text-xs space-y-1.5">
            <div x-show="nominal" class="flex items-center justify-between gap-2 border-b border-brand/10 pb-2">
              <span class="font-medium text-gray-500">Nominal Transaksi</span>
              <span class="text-base font-bold text-brand" x-text="nominal"></span>
            </div>
            <div x-show="sponsor" class="flex items-start justify-between gap-3">
              <span class="shrink-0 text-gray-500" x-text="sponsorLabel"></span>
              <span class="text-right font-semibold text-gray-800" x-text="sponsor"></span>
            </div>
            <div x-show="target" class="flex items-start justify-between gap-3">
              <span class="shrink-0 text-gray-500">Detail / Tujuan</span>
              <span class="text-right font-medium text-gray-700" x-text="target"></span>
            </div>
          </div>
        </template>

        {{-- Body Message --}}
        <p class="mt-4 text-sm leading-relaxed text-gray-600" x-text="message"></p>

        {{-- Action Buttons --}}
        <div class="mt-6 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
          <button type="button"
                  @click="close()"
                  :disabled="submitting"
                  class="btn btn-outline w-full sm:w-auto !border-gray-200 !text-gray-700 hover:!bg-gray-50"
                  x-text="cancelText">
          </button>

          <button type="button"
                  @click="proceed()"
                  :disabled="submitting"
                  class="btn w-full sm:w-auto shadow-sm"
                  :class="{
                    'btn-primary': variant === 'primary',
                    'btn-lime': variant === 'lime',
                    'btn-danger': variant === 'danger'
                  }">
            <span x-show="!submitting" x-text="btnText"></span>
            <span x-show="submitting" x-cloak class="inline-flex items-center gap-2">
              <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
              </svg>
              Memproses...
            </span>
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  if (!window.__sponsoraConfirmBound) {
    window.__sponsoraConfirmBound = true;
    document.addEventListener('submit', function (e) {
      const form = e.target;
      if (!(form instanceof HTMLFormElement)) return;
      if (form.dataset.confirmBypass === '1') {
        delete form.dataset.confirmBypass;
        return;
      }
      const submitter = e.submitter;
      const source = (submitter && submitter.hasAttribute('data-confirm'))
        ? submitter
        : (form.hasAttribute('data-confirm') ? form : null);

      if (!source) return;

      e.preventDefault();
      window.dispatchEvent(new CustomEvent('sponsora-confirm', {
        detail: { form, submitter, source }
      }));
    });
  }
</script>
