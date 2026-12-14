<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Commitment;
use App\Models\Event;
use App\Models\OrganizerProfile;
use App\Models\Report;
use App\Models\ReportItem;
use App\Models\ReportReview;
use App\Models\SponsorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgressMultiSponsorTest extends TestCase
{
    use RefreshDatabase;

    private User $organizerUser;
    private OrganizerProfile $organizer;
    private User $sponsorA;
    private SponsorProfile $profilA;
    private User $sponsorB;
    private SponsorProfile $profilB;
    private User $sponsorC;
    private SponsorProfile $profilC;
    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organizerUser = User::factory()->create(['role' => 'organizer', 'status_verifikasi' => 'Disetujui']);
        $this->organizer = OrganizerProfile::create([
            'user_id' => $this->organizerUser->id,
            'nama_organisasi' => 'Komunitas Peduli Negeri',
            'jenis' => 'Komunitas',
            'kontak' => '081234567890',
            'alamat' => 'Surabaya',
        ]);

        [$this->sponsorA, $this->profilA] = $this->buatSponsor('PT Sinar Harapan', '1111111111111');
        [$this->sponsorB, $this->profilB] = $this->buatSponsor('PT Maju Bersama', '2222222222222');
        [$this->sponsorC, $this->profilC] = $this->buatSponsor('PT Cahaya Nusantara', '3333333333333');

        $category = Category::create(['nama_kategori' => 'Pendidikan']);
        $this->event = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $category->id,
            'judul' => 'Beasiswa Anak Pesisir',
            'deskripsi' => 'Program beasiswa dan alat tulis untuk anak nelayan.',
            'lokasi' => 'Surabaya',
            'target_dana' => 50000000,
            'benefit_sponsor' => 'Logo pada spanduk kegiatan.',
            'tanggal_pelaksanaan' => now()->addDays(20),
            'status' => 'Terverifikasi',
        ]);
    }

    private function buatSponsor(string $nama, string $nib): array
    {
        $user = User::factory()->create(['role' => 'sponsor', 'status_verifikasi' => 'Disetujui']);
        $profile = SponsorProfile::create([
            'user_id' => $user->id,
            'nama_perusahaan' => $nama,
            'nib' => $nib,
            'fokus_csr' => 'Pendidikan',
            'kontak' => '081200000000',
        ]);

        return [$user, $profile];
    }

    private function donasiValid(SponsorProfile $sponsor, int $klaim, int $valid, string $invoice): Commitment
    {
        return Commitment::create([
            'event_id' => $this->event->id,
            'sponsor_id' => $sponsor->id,
            'nominal' => $valid,
            'nominal_klaim' => $klaim,
            'nominal_tervalidasi' => $valid,
            'bentuk_dukungan' => 'Dana Tunai',
            'status' => 'Diterima',
            'status_pembayaran' => 'Terverifikasi',
            'bukti_pembayaran' => 'pembayaran/bukti-'.$sponsor->id.'.jpg',
            'tanggal_bukti' => now()->subDays(3),
            'nomor_invoice' => $invoice,
            'tanggal_validasi' => now()->subDays(2),
            'tanggal_pengajuan' => now()->subDays(3),
        ]);
    }

    private function donasiMenunggu(SponsorProfile $sponsor, int $klaim): Commitment
    {
        return Commitment::create([
            'event_id' => $this->event->id,
            'sponsor_id' => $sponsor->id,
            'nominal' => $klaim,
            'nominal_klaim' => $klaim,
            'bentuk_dukungan' => 'Dana Tunai',
            'status' => 'Menunggu Tanggapan',
            'status_pembayaran' => 'Menunggu Verifikasi',
            'bukti_pembayaran' => 'pembayaran/bukti-'.$sponsor->id.'.jpg',
            'tanggal_bukti' => now(),
            'tanggal_pengajuan' => now(),
        ]);
    }

    private function buatAdmin(): User
    {
        return User::factory()->create(['role' => 'admin', 'status_verifikasi' => 'Disetujui']);
    }

    /** Dua sponsor tervalidasi (15 jt dan 10 jt) dan satu sponsor masih menunggu validasi (5 jt). */
    private function skenarioMultiSponsor(): void
    {
        $this->donasiValid($this->profilA, 15000000, 15000000, 'INV-SPO-20261101-0001');
        $this->donasiValid($this->profilB, 11000000, 10000000, 'INV-SPO-20261101-0002');
        $this->donasiMenunggu($this->profilC, 5000000);
    }

    private function selesaikanEvent(array $override = []): void
    {
        $this->event->update(array_merge([
            'status' => 'Terlaksana',
            'tanggal_selesai' => now()->subDay(),
            'batas_laporan' => now()->addDays(10),
        ], $override));
    }

    public function test_organizer_pemilik_melihat_progres_semua_sponsor(): void
    {
        $this->skenarioMultiSponsor();

        $this->actingAs($this->organizerUser)->get(route('progress.show', $this->event))
            ->assertOk()
            ->assertSee('PT Sinar Harapan')
            ->assertSee('PT Maju Bersama')
            ->assertSee('PT Cahaya Nusantara')
            ->assertSee('Rp 25.000.000')
            ->assertSee('50% dari target')
            ->assertSee('Menunggu Validasi')
            ->assertSee('Rp 11.000.000')
            ->assertSee('INV-SPO-20261101-0002');
    }

    public function test_admin_dapat_melihat_progres_event(): void
    {
        $this->skenarioMultiSponsor();

        $this->actingAs($this->buatAdmin())->get(route('progress.show', $this->event))
            ->assertOk()
            ->assertSee('Aliran Dana per Sponsor')
            ->assertSee('Rp 11.000.000');
    }

    public function test_sponsor_melihat_semua_sponsor_tetapi_tidak_detail_milik_orang_lain(): void
    {
        $this->skenarioMultiSponsor();

        $this->actingAs($this->sponsorA)->get(route('progress.show', $this->event))
            ->assertOk()
            ->assertSee('PT Maju Bersama')
            ->assertSee('Rp 10.000.000')
            ->assertSee('INV-SPO-20261101-0001')
            ->assertDontSee('INV-SPO-20261101-0002')
            ->assertDontSee('Rp 11.000.000');
    }

    public function test_sponsor_yang_menunggu_validasi_dapat_melihat_progres(): void
    {
        $this->skenarioMultiSponsor();

        $this->actingAs($this->sponsorC)->get(route('progress.show', $this->event))->assertOk();
    }

    public function test_sponsor_tanpa_komitmen_dilarang(): void
    {
        $this->skenarioMultiSponsor();
        [$asing] = $this->buatSponsor('PT Asing', '9999999999999');

        $this->actingAs($asing)->get(route('progress.show', $this->event))->assertForbidden();
    }

    public function test_sponsor_dengan_dana_fiktif_nol_dilarang(): void
    {
        $this->donasiValid($this->profilC, 5000000, 0, 'INV-SPO-20261101-0003');

        $this->actingAs($this->sponsorC)->get(route('progress.show', $this->event))->assertForbidden();
    }

    public function test_organizer_lain_dilarang(): void
    {
        $lain = User::factory()->create(['role' => 'organizer', 'status_verifikasi' => 'Disetujui']);
        OrganizerProfile::create(['user_id' => $lain->id, 'nama_organisasi' => 'Organisasi Lain', 'jenis' => 'NGO', 'kontak' => '0811']);

        $this->actingAs($lain)->get(route('progress.show', $this->event))->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get(route('progress.show', $this->event))->assertRedirect(route('login'));
    }

    public function test_status_laporan_dan_tanggapan_per_sponsor(): void
    {
        $this->donasiValid($this->profilA, 15000000, 15000000, 'INV-SPO-20261101-0001');
        $this->donasiValid($this->profilB, 10000000, 10000000, 'INV-SPO-20261101-0002');
        $this->donasiValid($this->profilC, 5000000, 5000000, 'INV-SPO-20261101-0003');
        $this->selesaikanEvent();

        $keuangan = Report::create(['event_id' => $this->event->id, 'jenis' => 'keuangan', 'status' => 'Perlu Revisi', 'tanggal_kirim' => now()]);
        $hasil = Report::create(['event_id' => $this->event->id, 'jenis' => 'hasil_program', 'status' => 'Dikirim', 'tanggal_kirim' => now()]);

        ReportReview::create(['report_id' => $keuangan->id, 'sponsor_id' => $this->profilA->id, 'status' => 'Diterima', 'tanggal_tanggapan' => now()]);
        ReportReview::create([
            'report_id' => $keuangan->id, 'sponsor_id' => $this->profilB->id, 'status' => 'Perlu Revisi',
            'catatan' => 'Mohon lampirkan nota konsumsi.', 'tanggal_tanggapan' => now(),
        ]);
        ReportReview::create(['report_id' => $hasil->id, 'sponsor_id' => $this->profilA->id, 'status' => 'Diterima', 'tanggal_tanggapan' => now()]);

        $this->actingAs($this->organizerUser)->get(route('progress.show', $this->event))
            ->assertOk()
            ->assertSee('Mohon lampirkan nota konsumsi.')
            ->assertSee('Belum Menanggapi')
            ->assertSee('2 dari 3 sponsor sudah menanggapi')
            ->assertSee('1 dari 3 sponsor sudah menanggapi');
    }

    public function test_laporan_draft_tidak_terlihat_oleh_sponsor(): void
    {
        $this->donasiValid($this->profilA, 15000000, 15000000, 'INV-SPO-20261101-0001');
        $this->selesaikanEvent();

        $keuangan = Report::create(['event_id' => $this->event->id, 'jenis' => 'keuangan', 'status' => 'Draft']);
        ReportItem::create(['report_id' => $keuangan->id, 'uraian' => 'Konsumsi relawan', 'nominal' => 7000000]);

        $this->actingAs($this->sponsorA)->get(route('progress.show', $this->event))
            ->assertOk()
            ->assertSee('Belum Dikirim')
            ->assertDontSee('Rp 7.000.000');

        $this->actingAs($this->organizerUser)->get(route('progress.show', $this->event))
            ->assertOk()
            ->assertSee('Rp 7.000.000');
    }

    public function test_peringatan_ketika_batas_pelaporan_terlewat(): void
    {
        $this->donasiValid($this->profilA, 15000000, 15000000, 'INV-SPO-20261101-0001');
        $this->selesaikanEvent(['batas_laporan' => now()->subDays(2)]);

        $this->actingAs($this->organizerUser)->get(route('progress.show', $this->event))
            ->assertOk()
            ->assertSee('Pelaporan terlambat');
    }

    public function test_tautan_progres_tampil_di_halaman_event_untuk_pihak_berhak(): void
    {
        $this->skenarioMultiSponsor();
        $url = route('progress.show', $this->event);

        $this->actingAs($this->organizerUser)->get(route('events.show', $this->event))->assertSee($url);
        $this->actingAs($this->sponsorA)->get(route('events.show', $this->event))->assertSee($url);
        $this->actingAs($this->buatAdmin())->get(route('events.show', $this->event))->assertSee($url);

        [$asing] = $this->buatSponsor('PT Asing', '9999999999999');
        $this->actingAs($asing)->get(route('events.show', $this->event))->assertDontSee($url);
    }
}