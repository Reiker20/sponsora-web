<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Commitment;
use App\Models\Event;
use App\Models\OrganizerProfile;
use App\Models\Report;
use App\Models\ReportItem;
use App\Models\ReportItemReview;
use App\Models\ReportReview;
use App\Models\SponsorProfile;
use App\Models\User;
use App\Support\CombinedReportPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SponsorLaporanPdfTest extends TestCase
{
    use RefreshDatabase;

    private User $organizerUser;
    private OrganizerProfile $organizerProfile;
    private User $sponsorUser;
    private SponsorProfile $sponsorProfile;
    private User $otherSponsorUser;
    private SponsorProfile $otherSponsorProfile;
    private User $adminUser;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->organizerUser = User::factory()->create([
            'name' => 'Ketua Panitia',
            'role' => 'organizer',
            'status_verifikasi' => 'Terverifikasi',
        ]);
        $this->organizerProfile = OrganizerProfile::create([
            'user_id' => $this->organizerUser->id,
            'nama_organisasi' => 'Komunitas Aksi Muda',
            'jenis' => 'Komunitas',
            'kontak' => '081234567890',
            'alamat' => 'Jl. Pemuda No. 10, Surabaya',
        ]);

        $this->sponsorUser = User::factory()->create([
            'name' => 'PIC CSR Nusantara',
            'role' => 'sponsor',
            'status_verifikasi' => 'Terverifikasi',
        ]);
        $this->sponsorProfile = SponsorProfile::create([
            'user_id' => $this->sponsorUser->id,
            'nama_perusahaan' => 'PT Maju Bersama Nusantara',
            'nib' => '1234567890123',
            'fokus_csr' => 'Pendidikan',
            'kontak' => '081298765432',
            'alamat' => 'Menara Sudirman Lt. 8, Jakarta',
        ]);

        $this->otherSponsorUser = User::factory()->create([
            'name' => 'PIC Sponsor Lain',
            'role' => 'sponsor',
            'status_verifikasi' => 'Terverifikasi',
        ]);
        $this->otherSponsorProfile = SponsorProfile::create([
            'user_id' => $this->otherSponsorUser->id,
            'nama_perusahaan' => 'PT Mitra Non Pendana',
            'nib' => '9876543210987',
            'fokus_csr' => 'Lingkungan',
            'kontak' => '081355566677',
        ]);

        $this->adminUser = User::factory()->create([
            'name' => 'Admin Sponsora',
            'role' => 'admin',
            'status_verifikasi' => 'Terverifikasi',
        ]);

        $this->category = Category::create([
            'nama_kategori' => 'Pendidikan',
        ]);
    }

    private function createFundedEvent(): array
    {
        $event = Event::create([
            'organizer_id' => $this->organizerProfile->id,
            'category_id' => $this->category->id,
            'judul' => 'Surabaya Tech & Sustainability Hackathon 2026',
            'deskripsi' => 'Kompetisi teknologi hijau untuk mahasiswa dan UMKM.',
            'lokasi' => 'Auditorium Telkom University Surabaya',
            'target_dana' => 20000000,
            'benefit_sponsor' => 'Logo di seluruh materi publikasi',
            'tanggal_pelaksanaan' => now()->subDays(7),
            'status' => 'Terlaksana',
        ]);

        $commitment = Commitment::create([
            'event_id' => $event->id,
            'sponsor_id' => $this->sponsorProfile->id,
            'nominal' => 15000000,
            'bentuk_dukungan' => 'Dana Tunai',
            'status' => 'Diterima',
        ]);

        return [$event, $commitment];
    }

    public function test_sponsor_dapat_mengunduh_pdf_laporan_gabungan_lengkap(): void
    {
        [$event, $commitment] = $this->createFundedEvent();

        $keuangan = Report::create([
            'event_id' => $event->id,
            'jenis' => 'keuangan',
            'status' => 'Diterima',
            'tanggal_kirim' => now()->subDays(2),
        ]);

        $item = ReportItem::create([
            'report_id' => $keuangan->id,
            'uraian' => 'Konsumsi Peserta & Mentor (2 Hari)',
            'nominal' => 15000000,
            'bukti_berkas' => 'bukti/nota-konsumsi.pdf',
            'status_admin' => 'Valid',
            'catatan_admin' => 'Nota sesuai nominal transfer',
            'diperiksa_oleh' => $this->adminUser->id,
            'tanggal_diperiksa' => now()->subDay(),
        ]);

        ReportItemReview::create([
            'report_item_id' => $item->id,
            'sponsor_id' => $this->sponsorProfile->id,
            'status' => 'Valid',
            'catatan' => 'Sesuai anggaran yang disetujui',
        ]);

        ReportReview::create([
            'report_id' => $keuangan->id,
            'sponsor_id' => $this->sponsorProfile->id,
            'status' => 'Diterima',
            'catatan' => 'Laporan keuangan sangat transparan.',
            'tanggal_tanggapan' => now()->subDay(),
        ]);

        $hasil = Report::create([
            'event_id' => $event->id,
            'jenis' => 'hasil_program',
            'ringkasan' => 'Kegiatan terlaksana lancar selama dua hari penuh dengan keterlibatan mentor industri.',
            'capaian_hasil' => 'Berhasil menjangkau 380 peserta aktif dan melahirkan 42 prototipe aplikasi.',
            'kendala' => 'Sempat terjadi kepadatan jaringan lokal saat unggah repositori namun teratasi.',
            'berkas_dokumentasi' => 'dokumentasi/laporan-acara.pdf',
            'status' => 'Diterima',
            'tanggal_kirim' => now()->subDays(2),
        ]);

        ReportReview::create([
            'report_id' => $hasil->id,
            'sponsor_id' => $this->sponsorProfile->id,
            'status' => 'Diterima',
            'catatan' => 'Dampak program melampaui ekspektasi.',
            'tanggal_tanggapan' => now()->subDay(),
        ]);

        $response = $this->actingAs($this->sponsorUser)
            ->get(route('sponsor.laporan.download', $event));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('attachment', $disposition);
        $this->assertStringContainsString('.pdf', $disposition);

        $pdfContent = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfContent);
        $this->assertGreaterThan(1000, strlen($pdfContent));

        $keuanganLoaded = $keuangan->fresh(['items.reviews' => fn ($q) => $q->where('sponsor_id', $this->sponsorProfile->id), 'items.pemeriksa']);
        $reviews = ReportReview::where('sponsor_id', $this->sponsorProfile->id)
            ->whereIn('report_id', [$keuangan->id, $hasil->id])
            ->get()
            ->keyBy('report_id');

        $event->load(['organizer.user', 'category', 'commitments' => fn ($q) => $q->where('status', 'Diterima')->where('nominal', '>', 0)]);

        $html = view('pdf.sponsor_laporan_gabungan', CombinedReportPdf::buildViewData(
            $event,
            $this->sponsorProfile,
            $commitment,
            $keuanganLoaded,
            $hasil->fresh(),
            $reviews
        ))->render();

        $this->assertStringContainsString('Surabaya Tech &amp; Sustainability Hackathon 2026', $html);
        $this->assertStringContainsString('Komunitas Aksi Muda', $html);
        $this->assertStringContainsString('PT Maju Bersama Nusantara', $html);
        $this->assertStringContainsString('LAPORAN KEUANGAN TRANSPARAN', $html);
        $this->assertStringContainsString('LAPORAN HASIL PROGRAM', $html);
        $this->assertStringContainsString('Konsumsi Peserta &amp; Mentor (2 Hari)', $html);
        $this->assertStringContainsString('Rp 15.000.000', $html);
        $this->assertStringContainsString('Kegiatan terlaksana lancar selama dua hari penuh', $html);
        $this->assertStringContainsString('Berhasil menjangkau 380 peserta aktif', $html);
        $this->assertStringContainsString('Sempat terjadi kepadatan jaringan lokal', $html);
        $this->assertStringContainsString('LPJ-SPO-', $html);
    }

    public function test_pdf_tetap_dapat_diunduh_jika_baru_satu_laporan_terkirim(): void
    {
        [$event, $commitment] = $this->createFundedEvent();

        $keuangan = Report::create([
            'event_id' => $event->id,
            'jenis' => 'keuangan',
            'status' => 'Dikirim',
            'tanggal_kirim' => now(),
        ]);
        ReportItem::create([
            'report_id' => $keuangan->id,
            'uraian' => 'Sewa Venue Utama',
            'nominal' => 5000000,
        ]);

        // Laporan hasil masih Draft dan tidak boleh bocor ke PDF
        $hasilDraft = Report::create([
            'event_id' => $event->id,
            'jenis' => 'hasil_program',
            'ringkasan' => 'RAHASIA DRAFT HASIL PROGRAM',
            'status' => 'Draft',
        ]);

        $resA = $this->actingAs($this->sponsorUser)
            ->get(route('sponsor.laporan.download', $event));
        $resA->assertOk();
        $this->assertStringStartsWith('%PDF-', $resA->getContent());

        $event->load(['organizer.user', 'category', 'commitments' => fn ($q) => $q->where('status', 'Diterima')->where('nominal', '>', 0)]);
        $htmlA = view('pdf.sponsor_laporan_gabungan', CombinedReportPdf::buildViewData(
            $event,
            $this->sponsorProfile,
            $commitment,
            $keuangan->fresh(['items.reviews', 'items.pemeriksa']),
            $hasilDraft,
            collect()
        ))->render();

        $this->assertStringNotContainsString('RAHASIA DRAFT HASIL PROGRAM', $htmlA);
        $this->assertStringContainsString('Sewa Venue Utama', $htmlA);

        // Sekarang balik: keuangan Draft, hasil_program Dikirim
        $keuangan->update(['status' => 'Draft']);
        $hasilDraft->update([
            'ringkasan' => 'Ringkasan Program Resmi Terkirim',
            'capaian_hasil' => 'Capaian 100 peserta selesai.',
            'status' => 'Dikirim',
            'tanggal_kirim' => now(),
        ]);

        $resB = $this->actingAs($this->sponsorUser)
            ->get(route('sponsor.laporan.download', $event));
        $resB->assertOk();
        $this->assertStringStartsWith('%PDF-', $resB->getContent());

        $htmlB = view('pdf.sponsor_laporan_gabungan', CombinedReportPdf::buildViewData(
            $event,
            $this->sponsorProfile,
            $commitment,
            $keuangan->fresh(['items.reviews', 'items.pemeriksa']),
            $hasilDraft->fresh(),
            collect()
        ))->render();

        $this->assertStringNotContainsString('Sewa Venue Utama', $htmlB);
        $this->assertStringContainsString('Ringkasan Program Resmi Terkirim', $htmlB);
    }

    public function test_laporan_kosong_atau_masih_draft_tidak_dapat_diunduh(): void
    {
        [$event] = $this->createFundedEvent();

        $this->actingAs($this->sponsorUser)
            ->get(route('sponsor.laporan.download', $event))
            ->assertNotFound();

        Report::create([
            'event_id' => $event->id,
            'jenis' => 'keuangan',
            'status' => 'Draft',
        ]);
        Report::create([
            'event_id' => $event->id,
            'jenis' => 'hasil_program',
            'ringkasan' => 'Masih draft',
            'status' => 'Draft',
        ]);

        $this->actingAs($this->sponsorUser)
            ->get(route('sponsor.laporan.download', $event))
            ->assertNotFound();
    }

    public function test_sponsor_non_pendana_ditolak_mengunduh_pdf(): void
    {
        [$event] = $this->createFundedEvent();

        Report::create([
            'event_id' => $event->id,
            'jenis' => 'keuangan',
            'status' => 'Dikirim',
            'tanggal_kirim' => now(),
        ]);

        $this->actingAs($this->otherSponsorUser)
            ->get(route('sponsor.laporan.download', $event))
            ->assertForbidden();
    }

    public function test_role_lain_dan_tamu_tidak_dapat_mengakses_endpoint_download_pdf(): void
    {
        [$event] = $this->createFundedEvent();

        Report::create([
            'event_id' => $event->id,
            'jenis' => 'keuangan',
            'status' => 'Dikirim',
            'tanggal_kirim' => now(),
        ]);

        $url = route('sponsor.laporan.download', $event);

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($this->organizerUser)->get($url)->assertForbidden();
        $this->actingAs($this->adminUser)->get($url)->assertForbidden();
    }

    public function test_view_laporan_show_dan_index_menampilkan_tombol_download_pdf_saat_laporan_tersedia(): void
    {
        [$event] = $this->createFundedEvent();

        $downloadUrl = route('sponsor.laporan.download', $event);

        // Saat belum ada laporan terkirim -> tombol tidak tampil
        $this->actingAs($this->sponsorUser)
            ->get(route('sponsor.laporan.show', $event))
            ->assertOk()
            ->assertDontSee($downloadUrl);

        $this->actingAs($this->sponsorUser)
            ->get(route('sponsor.laporan.index'))
            ->assertOk()
            ->assertDontSee($downloadUrl);

        // Setelah salah satu laporan terkirim -> tombol tampil di index & show
        Report::create([
            'event_id' => $event->id,
            'jenis' => 'hasil_program',
            'ringkasan' => 'Ringkasan tersedia',
            'capaian_hasil' => 'Capaian tersedia',
            'status' => 'Dikirim',
            'tanggal_kirim' => now(),
        ]);

        $this->actingAs($this->sponsorUser)
            ->get(route('sponsor.laporan.show', $event))
            ->assertOk()
            ->assertSee($downloadUrl);

        $this->actingAs($this->sponsorUser)
            ->get(route('sponsor.laporan.index'))
            ->assertOk()
            ->assertSee($downloadUrl);
    }
}
