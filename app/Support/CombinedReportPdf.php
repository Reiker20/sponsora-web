<?php

namespace App\Support;

use App\Models\Commitment;
use App\Models\Event;
use App\Models\Report;
use App\Models\SponsorProfile;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Generator PDF A4 resmi untuk Laporan Gabungan Sponsor
 * (Laporan Keuangan Transparan + Laporan Hasil Program).
 */
class CombinedReportPdf
{
    public static function documentNumber(Event $event): string
    {
        $year = $event->tanggal_pelaksanaan?->format('Y') ?? now()->format('Y');

        return 'LPJ-SPO-' . $year . '-' . str_pad((string) $event->id, 4, '0', STR_PAD_LEFT);
    }

    public static function filename(Event $event): string
    {
        $slug = Str::slug($event->judul ?: ('event-' . $event->id));

        return 'Laporan-Sponsora-' . $slug . '-' . now()->format('Ymd') . '.pdf';
    }

    /**
     * Menyusun seluruh data terstruktur dan terfilter (tanpa Draft) untuk view PDF.
     *
     * @param  Collection<int, \App\Models\ReportReview>  $reviews
     * @return array<string, mixed>
     */
    public static function buildViewData(
        Event $event,
        SponsorProfile $sponsor,
        Commitment $myCommitment,
        ?Report $keuangan,
        ?Report $hasil,
        Collection $reviews
    ): array {
        $keuangan = $keuangan?->isSent() ? $keuangan : null;
        $hasil = $hasil?->isSent() ? $hasil : null;

        $sponsor->loadMissing('user');
        $event->loadMissing(['organizer.user', 'category']);

        $totalDanaMasuk = (float) $event->dana_terkumpul;
        $kontribusiNominal = (float) ($myCommitment->nominal_tervalidasi ?? $myCommitment->nominal ?? 0);
        $kontribusiPersen = $totalDanaMasuk > 0
            ? round(($kontribusiNominal / $totalDanaMasuk) * 100, 1)
            : 0.0;

        $totalPengeluaran = $keuangan ? $keuangan->totalPengeluaran() : 0;
        $sisaDana = $keuangan ? $keuangan->sisaDana() : 0;
        $statusSisaDana = $keuangan ? $keuangan->statusSisaDana() : '-';

        return [
            'event' => $event,
            'organizer' => $event->organizer,
            'sponsor' => $sponsor,
            'myCommitment' => $myCommitment,
            'keuangan' => $keuangan,
            'hasil' => $hasil,
            'reviewKeuangan' => $keuangan ? $reviews->get($keuangan->id) : null,
            'reviewHasil' => $hasil ? $reviews->get($hasil->id) : null,
            'totalDanaMasuk' => $totalDanaMasuk,
            'kontribusiNominal' => $kontribusiNominal,
            'kontribusiPersen' => $kontribusiPersen,
            'totalPengeluaran' => $totalPengeluaran,
            'sisaDana' => $sisaDana,
            'statusSisaDana' => $statusSisaDana,
            'documentNumber' => self::documentNumber($event),
            'printedAt' => now()->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB',
            'logoDataUri' => self::logoDataUri(),
            'organizerUserName' => $event->organizer?->user?->name ?? ($event->organizer?->nama_organisasi ?? '-'),
            'sponsorUserName' => $sponsor->user?->name ?? ($sponsor->nama_perusahaan ?? '-'),
        ];
    }

    /**
     * Merender dokumen PDF A4 resmi dengan footer nomor halaman di setiap lembar.
     *
     * @param  Collection<int, \App\Models\ReportReview>  $reviews
     */
    public static function generate(
        Event $event,
        SponsorProfile $sponsor,
        Commitment $myCommitment,
        ?Report $keuangan,
        ?Report $hasil,
        Collection $reviews
    ): string {
        $data = self::buildViewData($event, $sponsor, $myCommitment, $keuangan, $hasil, $reviews);
        $docNo = $data['documentNumber'];

        $pdf = Pdf::setOption([
            'dpi' => 150,
            'defaultFont' => 'DejaVu Sans',
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isHtml5ParserEnabled' => true,
        ])
            ->loadView('pdf.sponsor_laporan_gabungan', $data)
            ->setPaper('a4', 'portrait');

        $pdf->render();

        $canvas = $pdf->getDomPDF()->getCanvas();
        $canvas->page_script(function (int $pageNumber, int $pageCount, $canvas, $fontMetrics) use ($docNo): void {
            $font = $fontMetrics->getFont('DejaVu Sans', 'normal');
            $size = 8;
            $pageWidth = $canvas->get_width();
            $pageHeight = $canvas->get_height();
            $marginX = 45.35; // ~16mm
            $lineY = $pageHeight - 40;
            $textY = $pageHeight - 31;

            $canvas->line($marginX, $lineY, $pageWidth - $marginX, $lineY, [0.82, 0.85, 0.83], 0.6);

            $leftText = "Sponsora — Dokumen Pertanggungjawaban Resmi | {$docNo}";
            $canvas->text($marginX, $textY, $leftText, $font, $size, [0.42, 0.45, 0.49]);

            $rightText = "Halaman {$pageNumber} dari {$pageCount}";
            $rightWidth = $fontMetrics->getTextWidth($rightText, $font, $size);
            $canvas->text($pageWidth - $marginX - $rightWidth, $textY, $rightText, $font, $size, [0.22, 0.25, 0.29]);
        });

        return $pdf->output();
    }

    private static function logoDataUri(): ?string
    {
        $path = public_path('images/logo.png');
        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $raw = file_get_contents($path);
        if ($raw === false || $raw === '') {
            return null;
        }

        return 'data:image/png;base64,' . base64_encode($raw);
    }
}
