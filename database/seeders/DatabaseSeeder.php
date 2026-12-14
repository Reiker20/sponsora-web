<?php

namespace Database\Seeders;

use App\Models\BankAccount;
use App\Models\Category;
use App\Models\Commitment;
use App\Models\Event;
use App\Models\OrganizerProfile;
use App\Models\Payment;
use App\Models\SponsorProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Admin, Kategori & Rekening Resmi Platform
        $this->call([
            AdminSeeder::class,
            CategorySeeder::class,
            BankAccountSeeder::class,
        ]);

        $adminUser = User::where('role', 'admin')->first();
        $platformBank = BankAccount::active()->first();

        // 2. Akun Demo Organizer
        $organizerUser = User::updateOrCreate(
            ['email' => 'organizer@sponsora.com'],
            [
                'name' => 'Aditya Pratama (Ketua)',
                'password' => Hash::make('Password123!'),
                'role' => 'organizer',
                'status_verifikasi' => 'Disetujui',
            ]
        );

        $organizerProfile = OrganizerProfile::updateOrCreate(
            ['user_id' => $organizerUser->id],
            [
                'nama_organisasi' => 'Komunitas Aksi Muda',
                'jenis' => 'Komunitas',
                'kontak' => '081234567890',
                'alamat' => 'Jl. Pemuda Kreatif No. 12, Surabaya',
                'deskripsi' => 'Komunitas pemuda penggerak program sosial, kemanusiaan, dan pelestarian lingkungan hidup.',
            ]
        );

        // 3. Akun Demo Sponsor
        $sponsorUser = User::updateOrCreate(
            ['email' => 'sponsor@sponsora.com'],
            [
                'name' => 'Rina Salsabila (CSR Manager)',
                'password' => Hash::make('Password123!'),
                'role' => 'sponsor',
                'status_verifikasi' => 'Disetujui',
            ]
        );

        $sponsorProfile = SponsorProfile::updateOrCreate(
            ['user_id' => $sponsorUser->id],
            [
                'nama_perusahaan' => 'PT Maju Bersama Nusantara',
                'nib' => '1234567890123',
                'fokus_csr' => 'Lingkungan, Pendidikan, Kesehatan',
                'kontak' => '082198765432',
                'alamat' => 'Menara Maju Lt. 15, Jl. Jenderal Sudirman Kav. 20, Jakarta',
            ]
        );

        // 3b. Akun Demo Sponsor Kedua
        $sponsorUser2 = User::updateOrCreate(
            ['email' => 'sponsor2@sponsora.com'],
            [
                'name' => 'Budi Santoso (Head of CSR)',
                'password' => Hash::make('Password123!'),
                'role' => 'sponsor',
                'status_verifikasi' => 'Disetujui',
            ]
        );

        $sponsorProfile2 = SponsorProfile::updateOrCreate(
            ['user_id' => $sponsorUser2->id],
            [
                'nama_perusahaan' => 'PT Sinergi Hijau Indonesia',
                'nib' => '9876543210123',
                'fokus_csr' => 'Lingkungan, Sosial, Kesehatan',
                'kontak' => '081345678901',
                'alamat' => 'Gedung Sinergi Lt. 8, Jl. HR Rasuna Said Kav. 5, Jakarta',
            ]
        );

        // 4. Data Kegiatan / Event
        $catLingkungan = Category::where('nama_kategori', 'Lingkungan')->first();
        $catPendidikan = Category::where('nama_kategori', 'Pendidikan')->first();
        $catKesehatan  = Category::where('nama_kategori', 'Kesehatan')->first();

        $event1 = Event::updateOrCreate(
            ['judul' => 'Gerakan Pesisir Bersih 2026', 'organizer_id' => $organizerProfile->id],
            [
                'category_id' => $catLingkungan->id,
                'deskripsi' => 'Aksi kolaboratif membersihkan sampah pesisir, edukasi masyarakat nelayan tentang pemilahan sampah, serta penanaman 1.000 bibit mangrove.',
                'lokasi' => 'Pesisir Pantai Kenjeran, Jawa Timur',
                'penerima_manfaat' => '1.500+ warga pesisir & nelayan',
                'tanggal_pelaksanaan' => now()->addDays(25),
                'target_dana' => 50000000,
                'benefit_sponsor' => "- Logo perusahaan pada spanduk utama, backdrop, dan seragam 300 relawan\n- Publikasi liputan media partner dan siaran pers resmi\n- Booth aktivasi program CSR di lokasi kegiatan",
                'nama_bank' => 'BCA',
                'nomor_rekening' => '8290123456',
                'atas_nama_rekening' => 'Komunitas Aksi Muda',
                'status' => 'Terverifikasi',
            ]
        );

        $event2 = Event::updateOrCreate(
            ['judul' => 'Kelas Mimpi untuk Anak Desa', 'organizer_id' => $organizerProfile->id],
            [
                'category_id' => $catPendidikan->id,
                'deskripsi' => 'Program pelatihan literasi digital, pengadaan pojok baca anak, dan pembagian paket perlengkapan sekolah bagi siswa sekolah dasar.',
                'lokasi' => 'Desa Sukamaju, Garut, Jawa Barat',
                'penerima_manfaat' => '350 anak sekolah dasar',
                'tanggal_pelaksanaan' => now()->addDays(40),
                'target_dana' => 30000000,
                'benefit_sponsor' => "- Branding pojok baca atas nama perusahaan\n- Video dokumentasi CSR eksklusif untuk annual report perusahaan\n- Kesempatan karyawan ikut serta sebagai relawan pengajar (employee volunteering)",
                'nama_bank' => 'Mandiri',
                'nomor_rekening' => '1400098765432',
                'atas_nama_rekening' => 'Komunitas Aksi Muda',
                'status' => 'Terverifikasi',
            ]
        );

        Event::updateOrCreate(
            ['judul' => 'Sehat Bersama, Tumbuh Bersama', 'organizer_id' => $organizerProfile->id],
            [
                'category_id' => $catKesehatan->id,
                'deskripsi' => 'Pemeriksaan kesehatan gratis, donor darah massal, dan penyuluhan gizi seimbang untuk pencegahan stunting pada balita.',
                'lokasi' => 'Kecamatan Babakan Madang, Bogor',
                'penerima_manfaat' => '800 warga & balita',
                'tanggal_pelaksanaan' => now()->addDays(15),
                'target_dana' => 25000000,
                'benefit_sponsor' => "- Logo di banner acara dan kartu pemeriksaan kesehatan warga\n- Ucapan terima kasih khusus dalam sambutan resmi pimpinan daerah",
                'nama_bank' => 'BRI',
                'nomor_rekening' => '001101234567890',
                'atas_nama_rekening' => 'Komunitas Aksi Muda',
                'status' => 'Terverifikasi',
            ]
        );

        // Sediakan dummy bukti transfer demo agar tautan "Lihat bukti transfer" valid di browser
        $demoProof1 = 'payments/bukti/demo-pesisir-bersih.pdf';
        $demoProof2 = 'payments/bukti/demo-kelas-mimpi.pdf';
        if (! Storage::disk('local')->exists($demoProof1)) {
            Storage::disk('local')->put($demoProof1, "%PDF-1.4\n% Demo Bukti Transfer Escrow Sponsora\n");
        }
        if (! Storage::disk('local')->exists($demoProof2)) {
            Storage::disk('local')->put($demoProof2, "%PDF-1.4\n% Demo Bukti Transfer Escrow Menunggu Verifikasi\n");
        }

        // 5a. Komitmen terkonfirmasi Admin + Invoice terbit + Menunggu Penyaluran ke Organizer
        $c1 = Commitment::updateOrCreate(
            ['event_id' => $event1->id, 'sponsor_id' => $sponsorProfile->id],
            [
                'nominal' => 20000000,
                'nominal_klaim' => 20000000,
                'nominal_tervalidasi' => 20000000,
                'bentuk_dukungan' => 'Dana Tunai',
                'catatan' => 'Mohon sertakan logo CSR perusahaan pada rompi relawan.',
                'status' => 'Diterima',
                'status_pembayaran' => 'Terverifikasi',
                'bukti_pembayaran' => $demoProof1,
                'tanggal_bukti' => now()->subDays(3),
                'nomor_invoice' => 'INV-SPO-' . now()->format('Ymd') . '-0001',
                'tanggal_validasi' => now()->subDays(2),
                'validated_by' => $adminUser?->id,
                'catatan_admin' => 'Mutasi rekening escrow Sponsora telah sesuai.',
                'status_penyaluran' => 'Menunggu Penyaluran',
                'tanggal_pengajuan' => now()->subDays(3),
            ]
        );

        Payment::updateOrCreate(
            ['commitment_id' => $c1->id, 'bukti_transfer' => $demoProof1],
            [
                'bank_account_id' => $platformBank?->id,
                'rekening_tujuan' => $platformBank?->label() ?? 'BCA 1234567890 a.n. Sponsora Platform',
                'nama_pengirim' => $sponsorProfile->nama_perusahaan,
                'nominal_transfer' => 20000000,
                'nominal_tervalidasi' => 20000000,
                'tanggal_transfer' => now()->subDays(3)->toDateString(),
                'status' => 'Terverifikasi',
                'catatan_admin' => 'Mutasi rekening escrow Sponsora telah sesuai.',
                'verified_by' => $adminUser?->id,
                'tanggal_verifikasi' => now()->subDays(2),
            ]
        );

        // 5b. Komitmen menunggu verifikasi Admin (siap diuji konfirmasi & invoice-nya)
        $c2 = Commitment::updateOrCreate(
            ['event_id' => $event2->id, 'sponsor_id' => $sponsorProfile2->id],
            [
                'nominal' => 10000000,
                'nominal_klaim' => 10000000,
                'bentuk_dukungan' => 'Dana Tunai',
                'catatan' => 'Transfer ke rekening resmi Sponsora untuk literasi anak desa.',
                'status' => 'Menunggu Tanggapan',
                'status_pembayaran' => 'Menunggu Verifikasi',
                'status_penyaluran' => 'Belum Siap',
                'bukti_pembayaran' => $demoProof2,
                'tanggal_bukti' => now()->subDay(),
                'tanggal_pengajuan' => now()->subDay(),
            ]
        );

        Payment::updateOrCreate(
            ['commitment_id' => $c2->id, 'bukti_transfer' => $demoProof2],
            [
                'bank_account_id' => $platformBank?->id,
                'rekening_tujuan' => $platformBank?->label() ?? 'BCA 1234567890 a.n. Sponsora Platform',
                'nama_pengirim' => $sponsorProfile2->nama_perusahaan,
                'nominal_transfer' => 10000000,
                'tanggal_transfer' => now()->subDay()->toDateString(),
                'status' => 'Menunggu Verifikasi',
            ]
        );

        $this->call(ProfessionalDemoSeeder::class);
    }
}
