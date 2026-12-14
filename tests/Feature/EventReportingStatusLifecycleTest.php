<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Commitment;
use App\Models\Event;
use App\Models\OrganizerProfile;
use App\Models\Report;
use App\Models\ReportItem;
use App\Models\SponsorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EventReportingStatusLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $organizerUser;
    private OrganizerProfile $organizerProfile;
    private User $sponsorUserA;
    private SponsorProfile $sponsorProfileA;
    private User $sponsorUserB;
    private SponsorProfile $sponsorProfileB;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->adminUser = User::factory()->create([
            'role' => 'admin',
            'status_verifikasi' => 'Disetujui',
        ]);

        $this->organizerUser = User::factory()->create([
            'role' => 'organizer',
            'status_verifikasi' => 'Disetujui',
        ]);
        $this->organizerProfile = OrganizerProfile::create([
            'user_id' => $this->organizerUser->id,
            'nama_organisasi' => 'Komunitas Peduli Negeri',
            'jenis' => 'Komunitas',
            'kontak' => '081111111111',
        ]);

        $this->sponsorUserA = User::factory()->create([
            'role' => 'sponsor',
            'status_verifikasi' => 'Disetujui',
        ]);
        $this->sponsorProfileA = SponsorProfile::create([
            'user_id' => $this->sponsorUserA->id,
            'nama_perusahaan' => 'PT Sponsor Pertama',
            'nib' => '1111111111111',
            'fokus_csr' => 'Sosial',
            'kontak' => '082222222222',
        ]);

        $this->sponsorUserB = User::factory()->create([
            'role' => 'sponsor',
            'status_verifikasi' => 'Disetujui',
        ]);
        $this->sponsorProfileB = SponsorProfile::create([
            'user_id' => $this->sponsorUserB->id,
            'nama_perusahaan' => 'PT Sponsor Kedua',
            'nib' => '2222222222222',
            'fokus_csr' => 'Pendidikan',
            'kontak' => '083333333333',
        ]);

        $this->category = Category::create(['nama_kategori' => 'Sosial']);
    }

    private function createVerifiedEventWithSponsors(bool $twoSponsors = false): Event
    {
        $event = Event::create([
            'organizer_id' => $this->organizerProfile->id,
            'category_id' => $this->category->id,
            'judul' => 'Program Beasiswa Nusantara',
            'deskripsi' => 'Penyaluran bantuan perlengkapan belajar dan dana pendidikan.',
            'lokasi' => 'Surabaya',
            'target_dana' => 20000000,
            'benefit_sponsor' => 'Logo di spanduk dan laporan resmi.',
            'tanggal_pelaksanaan' => now()->subDays(3),
            'status' => 'Terverifikasi',
        ]);

        Commitment::create([
            'event_id' => $event->id,
            'sponsor_id' => $this->sponsorProfileA->id,
            'nominal' => 10000000,
            'bentuk_dukungan' => 'Dana Tunai',
            'status' => 'Diterima',
            'status_pembayaran' => 'Terverifikasi',
        ]);

        if ($twoSponsors) {
            Commitment::create([
                'event_id' => $event->id,
                'sponsor_id' => $this->sponsorProfileB->id,
                'nominal' => 10000000,
                'bentuk_dukungan' => 'Dana Tunai',
                'status' => 'Diterima',
                'status_pembayaran' => 'Terverifikasi',
            ]);
        }

        return $event;
    }

    private function submitAndApproveBothReports(Event $event): array
    {
        $this->actingAs($this->organizerUser)->post(route('organizer.laporan.keuangan', $event), [
            'aksi' => 'kirim',
            'items' => [[
                'uraian' => 'Pembelian Paket Alat Tulis',
                'nominal' => 10000000,
                'bukti' => UploadedFile::fake()->create('nota-atk.pdf', 120, 'application/pdf'),
            ]],
        ])->assertSessionHas('success');

        $this->actingAs($this->organizerUser)->post(route('organizer.laporan.hasil', $event), [
            'aksi' => 'kirim',
            'metode_pelaporan' => 'dokumen',
            'berkas_laporan' => UploadedFile::fake()->create('lpj-beasiswa.pdf', 200, 'application/pdf'),
        ])->assertSessionHas('success');

        $keuangan = Report::where('event_id', $event->id)->where('jenis', 'keuangan')->firstOrFail();
        $hasil = Report::where('event_id', $event->id)->where('jenis', 'hasil_program')->firstOrFail();

        $this->actingAs($this->adminUser)->post(route('admin.pelaporan.verifikasi', [$event, $keuangan]), [
            'keputusan' => 'Disetujui',
        ])->assertSessionHas('success');

        // Baru satu laporan disetujui Admin -> event tetap Terlaksana
        $this->assertSame('Terlaksana', $event->fresh()->status);

        $this->actingAs($this->adminUser)->post(route('admin.pelaporan.verifikasi', [$event, $hasil]), [
            'keputusan' => 'Disetujui',
        ])->assertSessionHas('success');

        return [$keuangan->fresh(), $hasil->fresh()];
    }

    public function test_tandai_event_menjadi_terlaksana_bukan_selesai_dan_naik_ke_dilaporkan_setelah_dua_laporan_disetujui_admin(): void
    {
        $event = $this->createVerifiedEventWithSponsors();

        $this->actingAs($this->organizerUser)
            ->post(route('organizer.proposals.selesai', $event))
            ->assertSessionHas('success');

        $event->refresh();
        $this->assertSame('Terlaksana', $event->status);
        $this->assertNotNull($event->tanggal_selesai);
        $this->assertNotNull($event->batas_laporan);

        $this->submitAndApproveBothReports($event);

        $this->assertSame('Dilaporkan', $event->fresh()->status);
    }

    public function test_sponsor_minta_revisi_mengembalikan_status_event_ke_terlaksana_dan_tampil_perlu_revisi_di_kepatuhan_admin(): void
    {
        $event = $this->createVerifiedEventWithSponsors();
        $this->actingAs($this->organizerUser)->post(route('organizer.proposals.selesai', $event));
        [$keuangan, $hasil] = $this->submitAndApproveBothReports($event);

        $this->assertSame('Dilaporkan', $event->fresh()->status);

        // Sponsor meminta revisi pada laporan keuangan
        $this->actingAs($this->sponsorUserA)->post(route('sponsor.laporan.tanggapi', $keuangan), [
            'status' => 'Perlu Revisi',
            'catatan' => 'Rincian jumlah penerima paket belum terlampir.',
        ])->assertSessionHas('success');

        $this->assertSame('Perlu Revisi', $keuangan->fresh()->status);
        $this->assertSame('Terlaksana', $event->fresh()->status);

        // Halaman kepatuhan admin tidak boleh menandai "Lengkap" melainkan "Perlu Revisi"
        $this->actingAs($this->adminUser)->get(route('admin.pelaporan'))
            ->assertOk()
            ->assertSee('Perlu Revisi')
            ->assertDontSee('Lengkap');

        // Halaman progres tidak boleh menampilkan "Kedua laporan sudah terkirim"
        $this->actingAs($this->sponsorUserA)->get(route('progress.show', $event))
            ->assertOk()
            ->assertSee('Ada laporan yang perlu direvisi oleh Organizer.')
            ->assertDontSee('Kedua laporan sudah terkirim.');

        // Organizer mengajukan ulang laporan keuangan -> tetap Terlaksana saat Menunggu Verifikasi Admin
        $item = $keuangan->items()->firstOrFail();
        $this->actingAs($this->organizerUser)->post(route('organizer.laporan.keuangan', $event), [
            'aksi' => 'kirim',
            'items' => [[
                'id' => $item->id,
                'uraian' => 'Pembelian Paket Alat Tulis (200 paket)',
                'nominal' => 10000000,
                'bukti_lama' => $item->bukti_berkas,
            ]],
        ])->assertSessionHas('success');

        $this->assertSame('Menunggu Verifikasi', $keuangan->fresh()->status);
        $this->assertSame('Terlaksana', $event->fresh()->status);

        // Setelah Admin menyetujui revisi, event kembali menjadi Dilaporkan
        $this->actingAs($this->adminUser)->post(route('admin.pelaporan.verifikasi', [$event, $keuangan]), [
            'keputusan' => 'Disetujui',
        ])->assertSessionHas('success');

        $this->assertSame('Dilaporkan', $event->fresh()->status);
    }

    public function test_siklus_multi_sponsor_menjadi_selesai_hanya_setelah_semua_sponsor_terima_kedua_laporan(): void
    {
        $event = $this->createVerifiedEventWithSponsors(twoSponsors: true);
        $this->actingAs($this->organizerUser)->post(route('organizer.proposals.selesai', $event));
        [$keuangan, $hasil] = $this->submitAndApproveBothReports($event);

        $this->assertSame('Dilaporkan', $event->fresh()->status);

        // Sponsor A menyetujui kedua laporan -> masih Dilaporkan karena Sponsor B belum menanggapi
        $this->actingAs($this->sponsorUserA)->post(route('sponsor.laporan.tanggapi', $keuangan), ['status' => 'Diterima']);
        $this->actingAs($this->sponsorUserA)->post(route('sponsor.laporan.tanggapi', $hasil), ['status' => 'Diterima']);
        $this->assertSame('Dilaporkan', $event->fresh()->status);

        // Sponsor B baru menyetujui keuangan -> masih Dilaporkan
        $this->actingAs($this->sponsorUserB)->post(route('sponsor.laporan.tanggapi', $keuangan), ['status' => 'Diterima']);
        $this->assertSame('Dilaporkan', $event->fresh()->status);

        // Sponsor B menyetujui hasil program -> kedua laporan Diterima semua sponsor -> event menjadi Selesai
        $this->actingAs($this->sponsorUserB)->post(route('sponsor.laporan.tanggapi', $hasil), ['status' => 'Diterima']);
        $this->assertSame('Selesai', $event->fresh()->status);
    }

    public function test_event_selesai_otomatis_mundur_ke_terlaksana_jika_sponsor_atau_admin_minta_revisi(): void
    {
        $event = $this->createVerifiedEventWithSponsors();
        $this->actingAs($this->organizerUser)->post(route('organizer.proposals.selesai', $event));
        [$keuangan, $hasil] = $this->submitAndApproveBothReports($event);

        $this->actingAs($this->sponsorUserA)->post(route('sponsor.laporan.tanggapi', $keuangan), ['status' => 'Diterima']);
        $this->actingAs($this->sponsorUserA)->post(route('sponsor.laporan.tanggapi', $hasil), ['status' => 'Diterima']);
        $this->assertSame('Selesai', $event->fresh()->status);

        // Sponsor mengubah tanggapan hasil program menjadi Perlu Revisi -> mundur ke Terlaksana
        $this->actingAs($this->sponsorUserA)->post(route('sponsor.laporan.tanggapi', $hasil), [
            'status' => 'Perlu Revisi',
            'catatan' => 'Dokumentasi kegiatan kurang jelas.',
        ])->assertSessionHas('success');
        $this->assertSame('Terlaksana', $event->fresh()->status);

        // Organizer revisi & Admin setujui lagi -> Dilaporkan -> Sponsor terima lagi -> Selesai
        $this->actingAs($this->organizerUser)->post(route('organizer.laporan.hasil', $event), [
            'aksi' => 'kirim',
            'metode_pelaporan' => 'dokumen',
            'berkas_laporan' => UploadedFile::fake()->create('lpj-beasiswa-v2.pdf', 220, 'application/pdf'),
        ])->assertSessionHas('success');
        $this->actingAs($this->adminUser)->post(route('admin.pelaporan.verifikasi', [$event, $hasil]), [
            'keputusan' => 'Disetujui',
        ])->assertSessionHas('success');
        $this->actingAs($this->sponsorUserA)->post(route('sponsor.laporan.tanggapi', $hasil), ['status' => 'Diterima']);
        $this->assertSame('Selesai', $event->fresh()->status);

        // Admin menandai item nota keuangan bermasalah -> laporan keuangan Perlu Revisi -> event mundur ke Terlaksana
        $item = ReportItem::where('report_id', $keuangan->id)->firstOrFail();
        $this->actingAs($this->adminUser)->post(route('admin.pelaporan.item', [$event, $item]), [
            'status_admin' => 'Kurang Bukti',
            'catatan_admin' => 'Stempel toko pada nota tidak terlihat.',
        ])->assertSessionHas('success');

        $this->assertSame('Perlu Revisi', $keuangan->fresh()->status);
        $this->assertSame('Terlaksana', $event->fresh()->status);
    }

    public function test_migrasi_normalisasi_menyelaraskan_status_event_eksisting(): void
    {
        $eventBelumLengkap = $this->createVerifiedEventWithSponsors();
        $eventBelumLengkap->update(['status' => 'Selesai']);

        $eventRevisi = $this->createVerifiedEventWithSponsors();
        $eventRevisi->update(['status' => 'Dilaporkan']);
        Report::create(['event_id' => $eventRevisi->id, 'jenis' => 'keuangan', 'status' => 'Perlu Revisi']);
        Report::create(['event_id' => $eventRevisi->id, 'jenis' => 'hasil_program', 'status' => 'Dikirim']);

        $eventDilaporkan = $this->createVerifiedEventWithSponsors();
        $eventDilaporkan->update(['status' => 'Selesai']);
        Report::create(['event_id' => $eventDilaporkan->id, 'jenis' => 'keuangan', 'status' => 'Dikirim', 'status_verifikasi_admin' => 'Disetujui']);
        Report::create(['event_id' => $eventDilaporkan->id, 'jenis' => 'hasil_program', 'status' => 'Diterima', 'status_verifikasi_admin' => 'Disetujui']);

        $eventTuntas = $this->createVerifiedEventWithSponsors();
        $eventTuntas->update(['status' => 'Dilaporkan']);
        Report::create(['event_id' => $eventTuntas->id, 'jenis' => 'keuangan', 'status' => 'Diterima', 'status_verifikasi_admin' => 'Disetujui']);
        Report::create(['event_id' => $eventTuntas->id, 'jenis' => 'hasil_program', 'status' => 'Diterima', 'status_verifikasi_admin' => 'Disetujui']);

        $migration = require database_path('migrations/2026_12_14_190000_normalize_event_reporting_statuses.php');
        $migration->up();

        $this->assertSame('Terlaksana', DB::table('events')->where('id', $eventBelumLengkap->id)->value('status'));
        $this->assertSame('Terlaksana', DB::table('events')->where('id', $eventRevisi->id)->value('status'));
        $this->assertSame('Dilaporkan', DB::table('events')->where('id', $eventDilaporkan->id)->value('status'));
        $this->assertSame('Selesai', DB::table('events')->where('id', $eventTuntas->id)->value('status'));
    }
}
