<?php

namespace App\Http\Controllers;

use App\Models\Commitment;
use App\Models\Event;
use App\Models\EventVerification;
use App\Models\Notifikasi;
use App\Models\User;
use App\Models\BankAccount;
use App\Models\Payment;
use App\Models\Report;
use App\Models\ReportItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function dashboard()
    {
        $accepted = Commitment::where('status', 'Diterima')->get();

        $chart = collect(range(5, 0))->mapWithKeys(function ($i) use ($accepted) {
            $m = now()->subMonths($i);

            return [
                $m->translatedFormat('M') => $accepted
                    ->filter(fn ($c) => $c->updated_at->isSameMonth($m))
                    ->sum('nominal'),
            ];
        });

        return view('admin.dashboard', [
            'chart' => $chart,
            'stats' => [
                'akun' => User::whereIn('role', ['organizer', 'sponsor'])
                    ->where('status_verifikasi', 'Menunggu')->count(),
                'proposal' => Event::where('status', 'Menunggu Verifikasi')->count(),
                'aktif' => Event::where('status', 'Terverifikasi')->count(),
                'dana' => $accepted->sum('nominal'),
                'terlambat' => $this->laporanRows()
                    ->where('terlambat', true)->count(),
            ],
            'antrean' => Event::where('status', 'Menunggu Verifikasi')
                ->with('organizer')->latest()->take(5)->get(),
            'akunBaru' => User::whereIn('role', ['organizer', 'sponsor'])
                ->where('status_verifikasi', 'Menunggu')
                ->latest()->take(5)->get(),
            'perKategori' => Event::selectRaw('category_id, count(*) as total')
                ->groupBy('category_id')->with('category')->get(),
        ]);
    }

    // ---------- Verifikasi akun ----------
    public function akun(Request $request)
    {
        $status = $request->input('status', 'Menunggu');

        $users = User::whereIn('role', ['organizer', 'sponsor'])
            ->when(
                $status !== 'Semua',
                fn ($q) => $q->where('status_verifikasi', $status)
            )
            ->when(
                $request->role,
                fn ($q, $r) => $q->where('role', $r)
            )
            ->with(['organizerProfile', 'sponsorProfile'])
            ->latest()
            ->get();

        return view('admin.akun', compact('users', 'status'));
    }

    public function akunVerifikasi(Request $request, User $user)
    {
        abort_if($user->isAdmin(), 403);

        $data = $request->validate([
            'status' => 'required|in:Disetujui,Ditolak',
            'catatan' => 'nullable|required_if:status,Ditolak|string|max:500',
        ], [
            'catatan.required_if' => 'Catatan wajib diisi saat menolak akun.',
        ]);

        $catatan = $data['catatan'] ?? null;

        $user->update([
            'status_verifikasi' => $data['status'],
            'catatan_verifikasi' => $catatan,
        ]);

        $pesan = "Verifikasi akun Anda: {$data['status']}";
        $pesan .= $catatan ? " — {$catatan}" : '.';

        Notifikasi::kirim($user->id, $pesan);

        return back()->with(
            'success',
            "Akun {$user->displayName()} ditandai {$data['status']}."
        );
    }

    // ---------- Verifikasi proposal & publikasi katalog ----------
    public function proposals(Request $request)
    {
        $status = $request->input('status', 'Menunggu Verifikasi');

        $events = Event::with(['organizer', 'category'])
            ->when(
                $status !== 'Semua',
                fn ($q) => $q->where('status', $status)
            )
            ->latest()
            ->get();

        return view('admin.proposal', compact('events', 'status'));
    }

    public function proposalShow(Event $event)
    {
        $event->load(['organizer.user', 'category', 'verifications.admin']);

        return view('admin.proposal_show', compact('event'));
    }

    public function proposalVerifikasi(Request $request, Event $event)
    {
        abort_unless($event->status === 'Menunggu Verifikasi', 403);

        $data = $request->validate([
            'status' => 'required|in:Disetujui,Ditolak',
            'catatan' => 'nullable|required_if:status,Ditolak|string|max:1000',
        ], [
            'catatan.required_if' => 'Catatan perbaikan wajib diisi saat menolak.',
        ]);

        $catatan = $data['catatan'] ?? null;

        EventVerification::create([
            'event_id' => $event->id,
            'admin_id' => $request->user()->id,
            'status' => $data['status'],
            'catatan' => $catatan,
            'tanggal_verifikasi' => now(),
        ]);

        if ($data['status'] === 'Disetujui') {
            // Publikasi otomatis ke katalog
            $event->update(['status' => 'Terverifikasi']);
            $msg = "Proposal \"{$event->judul}\" disetujui dan tayang di katalog.";
        } else {
            $event->update(['status' => 'Perlu Revisi']);
            $msg = "Proposal \"{$event->judul}\" perlu revisi: {$catatan}";
        }

        Notifikasi::kirim($event->organizer->user_id, $msg, route('organizer.proposals'));

        return redirect()->route('admin.proposal')
            ->with('success', 'Hasil verifikasi tersimpan dan Organizer diberi tahu.');
    }

    // ---------- Monitoring ----------
    public function kegiatan(Request $request)
    {
        $events = Event::withFunding()
            ->with(['organizer', 'category'])
            ->when(
                $request->status,
                fn ($q, $s) => $q->where('status', $s)
            )
            ->when(
                $request->q,
                fn ($q, $s) => $q->where('judul', 'like', "%{$s}%")
            )
            ->latest()
            ->get();

        return view('admin.kegiatan', compact('events'));
    }

    public function kegiatanDestroy(Event $event)
    {
        if ($event->cover) {
            Storage::disk('public')->delete($event->cover);
        }
        if ($event->qris_image) {
            Storage::disk('public')->delete($event->qris_image);
        }

        Notifikasi::kirim(
            $event->organizer->user_id,
            "Kegiatan \"{$event->judul}\" dihapus oleh Admin."
        );

        $event->delete();

        return back()->with('success', 'Kegiatan dihapus.');
    }

    public function komitmen(Request $request)
    {
        $commitments = Commitment::with(['event.organizer', 'sponsor'])
            ->when(
                $request->status,
                fn ($q, $s) => $q->where('status', $s)
            )
            ->latest()
            ->get();

        return view('admin.komitmen', compact('commitments'));
    }

    private function laporanRows()
    {
        return Event::whereIn('status', Event::POST_EVENT_STATUSES)
            ->with(['organizer', 'reports'])
            ->get()
            ->map(function ($e) {
                $k = $e->reports->firstWhere('jenis', 'keuangan');
                $h = $e->reports->firstWhere('jenis', 'hasil_program');

                $lengkap = (bool) ($k?->isDeliveredWithoutRevision() && $h?->isDeliveredWithoutRevision());
                $perluRevisi = (bool) ($k?->needsRevision() || $h?->needsRevision());
                $menungguVerifikasi = (bool) ($k?->isPendingAdmin() || $h?->isPendingAdmin());
                $sudahDiajukan = $k && ($k->isDeliveredWithoutRevision() || $k->isPendingAdmin())
                    && $h && ($h->isDeliveredWithoutRevision() || $h->isPendingAdmin());

                return (object) [
                    'event' => $e,
                    'keuangan' => $k?->status ?? 'Belum dibuat',
                    'hasil' => $h?->status ?? 'Belum dibuat',
                    'lengkap' => $lengkap,
                    'perlu_revisi' => $perluRevisi,
                    'menunggu_verifikasi' => $menungguVerifikasi,
                    'terlambat' => ! $sudahDiajukan
                        && $e->batas_laporan
                        && $e->batas_laporan->isPast(),
                ];
            });
    }

    public function pelaporan(Request $request)
    {
        $semua = $this->laporanRows();

        $ringkasan = [
            'total' => $semua->count(),
            'menunggu' => $semua->where('menunggu_verifikasi', true)->count(),
            'belum' => $semua->where('lengkap', false)->count(),
            'terlambat' => $semua->where('terlambat', true)->count(),
        ];

        $rows = $semua
            ->when(
                $request->filter === 'menunggu',
                fn ($c) => $c->where('menunggu_verifikasi', true)
            )
            ->when(
                $request->filter === 'belum',
                fn ($c) => $c->where('lengkap', false)
            )
            ->when(
                $request->filter === 'terlambat',
                fn ($c) => $c->where('terlambat', true)
            );

        return view('admin.pelaporan', [
            'rows' => $rows->values(),
            'filter' => $request->filter,
            'ringkasan' => $ringkasan,
        ]);
    }

    public function pelaporanShow(Event $event)
    {
        abort_unless($event->isInReportingCycle(), 404);

        $event->load([
            'category',
            'organizer.user',
            'commitments' => fn ($q) => $q->where('status', 'Diterima')->where('nominal', '>', 0)
                ->with(['sponsor.user', 'payments']),
        ]);

        $keuangan = $event->report('keuangan')
            ?->load(['items.reviews.sponsor', 'items.pemeriksa', 'reviews.sponsor', 'verifier']);

        $hasil = $event->report('hasil_program')
            ?->load(['reviews.sponsor', 'verifier']);

        $batasLaporan = $event->batas_laporan;
        $sudahDiajukan = $keuangan && ($keuangan->isDeliveredWithoutRevision() || $keuangan->isPendingAdmin())
            && $hasil && ($hasil->isDeliveredWithoutRevision() || $hasil->isPendingAdmin());
        $isTerlambat = $batasLaporan && $batasLaporan->isPast() && ! $sudahDiajukan;

        // SCRUM-76: rekonsiliasi dana & pemeriksaan nota (multi-sponsor)
        $audit = $this->auditKeuangan($event, $keuangan);

        return view('admin.pelaporan_show', array_merge(
            compact('event', 'keuangan', 'hasil', 'isTerlambat'),
            $audit
        ));
    }

    /**
     * SCRUM-76: ringkasan audit dana — porsi tiap Sponsor, dana yang sudah terkonfirmasi,
     * status pemeriksaan nota per pos, serta peringatan yang perlu ditindaklanjuti Admin.
     */
    private function auditKeuangan(Event $event, ?Report $keuangan): array
    {
        $commitments = $event->commitments;
        $items = $keuangan?->items ?? collect();

        $sponsorIds = $commitments->pluck('sponsor_id')->unique()->values();
        $jumlahSponsor = $sponsorIds->count();
        $totalKomitmen = (float) $commitments->sum('nominal');
        $totalPengeluaran = $keuangan ? $keuangan->totalPengeluaran() : 0;

        // Dana terkonfirmasi: bukti transfer yang diverifikasi Admin (escrow),
        // atau komitmen legacy yang berstatus Terverifikasi.
        $terkonfirmasi = fn ($c) => ($v = (float) $c->payments->where('status', 'Terverifikasi')->sum(fn ($p) => $p->effectiveNominal())) > 0
            ? $v
            : ($c->status_pembayaran === 'Terverifikasi' ? (float) $c->nominal : 0);

        $sponsorRows = $commitments->groupBy('sponsor_id')->map(function ($group) use (
            $items, $totalKomitmen, $totalPengeluaran, $terkonfirmasi
        ) {
            $sponsor = $group->first()->sponsor;
            $nominal = (float) $group->sum('nominal');
            $porsi = $totalKomitmen > 0 ? $nominal / $totalKomitmen : 0;

            $reviewPerItem = $items->map(fn ($i) => $i->reviews->firstWhere('sponsor_id', $sponsor->id));

            return (object) [
                'sponsor' => $sponsor,
                'bentuk' => $group->pluck('bentuk_dukungan')->unique()->implode(', '),
                'nominal' => $nominal,
                'porsi' => round($porsi * 100, 1),
                'alokasi' => round($totalPengeluaran * $porsi, 2),
                'terkonfirmasi' => (float) $group->sum($terkonfirmasi),
                'item_total' => $items->count(),
                'item_valid' => $reviewPerItem->filter(fn ($r) => $r?->status === 'Valid')->count(),
                'item_masalah' => $reviewPerItem->filter(fn ($r) => $r && $r->status !== 'Valid')->count(),
                'item_belum' => $reviewPerItem->filter(fn ($r) => $r === null)->count(),
            ];
        })->values();

        $danaTerkonfirmasi = (float) $sponsorRows->sum('terkonfirmasi');

        // Status per pos: selisih penilaian antar Sponsor & Sponsor yang belum menilai
        $itemInfo = $items->mapWithKeys(function ($item) use ($jumlahSponsor) {
            $statuses = $item->reviews->pluck('status')->unique();

            return [$item->id => (object) [
                'konflik' => $statuses->count() > 1,
                'belum_dinilai' => max(0, $jumlahSponsor - $item->reviews->pluck('sponsor_id')->unique()->count()),
                'tanpa_nota' => blank($item->bukti_berkas),
            ]];
        });

        $diperiksa = $items->filter->isCheckedByAdmin();
        $bermasalah = $items->filter->isFlaggedByAdmin();

        $peringatan = collect();
        if ($keuangan && $totalPengeluaran > $totalKomitmen) {
            $peringatan->push('Total pengeluaran melebihi total dana komitmen Sponsor.');
        }
        if ($keuangan && $totalPengeluaran > $danaTerkonfirmasi) {
            $peringatan->push('Total pengeluaran melebihi dana yang sudah terkonfirmasi masuk (bukti transfer diverifikasi). Periksa pembayaran Sponsor.');
        }
        if ($items->contains(fn ($i) => blank($i->bukti_berkas))) {
            $peringatan->push($items->filter(fn ($i) => blank($i->bukti_berkas))->count().' pos pengeluaran tidak memiliki nota.');
        }
        if ($jumlahSponsor > 1 && $itemInfo->contains(fn ($x) => $x->konflik)) {
            $peringatan->push('Ada pos yang dinilai berbeda oleh Sponsor (sebagian Valid, sebagian bermasalah).');
        }

        return [
            'jumlahSponsor' => $jumlahSponsor,
            'sponsorRows' => $sponsorRows,
            'itemInfo' => $itemInfo,
            'peringatan' => $peringatan,
            'danaTerkonfirmasi' => $danaTerkonfirmasi,
            'ringkasanAudit' => (object) [
                'total' => $items->count(),
                'diperiksa' => $diperiksa->count(),
                'valid' => $items->where('status_admin', 'Valid')->count(),
                'bermasalah' => $bermasalah->count(),
                'belum' => $items->count() - $diperiksa->count(),
                'nominal_valid' => (float) $items->where('status_admin', 'Valid')->sum('nominal'),
                'nominal_bermasalah' => (float) $bermasalah->sum('nominal'),
                'selesai' => $items->isNotEmpty() && $diperiksa->count() === $items->count(),
            ],
        ];
    }

    /** SCRUM-76: Admin memverifikasi nota & rincian satu pos pengeluaran. */
    public function pelaporanVerifikasiItem(Request $request, Event $event, ReportItem $item)
    {
        abort_unless($event->isInReportingCycle(), 404);

        $report = $item->report;
        abort_unless($report && $report->event_id === $event->id && $report->jenis === 'keuangan', 404);
        abort_if($report->status === 'Draft', 403, 'Laporan masih draft dan belum dikirim Organizer.');

        $data = $request->validate([
            'status_admin' => 'required|in:Valid,Kurang Bukti,Perlu Revisi',
            'catatan_admin' => 'nullable|required_unless:status_admin,Valid|string|max:500',
        ], [
            'status_admin.required' => 'Pilih hasil pemeriksaan pos pengeluaran.',
            'status_admin.in' => 'Hasil pemeriksaan tidak valid.',
            'catatan_admin.required_unless' => 'Catatan wajib diisi jika nota/rincian tidak valid.',
        ]);

        if ($data['status_admin'] === 'Valid' && blank($item->bukti_berkas)) {
            return back()->withErrors([
                'status_admin' => "Pos \"{$item->uraian}\" tidak memiliki nota sehingga tidak dapat ditandai Valid.",
            ]);
        }

        $valid = $data['status_admin'] === 'Valid';
        $dikembalikan = false;

        DB::transaction(function () use ($request, $event, $item, $report, $data, $valid, &$dikembalikan) {
            $item->update([
                'status_admin' => $data['status_admin'],
                'catatan_admin' => $valid ? null : $data['catatan_admin'],
                'diperiksa_oleh' => $request->user()->id,
                'tanggal_diperiksa' => now(),
            ]);

            if (! $valid && in_array($report->status, ['Dikirim', 'Diterima'], true)) {
                // Laporan dikembalikan ke Organizer agar pos yang bermasalah diperbaiki.
                $report->update([
                    'status' => 'Perlu Revisi',
                    'status_verifikasi_admin' => 'Perlu Revisi',
                    'verified_by' => $request->user()->id,
                    'verified_at' => now(),
                ]);
                $event->fresh()?->syncReportingStatus();
                $dikembalikan = true;
            } elseif ($valid && $report->status === 'Perlu Revisi' && ! $report->isRejectedByAdmin()) {
                // Tanda Admin terakhir dicabut: status kembali mengikuti tanggapan Sponsor.
                $report->refreshStatusFromReviews();
            }
        });

        if (! $valid) {
            Notifikasi::kirim(
                $event->organizer->user_id,
                "Admin menandai pos \"{$item->uraian}\" pada laporan keuangan \"{$event->judul}\" ({$data['status_admin']}): {$data['catatan_admin']}",
                route('organizer.laporan.show', $event)
            );

            if ($dikembalikan) {
                $event->commitments()->where('status', 'Diterima')->where('nominal', '>', 0)
                    ->with('sponsor')->get()->unique('sponsor_id')
                    ->each(fn ($c) => Notifikasi::kirim(
                        $c->sponsor->user_id,
                        "Laporan keuangan \"{$event->judul}\" dikembalikan ke Organizer: Admin menemukan pos yang perlu diperbaiki.",
                        route('sponsor.laporan.show', $event)
                    ));
            }
        }

        return back()->with('success', $valid
            ? "Pos \"{$item->uraian}\" ditandai Valid."
            : "Pos \"{$item->uraian}\" ditandai {$data['status_admin']}; Organizer diberi tahu.");
    }

    /** Verifikasi satu pintu laporan (Keuangan / Hasil Program) sebelum diteruskan ke Sponsor. */
    public function pelaporanVerifikasi(Request $request, Event $event, Report $report)
    {
        abort_unless($event->isInReportingCycle() && $report->event_id === $event->id, 404);
        abort_if($report->status === 'Draft', 403, 'Laporan masih draft dan belum diajukan Organizer.');

        $data = $request->validate([
            'keputusan' => 'required|in:Disetujui,Perlu Revisi',
            'catatan_admin' => 'nullable|required_if:keputusan,Perlu Revisi|string|max:1000',
        ], [
            'keputusan.required' => 'Pilih keputusan verifikasi laporan.',
            'keputusan.in' => 'Keputusan verifikasi tidak valid.',
            'catatan_admin.required_if' => 'Catatan perbaikan wajib diisi saat mengembalikan laporan ke Organizer.',
        ]);

        $label = $report->jenis === 'keuangan' ? 'laporan keuangan' : 'laporan hasil program';

        if ($data['keputusan'] === 'Disetujui') {
            if ($report->jenis === 'keuangan') {
                $items = $report->items()->get();

                if ($items->isEmpty()) {
                    throw ValidationException::withMessages([
                        'keputusan' => 'Laporan keuangan belum memiliki rincian pos pengeluaran.',
                    ]);
                }

                if ($items->contains(fn (ReportItem $i) => blank($i->bukti_berkas))) {
                    throw ValidationException::withMessages([
                        'keputusan' => 'Tidak dapat menyetujui laporan karena masih ada pos pengeluaran tanpa bukti nota.',
                    ]);
                }

                if ($items->contains->isFlaggedByAdmin()) {
                    throw ValidationException::withMessages([
                        'keputusan' => 'Masih ada pos pengeluaran yang ditandai Kurang Bukti atau Perlu Revisi. Kembalikan ke Organizer untuk diperbaiki atau ubah status pos menjadi Valid.',
                    ]);
                }
            } else {
                if ($report->isDocumentMode() && blank($report->berkas_laporan)) {
                    throw ValidationException::withMessages([
                        'keputusan' => 'Dokumen PDF laporan hasil program belum tersedia.',
                    ]);
                }

                if (! $report->isDocumentMode() && (blank($report->ringkasan) || blank($report->capaian_hasil))) {
                    throw ValidationException::withMessages([
                        'keputusan' => 'Isian ringkasan dan capaian hasil program belum lengkap.',
                    ]);
                }
            }

            DB::transaction(function () use ($request, $event, $report, $data) {
                if ($report->jenis === 'keuangan') {
                    $report->items()
                        ->where('status_admin', 'Belum Diperiksa')
                        ->update([
                            'status_admin' => 'Valid',
                            'diperiksa_oleh' => $request->user()->id,
                            'tanggal_diperiksa' => now(),
                        ]);
                }

                $report->reviews()->delete();

                $report->update([
                    'status' => 'Dikirim',
                    'status_verifikasi_admin' => 'Disetujui',
                    'catatan_admin' => $data['catatan_admin'] ?? null,
                    'verified_by' => $request->user()->id,
                    'verified_at' => now(),
                    'tanggal_kirim' => now(),
                ]);

                $event->fresh()?->syncReportingStatus();
            });

            $event->commitments()
                ->where('status', 'Diterima')
                ->where('nominal', '>', 0)
                ->with('sponsor')
                ->get()
                ->unique('sponsor_id')
                ->each(fn ($c) => Notifikasi::kirim(
                    $c->sponsor->user_id,
                    ucfirst($label) . " \"{$event->judul}\" telah diverifikasi Admin dan dikirim.",
                    route('sponsor.laporan.show', $event)
                ));

            Notifikasi::kirim(
                $event->organizer->user_id,
                ucfirst($label) . " \"{$event->judul}\" disetujui Admin dan diteruskan ke Sponsor.",
                route('organizer.laporan.show', $event)
            );

            return back()->with('success', ucfirst($label) . ' disetujui Admin dan diteruskan ke Sponsor.');
        }

        $report->update([
            'status' => 'Perlu Revisi',
            'status_verifikasi_admin' => 'Perlu Revisi',
            'catatan_admin' => $data['catatan_admin'],
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        $event->fresh()?->syncReportingStatus();

        Notifikasi::kirim(
            $event->organizer->user_id,
            "Admin meminta revisi {$label} \"{$event->judul}\": {$data['catatan_admin']}",
            route('organizer.laporan.show', $event)
        );

        return back()->with('success', ucfirst($label) . ' dikembalikan ke Organizer untuk diperbaiki.');
    }

    // ---------- Rekening & QRIS tujuan transfer platform (SCRUM-81 + Escrow) ----------
    private function rekeningRules(): array
    {
        return [
            'nama_bank' => 'required|string|max:50',
            'nomor_rekening' => ['nullable', 'string', 'max:30', 'regex:/^[0-9\- ]{5,30}$/'],
            'atas_nama' => 'required|string|max:100',
            'catatan' => 'nullable|string|max:255',
            'qris_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hapus_qris' => 'nullable|boolean',
        ];
    }

    private function prepareBankAccountData(Request $request, array $data, ?BankAccount $rekening = null): array
    {
        $hasBank = filled($data['nomor_rekening'] ?? null);
        $hapusQris = $request->boolean('hapus_qris');
        $hasQris = $request->hasFile('qris_image')
            || ($rekening && filled($rekening->qris_image) && ! $hapusQris);

        if (! $hasBank && ! $hasQris) {
            throw ValidationException::withMessages([
                'metode_rekening' => 'Minimal isi Nomor Rekening Bank atau unggah Foto QRIS resmi platform.',
            ]);
        }

        unset($data['hapus_qris']);

        if (! $hasBank) {
            $data['nomor_rekening'] = null;
        }

        if ($request->hasFile('qris_image')) {
            if ($rekening?->qris_image) {
                Storage::disk('public')->delete($rekening->qris_image);
            }
            $data['qris_image'] = $request->file('qris_image')->store('rekening-qris', 'public');
        } elseif ($hapusQris && $rekening?->qris_image) {
            Storage::disk('public')->delete($rekening->qris_image);
            $data['qris_image'] = null;
        }

        return $data;
    }

    public function rekening()
    {
        return view('admin.rekening', [
            'accounts' => BankAccount::orderByDesc('is_active')->latest()->get(),
        ]);
    }

    public function rekeningStore(Request $request)
    {
        $data = $request->validate($this->rekeningRules(), [
            'nomor_rekening.regex' => 'Nomor rekening hanya boleh berisi angka, spasi, atau tanda hubung.',
            'qris_image.max' => 'Ukuran gambar QRIS maksimal 2 MB.',
        ]);

        $data = $this->prepareBankAccountData($request, $data);

        BankAccount::create($data + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Rekening / QRIS tujuan platform ditambahkan.');
    }

    public function rekeningUpdate(Request $request, BankAccount $rekening)
    {
        $data = $request->validate($this->rekeningRules(), [
            'nomor_rekening.regex' => 'Nomor rekening hanya boleh berisi angka, spasi, atau tanda hubung.',
            'qris_image.max' => 'Ukuran gambar QRIS maksimal 2 MB.',
        ]);

        $data = $this->prepareBankAccountData($request, $data, $rekening);

        $rekening->update($data);

        return back()->with('success', 'Rekening / QRIS tujuan platform diperbarui.');
    }

    public function rekeningToggle(BankAccount $rekening)
    {
        $rekening->update(['is_active' => ! $rekening->is_active]);

        return back()->with('success', $rekening->is_active ? 'Rekening diaktifkan.' : 'Rekening dinonaktifkan.');
    }

    public function rekeningDestroy(BankAccount $rekening)
    {
        if ($rekening->qris_image) {
            Storage::disk('public')->delete($rekening->qris_image);
        }

        $rekening->delete();

        return back()->with('success', 'Rekening dihapus.');
    }

    // ---------- Verifikasi dana masuk & penyaluran ke Organizer (Escrow) ----------
    public function pembayaran(Request $request)
    {
        $status = $request->input('status', 'Menunggu Verifikasi');

        $payments = Payment::with(['commitment.sponsor', 'commitment.event.organizer', 'commitment.disburser', 'verifier', 'bankAccount'])
            ->when($status === 'Perlu Disalurkan', fn ($q) => $q->where('status', 'Terverifikasi')
                ->whereHas('commitment', fn ($c) => $c->where('status_pembayaran', 'Terverifikasi')
                    ->where('nominal', '>', 0)
                    ->where('status_penyaluran', 'Menunggu Penyaluran')))
            ->when($status === 'Sudah Disalurkan', fn ($q) => $q->where('status', 'Terverifikasi')
                ->whereHas('commitment', fn ($c) => $c->where('status_penyaluran', 'Disalurkan')))
            ->when(in_array($status, ['Menunggu Verifikasi', 'Terverifikasi', 'Ditolak'], true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->get();

        $perluDisalurkanQuery = Commitment::where('status_pembayaran', 'Terverifikasi')
            ->where('nominal', '>', 0)
            ->where('status_penyaluran', 'Menunggu Penyaluran');

        return view('admin.pembayaran', [
            'payments' => $payments,
            'status' => $status,
            'stats' => [
                'menunggu' => Payment::where('status', 'Menunggu Verifikasi')->count(),
                'terverifikasi' => (float) Payment::where('status', 'Terverifikasi')->get()->sum(fn (Payment $p) => $p->effectiveNominal()),
                'perlu_disalurkan' => (clone $perluDisalurkanQuery)->count(),
                'nominal_perlu_disalurkan' => (float) (clone $perluDisalurkanQuery)->sum('nominal'),
                'sudah_disalurkan' => (float) Commitment::where('status_penyaluran', 'Disalurkan')->sum('nominal_disalurkan'),
                'ditolak' => Payment::where('status', 'Ditolak')->count(),
            ],
        ]);
    }

    public function pembayaranVerifikasi(Request $request, Payment $payment)
    {
        abort_unless($payment->isPending(), 403, 'Pembayaran ini sudah diverifikasi.');

        $data = $request->validate([
            'status' => 'required|in:Disetujui,Ditolak',
            'nominal_tervalidasi' => 'nullable|numeric|decimal:0,2|min:0|max:100000000000',
            'catatan' => 'nullable|required_if:status,Ditolak|string|max:500',
        ], [
            'catatan.required_if' => 'Catatan wajib diisi saat menolak bukti transfer.',
        ]);

        $disetujui = $data['status'] === 'Disetujui';
        $adminId = $request->user()->id;

        [$c, $valid, $klaim, $invoiceNo] = DB::transaction(function () use ($payment, $data, $disetujui, $adminId) {
            $p = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            abort_unless($p->isPending(), 403, 'Pembayaran ini sudah diverifikasi.');

            $commitment = Commitment::whereKey($p->commitment_id)->lockForUpdate()->firstOrFail();
            $klaim = (float) ($commitment->nominal_klaim ?? $p->nominal_transfer);

            if ($disetujui) {
                $valid = array_key_exists('nominal_tervalidasi', $data) && $data['nominal_tervalidasi'] !== null
                    ? (float) $data['nominal_tervalidasi']
                    : (float) $p->nominal_transfer;

                $invoiceNo = 'INV-SPO-' . now()->format('Ymd') . '-' . str_pad((string) $commitment->id, 4, '0', STR_PAD_LEFT);

                $p->update([
                    'status' => 'Terverifikasi',
                    'nominal_tervalidasi' => $valid,
                    'catatan_admin' => $data['catatan'] ?? null,
                    'verified_by' => $adminId,
                    'tanggal_verifikasi' => now(),
                ]);

                $commitment->update([
                    'nominal_klaim' => $klaim,
                    'nominal_tervalidasi' => $valid,
                    'nominal' => $valid,
                    'status' => 'Diterima',
                    'status_pembayaran' => 'Terverifikasi',
                    'validated_by' => $adminId,
                    'catatan_admin' => $data['catatan'] ?? null,
                    'nomor_invoice' => $invoiceNo,
                    'tanggal_validasi' => now(),
                    'status_penyaluran' => $valid > 0 ? 'Menunggu Penyaluran' : 'Tidak Disalurkan',
                ]);

                return [$commitment, $valid, $klaim, $invoiceNo];
            }

            $p->update([
                'status' => 'Ditolak',
                'catatan_admin' => $data['catatan'],
                'verified_by' => $adminId,
                'tanggal_verifikasi' => now(),
            ]);

            $commitment->update([
                'status_pembayaran' => 'Ditolak',
                'catatan_admin' => $data['catatan'],
                'status_penyaluran' => 'Belum Siap',
            ]);

            return [$commitment, 0, $klaim, null];
        });

        $c->load(['event.organizer', 'sponsor']);
        $judul = $c->event->judul;

        if ($disetujui) {
            $validFormatted = 'Rp ' . \App\Support\Money::number($valid);
            $pesanSponsor = "Invoice {$invoiceNo}: Pembayaran Anda untuk \"{$judul}\" telah dikonfirmasi Admin sebesar {$validFormatted}.";
            if (! \App\Support\Money::equals($klaim, $valid)) {
                $klaimFormatted = 'Rp ' . \App\Support\Money::number($klaim);
                $pesanSponsor .= " (Disesuaikan dari klaim awal {$klaimFormatted}).";
            }

            Notifikasi::kirim($c->sponsor->user_id, $pesanSponsor, route('sponsor.inbox.show', $c));
            Notifikasi::kirim(
                $c->event->organizer->user_id,
                "Dana dari {$c->sponsor->nama_perusahaan} untuk \"{$judul}\" sebesar {$validFormatted} telah dikonfirmasi Admin dan masuk antrean penyaluran.",
                route('organizer.komitmen')
            );

            return back()->with('success', "Dana dikonfirmasi sebesar {$validFormatted}. Invoice {$invoiceNo} terkirim ke Inbox Sponsor.");
        }

        Notifikasi::kirim(
            $c->sponsor->user_id,
            "Bukti transfer untuk \"{$judul}\" ditolak Admin: {$data['catatan']}. Silakan unggah ulang.",
            route('sponsor.pembayaran', $c)
        );

        return back()->with('success', 'Bukti transfer ditolak, Sponsor diberi tahu.');
    }

    public function pembayaranSalurkan(Request $request, Payment $payment)
    {
        $payment->loadMissing('commitment.event.organizer', 'commitment.sponsor');
        abort_unless(
            $payment->isVerified() && $payment->commitment?->needsDisbursement(),
            403,
            'Pembayaran ini belum terverifikasi atau sudah disalurkan ke Organizer.'
        );

        $data = $request->validate([
            'tanggal_penyaluran' => 'required|date|before_or_equal:today',
            'bukti_penyaluran' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'catatan_penyaluran' => 'nullable|string|max:500',
        ], [
            'tanggal_penyaluran.required' => 'Tanggal penyaluran dana wajib diisi.',
            'tanggal_penyaluran.before_or_equal' => 'Tanggal penyaluran tidak boleh di masa depan.',
            'bukti_penyaluran.required' => 'Bukti penyaluran dana ke Organizer wajib diunggah.',
            'bukti_penyaluran.mimes' => 'Bukti penyaluran harus berformat JPG, PNG, atau PDF.',
            'bukti_penyaluran.max' => 'Ukuran bukti penyaluran maksimal 5 MB.',
        ]);

        $path = $request->file('bukti_penyaluran')->store('disbursements/bukti', 'local');
        $adminId = $request->user()->id;

        $disbursed = DB::transaction(function () use ($payment, $data, $path, $adminId) {
            $p = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $c = Commitment::whereKey($p->commitment_id)->with('event.organizer', 'sponsor')->lockForUpdate()->firstOrFail();

            abort_unless($p->isVerified() && $c->needsDisbursement(), 403, 'Dana untuk komitmen ini sudah disalurkan.');

            $event = $c->event;
            $tujuan = $event->hasBankAccount()
                ? "{$event->nama_bank} {$event->nomor_rekening} a.n. {$event->atas_nama_rekening}"
                : ($event->qris_image ? 'QRIS Organizer (' . $event->organizer->nama_organisasi . ')' : 'Rekening Organizer');

            $c->update([
                'status_penyaluran' => 'Disalurkan',
                'nominal_disalurkan' => $c->nominal,
                'rekening_penyaluran' => $tujuan,
                'bukti_penyaluran' => $path,
                'tanggal_penyaluran' => Carbon::parse($data['tanggal_penyaluran'])->setTimeFrom(now()),
                'disalurkan_oleh' => $adminId,
                'catatan_penyaluran' => $data['catatan_penyaluran'] ?? null,
            ]);

            return $c;
        });

        $nominalText = 'Rp ' . \App\Support\Money::number($disbursed->nominal_disalurkan);
        $judul = $disbursed->event->judul;

        Notifikasi::kirim(
            $disbursed->event->organizer->user_id,
            "Dana {$nominalText} dari {$disbursed->sponsor->nama_perusahaan} untuk \"{$judul}\" telah disalurkan Admin ke rekening Anda.",
            route('organizer.komitmen')
        );
        Notifikasi::kirim(
            $disbursed->sponsor->user_id,
            "Dana Anda ({$nominalText}) untuk \"{$judul}\" telah disalurkan Admin ke {$disbursed->event->organizer->nama_organisasi}.",
            route('progress.show', $disbursed->event)
        );

        return back()->with('success', "Dana {$nominalText} berhasil disalurkan ke {$disbursed->event->organizer->nama_organisasi}.");
    }
}