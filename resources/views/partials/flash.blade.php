<div class="mx-auto max-w-7xl empty:hidden">
  @if (session('success'))
    <div x-data="{ s: true }"
         x-show="s"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-1"
         class="mt-4 flex items-start gap-3 rounded-2xl border border-emerald-200/80 bg-white px-4 py-3.5 text-sm shadow-sm ring-1 ring-emerald-500/10">
      <span class="mt-0.5 grid h-7 w-7 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-700">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
        </svg>
      </span>
      <div class="min-w-0 flex-1">
        <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Berhasil</p>
        <p class="mt-0.5 text-sm text-gray-700">{{ session('success') }}</p>
      </div>
      <button type="button" @click="s = false" aria-label="Tutup notifikasi"
              class="grid h-7 w-7 shrink-0 place-items-center rounded-lg text-lg leading-none text-gray-400 transition hover:bg-gray-100 hover:text-gray-700">×</button>
    </div>
  @endif

  @if (session('error'))
    <div x-data="{ s: true }"
         x-show="s"
         class="mt-4 flex items-start gap-3 rounded-2xl border border-red-200/80 bg-white px-4 py-3.5 text-sm shadow-sm ring-1 ring-red-500/10">
      <span class="mt-0.5 grid h-7 w-7 shrink-0 place-items-center rounded-xl bg-red-100 text-red-600">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/>
        </svg>
      </span>
      <div class="min-w-0 flex-1">
        <p class="text-xs font-bold uppercase tracking-wider text-red-600">Perhatian</p>
        <p class="mt-0.5 text-sm text-gray-700">{{ session('error') }}</p>
      </div>
      <button type="button" @click="s = false" aria-label="Tutup peringatan"
              class="grid h-7 w-7 shrink-0 place-items-center rounded-lg text-lg leading-none text-gray-400 transition hover:bg-gray-100 hover:text-gray-700">×</button>
    </div>
  @endif

  @if ($errors->any())
    <div x-data="{ s: true }"
         x-show="s"
         class="mt-4 flex items-start gap-3 rounded-2xl border border-red-200/80 bg-white px-4 py-3.5 text-sm shadow-sm ring-1 ring-red-500/10">
      <span class="mt-0.5 grid h-7 w-7 shrink-0 place-items-center rounded-xl bg-red-100 text-red-600">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/>
        </svg>
      </span>
      <div class="min-w-0 flex-1">
        <p class="text-xs font-bold uppercase tracking-wider text-red-600">Periksa Kembali Input Anda</p>
        <ul class="mt-1 list-disc space-y-0.5 pl-4 text-xs text-red-700">
          @foreach ($errors->all() as $e)
            <li>{{ $e }}</li>
          @endforeach
        </ul>
      </div>
      <button type="button" @click="s = false" aria-label="Tutup daftar kesalahan"
              class="grid h-7 w-7 shrink-0 place-items-center rounded-lg text-lg leading-none text-gray-400 transition hover:bg-gray-100 hover:text-gray-700">×</button>
    </div>
  @endif
</div>
