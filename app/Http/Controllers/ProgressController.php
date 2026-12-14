<?php

namespace App\Http\Controllers;

use App\Models\Commitment;
use App\Models\Event;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\Request;

class ProgressController extends Controller
{
    /** SCRUM-78: progress screen event multi-sponsor (aliran dana dan status laporan tiap Sponsor) */
    public function show(Request $request, Event $event)
    {
        /** @var User $user */
        $user = $request->user();
        $viewerSponsorId = $this->authorizeViewer($user, $event);
        $isStaff = ! $user->isSponsor();

        $event->loadMissing(['organizer', 'category']);

        $commitments = $event->commitments()->with('sponsor')->get()
            ->sortBy([
                fn ($a, $b) => ($a->status === 'Diterima' ? 0 : 1) <=> ($b->status === 'Diterima' ? 0 : 1),
                fn ($a, $b) => $b->nominal <=> $a->nominal,
                fn ($a, $b) => $a->id <=> $b->id,
            ])->values();

        // Dana tervalidasi: komitmen Diterima dengan nominal > 0 (sponsor fiktif Rp 0 tidak dihitung).
        $sah = $commitments->filter(fn (Commitment $c) => $this->isValidated($c));
        $sponsorSahIds = $sah->pluck('sponsor_id')->unique()->values();
        $totalMasuk = (float) $sah->sum('nominal');
        $totalMenunggu = (float) $commitments->where('status', 'Menunggu Tanggapan')
            ->sum(fn (Commitment $c) => $c->nominal_klaim ?? $c->nominal);

        $target = (float) $event->target_dana;
        $persen = $target > 0 ? min(100, (int) round($totalMasuk / $target * 100)) : 0;
        $kebutuhan = max(0, $target - $totalMasuk);

        $keuangan = $event->report('keuangan');
        $hasil = $event->report('hasil_program');
        $keuangan?->load('reviews');
        $hasil?->load('reviews');

        $rows = $commitments->map(function (Commitment $c) use ($isStaff, $viewerSponsorId, $totalMasuk, $keuangan, $hasil) {
            $validated = $this->isValidated($c);
            $milikSaya = $viewerSponsorId !== null && $c->sponsor_id === $viewerSponsorId;
            $bolehDetail = $isStaff || $milikSaya;

            if ($validated) {
                $statusDana = 'Tervalidasi';
            } elseif ($c->status === 'Diterima') {
                $statusDana = 'Dana Tidak Diterima';
            } elseif ($c->status_pembayaran === 'Menunggu Verifikasi') {
                $statusDana = 'Menunggu Validasi';
            } else {
                $statusDana = $c->status;
            }

            return (object) [
                'id' => $c->id,
                'nama' => $c->sponsor?->nama_perusahaan ?? 'Sponsor',
                'milik_saya' => $milikSaya,
                'detail' => $bolehDetail,
                'klaim' => (float) ($c->nominal_klaim ?? $c->nominal),
                'valid' => $validated ? (float) $c->nominal : 0.0,
                'disesuaikan' => $c->hasNominalAdjustment(),
                'porsi' => ($validated && $totalMasuk > 0) ? round($c->nominal / $totalMasuk * 100, 1) : 0,
                'status_dana' => $statusDana,
                'nomor_invoice' => ($bolehDetail && $c->hasInvoice()) ? $c->nomor_invoice : null,
                'langkah' => [
                    'bukti' => filled($c->bukti_pembayaran),
                    'validasi' => $c->status_pembayaran === 'Terverifikasi',
                    'invoice' => $c->hasInvoice(),
                    'penyaluran' => $c->isDisbursed(),
                ],
                'keuangan' => $this->tanggapan($keuangan, $c, $validated),
                'hasil' => $this->tanggapan($hasil, $c, $validated),
            ];
        });

        $ringkasLaporan = collect(['keuangan' => $keuangan, 'hasil' => $hasil])->map(function (?Report $r) use ($sponsorSahIds) {
            $terkirim = $r && $r->isSent();
            $status = ! $r
                ? 'Belum Dibuat'
                : ($terkirim
                    ? $r->status
                    : ($r->isPendingAdmin() ? 'Menunggu Verifikasi' : 'Belum Dikirim'));

            return [
                'status' => $status,
                'tanggal' => $terkirim ? $r->tanggal_kirim : null,
                'respon' => $terkirim ? $r->reviews->whereIn('sponsor_id', $sponsorSahIds)->pluck('sponsor_id')->unique()->count() : 0,
                'total' => $sponsorSahIds->count(),
            ];
        });

        // Pengeluaran: Sponsor hanya melihatnya setelah laporan keuangan dikirim.
        $pengeluaran = ($keuangan && ($isStaff || $keuangan->isSent())) ? $keuangan->totalPengeluaran() : null;
        $sisaDana = $pengeluaran !== null ? $totalMasuk - $pengeluaran : null;

        $lengkap = (bool) ($keuangan?->isDeliveredWithoutRevision() && $hasil?->isDeliveredWithoutRevision());
        $perluRevisi = (bool) ($keuangan?->needsRevision() || $hasil?->needsRevision());
        $batas = $event->batas_laporan;
        $terlambat = (bool) ($batas && ! $lengkap && $batas->isPast());
        $sisaHariLaporan = ($batas && ! $lengkap && ! $batas->isPast())
            ? (int) now()->startOfDay()->diffInDays($batas, false)
            : null;

        $semuaDisetujui = $sponsorSahIds->isNotEmpty()
            && $keuangan?->isApprovedBySponsors()
            && $hasil?->isApprovedBySponsors();

        $laporanTersedia = $event->isInReportingCycle();

        $milestones = [
            ['Proposal terverifikasi dan tayang di katalog', $event->isPublic(), null],
            ['Dana sponsor pertama terkonfirmasi Admin', $totalMasuk > 0, $sah->pluck('tanggal_validasi')->filter()->min()],
            ['Dana disalurkan Admin ke Organizer', $sah->contains->isDisbursed(), $sah->pluck('tanggal_penyaluran')->filter()->min()],
            ['Target dana tercapai', $target > 0 && $totalMasuk >= $target, null],
            ['Event telah terlaksana', $laporanTersedia, $event->tanggal_selesai],
            ['Laporan keuangan terkirim', (bool) $keuangan?->isDeliveredWithoutRevision(), $keuangan?->isDeliveredWithoutRevision() ? $keuangan->tanggal_kirim : null],
            ['Laporan hasil program terkirim', (bool) $hasil?->isDeliveredWithoutRevision(), $hasil?->isDeliveredWithoutRevision() ? $hasil->tanggal_kirim : null],
            ['Seluruh laporan disetujui semua sponsor', $semuaDisetujui, null],
        ];

        $kembali = match (true) {
            $user->isAdmin() => route('admin.kegiatan'),
            $user->isOrganizer() => route('organizer.proposals'),
            default => route('sponsor.riwayat'),
        };

        $urlLaporan = ! $laporanTersedia ? null : match (true) {
            $user->isAdmin() => route('admin.pelaporan.show', $event),
            $user->isOrganizer() => route('organizer.laporan.show', $event),
            default => $sponsorSahIds->contains($viewerSponsorId) ? route('sponsor.laporan.show', $event) : null,
        };

        return view('progress.show', compact(
            'event', 'rows', 'isStaff', 'totalMasuk', 'totalMenunggu', 'persen', 'kebutuhan',
            'ringkasLaporan', 'pengeluaran', 'sisaDana', 'lengkap', 'perluRevisi', 'terlambat', 'sisaHariLaporan',
            'milestones', 'kembali', 'urlLaporan'
        ));
    }

