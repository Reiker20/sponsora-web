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

class DirectDonationInvoiceTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $organizerUser;
    private OrganizerProfile $organizer;
    private User $sponsorUser;
    private SponsorProfile $sponsor;
    private Category $category;
    private BankAccount $platformBank;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');

        $this->adminUser = User::factory()->create([
            'name' => 'Admin Escrow Sponsora',
            'role' => 'admin',
            'status_verifikasi' => 'Disetujui',
        ]);

        $this->organizerUser = User::factory()->create([
            'role' => 'organizer',
            'status_verifikasi' => 'Disetujui',
        ]);
        $this->organizer = OrganizerProfile::create([
            'user_id' => $this->organizerUser->id,
            'nama_organisasi' => 'Komunitas Peduli Negeri',
            'jenis' => 'Komunitas',
            'kontak' => '081234567890',
            'alamat' => 'Surabaya',
        ]);

        $this->sponsorUser = User::factory()->create([
            'role' => 'sponsor',
            'status_verifikasi' => 'Disetujui',
        ]);
        $this->sponsor = SponsorProfile::create([
            'user_id' => $this->sponsorUser->id,
            'nama_perusahaan' => 'PT Sinar Harapan',
            'nib' => '1234567890123',
            'fokus_csr' => 'Sosial, Pendidikan',
            'kontak' => '082233445566',
        ]);

        $this->category = Category::create([
            'nama_kategori' => 'Sosial',
        ]);

        $this->platformBank = BankAccount::create([
            'nama_bank' => 'Mandiri',
            'nomor_rekening' => '777888999000',
            'atas_nama' => 'PT Sponsora Escrow Resmi',
            'qris_image' => 'rekening-qris/platform-qris.png',
            'is_active' => true,
        ]);
    }

    private function baseProposalPayload(array $overrides = []): array
    {
        return array_merge([
            'judul' => 'Program Bantuan Pendidikan Pesisir',
            'category_id' => $this->category->id,
            'deskripsi' => 'Program bantuan alat tulis, buku bacaan, dan beasiswa untuk anak nelayan.',
            'lokasi' => 'Surabaya',
            'penerima_manfaat' => '250 pelajar',
            'tanggal_pelaksanaan' => now()->addDays(20)->format('Y-m-d'),
            'target_dana' => 25000000,
            'benefit_sponsor' => 'Logo di spanduk kegiatan dan laporan dokumentasi resmi.',
            'action' => 'draft',
        ], $overrides);
    }

    private function createVerifiedEvent(array $overrides = []): Event
    {
        return Event::create(array_merge([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'judul' => 'Gerakan Pangan Gratis',
            'deskripsi' => 'Pembagian paket sembako dan pangan sehat bagi keluarga prasejahtera.',
            'lokasi' => 'Bandung',
            'target_dana' => 20000000,
            'benefit_sponsor' => 'Logo perusahaan pada paket bantuan dan backdrop.',
            'tanggal_pelaksanaan' => now()->addDays(15),
            'nama_bank' => 'BCA',
            'nomor_rekening' => '9192939495',
            'atas_nama_rekening' => 'Rekening Privat Organizer',
            'qris_image' => 'qris/organizer-private-qris.png',
            'status' => 'Terverifikasi',
        ], $overrides));
    }

    public function test_proposal_requires_at_least_bank_account_or_qris_for_disbursement(): void
    {
        $this->actingAs($this->organizerUser)
            ->post(route('organizer.proposals.store'), $this->baseProposalPayload())
            ->assertSessionHasErrors('metode_pembayaran');
        $this->assertSame(0, Event::count());

        $this->actingAs($this->organizerUser)
            ->post(route('organizer.proposals.store'), $this->baseProposalPayload([
                'judul' => 'Proposal Bank Saja',
                'nama_bank' => 'Mandiri',
                'nomor_rekening' => '1400012345678',
                'atas_nama_rekening' => 'Komunitas Peduli Negeri',
            ]))
            ->assertRedirect(route('organizer.proposals'));

        $this->assertDatabaseHas('events', [
            'judul' => 'Proposal Bank Saja',
            'nama_bank' => 'Mandiri',
            'nomor_rekening' => '1400012345678',
            'qris_image' => null,
        ]);

        $this->actingAs($this->organizerUser)
            ->post(route('organizer.proposals.store'), $this->baseProposalPayload([
                'judul' => 'Proposal QRIS Saja',
                'qris_image' => UploadedFile::fake()->image('qris.png', 400, 400),
            ]))
            ->assertRedirect(route('organizer.proposals'));

        $qrisEvent = Event::where('judul', 'Proposal QRIS Saja')->firstOrFail();
        $this->assertNotNull($qrisEvent->qris_image);
        Storage::disk('public')->assertExists($qrisEvent->qris_image);

        $this->actingAs($this->organizerUser)
            ->put(route('organizer.proposals.update', $qrisEvent), $this->baseProposalPayload([
                'judul' => 'Proposal QRIS Saja',
                'hapus_qris' => '1',
            ]))
            ->assertSessionHasErrors('metode_pembayaran');
    }

    public function test_event_detail_displays_platform_escrow_accounts_hides_organizer_bank_and_sponsor_checks_out_to_admin(): void
    {
        $event = $this->createVerifiedEvent();

        // Halaman event menampilkan rekening & QRIS Admin Platform (dengan teleport modal & zoom QRIS), BUKAN rekening/QRIS Organizer
        $this->actingAs($this->sponsorUser)
            ->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('777888999000')
            ->assertSee('PT Sponsora Escrow Resmi')
            ->assertSee('platform-qris.png')
            ->assertSee('x-teleport="body"', false)
            ->assertSee('Perbesar QRIS')
            ->assertDontSee('9192939495')
            ->assertDontSee('Rekening Privat Organizer')
            ->assertDontSee('organizer-private-qris.png');

        // Tanpa bukti transfer -> gagal validasi
        $this->actingAs($this->sponsorUser)
            ->post(route('sponsor.komitmen.store', $event), [
                'bank_account_id' => $this->platformBank->id,
                'nominal' => 5000000,
                'bentuk_dukungan' => 'Dana Tunai',
            ])
            ->assertSessionHasErrors('bukti_pembayaran');

        // Checkout ke rekening Admin -> Commitment + Payment Menunggu Verifikasi & notifikasi ke Admin
        $this->actingAs($this->sponsorUser)
            ->post(route('sponsor.komitmen.store', $event), [
                'bank_account_id' => $this->platformBank->id,
                'nama_pengirim' => 'PT Sinar Harapan',
                'tanggal_transfer' => now()->toDateString(),
                'nominal' => 5000000,
                'bentuk_dukungan' => 'Dana Tunai',
                'catatan' => 'Transfer ke rekening escrow Mandiri Sponsora.',
                'bukti_pembayaran' => UploadedFile::fake()->image('bukti-tf.jpg'),
            ])
            ->assertSessionHas('komitmen_sukses', 5000000);

        $commitment = Commitment::firstOrFail();
        $payment = Payment::firstOrFail();

        $this->assertSame('5000000.00', $commitment->nominal);
        $this->assertSame('5000000.00', $commitment->nominal_klaim);
        $this->assertNull($commitment->nominal_tervalidasi);
        $this->assertSame('Menunggu Tanggapan', $commitment->status);
        $this->assertSame('Menunggu Verifikasi', $commitment->status_pembayaran);
        $this->assertSame('Belum Siap', $commitment->status_penyaluran);
        $this->assertSame($this->platformBank->id, $payment->bank_account_id);
        $this->assertSame('Menunggu Verifikasi', $payment->status);
        $this->assertSame('5000000.00', $payment->nominal_transfer);
        Storage::disk('local')->assertExists($payment->bukti_transfer);

        // Sebelum dikonfirmasi Admin, dana_terkumpul event belum bertambah
        $this->assertSame(0.0, $event->fresh()->dana_terkumpul);
        $this->assertSame(0, $event->fresh()->mitra_count);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->adminUser->id,
            'url' => route('admin.pembayaran'),
        ]);
    }

    public function test_organizer_cannot_validate_or_accept_commitment_directly(): void
    {
        $event = $this->createVerifiedEvent();
        $commitment = Commitment::create([
            'event_id' => $event->id,
            'sponsor_id' => $this->sponsor->id,
            'nominal' => 5000000,
            'nominal_klaim' => 5000000,
            'bentuk_dukungan' => 'Dana Tunai',
            'status' => 'Menunggu Tanggapan',
            'status_pembayaran' => 'Menunggu Verifikasi',
            'bukti_pembayaran' => 'payments/bukti/tf.jpg',
            'tanggal_bukti' => now(),
            'tanggal_pengajuan' => now(),
        ]);

        $this->actingAs($this->organizerUser)
            ->post(route('organizer.komitmen.validasi', $commitment), ['nominal_tervalidasi' => 5000000])
            ->assertForbidden();

        $this->actingAs($this->organizerUser)
            ->post(route('organizer.komitmen.terima', $commitment))
            ->assertForbidden();

        $this->assertSame('Menunggu Tanggapan', $commitment->fresh()->status);
        $this->assertNull($commitment->fresh()->nomor_invoice);
    }

    public function test_admin_confirms_payment_issues_invoice_and_disburses_funds_to_organizer(): void
    {
        $event = $this->createVerifiedEvent();
        $commitment = Commitment::create([
            'event_id' => $event->id,
            'sponsor_id' => $this->sponsor->id,
            'nominal' => 5000000,
            'nominal_klaim' => 5000000,
            'bentuk_dukungan' => 'Dana Tunai',
            'status' => 'Menunggu Tanggapan',
            'status_pembayaran' => 'Menunggu Verifikasi',
            'status_penyaluran' => 'Belum Siap',
            'bukti_pembayaran' => 'payments/bukti/bukti.jpg',
            'tanggal_bukti' => now(),
            'tanggal_pengajuan' => now(),
        ]);
        $payment = Payment::create([
            'commitment_id' => $commitment->id,
            'bank_account_id' => $this->platformBank->id,
            'rekening_tujuan' => $this->platformBank->label(),
            'nama_pengirim' => 'PT Sinar Harapan',
            'nominal_transfer' => 5000000,
            'tanggal_transfer' => now()->toDateString(),
            'bukti_transfer' => 'payments/bukti/bukti.jpg',
            'status' => 'Menunggu Verifikasi',
        ]);

        // 1. Admin konfirmasi pembayaran masuk -> terbit Invoice & masuk antrean penyaluran
        $this->actingAs($this->adminUser)
            ->post(route('admin.pembayaran.verifikasi', $payment), [
                'status' => 'Disetujui',
                'nominal_tervalidasi' => 5000000,
                'catatan' => 'Dana masuk sesuai mutasi rekening Mandiri Sponsora.',
            ])
            ->assertSessionHas('success');

        $fresh = $commitment->fresh();
        $this->assertSame('Diterima', $fresh->status);
        $this->assertSame('Terverifikasi', $fresh->status_pembayaran);
        $this->assertSame('Menunggu Penyaluran', $fresh->status_penyaluran);
        $this->assertSame('5000000.00', $fresh->nominal);
        $this->assertSame('5000000.00', $fresh->nominal_tervalidasi);
        $this->assertSame($this->adminUser->id, $fresh->validated_by);
        $this->assertStringStartsWith('INV-SPO-', $fresh->nomor_invoice);
        $this->assertNotNull($fresh->tanggal_validasi);

        $this->assertSame(5000000.0, $event->fresh()->dana_terkumpul);
        $this->assertSame(5000000.0, $event->fresh()->dana_terverifikasi);
        $this->assertSame(1, $event->fresh()->mitra_count);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->sponsorUser->id,
            'url' => route('sponsor.inbox.show', $commitment),
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->organizerUser->id,
            'url' => route('organizer.komitmen'),
        ]);

        // 2. Admin salurkan dana ke rekening/QRIS Organizer beserta bukti penyaluran
        $this->actingAs($this->adminUser)
            ->post(route('admin.pembayaran.salurkan', $payment), [
                'tanggal_penyaluran' => now()->toDateString(),
                'bukti_penyaluran' => UploadedFile::fake()->image('bukti-salur-organizer.jpg'),
                'catatan_penyaluran' => 'Ditransfer ke BCA Organizer sesuai pengajuan.',
            ])
            ->assertSessionHas('success');

        $disbursed = $commitment->fresh();
        $this->assertSame('Disalurkan', $disbursed->status_penyaluran);
        $this->assertSame('5000000.00', $disbursed->nominal_disalurkan);
        $this->assertSame($this->adminUser->id, $disbursed->disalurkan_oleh);
        $this->assertNotNull($disbursed->tanggal_penyaluran);
        $this->assertStringContainsString('9192939495', $disbursed->rekening_penyaluran);
        Storage::disk('local')->assertExists($disbursed->bukti_penyaluran);

        // Organizer dapat melihat status Disalurkan & membuka bukti penyaluran privat
        $this->actingAs($this->organizerUser)
            ->get(route('organizer.komitmen'))
            ->assertOk()
            ->assertSee('Disalurkan')
            ->assertSee('Lihat bukti penyaluran');

        $this->actingAs($this->organizerUser)
            ->get(route('files.show', ['penyaluran', $disbursed->id]))
            ->assertOk();

        // Tidak boleh menyalurkan ulang untuk transaksi yang sama
        $this->actingAs($this->adminUser)
            ->post(route('admin.pembayaran.salurkan', $payment), [
                'tanggal_penyaluran' => now()->toDateString(),
                'bukti_penyaluran' => UploadedFile::fake()->image('ulang.jpg'),
            ])
            ->assertForbidden();
    }

    public function test_admin_adjusts_nominal_and_invoice_reflects_admin_verification_without_leaking_organizer_bank(): void
    {
        $event = $this->createVerifiedEvent();
        $commitment = Commitment::create([
            'event_id' => $event->id,
            'sponsor_id' => $this->sponsor->id,
            'nominal' => 10000000,
            'nominal_klaim' => 10000000,
            'bentuk_dukungan' => 'Dana Tunai',
            'status' => 'Menunggu Tanggapan',
            'status_pembayaran' => 'Menunggu Verifikasi',
            'bukti_pembayaran' => 'payments/bukti/tf.jpg',
            'tanggal_bukti' => now(),
            'tanggal_pengajuan' => now(),
        ]);
        $payment = Payment::create([
            'commitment_id' => $commitment->id,
            'bank_account_id' => $this->platformBank->id,
            'rekening_tujuan' => $this->platformBank->label(),
            'nama_pengirim' => 'PT Sinar Harapan',
            'nominal_transfer' => 10000000,
            'tanggal_transfer' => now()->toDateString(),
            'bukti_transfer' => 'payments/bukti/tf.jpg',
            'status' => 'Menunggu Verifikasi',
        ]);

        // Admin menyesuaikan nominal sesuai mutasi aktual Rp 500.000
        $this->actingAs($this->adminUser)
            ->post(route('admin.pembayaran.verifikasi', $payment), [
                'status' => 'Disetujui',
                'nominal_tervalidasi' => 500000,
                'catatan' => 'Mutasi rekening Sponsora hanya menerima Rp 500.000.',
            ])
            ->assertSessionHas('success');

        $commitment->refresh();
        $this->assertSame('10000000.00', $commitment->nominal_klaim);
        $this->assertSame('500000.00', $commitment->nominal_tervalidasi);
        $this->assertSame('500000.00', $commitment->nominal);
        $this->assertSame(500000.0, $event->fresh()->dana_terkumpul);
        $this->assertSame(500000.0, $event->fresh()->dana_terverifikasi);

        // Sponsor melihat Inbox & Detail Invoice: tampil rekening Platform Sponsora, tidak bocorkan rekening Organizer
        $this->actingAs($this->sponsorUser)
            ->get(route('sponsor.inbox'))
            ->assertOk()
            ->assertSee($commitment->nomor_invoice)
            ->assertSee('Rp 500.000');

        $this->actingAs($this->sponsorUser)
            ->get(route('sponsor.inbox.show', $commitment))
            ->assertOk()
            ->assertSee($commitment->nomor_invoice)
            ->assertSee('Rp 500.000')
            ->assertSee('Mutasi rekening Sponsora hanya menerima Rp 500.000.')
            ->assertSee('777888999000')
            ->assertDontSee('9192939495');

        $pdfRes = $this->actingAs($this->sponsorUser)
            ->get(route('sponsor.inbox.download', $commitment));

        $pdfRes->assertOk();
        $pdfRes->assertHeader('content-type', 'application/pdf');
        $body = $pdfRes->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $body);
        $this->assertStringContainsString($commitment->nomor_invoice, $body);
        $this->assertStringContainsString('Rp 500.000', $body);
        $this->assertStringContainsString('777888999000', $body);
        $this->assertStringNotContainsString('9192939495', $body);

        // Sponsor lain & Organizer dilarang mengunduh invoice milik Sponsor A
        $otherSponsor = User::factory()->create(['role' => 'sponsor', 'status_verifikasi' => 'Disetujui']);
        SponsorProfile::create([
            'user_id' => $otherSponsor->id,
            'nama_perusahaan' => 'PT Penasaran',
            'kontak' => '08112233',
        ]);

        $this->actingAs($otherSponsor)->get(route('sponsor.inbox.show', $commitment))->assertForbidden();
        $this->actingAs($otherSponsor)->get(route('sponsor.inbox.download', $commitment))->assertForbidden();
        $this->actingAs($this->organizerUser)->get(route('sponsor.inbox.download', $commitment))->assertForbidden();
    }
}
