<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Category;
use App\Models\Commitment;
use App\Models\Event;
use App\Models\Notifikasi;
use App\Models\OrganizerProfile;
use App\Models\Payment;
use App\Models\SponsorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentVerificationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $sponsorUser;
    private User $orgUser;
    private Event $event;
    private Commitment $commitment;
    private Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->admin = User::factory()->create(['role' => 'admin', 'status_verifikasi' => 'Disetujui']);
        $this->sponsorUser = User::factory()->create(['role' => 'sponsor', 'status_verifikasi' => 'Disetujui']);
        $sponsor = SponsorProfile::create(['user_id' => $this->sponsorUser->id, 'nama_perusahaan' => 'PT Satu', 'kontak' => '0811']);
        $this->orgUser = User::factory()->create(['role' => 'organizer', 'status_verifikasi' => 'Disetujui']);
        $org = OrganizerProfile::create(['user_id' => $this->orgUser->id, 'nama_organisasi' => 'Komunitas A', 'jenis' => 'Komunitas', 'kontak' => '0822']);
        $cat = Category::create(['nama_kategori' => 'Lingkungan']);

        $this->event = Event::create([
            'organizer_id' => $org->id, 'category_id' => $cat->id, 'judul' => 'Pesisir Bersih', 'deskripsi' => 'x', 'lokasi' => 'Surabaya',
            'target_dana' => 50000000, 'benefit_sponsor' => 'Logo', 'tanggal_pelaksanaan' => now()->addDays(20),
            'nama_bank' => 'BCA', 'nomor_rekening' => '1122334455', 'atas_nama_rekening' => 'Komunitas A',
            'status' => 'Terverifikasi',
        ]);
        $bank = BankAccount::create(['nama_bank' => 'BCA', 'nomor_rekening' => '1234567890', 'atas_nama' => 'Sponsora', 'is_active' => true]);
        $this->commitment = Commitment::create([
            'event_id' => $this->event->id,
            'sponsor_id' => $sponsor->id,
            'nominal' => 5000000,
            'nominal_klaim' => 5000000,
            'bentuk_dukungan' => 'Dana Tunai',
            'status' => 'Menunggu Tanggapan',
            'status_pembayaran' => 'Menunggu Verifikasi',
            'status_penyaluran' => 'Belum Siap',
        ]);

        $this->payment = Payment::create([
            'commitment_id' => $this->commitment->id, 'bank_account_id' => $bank->id, 'rekening_tujuan' => $bank->label(),
            'nama_pengirim' => 'PT Satu', 'nominal_transfer' => 5000000, 'tanggal_transfer' => now()->toDateString(),
            'bukti_transfer' => 'payments/bukti/dummy.jpg', 'status' => 'Menunggu Verifikasi',
        ]);
    }

    public function test_only_admin_can_open_verification_page(): void
    {
        $this->actingAs($this->sponsorUser)->get(route('admin.pembayaran'))->assertForbidden();
        $this->actingAs($this->orgUser)->get(route('admin.pembayaran'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.pembayaran'))
            ->assertOk()
            ->assertSee('PT Satu')
            ->assertSee('sponsora-confirm', false)
            ->assertSee('Konfirmasi Dana Masuk &amp; Terbitkan Invoice?', false)
            ->assertDontSee('return confirm(', false);
    }

    public function test_notification_center_renders_properly_in_panel_layout(): void
    {
        Notifikasi::kirim($this->sponsorUser->id, 'Invoice INV-SPO-20261203-0001 telah terbit.', route('sponsor.inbox'));

        $this->actingAs($this->sponsorUser)->get(route('notifikasi'))
            ->assertOk()
            ->assertSee('Pusat Notifikasi')
            ->assertSee('INV-SPO-20261203-0001')
            ->assertSee('Baru');
    }

    public function test_admin_can_verify_payment_issue_invoice_and_notify_parties(): void
    {
        $this->actingAs($this->admin)->post(route('admin.pembayaran.verifikasi', $this->payment), ['status' => 'Disetujui'])
            ->assertSessionHas('success');

        $p = $this->payment->fresh();
        $c = $this->commitment->fresh();

        $this->assertSame('Terverifikasi', $p->status);
        $this->assertSame('5000000.00', $p->nominal_tervalidasi);
        $this->assertSame($this->admin->id, $p->verified_by);
        $this->assertNotNull($p->tanggal_verifikasi);

        $this->assertSame('Diterima', $c->status);
        $this->assertSame('Terverifikasi', $c->status_pembayaran);
        $this->assertSame('Menunggu Penyaluran', $c->status_penyaluran);
        $this->assertStringStartsWith('INV-SPO-', $c->nomor_invoice);

        $this->assertSame(5000000.0, $this->event->fresh()->dana_terverifikasi);
        $this->assertSame(5000000.0, $this->event->fresh()->dana_terkumpul);
        $this->assertSame(1, Notifikasi::where('user_id', $this->sponsorUser->id)->count());
        $this->assertSame(1, Notifikasi::where('user_id', $this->orgUser->id)->count());
    }

    public function test_admin_can_disburse_verified_payment_to_organizer(): void
    {
        $this->actingAs($this->admin)->post(route('admin.pembayaran.verifikasi', $this->payment), ['status' => 'Disetujui']);

        $this->actingAs($this->admin)->post(route('admin.pembayaran.salurkan', $this->payment), [
            'tanggal_penyaluran' => now()->toDateString(),
            'bukti_penyaluran' => UploadedFile::fake()->create('transfer-ke-organizer.pdf', 120, 'application/pdf'),
            'catatan_penyaluran' => 'Sudah disalurkan ke BCA Komunitas A.',
        ])->assertSessionHas('success');

        $c = $this->commitment->fresh();
        $this->assertSame('Disalurkan', $c->status_penyaluran);
        $this->assertSame('5000000.00', $c->nominal_disalurkan);
        $this->assertSame($this->admin->id, $c->disalurkan_oleh);
        Storage::disk('local')->assertExists($c->bukti_penyaluran);

        $this->assertSame(2, Notifikasi::where('user_id', $this->orgUser->id)->count());
        $this->assertSame(2, Notifikasi::where('user_id', $this->sponsorUser->id)->count());
    }

    public function test_cannot_disburse_pending_or_rejected_payment_or_by_non_admin(): void
    {
        $payload = [
            'tanggal_penyaluran' => now()->toDateString(),
            'bukti_penyaluran' => UploadedFile::fake()->image('salur.jpg'),
        ];

        $this->actingAs($this->orgUser)->post(route('admin.pembayaran.salurkan', $this->payment), $payload)->assertForbidden();
        $this->actingAs($this->sponsorUser)->post(route('admin.pembayaran.salurkan', $this->payment), $payload)->assertForbidden();
        $this->actingAs($this->admin)->post(route('admin.pembayaran.salurkan', $this->payment), $payload)->assertForbidden();
    }

    public function test_reject_requires_note_and_does_not_count_as_funds(): void
    {
        $this->actingAs($this->admin)->post(route('admin.pembayaran.verifikasi', $this->payment), ['status' => 'Ditolak'])
            ->assertSessionHasErrors('catatan');

        $this->actingAs($this->admin)->post(route('admin.pembayaran.verifikasi', $this->payment), ['status' => 'Ditolak', 'catatan' => 'Nominal tidak sesuai mutasi'])
            ->assertSessionHas('success');

        $this->assertSame('Ditolak', $this->payment->fresh()->status);
        $this->assertSame('Ditolak', $this->commitment->fresh()->status_pembayaran);
        $this->assertNull($this->commitment->fresh()->nomor_invoice);
        $this->assertSame(0.0, $this->event->fresh()->dana_terverifikasi);
        $this->assertSame(0.0, $this->event->fresh()->dana_terkumpul);
    }

    public function test_cannot_verify_twice(): void
    {
        $this->actingAs($this->admin)->post(route('admin.pembayaran.verifikasi', $this->payment), ['status' => 'Disetujui']);
        $this->actingAs($this->admin)->post(route('admin.pembayaran.verifikasi', $this->payment), ['status' => 'Ditolak', 'catatan' => 'x'])
            ->assertForbidden();
    }

    public function test_sponsor_can_reupload_after_rejection(): void
    {
        $this->actingAs($this->admin)->post(route('admin.pembayaran.verifikasi', $this->payment), ['status' => 'Ditolak', 'catatan' => 'Buram']);

        $this->assertTrue($this->payment->commitment->fresh()->canUploadProof());
    }
}