    /** Komitmen yang dananya benar-benar sudah divalidasi Organizer (nominal lebih dari Rp 0). */
    private function isValidated(Commitment $c): bool
    {
        return $c->status === 'Diterima' && $c->nominal > 0;
    }

    /** Tanggapan satu sponsor terhadap satu laporan (null jika sponsor tidak ikut menanggapi). */
    private function tanggapan(?Report $report, Commitment $c, bool $berhak): ?array
    {
        if (! $berhak) {
            return null;
        }

        if (! $report || ! $report->isSent()) {
            return ['status' => 'Belum Dikirim', 'catatan' => null];
        }

        $review = $report->reviews->firstWhere('sponsor_id', $c->sponsor_id);

        return ['status' => $review?->status ?? 'Belum Menanggapi', 'catatan' => $review?->catatan];
    }

    /** Memastikan pengguna berhak. Mengembalikan id profil sponsor jika yang melihat adalah Sponsor. */
    private function authorizeViewer(User $user, Event $event): ?int
    {
        if ($user->isAdmin()) {
            return null;
        }

        if ($user->isOrganizer()) {
            abort_unless($user->organizerProfile?->id === $event->organizer_id, 403);

            return null;
        }

        if ($user->isSponsor()) {
            abort_unless($event->isPublic(), 403);

            $sponsorId = $user->sponsorProfile?->id;
            $berhak = $sponsorId && $event->commitments()->where('sponsor_id', $sponsorId)
                ->where(fn ($q) => $q->where('status', 'Menunggu Tanggapan')
                    ->orWhere(fn ($d) => $d->where('status', 'Diterima')->where('nominal', '>', 0)))
                ->exists();
            abort_unless($berhak, 403);

            return $sponsorId;
        }

        abort(403);
    }
}