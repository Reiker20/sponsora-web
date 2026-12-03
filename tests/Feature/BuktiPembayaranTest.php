<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Category;
use App\Models\Commitment;
use App\Models\Event;
use App\Models\OrganizerProfile;
use App\Models\Payment;
use App\Models\SponsorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BuktiPembayaranTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $organizerUser;
    private OrganizerProfile $organizer;
    private User $sponsorUser;
    private SponsorProfile $sponsor;
    private Event $event;
    private Commitment $commitment;
    private BankAccount $platformBank;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->adminUser = User::factory()->create(['role' => 'admin', 'status_verifikasi' => 'Disetujui']);
        $this->organizerUser = User::factory()->create(['role' => 'organizer', 'status_verifikasi' => 'Disetujui']);
        $this->organizer = OrganizerProfile::create([
            'user_id' => $this->organizerUser->id,
            'nama_organisasi' => 'Komunitas Hijau Bersama',
            'jenis' => 'Komunitas',
            'kontak' => '081298765432',
            'alamat' => 'Jl. Kaliurang KM 5',
        ]);

        $this->sponsorUser = User::factory()->create(['role' => 'sponsor', 'status_verifikasi' => 'Disetujui']);
        $this->sponsor = SponsorProfile::create([
            'user_id' => $this->sponsorUser->id,
            'nama_perusahaan' => 'PT Paragon Innovation',
            'nib' => '1234567890123',
            'fokus_csr' => 'Lingkungan, Pendidikan',
            'kontak' => '081234567890',
        ]);

        $category = Category::create(['nama_kategori' => 'Lingkungan']);

        $this->event = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $category->id,
            'judul' => 'Aksi Tanam 1000 Mangrove',
            'deskripsi' => 'Penanaman mangrove di pesisir utara.',
            'lokasi' => 'Semarang',
            'target_dana' => 50000000,
            'benefit_sponsor' => 'Logo pada banner dan sertifikat',
            'tanggal_pelaksanaan' => now()->addDays(20),
            'status' => 'Terverifikasi',
        ]);

        $this->platformBank = BankAccount::create([
            'nama_bank' => 'BCA',
            'nomor_rekening' => '1234567890',
            'atas_nama' => 'Sponsora Platform',
            'is_active' => true,
        ]);

        $this->commitment = Commitment::create([
            'event_id' => $this->event->id,
            'sponsor_id' => $this->sponsor->id,
            'nominal' => 15000000,
            'nominal_klaim' => 15000000,
            'bentuk_dukungan' => 'Dana Tunai',
            'status' => 'Menunggu Tanggapan',
            'status_pembayaran' => 'Ditolak',
            'tanggal_pengajuan' => now(),
        ]);
    }

    private function unggah(?User $user = null, ?UploadedFile $file = null)
    {
        return $this->actingAs($user ?? $this->sponsorUser)->post(
            route('sponsor.komitmen.bukti', $this->commitment),
            ['bukti' => $file ?? UploadedFile::fake()->create('transfer.pdf', 200, 'application/pdf')]
        );
    }

    private function sponsorLain(): User
    {
        $user = User::factory()->create(['role' => 'sponsor', 'status_verifikasi' => 'Disetujui']);
        SponsorProfile::create([
            'user_id' => $user->id,
            'nama_perusahaan' => 'PT Lain',
            'nib' => '9999999999999',
            'fokus_csr' => 'Sosial',
            'kontak' => '0811111111',
        ]);

        return $user;
    }

    public function test_sponsor_dapat_mengunggah_bukti_pembayaran_ke_admin(): void
    {
        $this->unggah()->assertSessionHas('success');

        $c = $this->commitment->fresh();
        $this->assertSame('Menunggu Verifikasi', $c->status_pembayaran);
        $this->assertNotNull($c->bukti_pembayaran);
        $this->assertNotNull($c->tanggal_bukti);
        Storage::disk('local')->assertExists($c->bukti_pembayaran);
        $this->assertDatabaseHas('payments', ['commitment_id' => $c->id, 'status' => 'Menunggu Verifikasi']);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->adminUser->id]);
    }

    public function test_sponsor_lain_dan_organizer_tidak_boleh_mengunggah(): void
    {
        $this->unggah($this->sponsorLain())->assertForbidden();
        $this->unggah($this->organizerUser)->assertForbidden();
    }

    public function test_berkas_wajib_dan_harus_valid(): void
    {
        $url = route('sponsor.komitmen.bukti', $this->commitment);

        $this->actingAs($this->sponsorUser)->post($url, [])->assertSessionHasErrors('bukti');

        $this->unggah(null, UploadedFile::fake()->create('catatan.txt', 10, 'text/plain'))
            ->assertSessionHasErrors('bukti');

        $this->unggah(null, UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf'))
            ->assertSessionHasErrors('bukti');

        $this->assertSame('Ditolak', $this->commitment->fresh()->status_pembayaran);
    }

    public function test_bukti_yang_sudah_terverifikasi_tidak_bisa_diganti(): void
    {
        $this->commitment->update(['status' => 'Diterima', 'status_pembayaran' => 'Terverifikasi']);

        $this->unggah()->assertForbidden();
    }

    public function test_hanya_admin_dan_sponsor_pemilik_yang_dapat_membuka_bukti_transfer_sedangkan_penyaluran_bisa_organizer(): void
    {
        $this->unggah();
        $urlTransfer = route('files.show', ['pembayaran', $this->commitment->id]);

        $organizerLain = User::factory()->create(['role' => 'organizer', 'status_verifikasi' => 'Disetujui']);
        OrganizerProfile::create([
            'user_id' => $organizerLain->id,
            'nama_organisasi' => 'Organisasi Lain',
            'jenis' => 'NGO',
            'kontak' => '0811111111',
        ]);

        // Bukti transfer Sponsor -> Admin: hanya Sponsor pemilik & Admin yang boleh buka; Organizer tidak boleh
        $this->actingAs($this->sponsorUser)->get($urlTransfer)->assertOk();
        $this->actingAs($this->adminUser)->get($urlTransfer)->assertOk();
        $this->actingAs($this->organizerUser)->get($urlTransfer)->assertForbidden();
        $this->actingAs($this->sponsorLain())->get($urlTransfer)->assertForbidden();
        $this->actingAs($organizerLain)->get($urlTransfer)->assertForbidden();

        // Bukti penyaluran Admin -> Organizer: Admin, Organizer pemilik event, dan Sponsor pendana sah boleh buka
        Storage::disk('local')->put('disbursements/bukti/salur.pdf', 'pdf');
        $this->commitment->update([
            'status' => 'Diterima',
            'status_pembayaran' => 'Terverifikasi',
            'status_penyaluran' => 'Disalurkan',
            'bukti_penyaluran' => 'disbursements/bukti/salur.pdf',
        ]);
        $urlSalur = route('files.show', ['penyaluran', $this->commitment->id]);

        $this->actingAs($this->adminUser)->get($urlSalur)->assertOk();
        $this->actingAs($this->organizerUser)->get($urlSalur)->assertOk();
        $this->actingAs($this->sponsorUser)->get($urlSalur)->assertOk();
        $this->actingAs($this->sponsorLain())->get($urlSalur)->assertForbidden();
        $this->actingAs($organizerLain)->get($urlSalur)->assertForbidden();
    }

    public function test_organizer_melihat_status_escrow_tanpa_tombol_validasi_di_halaman_komitmen(): void
    {
        $this->unggah();

        $this->actingAs($this->organizerUser)->get(route('organizer.komitmen'))
            ->assertOk()
            ->assertSee('Menunggu Verifikasi')
            ->assertDontSee('Validasi &amp; Kirim Invoice', false)
            ->assertDontSee('Terima Komitmen');
    }

    public function test_dashboard_sponsor_menampilkan_status_escrow_dan_unggah_ulang(): void
    {
        $this->actingAs($this->sponsorUser)->get(route('sponsor.dashboard'))
            ->assertOk()
            ->assertSee('Unggah Ulang Bukti');

        $this->unggah();

        $this->actingAs($this->sponsorUser)->get(route('sponsor.dashboard'))
            ->assertOk()
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('Lihat bukti');
    }
}
