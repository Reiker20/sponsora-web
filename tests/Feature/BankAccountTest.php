<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BankAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'status_verifikasi' => 'Disetujui']);
    }

    public function test_non_admin_cannot_open_rekening_page(): void
    {
        $sponsor = User::factory()->create(['role' => 'sponsor', 'status_verifikasi' => 'Disetujui']);

        $this->actingAs($sponsor)->get(route('admin.rekening'))->assertForbidden();
    }

    public function test_admin_can_add_rekening(): void
    {
        $this->actingAs($this->admin())->post(route('admin.rekening.store'), [
            'nama_bank' => 'BCA',
            'nomor_rekening' => '1234567890',
            'atas_nama' => 'Sponsora Platform',
            'is_active' => '1',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('bank_accounts', ['nomor_rekening' => '1234567890', 'is_active' => true]);
    }

    public function test_nomor_rekening_must_be_numeric(): void
    {
        $this->actingAs($this->admin())->post(route('admin.rekening.store'), [
            'nama_bank' => 'BCA',
            'nomor_rekening' => 'ABC-XYZ',
            'atas_nama' => 'Sponsora Platform',
        ])->assertSessionHasErrors('nomor_rekening');
    }

    public function test_admin_can_update_toggle_and_delete_rekening(): void
    {
        $admin = $this->admin();
        $a = BankAccount::create(['nama_bank' => 'BCA', 'nomor_rekening' => '111222333', 'atas_nama' => 'Sponsora', 'is_active' => true]);

        $this->actingAs($admin)->put(route('admin.rekening.update', $a), [
            'nama_bank' => 'Mandiri', 'nomor_rekening' => '444555666', 'atas_nama' => 'Sponsora Baru',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('bank_accounts', ['id' => $a->id, 'nama_bank' => 'Mandiri']);

        $this->actingAs($admin)->post(route('admin.rekening.toggle', $a));
        $this->assertFalse($a->fresh()->is_active);

        $this->actingAs($admin)->delete(route('admin.rekening.destroy', $a));
        $this->assertDatabaseMissing('bank_accounts', ['id' => $a->id]);
    }

    public function test_only_active_scope_returns_active_accounts(): void
    {
        BankAccount::create(['nama_bank' => 'BCA', 'nomor_rekening' => '111111', 'atas_nama' => 'A', 'is_active' => true]);
        BankAccount::create(['nama_bank' => 'BNI', 'nomor_rekening' => '222222', 'atas_nama' => 'B', 'is_active' => false]);

        $this->assertSame(1, BankAccount::active()->count());
    }

    public function test_admin_can_add_qris_only_and_bank_with_qris_and_remove_qris(): void
    {
        $admin = $this->admin();

        // 1. Kosong nomor rekening & QRIS sekaligus -> gagal validasi
        $this->actingAs($admin)->post(route('admin.rekening.store'), [
            'nama_bank' => 'QRIS Sponsora',
            'atas_nama' => 'Sponsora Platform',
            'is_active' => '1',
        ])->assertSessionHasErrors('metode_rekening');

        // 2. QRIS saja tanpa nomor rekening -> berhasil
        $this->actingAs($admin)->post(route('admin.rekening.store'), [
            'nama_bank' => 'QRIS Resmi Sponsora',
            'atas_nama' => 'Sponsora Platform',
            'qris_image' => UploadedFile::fake()->image('qris-platform.png', 400, 400),
            'is_active' => '1',
        ])->assertSessionHas('success');

        $qrisAccount = BankAccount::where('nama_bank', 'QRIS Resmi Sponsora')->firstOrFail();
        $this->assertNull($qrisAccount->nomor_rekening);
        $this->assertNotNull($qrisAccount->qris_image);
        Storage::disk('public')->assertExists($qrisAccount->qris_image);
        $this->assertStringContainsString('QRIS', $qrisAccount->label());

        // 3. Bank + QRIS sekaligus -> berhasil
        $this->actingAs($admin)->post(route('admin.rekening.store'), [
            'nama_bank' => 'BCA',
            'nomor_rekening' => '9988776655',
            'atas_nama' => 'Sponsora Escrow',
            'qris_image' => UploadedFile::fake()->image('bca-qris.jpg', 400, 400),
            'is_active' => '1',
        ])->assertSessionHas('success');

        $bankAndQris = BankAccount::where('nomor_rekening', '9988776655')->firstOrFail();
        $oldQris = $bankAndQris->qris_image;
        Storage::disk('public')->assertExists($oldQris);

        // 4. Hapus QRIS saat update (masih ada nomor rekening) -> berhasil & file lama terhapus
        $this->actingAs($admin)->put(route('admin.rekening.update', $bankAndQris), [
            'nama_bank' => 'BCA',
            'nomor_rekening' => '9988776655',
            'atas_nama' => 'Sponsora Escrow',
            'hapus_qris' => '1',
        ])->assertSessionHas('success');

        $this->assertNull($bankAndQris->fresh()->qris_image);
        Storage::disk('public')->assertMissing($oldQris);
    }
}