<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Category;
use App\Models\Commitment;
use App\Models\Event;
use App\Models\OrganizerProfile;
use App\Models\Payment;
use App\Models\Report;
use App\Models\ReportItem;
use App\Models\SponsorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EndToEndAndAntiFraudTest extends TestCase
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
            'name' => 'Admin Platform',
            'role' => 'admin',
            'status_verifikasi' => 'Terverifikasi',
        ]);

        $this->organizerUser = User::factory()->create([
            'role' => 'organizer',
            'status_verifikasi' => 'Disetujui',
        ]);
        $this->organizer = OrganizerProfile::create([
            'user_id' => $this->organizerUser->id,
            'nama_organisasi' => 'Komunitas Nusantara Peduli',
            'jenis' => 'Komunitas',
            'kontak' => '081234567890',
            'alamat' => 'Jl. Merdeka No. 10, Surabaya',
        ]);

        $this->sponsorUser = User::factory()->create([
            'role' => 'sponsor',
            'status_verifikasi' => 'Disetujui',
        ]);
        $this->sponsor = SponsorProfile::create([
            'user_id' => $this->sponsorUser->id,
            'nama_perusahaan' => 'PT Sejahtera Abadi',
            'nib' => '1122334455667',
            'fokus_csr' => 'Sosial, Pendidikan',
            'kontak' => '082233445566',
        ]);

        $this->category = Category::create([
            'nama_kategori' => 'Sosial',
        ]);

        $this->platformBank = BankAccount::create([
            'nama_bank' => 'BCA',
            'nomor_rekening' => '5556667778',
            'atas_nama' => 'Sponsora Escrow Indonesia',
            'qris_image' => 'rekening-qris/sponsora-main-qris.png',
            'is_active' => true,
        ]);
    }

    private function baseProposalPayload(array $overrides = []): array
    {
        return array_merge([
            'judul' => 'Ekspedisi Air Bersih Desa',
            'category_id' => $this->category->id,
            'deskripsi' => 'Pembangunan fasilitas filtrasi dan sumur bor air bersih untuk warga desa.',
            'lokasi' => 'Pacitan, Jawa Timur',
            'penerima_manfaat' => '600 kepala keluarga',
            'tanggal_pelaksanaan' => now()->addDays(30)->format('Y-m-d'),
            'target_dana' => 50000000,
            'benefit_sponsor' => 'Logo di prasasti sumur bor, banner acara, dan laporan pertanggungjawaban.',
            'action' => 'draft',
        ], $overrides);
    }

    private function createVerifiedEvent(array $overrides = []): Event
    {
        return Event::create(array_merge([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'judul' => 'Gerakan Desa Mandiri',
            'deskripsi' => 'Pelatihan keterampilan dan bantuan modal usaha bagi warga desa.',
            'lokasi' => 'Malang',
            'target_dana' => 50000000,
            'benefit_sponsor' => 'Logo pada materi publikasi dan laporan kegiatan.',
            'tanggal_pelaksanaan' => now()->addDays(20),
            'nama_bank' => 'BCA',
            'nomor_rekening' => '8290123456',
            'atas_nama_rekening' => 'Komunitas Nusantara Peduli',
            'qris_image' => 'qris/desa-mandiri.png',
            'status' => 'Terverifikasi',
        ], $overrides));
    }

    private function createOtherOrganizer(): array
    {
        $user = User::factory()->create(['role' => 'organizer', 'status_verifikasi' => 'Disetujui']);
        $profile = OrganizerProfile::create([
            'user_id' => $user->id,
            'nama_organisasi' => 'Organisasi Sebelah',
            'jenis' => 'NGO',
            'kontak' => '085566778899',
        ]);

        return [$user, $profile];
    }

    private function createOtherSponsor(): array
    {
        $user = User::factory()->create(['role' => 'sponsor', 'status_verifikasi' => 'Disetujui']);
        $profile = SponsorProfile::create([
            'user_id' => $user->id,
            'nama_perusahaan' => 'PT Kompetitor Lain',
            'kontak' => '087788990011',
        ]);

        return [$user, $profile];
    }

    // =========================================================================
    // POSITIVE END-TO-END ESCROW FLOW
    // =========================================================================

    public function test_e2e_full_escrow_lifecycle_from_proposal_to_admin_invoice_disbursement_and_report(): void
    {
        // 1. Organizer membuat proposal + Rekening/QRIS pencairan (privat untuk Admin)
        $this->actingAs($this->organizerUser)
            ->post(route('organizer.proposals.store'), $this->baseProposalPayload([
                'nama_bank' => 'Mandiri',
                'nomor_rekening' => '1400098765432',
                'atas_nama_rekening' => 'Komunitas Nusantara Peduli',
                'qris_image' => UploadedFile::fake()->image('qris-ekspedisi.png', 500, 500),
                'action' => 'ajukan',
            ]))
            ->assertRedirect(route('organizer.proposals'));

        $event = Event::where('judul', 'Ekspedisi Air Bersih Desa')->firstOrFail();
        $this->assertSame('Menunggu Verifikasi', $event->status);
        Storage::disk('public')->assertExists($event->qris_image);

        // 2. Admin meninjau proposal (melihat rekening pencairan Organizer) dan menyetujuinya
        $this->actingAs($this->adminUser)
            ->get(route('admin.proposal.show', $event))
            ->assertOk()
            ->assertSee('1400098765432')
            ->assertSee($event->qris_image);

        $this->actingAs($this->adminUser)
            ->post(route('admin.proposal.verifikasi', $event), ['status' => 'Disetujui'])
            ->assertRedirect(route('admin.proposal'));

        $this->assertSame('Terverifikasi', $event->fresh()->status);

        // 3. Sponsor membuka halaman event: melihat rekening/QRIS Admin Escrow (TIDAK melihat rekening Organizer), lalu checkout
        $this->actingAs($this->sponsorUser)
            ->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('5556667778')
            ->assertSee('Sponsora Escrow Indonesia')
            ->assertDontSee('1400098765432')
            ->assertDontSee($event->qris_image);

        $this->actingAs($this->sponsorUser)
            ->post(route('sponsor.komitmen.store', $event), [
                'bank_account_id' => $this->platformBank->id,
                'nama_pengirim' => 'PT Sejahtera Abadi',
                'tanggal_transfer' => now()->toDateString(),
                'nominal' => 10000000,
                'bentuk_dukungan' => 'Dana Tunai',
                'catatan' => 'Transfer ke rekening escrow BCA Sponsora.',
                'bukti_pembayaran' => UploadedFile::fake()->image('bukti-escrow.jpg'),
            ])
            ->assertSessionHas('komitmen_sukses', 10000000);

        $commitment = Commitment::where('event_id', $event->id)->firstOrFail();
        $payment = Payment::where('commitment_id', $commitment->id)->firstOrFail();
        $this->assertSame(0.0, $event->fresh()->dana_terkumpul);
        $this->assertSame(0, $event->fresh()->mitra_count);

        // 4. Admin memeriksa bukti transfer di Verifikasi Dana & mengonfirmasi pembayaran
        $this->actingAs($this->adminUser)
            ->get(route('admin.pembayaran'))
            ->assertOk()
            ->assertSee('PT Sejahtera Abadi')
            ->assertSee('Lihat bukti transfer');

        $this->actingAs($this->adminUser)
            ->get($payment->buktiUrl())
            ->assertOk();

        $this->actingAs($this->adminUser)
            ->post(route('admin.pembayaran.verifikasi', $payment), [
                'status' => 'Disetujui',
                'nominal_tervalidasi' => 10000000,
                'catatan' => 'Dana Rp 10.000.000 terkonfirmasi masuk rekening escrow Sponsora.',
            ])
            ->assertSessionHas('success');

        $commitment->refresh();
        $this->assertSame('Diterima', $commitment->status);
        $this->assertSame('Terverifikasi', $commitment->status_pembayaran);
        $this->assertSame('Menunggu Penyaluran', $commitment->status_penyaluran);
        $this->assertStringStartsWith('INV-SPO-', $commitment->nomor_invoice);
        $this->assertSame(10000000.0, $event->fresh()->dana_terkumpul);
        $this->assertSame(1, $event->fresh()->mitra_count);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->sponsorUser->id,
            'url' => route('sponsor.inbox.show', $commitment),
        ]);

        // 5. Sponsor membuka Inbox, detail pesan Invoice dari Admin, dan mendownload Invoice PDF
        $this->actingAs($this->sponsorUser)
            ->get(route('sponsor.inbox'))
            ->assertOk()
            ->assertSee($commitment->nomor_invoice)
            ->assertSee('Rp 10.000.000');

        $this->actingAs($this->sponsorUser)
            ->get(route('sponsor.inbox.show', $commitment))
            ->assertOk()
            ->assertSee($commitment->nomor_invoice)
            ->assertSee('Dana Rp 10.000.000 terkonfirmasi masuk rekening escrow Sponsora.')
            ->assertDontSee('1400098765432');

        $pdfRes = $this->actingAs($this->sponsorUser)
            ->get(route('sponsor.inbox.download', $commitment));
        $pdfRes->assertOk();
        $pdfRes->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $pdfRes->getContent());
        $this->assertStringContainsString($commitment->nomor_invoice, $pdfRes->getContent());
        $this->assertStringContainsString('Rp 10.000.000', $pdfRes->getContent());
        $this->assertStringNotContainsString('1400098765432', $pdfRes->getContent());

        // 6. Admin menyalurkan dana ke rekening/QRIS Organizer dan mengunggah bukti penyaluran
        $this->actingAs($this->adminUser)
            ->get(route('admin.pembayaran', ['status' => 'Perlu Disalurkan']))
            ->assertOk()
            ->assertSee('1400098765432')
            ->assertSee($event->qris_image);

        $this->actingAs($this->adminUser)
            ->post(route('admin.pembayaran.salurkan', $payment), [
                'tanggal_penyaluran' => now()->toDateString(),
                'bukti_penyaluran' => UploadedFile::fake()->image('salur-organizer.jpg'),
                'catatan_penyaluran' => 'Dana Rp 10.000.000 ditransfer ke Mandiri Organizer.',
            ])
            ->assertSessionHas('success');

        $commitment->refresh();
        $this->assertSame('Disalurkan', $commitment->status_penyaluran);
        $this->assertSame('10000000.00', $commitment->nominal_disalurkan);

        $this->actingAs($this->organizerUser)
            ->get(route('organizer.komitmen'))
            ->assertOk()
            ->assertSee('Disalurkan')
            ->assertSee('Lihat bukti penyaluran');

        // 7. Organizer menandai event Terlaksana & mengajukan Laporan Keuangan -> Admin verifikasi -> Sponsor sah dapat melihat laporan
        $this->actingAs($this->organizerUser)
            ->post(route('organizer.proposals.selesai', $event))
            ->assertSessionHas('success');

        $this->actingAs($this->organizerUser)
            ->post(route('organizer.laporan.keuangan', $event), [
                'aksi' => 'kirim',
                'items' => [
                    [
                        'uraian' => 'Pengeboran Sumur Bor Utama',
                        'nominal' => 10000000,
                        'bukti' => UploadedFile::fake()->create('nota-sumur.pdf', 150, 'application/pdf'),
                    ],
                ],
            ])
            ->assertSessionHas('success');

        $keuangan = Report::where('event_id', $event->id)->where('jenis', 'keuangan')->firstOrFail();
        $this->assertSame('Menunggu Verifikasi', $keuangan->status);

        $this->actingAs($this->sponsorUser)
            ->get(route('sponsor.laporan.show', $event))
            ->assertOk()
            ->assertDontSee('Pengeboran Sumur Bor Utama');

        $this->actingAs($this->adminUser)
            ->post(route('admin.pelaporan.verifikasi', [$event, $keuangan]), [
                'keputusan' => 'Disetujui',
            ])
            ->assertSessionHas('success');

        $this->actingAs($this->sponsorUser)
            ->get(route('sponsor.laporan.show', $event))
            ->assertOk()
            ->assertSee('Pengeboran Sumur Bor Utama');
    }

    // =========================================================================
    // NEGATIVE & ANTI-FRAUD TEST CASES
    // =========================================================================

    public function test_fraud_fail_organizer_bait_and_switch_bank_after_admin_approval(): void
    {
        $event = $this->createVerifiedEvent();

        $this->actingAs($this->organizerUser)
            ->get(route('organizer.proposals.edit', $event))
            ->assertForbidden();

        $this->actingAs($this->organizerUser)
            ->put(route('organizer.proposals.update', $event), $this->baseProposalPayload([
                'nama_bank' => 'BCA',
                'nomor_rekening' => '9999999999',
                'atas_nama_rekening' => 'Rekening Pribadi Penipu',
            ]))
            ->assertForbidden();

        $fresh = $event->fresh();
        $this->assertSame('8290123456', $fresh->nomor_rekening);
        $this->assertSame('Komunitas Nusantara Peduli', $fresh->atas_nama_rekening);
    }

    public function test_fraud_fail_sponsor_nominal_markup_corrected_by_admin(): void
    {
        $event = $this->createVerifiedEvent(['target_dana' => 50000000]);

        $this->actingAs($this->sponsorUser)
            ->post(route('sponsor.komitmen.store', $event), [
                'bank_account_id' => $this->platformBank->id,
                'nominal' => 50000000,
                'bentuk_dukungan' => 'Dana Tunai',
                'bukti_pembayaran' => UploadedFile::fake()->image('struk-asli-150rb.jpg'),
            ])
            ->assertSessionHas('komitmen_sukses');

        $commitment = Commitment::firstOrFail();
        $payment = Payment::firstOrFail();

        $this->assertSame(0.0, $event->fresh()->dana_terkumpul);
        $this->actingAs($this->sponsorUser)->get(route('sponsor.inbox.show', $commitment))->assertNotFound();
        $this->actingAs($this->sponsorUser)->get(route('sponsor.inbox.download', $commitment))->assertNotFound();

        $this->actingAs($this->adminUser)
            ->post(route('admin.pembayaran.verifikasi', $payment), [
                'status' => 'Disetujui',
                'nominal_tervalidasi' => 150000,
                'catatan' => 'Mutasi rekening Sponsora hanya Rp 150.000, bukan Rp 50.000.000.',
            ])
            ->assertSessionHas('success');

        $commitment->refresh();
        $this->assertSame('50000000.00', $commitment->nominal_klaim);
        $this->assertSame('150000.00', $commitment->nominal_tervalidasi);
        $this->assertSame('150000.00', $commitment->nominal);
        $this->assertSame(150000.0, $event->fresh()->dana_terkumpul);
        $this->assertSame(150000.0, $event->fresh()->dana_terverifikasi);

        $this->actingAs($this->sponsorUser)
            ->get(route('sponsor.inbox.show', $commitment))
            ->assertOk()
            ->assertSee('Rp 150.000')
            ->assertSee('Rp 50.000.000')
            ->assertSee('Penyesuaian Nominal');

        $pdfBody = $this->actingAs($this->sponsorUser)
            ->get(route('sponsor.inbox.download', $commitment))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Rp 150.000', $pdfBody);
        $this->assertStringContainsString('CATATAN PENYESUAIAN NOMINAL', $pdfBody);
    }

    public function test_fraud_fail_fake_transfer_validated_zero_gets_no_funding_disbursement_or_report_access(): void
    {
        $event = $this->createVerifiedEvent();

        $this->actingAs($this->sponsorUser)
            ->post(route('sponsor.komitmen.store', $event), [
                'bank_account_id' => $this->platformBank->id,
                'nominal' => 20000000,
                'bukti_pembayaran' => UploadedFile::fake()->image('editan-fiktif.png'),
            ])
            ->assertSessionHas('komitmen_sukses');

        $commitment = Commitment::firstOrFail();
        $payment = Payment::firstOrFail();

        $this->actingAs($this->adminUser)
            ->post(route('admin.pembayaran.verifikasi', $payment), [
                'status' => 'Disetujui',
                'nominal_tervalidasi' => 0,
                'catatan' => 'Bukti transfer fiktif / tidak ada dana masuk di mutasi.',
            ])
            ->assertSessionHas('success');

        $commitment->refresh();
        $this->assertSame('0.00', $commitment->nominal);
        $this->assertSame('0.00', $commitment->nominal_tervalidasi);
        $this->assertSame('Tidak Disalurkan', $commitment->status_penyaluran);
        $this->assertSame(0.0, $event->fresh()->dana_terkumpul);
        $this->assertSame(0, $event->fresh()->mitra_count);

        // Tidak boleh disalurkan
        $this->actingAs($this->adminUser)
            ->post(route('admin.pembayaran.salurkan', $payment), [
                'tanggal_penyaluran' => now()->toDateString(),
                'bukti_penyaluran' => UploadedFile::fake()->image('fiktif.jpg'),
            ])
            ->assertForbidden();

        // Sponsor fiktif (Rp 0) DILARANG melihat/merevisi laporan & mengintip nota privat
        $event->update(['status' => 'Terlaksana', 'tanggal_selesai' => today(), 'batas_laporan' => today()->addDays(14)]);
        $report = Report::create(['event_id' => $event->id, 'jenis' => 'keuangan', 'status' => 'Dikirim', 'tanggal_kirim' => now()]);
        Storage::disk('local')->put('bukti/nota-rahasia.pdf', 'pdf');
        $item = ReportItem::create(['report_id' => $report->id, 'uraian' => 'Pembelian Logistik', 'nominal' => 500000, 'bukti_berkas' => 'bukti/nota-rahasia.pdf']);

        $this->actingAs($this->sponsorUser)->get(route('sponsor.laporan.show', $event))->assertForbidden();
        $this->actingAs($this->sponsorUser)->post(route('sponsor.laporan.tanggapi', $report), ['status' => 'Perlu Revisi', 'catatan' => 'Ganggu laporan'])->assertForbidden();
        $this->actingAs($this->sponsorUser)->get(route('files.show', ['bukti', $item->id]))->assertForbidden();
        $this->actingAs($this->sponsorUser)->get(route('sponsor.laporan.index'))->assertOk()->assertDontSee($event->judul);
        $this->actingAs($this->organizerUser)->get(route('organizer.riwayat'))->assertOk()->assertDontSee($this->sponsor->nama_perusahaan);
    }

    public function test_fraud_fail_sponsor_mass_assignment_self_approval_payload(): void
    {
        $event = $this->createVerifiedEvent();

        $this->actingAs($this->sponsorUser)
            ->post(route('sponsor.komitmen.store', $event), [
                'bank_account_id' => $this->platformBank->id,
                'nominal' => 500000,
                'bentuk_dukungan' => 'Dana Tunai',
                'bukti_pembayaran' => UploadedFile::fake()->image('tf.jpg'),
                'status' => 'Diterima',
                'status_pembayaran' => 'Terverifikasi',
                'status_penyaluran' => 'Disalurkan',
                'nominal_tervalidasi' => 99999999,
                'nomor_invoice' => 'INV-HACK-9999',
                'tanggal_validasi' => now()->toDateTimeString(),
            ])
            ->assertSessionHas('komitmen_sukses');

        $c = Commitment::firstOrFail();
        $this->assertSame('Menunggu Tanggapan', $c->status);
        $this->assertSame('Menunggu Verifikasi', $c->status_pembayaran);
        $this->assertSame('Belum Siap', $c->status_penyaluran);
        $this->assertNull($c->nominal_tervalidasi);
        $this->assertNull($c->nomor_invoice);
        $this->assertNull($c->tanggal_validasi);
        $this->assertSame(0.0, $event->fresh()->dana_terkumpul);

        $this->actingAs($this->sponsorUser)->get(route('sponsor.inbox.show', $c))->assertNotFound();
    }

    public function test_fail_invalid_donation_submissions_and_unauthorized_states(): void
    {
        $event = $this->createVerifiedEvent();

        // 1. Tanpa rekening tujuan Admin -> gagal
        $this->actingAs($this->sponsorUser)
            ->post(route('sponsor.komitmen.store', $event), [
                'nominal' => 100000,
                'bukti_pembayaran' => UploadedFile::fake()->image('tf.jpg'),
            ])
            ->assertSessionHasErrors('bank_account_id');

        // 2. Rekening Admin nonaktif -> gagal
        $inactiveBank = BankAccount::create([
            'nama_bank' => 'BNI',
            'nomor_rekening' => '111222333',
            'atas_nama' => 'Nonaktif',
            'is_active' => false,
        ]);
        $this->actingAs($this->sponsorUser)
            ->post(route('sponsor.komitmen.store', $event), [
                'bank_account_id' => $inactiveBank->id,
                'nominal' => 100000,
                'bukti_pembayaran' => UploadedFile::fake()->image('tf.jpg'),
            ])
            ->assertSessionHasErrors('bank_account_id');

        // 3. Tanpa bukti transfer & format berbahaya -> gagal
        $this->actingAs($this->sponsorUser)
            ->post(route('sponsor.komitmen.store', $event), [
                'bank_account_id' => $this->platformBank->id,
                'nominal' => 100000,
            ])
            ->assertSessionHasErrors('bukti_pembayaran');

        $this->actingAs($this->sponsorUser)
            ->post(route('sponsor.komitmen.store', $event), [
                'bank_account_id' => $this->platformBank->id,
                'nominal' => 100000,
                'bukti_pembayaran' => UploadedFile::fake()->create('malware.exe', 100),
            ])
            ->assertSessionHasErrors('bukti_pembayaran');

        // 4. Nominal di bawah minimum -> gagal
        foreach ([-500000, 0, 5000] as $badNominal) {
            $this->actingAs($this->sponsorUser)
                ->post(route('sponsor.komitmen.store', $event), [
                    'bank_account_id' => $this->platformBank->id,
                    'nominal' => $badNominal,
                    'bukti_pembayaran' => UploadedFile::fake()->image('tf.jpg'),
                ])
                ->assertSessionHasErrors('nominal');
        }

        // 5. Duplikat donasi di event yang sama -> ditolak
        $this->actingAs($this->sponsorUser)
            ->post(route('sponsor.komitmen.store', $event), [
                'bank_account_id' => $this->platformBank->id,
                'nominal' => 100000,
                'bukti_pembayaran' => UploadedFile::fake()->image('tf1.jpg'),
            ])
            ->assertSessionHas('komitmen_sukses');

        $this->actingAs($this->sponsorUser)
            ->post(route('sponsor.komitmen.store', $event), [
                'bank_account_id' => $this->platformBank->id,
                'nominal' => 200000,
                'bukti_pembayaran' => UploadedFile::fake()->image('tf2.jpg'),
            ])
            ->assertSessionHasErrors('nominal');

        $this->assertSame(1, Commitment::count());
    }

    public function test_fraud_fail_privilege_escalation_and_idor_on_escrow_verification_and_disbursement(): void
    {
        $event = $this->createVerifiedEvent();
        $commitment = Commitment::create([
            'event_id' => $event->id,
            'sponsor_id' => $this->sponsor->id,
            'nominal' => 2000000,
            'nominal_klaim' => 2000000,
            'bentuk_dukungan' => 'Dana Tunai',
            'status' => 'Menunggu Tanggapan',
            'status_pembayaran' => 'Menunggu Verifikasi',
            'bukti_pembayaran' => 'payments/bukti/valid.jpg',
            'tanggal_bukti' => now(),
        ]);
        $payment = Payment::create([
            'commitment_id' => $commitment->id,
            'bank_account_id' => $this->platformBank->id,
            'rekening_tujuan' => $this->platformBank->label(),
            'nama_pengirim' => 'PT Sejahtera Abadi',
            'nominal_transfer' => 2000000,
            'tanggal_transfer' => now()->toDateString(),
            'bukti_transfer' => 'payments/bukti/valid.jpg',
            'status' => 'Menunggu Verifikasi',
        ]);

        // Guest -> redirect ke login
        $this->post(route('admin.pembayaran.verifikasi', $payment), ['status' => 'Disetujui'])->assertRedirect(route('login'));

        // Sponsor & Organizer mencoba memverifikasi pembayaran sendiri -> 403
        $this->actingAs($this->sponsorUser)->post(route('admin.pembayaran.verifikasi', $payment), ['status' => 'Disetujui'])->assertForbidden();
        $this->actingAs($this->organizerUser)->post(route('admin.pembayaran.verifikasi', $payment), ['status' => 'Disetujui'])->assertForbidden();
        $this->actingAs($this->organizerUser)->post(route('organizer.komitmen.validasi', $commitment), ['nominal_tervalidasi' => 2000000])->assertForbidden();

        // Organizer mencoba memanggil endpoint penyaluran -> 403
        $this->actingAs($this->organizerUser)->post(route('admin.pembayaran.salurkan', $payment), [
            'tanggal_penyaluran' => now()->toDateString(),
            'bukti_penyaluran' => UploadedFile::fake()->image('salur.jpg'),
        ])->assertForbidden();

        $this->assertSame('Menunggu Verifikasi', $payment->fresh()->status);
        $this->assertNull($commitment->fresh()->nomor_invoice);
    }

    public function test_fraud_fail_evidence_tampering_and_idor_on_disbursement_files(): void
    {
        $event = $this->createVerifiedEvent();
        Storage::disk('local')->put('payments/bukti/asli.jpg', 'fake-jpg');
        Storage::disk('local')->put('disbursements/bukti/salur.jpg', 'fake-disbursement');

        $commitment = Commitment::create([
            'event_id' => $event->id,
            'sponsor_id' => $this->sponsor->id,
            'nominal' => 3000000,
            'nominal_klaim' => 3000000,
            'bentuk_dukungan' => 'Dana Tunai',
            'status' => 'Menunggu Tanggapan',
            'status_pembayaran' => 'Menunggu Verifikasi',
            'bukti_pembayaran' => 'payments/bukti/asli.jpg',
            'tanggal_bukti' => now(),
        ]);
        $payment = Payment::create([
            'commitment_id' => $commitment->id,
            'bank_account_id' => $this->platformBank->id,
            'rekening_tujuan' => $this->platformBank->label(),
            'nama_pengirim' => 'PT Sejahtera Abadi',
            'nominal_transfer' => 3000000,
            'tanggal_transfer' => now()->toDateString(),
            'bukti_transfer' => 'payments/bukti/asli.jpg',
            'status' => 'Menunggu Verifikasi',
        ]);

        $this->actingAs($this->adminUser)
            ->post(route('admin.pembayaran.verifikasi', $payment), ['status' => 'Disetujui'])
            ->assertSessionHas('success');

        $this->actingAs($this->adminUser)
            ->post(route('admin.pembayaran.salurkan', $payment), [
                'tanggal_penyaluran' => now()->toDateString(),
                'bukti_penyaluran' => UploadedFile::fake()->image('salur-asli.jpg'),
            ])
            ->assertSessionHas('success');

        // Sponsor mencoba mengganti bukti transfer setelah terverifikasi -> 403
        $this->actingAs($this->sponsorUser)
            ->post(route('sponsor.komitmen.bukti', $commitment), [
                'bukti' => UploadedFile::fake()->image('palsu-baru.jpg'),
            ])
            ->assertForbidden();

        // Sponsor lain & Organizer lain dilarang mengintip Invoice, bukti transfer, maupun bukti penyaluran
        [$otherSponsorUser] = $this->createOtherSponsor();
        [$otherOrgUser] = $this->createOtherOrganizer();

        $this->actingAs($otherSponsorUser)->get(route('sponsor.inbox.show', $commitment))->assertForbidden();
        $this->actingAs($otherSponsorUser)->get(route('sponsor.inbox.download', $commitment))->assertForbidden();
        $this->actingAs($otherSponsorUser)->get(route('files.show', ['pembayaran', $commitment->id]))->assertForbidden();
        $this->actingAs($otherSponsorUser)->get(route('files.show', ['penyaluran', $commitment->id]))->assertForbidden();
        $this->actingAs($otherOrgUser)->get(route('files.show', ['penyaluran', $commitment->id]))->assertForbidden();
    }

    public function test_security_xss_and_pdf_injection_payloads_safely_neutralized(): void
    {
        $event = $this->createVerifiedEvent();
        $xssNote = "<script>alert('xss')</script>";
        $pdfAndXssPayload = "<script>alert('inv')</script> )(/JavaScript (alert))";

        $this->actingAs($this->sponsorUser)
            ->post(route('sponsor.komitmen.store', $event), [
                'bank_account_id' => $this->platformBank->id,
                'nominal' => 1500000,
                'catatan' => $xssNote,
                'bukti_pembayaran' => UploadedFile::fake()->image('tf.jpg'),
            ])
            ->assertSessionHas('komitmen_sukses');

        $commitment = Commitment::firstOrFail();
        $payment = Payment::firstOrFail();

        $this->actingAs($this->organizerUser)
            ->get(route('organizer.komitmen'))
            ->assertOk()
            ->assertDontSee($xssNote, false)
            ->assertSee('&lt;script&gt;', false);

        $this->actingAs($this->adminUser)
            ->post(route('admin.pembayaran.verifikasi', $payment), [
                'status' => 'Disetujui',
                'nominal_tervalidasi' => 1500000,
                'catatan' => $pdfAndXssPayload,
            ])
            ->assertSessionHas('success');

        $this->actingAs($this->sponsorUser)
            ->get(route('sponsor.inbox.show', $commitment))
            ->assertOk()
            ->assertDontSee("<script>alert('inv')</script>", false)
            ->assertSee('&lt;script&gt;', false);

        $pdfBody = $this->actingAs($this->sponsorUser)
            ->get(route('sponsor.inbox.download', $commitment))
            ->assertOk()
            ->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdfBody);
        $this->assertStringContainsString('\\)\\(/JavaScript \\(alert\\)\\)', $pdfBody);
    }
}
