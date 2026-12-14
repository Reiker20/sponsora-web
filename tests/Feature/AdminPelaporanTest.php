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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPelaporanTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $organizerUser;
    private OrganizerProfile $organizerProfile;
    private User $sponsorUser;
    private SponsorProfile $sponsorProfile;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->adminUser = User::factory()->create([
            'role' => 'admin',
            'status_verifikasi' => 'Terverifikasi',
        ]);

        $this->organizerUser = User::factory()->create([
            'role' => 'organizer',
            'status_verifikasi' => 'Terverifikasi',
        ]);
        $this->organizerProfile = OrganizerProfile::create([
            'user_id' => $this->organizerUser->id,
            'nama_organisasi' => 'BEM Vokasi',
            'jenis' => 'HIMA/UKM',
            'kontak' => '081122334455',
            'alamat' => 'Kampus 1',
        ]);

        $this->sponsorUser = User::factory()->create([
            'role' => 'sponsor',
            'status_verifikasi' => 'Terverifikasi',
        ]);
        $this->sponsorProfile = SponsorProfile::create([
            'user_id' => $this->sponsorUser->id,
            'nama_perusahaan' => 'PT Mandiri Jaya',
            'nib' => '1122334455667',
            'fokus_csr' => 'Sosial',
            'kontak' => '082233445566',
        ]);

        $this->category = Category::create([
            'nama_kategori' => 'Sosial',
        ]);
    }

    private function createFinishedEvent(string $judul, int $targetDana = 10000000, bool $pastDeadline = false): Event
    {
        $event = Event::create([
            'organizer_id' => $this->organizerProfile->id,
            'category_id' => $this->category->id,
            'judul' => $judul,
            'deskripsi' => 'Deskripsi event.',
            'lokasi' => 'Jakarta',
            'target_dana' => $targetDana,
            'benefit_sponsor' => 'Backdrop logo',
            'tanggal_pelaksanaan' => now()->subDays(15),
            'status' => 'Terlaksana',
            'tanggal_selesai' => now()->subDays(15),
            'batas_laporan' => $pastDeadline ? now()->subDay() : now()->addDays(5),
        ]);

        Commitment::create([
            'event_id' => $event->id,
            'sponsor_id' => $this->sponsorProfile->id,
            'nominal' => $targetDana,
            'bentuk_dukungan' => 'Dana Tunai',
            'status' => 'Diterima',
        ]);

        return $event;
    }

    public function test_admin_can_view_pelaporan_index_and_filters(): void
    {
        $eventTerlambat = $this->createFinishedEvent('Event Terlambat Lapor', 5000000, true);
        $eventLengkap = $this->createFinishedEvent('Event Sudah Lengkap', 10000000, false);

        // Beri laporan lengkap pada event kedua
        Report::create([
            'event_id' => $eventLengkap->id,
            'jenis' => 'keuangan',
            'status' => 'Dikirim',
            'tanggal_kirim' => now(),
        ]);
        Report::create([
            'event_id' => $eventLengkap->id,
            'jenis' => 'hasil_program',
            'status' => 'Dikirim',
            'tanggal_kirim' => now(),
        ]);

        // 1. Admin melihat semua pelaporan
        $resAll = $this->actingAs($this->adminUser)->get(route('admin.pelaporan'));
        $resAll->assertOk();
        $resAll->assertSee('Event Terlambat Lapor');
        $resAll->assertSee('Event Sudah Lengkap');
        $resAll->assertSee('Inspeksi Laporan →');

        // 2. Filter belum melapor
        $resBelum = $this->actingAs($this->adminUser)->get(route('admin.pelaporan', ['filter' => 'belum']));
        $resBelum->assertOk();
        $resBelum->assertSee('Event Terlambat Lapor');
        $resBelum->assertDontSee('Event Sudah Lengkap');

        // 3. Filter terlambat
        $resTerlambat = $this->actingAs($this->adminUser)->get(route('admin.pelaporan', ['filter' => 'terlambat']));
        $resTerlambat->assertOk();
        $resTerlambat->assertSee('Event Terlambat Lapor');
        $resTerlambat->assertDontSee('Event Sudah Lengkap');
    }

    public function test_admin_can_view_pelaporan_detail_show(): void
    {
        $event = $this->createFinishedEvent('Festival Seni Pelajar', 8000000, false);

        $keuangan = Report::create([
            'event_id' => $event->id,
            'jenis' => 'keuangan',
            'status' => 'Perlu Revisi',
            'tanggal_kirim' => now(),
        ]);
        $item = ReportItem::create([
            'report_id' => $keuangan->id,
            'uraian' => 'Sewa Panggung & Lighting',
            'nominal' => 4500000,
            'bukti_berkas' => 'bukti/panggung.jpg',
        ]);
        ReportItemReview::create([
            'report_item_id' => $item->id,
            'sponsor_id' => $this->sponsorProfile->id,
            'status' => 'Kurang Bukti',
            'catatan' => 'Kwitansi bermaterai belum terlampir',
        ]);
        ReportReview::create([
            'report_id' => $keuangan->id,
            'sponsor_id' => $this->sponsorProfile->id,
            'status' => 'Perlu Revisi',
            'catatan' => 'Mohon perbaiki kwitansi panggung',
            'tanggal_tanggapan' => now(),
        ]);

        $hasil = Report::create([
            'event_id' => $event->id,
            'jenis' => 'hasil_program',
            'ringkasan' => 'Festival sukses dihadiri 500 pelajar.',
            'capaian_hasil' => '100% target peserta tercapai.',
            'kendala' => 'Hujan sempat menunda acara 30 menit.',
            'berkas_dokumentasi' => 'dokumentasi/foto_festival.pdf',
            'status' => 'Dikirim',
            'tanggal_kirim' => now(),
        ]);

        // Simpan file palsu ke Storage
        Storage::disk('local')->put('bukti/panggung.jpg', 'fake image content');
        Storage::disk('local')->put('dokumentasi/foto_festival.pdf', 'fake pdf content');

        // Admin buka halaman inspeksi laporan
        $res = $this->actingAs($this->adminUser)->get(route('admin.pelaporan.show', $event));
        $res->assertOk();
        $res->assertSee('Festival Seni Pelajar');
        $res->assertSee('BEM Vokasi');
        $res->assertSee('Sewa Panggung & Lighting');
        $res->assertSee('Rp 4.500.000');
        $res->assertSee('Kwitansi bermaterai belum terlampir');
        $res->assertSee('Festival sukses dihadiri 500 pelajar.');
        $res->assertSee('PT Mandiri Jaya');

        // Admin bisa membuka file bukti nota & file dokumentasi
        $buktiRes = $this->actingAs($this->adminUser)->get(route('files.show', ['jenis' => 'bukti', 'id' => $item->id]));
        $buktiRes->assertOk();

        $dokRes = $this->actingAs($this->adminUser)->get(route('files.show', ['jenis' => 'dokumentasi', 'id' => $hasil->id]));
        $dokRes->assertOk();
    }

    public function test_non_admin_cannot_access_admin_pelaporan(): void
    {
        $event = $this->createFinishedEvent('Event Uji Hak Akses', 5000000, false);

        // Guest
        $this->get(route('admin.pelaporan'))->assertRedirect(route('login'));
        $this->get(route('admin.pelaporan.show', $event))->assertRedirect(route('login'));

        // Organizer
        $this->actingAs($this->organizerUser)->get(route('admin.pelaporan'))->assertForbidden();
        $this->actingAs($this->organizerUser)->get(route('admin.pelaporan.show', $event))->assertForbidden();

        // Sponsor
        $this->actingAs($this->sponsorUser)->get(route('admin.pelaporan'))->assertForbidden();
        $this->actingAs($this->sponsorUser)->get(route('admin.pelaporan.show', $event))->assertForbidden();
    }

    public function test_organizer_ajukan_laporan_menunggu_verifikasi_admin_dan_belum_terlihat_sponsor(): void
    {
        $event = $this->createFinishedEvent('Bakti Sosial Nusantara', 5000000, false);

        $this->actingAs($this->organizerUser)->post(route('organizer.laporan.keuangan', $event), [
            'aksi' => 'kirim',
            'items' => [[
                'uraian' => 'Pembelian Paket Sembako',
                'nominal' => 5000000,
                'bukti' => UploadedFile::fake()->create('nota-sembako.pdf', 120, 'application/pdf'),
            ]],
        ])->assertSessionHas('success');

        $this->actingAs($this->organizerUser)->post(route('organizer.laporan.hasil', $event), [
            'aksi' => 'kirim',
            'metode_pelaporan' => 'dokumen',
            'berkas_laporan' => UploadedFile::fake()->create('LPJ-Baksos.pdf', 300, 'application/pdf'),
        ])->assertSessionHas('success');

        $keuangan = Report::where('event_id', $event->id)->where('jenis', 'keuangan')->firstOrFail();
        $hasil = Report::where('event_id', $event->id)->where('jenis', 'hasil_program')->firstOrFail();
        $item = $keuangan->items()->firstOrFail();

        $this->assertSame('Menunggu Verifikasi', $keuangan->status);
        $this->assertSame('Menunggu', $keuangan->status_verifikasi_admin);
        $this->assertSame('Menunggu Verifikasi', $hasil->status);
        $this->assertSame('Menunggu', $hasil->status_verifikasi_admin);
        $this->assertSame('Terlaksana', $event->fresh()->status);

        // Notifikasi masuk ke Admin, belum ke Sponsor
        $this->assertDatabaseHas('notifications', ['user_id' => $this->adminUser->id]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $this->sponsorUser->id]);

        // Sponsor belum bisa melihat isi laporan, memberi tanggapan, atau membuka berkas privat
        $this->actingAs($this->sponsorUser)->get(route('sponsor.laporan.show', $event))
            ->assertOk()
            ->assertDontSee('Pembelian Paket Sembako')
            ->assertDontSee('LPJ-Baksos.pdf');

        $this->actingAs($this->sponsorUser)->post(route('sponsor.laporan.tanggapi', $keuangan), [
            'status' => 'Diterima',
        ])->assertForbidden();

        $this->actingAs($this->sponsorUser)->get(route('files.show', ['jenis' => 'bukti', 'id' => $item->id]))->assertForbidden();
        $this->actingAs($this->sponsorUser)->get(route('files.show', ['jenis' => 'laporan_hasil', 'id' => $hasil->id]))->assertForbidden();

        // Admin dan Organizer tetap dapat membuka berkas untuk pemeriksaan
        $this->actingAs($this->adminUser)->get(route('files.show', ['jenis' => 'bukti', 'id' => $item->id]))->assertOk();
        $this->actingAs($this->adminUser)->get(route('files.show', ['jenis' => 'laporan_hasil', 'id' => $hasil->id]))->assertOk();
        $this->actingAs($this->organizerUser)->get(route('files.show', ['jenis' => 'laporan_hasil', 'id' => $hasil->id]))->assertOk();
    }

    public function test_admin_minta_revisi_laporan_kembali_ke_organizer_tanpa_terlihat_sponsor(): void
    {
        $event = $this->createFinishedEvent('Pelatihan UMKM Desa', 4000000, false);

        $this->actingAs($this->organizerUser)->post(route('organizer.laporan.hasil', $event), [
            'aksi' => 'kirim',
            'metode_pelaporan' => 'dokumen',
            'berkas_laporan' => UploadedFile::fake()->create('LPJ-UMKM-v1.pdf', 200, 'application/pdf'),
        ])->assertSessionHas('success');

        $hasil = Report::where('event_id', $event->id)->where('jenis', 'hasil_program')->firstOrFail();

        // Minta revisi tanpa catatan -> gagal validasi
        $this->actingAs($this->adminUser)->post(route('admin.pelaporan.verifikasi', [$event, $hasil]), [
            'keputusan' => 'Perlu Revisi',
        ])->assertSessionHasErrors('catatan_admin');

        // Minta revisi dengan catatan -> kembali ke Organizer tanpa terlihat Sponsor
        $this->actingAs($this->adminUser)->post(route('admin.pelaporan.verifikasi', [$event, $hasil]), [
            'keputusan' => 'Perlu Revisi',
            'catatan_admin' => 'PDF belum memuat dokumentasi foto kegiatan.',
        ])->assertSessionHas('success');

        $hasil->refresh();
        $this->assertSame('Perlu Revisi', $hasil->status);
        $this->assertSame('Perlu Revisi', $hasil->status_verifikasi_admin);
        $this->assertSame('PDF belum memuat dokumentasi foto kegiatan.', $hasil->catatan_admin);

        $this->assertDatabaseHas('notifications', ['user_id' => $this->organizerUser->id]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $this->sponsorUser->id]);

        $this->actingAs($this->sponsorUser)->get(route('sponsor.laporan.show', $event))
            ->assertOk()
            ->assertDontSee('LPJ-UMKM-v1.pdf');
        $this->actingAs($this->sponsorUser)->get(route('files.show', ['jenis' => 'laporan_hasil', 'id' => $hasil->id]))->assertForbidden();

        // Organizer melihat catatan revisi Admin dan dapat mengajukan ulang
        $this->actingAs($this->organizerUser)->get(route('organizer.laporan.show', $event))
            ->assertOk()
            ->assertSee('PDF belum memuat dokumentasi foto kegiatan.');

        $this->actingAs($this->organizerUser)->post(route('organizer.laporan.hasil', $event), [
            'aksi' => 'kirim',
            'metode_pelaporan' => 'dokumen',
            'berkas_laporan' => UploadedFile::fake()->create('LPJ-UMKM-v2.pdf', 250, 'application/pdf'),
        ])->assertSessionHas('success');

        $this->assertSame('Menunggu Verifikasi', $hasil->fresh()->status);
    }

    public function test_admin_gagal_menyetujui_laporan_keuangan_jika_ada_pos_bermasalah(): void
    {
        $event = $this->createFinishedEvent('Seminar Kewirausahaan', 3000000, false);

        $this->actingAs($this->organizerUser)->post(route('organizer.laporan.keuangan', $event), [
            'aksi' => 'kirim',
            'items' => [[
                'uraian' => 'Sewa Aula',
                'nominal' => 3000000,
                'bukti' => UploadedFile::fake()->create('nota-aula.pdf', 100, 'application/pdf'),
            ]],
        ])->assertSessionHas('success');

        $keuangan = Report::where('event_id', $event->id)->where('jenis', 'keuangan')->firstOrFail();
        $item = $keuangan->items()->firstOrFail();

        $this->actingAs($this->adminUser)->post(route('admin.pelaporan.item', [$event, $item]), [
            'status_admin' => 'Kurang Bukti',
            'catatan_admin' => 'Kwitansi belum bertanda tangan.',
        ])->assertSessionHas('success');

        $this->actingAs($this->adminUser)->post(route('admin.pelaporan.verifikasi', [$event, $keuangan]), [
            'keputusan' => 'Disetujui',
        ])->assertSessionHasErrors('keputusan');

        $this->assertSame('Menunggu Verifikasi', $keuangan->fresh()->status);
    }

    public function test_admin_setujui_laporan_keuangan_dan_hasil_teruskan_ke_sponsor_dan_ubah_event_dilaporkan(): void
    {
        $event = $this->createFinishedEvent('Festival Literasi Sekolah', 6000000, false);

        $this->actingAs($this->organizerUser)->post(route('organizer.laporan.keuangan', $event), [
            'aksi' => 'kirim',
            'items' => [[
                'uraian' => 'Pengadaan Buku Bacaan',
                'nominal' => 6000000,
                'bukti' => UploadedFile::fake()->create('nota-buku.pdf', 150, 'application/pdf'),
            ]],
        ])->assertSessionHas('success');

        $this->actingAs($this->organizerUser)->post(route('organizer.laporan.hasil', $event), [
            'aksi' => 'kirim',
            'metode_pelaporan' => 'dokumen',
            'berkas_laporan' => UploadedFile::fake()->create('LPJ-Literasi.pdf', 300, 'application/pdf'),
        ])->assertSessionHas('success');

        $keuangan = Report::where('event_id', $event->id)->where('jenis', 'keuangan')->firstOrFail();
        $hasil = Report::where('event_id', $event->id)->where('jenis', 'hasil_program')->firstOrFail();
        $item = $keuangan->items()->firstOrFail();

        $this->actingAs($this->adminUser)->post(route('admin.pelaporan.verifikasi', [$event, $keuangan]), [
            'keputusan' => 'Disetujui',
        ])->assertSessionHas('success');

        $this->actingAs($this->adminUser)->post(route('admin.pelaporan.verifikasi', [$event, $hasil]), [
            'keputusan' => 'Disetujui',
        ])->assertSessionHas('success');

        $keuangan->refresh();
        $hasil->refresh();
        $item->refresh();

        $this->assertSame('Dikirim', $keuangan->status);
        $this->assertSame('Disetujui', $keuangan->status_verifikasi_admin);
        $this->assertSame($this->adminUser->id, $keuangan->verified_by);
        $this->assertNotNull($keuangan->verified_at);
        $this->assertNotNull($keuangan->tanggal_kirim);
        $this->assertSame('Valid', $item->status_admin);

        $this->assertSame('Dikirim', $hasil->status);
        $this->assertSame('Disetujui', $hasil->status_verifikasi_admin);
        $this->assertSame('Dilaporkan', $event->fresh()->status);

        $this->assertDatabaseHas('notifications', ['user_id' => $this->sponsorUser->id]);

        // Sponsor kini dapat melihat laporan, membuka berkas, dan menanggapi
        $this->actingAs($this->sponsorUser)->get(route('sponsor.laporan.show', $event))
            ->assertOk()
            ->assertSee('Pengadaan Buku Bacaan')
            ->assertSee('LPJ-Literasi.pdf');

        $this->actingAs($this->sponsorUser)->get(route('files.show', ['jenis' => 'bukti', 'id' => $item->id]))->assertOk();
        $this->actingAs($this->sponsorUser)->get(route('files.show', ['jenis' => 'laporan_hasil', 'id' => $hasil->id]))->assertOk();

        $this->actingAs($this->sponsorUser)->post(route('sponsor.laporan.tanggapi', $hasil), [
            'status' => 'Diterima',
        ])->assertSessionHas('success');

        $this->assertSame('Diterima', $hasil->fresh()->status);
    }

    public function test_non_admin_ditolak_memverifikasi_laporan(): void
    {
        $event = $this->createFinishedEvent('Uji Otorisasi Verifikasi', 2000000, false);
        $hasil = Report::create([
            'event_id' => $event->id,
            'jenis' => 'hasil_program',
            'status' => 'Menunggu Verifikasi',
        ]);

        $this->post(route('admin.pelaporan.verifikasi', [$event, $hasil]), ['keputusan' => 'Disetujui'])
            ->assertRedirect(route('login'));
        $this->actingAs($this->organizerUser)->post(route('admin.pelaporan.verifikasi', [$event, $hasil]), ['keputusan' => 'Disetujui'])
            ->assertForbidden();
        $this->actingAs($this->sponsorUser)->post(route('admin.pelaporan.verifikasi', [$event, $hasil]), ['keputusan' => 'Disetujui'])
            ->assertForbidden();
    }
}
