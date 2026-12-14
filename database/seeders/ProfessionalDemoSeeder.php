<?php

namespace Database\Seeders;

use App\Models\BankAccount;
use App\Models\Category;
use App\Models\Commitment;
use App\Models\Event;
use App\Models\EventVerification;
use App\Models\Notifikasi;
use App\Models\OrganizerProfile;
use App\Models\Payment;
use App\Models\Report;
use App\Models\ReportItem;
use App\Models\ReportItemReview;
use App\Models\ReportReview;
use App\Models\SponsorProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfessionalDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CategorySeeder::class,
        ]);

        $adminMain = User::firstOrCreate(
            ['email' => 'admin@sponsora.com'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('Admin12345!'),
                'role' => 'admin',
                'status_verifikasi' => 'Disetujui',
            ]
        );

        $verifikatorAdmin = User::firstOrCreate(
            ['email' => 'verifikator@sponsora.com'],
            [
                'name' => 'Nadia Kusuma (Senior Verifikator Escrow)',
                'password' => Hash::make('Password123!'),
                'role' => 'admin',
                'status_verifikasi' => 'Disetujui',
            ]
        );

        $existingOrganizerUser = User::firstOrCreate(
            ['email' => 'organizer@sponsora.com'],
            [
                'name' => 'Aditya Pratama (Ketua)',
                'password' => Hash::make('Password123!'),
                'role' => 'organizer',
                'status_verifikasi' => 'Disetujui',
            ]
        );

        $existingOrganizer = OrganizerProfile::firstOrCreate(
            ['user_id' => $existingOrganizerUser->id],
            [
                'nama_organisasi' => 'Komunitas Aksi Muda',
                'jenis' => 'Komunitas',
                'kontak' => '081234567890',
                'alamat' => 'Jl. Pemuda Kreatif No. 12, Surabaya',
                'deskripsi' => 'Komunitas pemuda penggerak program sosial, kemanusiaan, dan pelestarian lingkungan hidup.',
            ]
        );

        $sponsorMainUser = User::firstOrCreate(
            ['email' => 'sponsor@sponsora.com'],
            [
                'name' => 'Rina Salsabila (CSR Manager)',
                'password' => Hash::make('Password123!'),
                'role' => 'sponsor',
                'status_verifikasi' => 'Disetujui',
            ]
        );
        $sponsorMain = SponsorProfile::firstOrCreate(
            ['user_id' => $sponsorMainUser->id],
            [
                'nama_perusahaan' => 'PT Maju Bersama Nusantara',
                'nib' => '1234567890123',
                'fokus_csr' => 'Lingkungan, Pendidikan, Kesehatan',
                'kontak' => '082198765432',
                'alamat' => 'Menara Maju Lt. 15, Jl. Jenderal Sudirman Kav. 20, Jakarta',
            ]
        );

        $sponsorSecondUser = User::firstOrCreate(
            ['email' => 'sponsor2@sponsora.com'],
            [
                'name' => 'Budi Santoso (Head of CSR)',
                'password' => Hash::make('Password123!'),
                'role' => 'sponsor',
                'status_verifikasi' => 'Disetujui',
            ]
        );
        $sponsorSecond = SponsorProfile::firstOrCreate(
            ['user_id' => $sponsorSecondUser->id],
            [
                'nama_perusahaan' => 'PT Sinergi Hijau Indonesia',
                'nib' => '9876543210123',
                'fokus_csr' => 'Lingkungan, Sosial, Kesehatan',
                'kontak' => '081345678901',
                'alamat' => 'Gedung Sinergi Lt. 8, Jl. HR Rasuna Said Kav. 5, Jakarta',
            ]
        );

        // 1. Tambah Rekening Escrow Platform Aktif
        $briEscrow = BankAccount::firstOrCreate(
            ['nomor_rekening' => '034101009876302'],
            [
                'nama_bank' => 'BRI',
                'atas_nama' => 'PT Sponsora Ekosistem Indonesia (Escrow)',
                'catatan' => 'Rekening escrow operasional utama untuk penerimaan dana CSR korporasi.',
                'is_active' => true,
            ]
        );

        $bsiEscrow = BankAccount::firstOrCreate(
            ['nomor_rekening' => '7201948573'],
            [
                'nama_bank' => 'BSI',
                'atas_nama' => 'PT Sponsora Ekosistem Indonesia (Escrow Syariah)',
                'catatan' => 'Rekening escrow syariah terverifikasi untuk kemitraan program sosial & pendidikan.',
                'is_active' => true,
            ]
        );

        // 2. Akun & Profil Organizer Tambahan (+5)
        $organizers = [
            'utama' => $existingOrganizer,
        ];

        $organizerSpecs = [
            'bem_itn' => [
                'email' => 'bem.its@sponsora.com',
                'name' => 'Raka Mahendra (Presiden BEM)',
                'status' => 'Disetujui',
                'catatan' => null,
                'nama_organisasi' => 'BEM Institut Teknologi Nusantara',
                'jenis' => 'HIMA/UKM',
                'kontak' => '081231112233',
                'alamat' => 'Gedung Student Center Lt. 2, Kampus Sukolilo, Surabaya',
                'deskripsi' => 'Badan Eksekutif Mahasiswa yang menginisiasi program inovasi sosial, literasi teknologi, dan pengabdian masyarakat berbasis kampus.',
                'legalitas' => 'legalitas/sk-rektor-bem-itn.pdf',
            ],
            'yayasan_lestari' => [
                'email' => 'yayasan.hijau@sponsora.com',
                'name' => 'Dr. Ratna Dewi Kartika',
                'status' => 'Disetujui',
                'catatan' => null,
                'nama_organisasi' => 'Yayasan Lestari Nusantara',
                'jenis' => 'NGO',
                'kontak' => '081322445566',
                'alamat' => 'Jl. Ir. H. Djuanda No. 88, Coblong, Bandung',
                'deskripsi' => 'Organisasi non-pemerintah yang berfokus pada restorasi ekosistem pesisir, ketahanan air bersih, dan edukasi lingkungan berkelanjutan.',
                'legalitas' => 'legalitas/akta-yayasan-lestari.pdf',
            ],
            'rumah_baca' => [
                'email' => 'literasi.nusantara@sponsora.com',
                'name' => 'Fajar Nugroho (Direktur Program)',
                'status' => 'Disetujui',
                'catatan' => null,
                'nama_organisasi' => 'Rumah Baca & Literasi Indonesia',
                'jenis' => 'NPO',
                'kontak' => '081567891234',
                'alamat' => 'Jl. Kaliurang KM 6,5 No. 19, Sleman, Yogyakarta',
                'deskripsi' => 'Lembaga nirlaba penggerak taman baca masyarakat, pelatihan guru daerah 3T, dan akses perangkat belajar digital.',
                'legalitas' => 'legalitas/sk-kemenkumham-rumah-baca.pdf',
            ],
            'pemuda_bali' => [
                'email' => 'karangtaruna.bali@sponsora.com',
                'name' => 'I Made Pratama Putra',
                'status' => 'Menunggu',
                'catatan' => null,
                'nama_organisasi' => 'Forum Pemuda Pesisir Bali',
                'jenis' => 'Komunitas',
                'kontak' => '081999112233',
                'alamat' => 'Jl. Bypass Ngurah Rai No. 45, Denpasar Selatan, Bali',
                'deskripsi' => 'Komunitas pemuda pesisir yang menggerakkan daur ulang sampah laut dan pemberdayaan ekonomi nelayan muda.',
                'legalitas' => 'legalitas/surat-domisili-forum-bali.pdf',
            ],
            'inisiatif_sehat' => [
                'email' => 'komunitas.sehat@sponsora.com',
                'name' => 'dr. Laila Rahmawati',
                'status' => 'Ditolak',
                'catatan' => 'Surat keterangan domisili organisasi sudah kedaluwarsa. Mohon unggah dokumen legalitas terbaru yang masih berlaku.',
                'nama_organisasi' => 'Inisiatif Sehat Pedesaan',
                'jenis' => 'NGO',
                'kontak' => '081776655443',
                'alamat' => 'Jl. Pandanaran No. 102, Semarang Tengah, Semarang',
                'deskripsi' => 'Jaringan relawan tenaga medis muda untuk pemeriksaan kesehatan gratis dan edukasi sanitasi keluarga desa.',
                'legalitas' => 'legalitas/legalitas-inisiatif-sehat.pdf',
            ],
        ];

        foreach ($organizerSpecs as $key => $spec) {
            $legalPath = $this->ensurePdf($spec['legalitas'], 'DOKUMEN LEGALITAS ORGANIZER', [
                'Organisasi: ' . $spec['nama_organisasi'],
                'Jenis: ' . $spec['jenis'],
                'Penanggung Jawab: ' . $spec['name'],
                'Alamat: ' . $spec['alamat'],
            ]);

            $user = User::firstOrCreate(
                ['email' => $spec['email']],
                [
                    'name' => $spec['name'],
                    'password' => Hash::make('Password123!'),
                    'role' => 'organizer',
                    'status_verifikasi' => $spec['status'],
                    'catatan_verifikasi' => $spec['catatan'],
                ]
            );

            $organizers[$key] = OrganizerProfile::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'nama_organisasi' => $spec['nama_organisasi'],
                    'jenis' => $spec['jenis'],
                    'kontak' => $spec['kontak'],
                    'alamat' => $spec['alamat'],
                    'deskripsi' => $spec['deskripsi'],
                    'dokumen_legalitas' => $legalPath,
                ]
            );
        }

        // 3. Akun & Profil Sponsor Korporasi Tambahan (+8)
        $sponsors = [
            'maju' => $sponsorMain,
            'sinergi' => $sponsorSecond,
        ];

        $sponsorSpecs = [
            'bank_nusantara' => [
                'email' => 'csr@banknusantara.co.id',
                'name' => 'Hendra Wijaya (VP Corporate Sustainability)',
                'status' => 'Disetujui',
                'catatan' => null,
                'nama_perusahaan' => 'PT Bank Nusantara Tbk',
                'nib' => '8120001928374',
                'fokus_csr' => 'Pendidikan, Kesehatan, Sosial',
                'kontak' => '02157901122',
                'alamat' => 'Menara Nusantara Lt. 28, Jl. MH Thamrin Kav. 11, Jakarta Pusat',
                'legalitas' => 'legalitas/nib-bank-nusantara.pdf',
            ],
            'energi_bersih' => [
                'email' => 'csr@energibersih.co.id',
                'name' => 'Siti Rahmawati (CSR & ESG Lead)',
                'status' => 'Disetujui',
                'catatan' => null,
                'nama_perusahaan' => 'PT Energi Bersih Mandiri',
                'nib' => '8120004839201',
                'fokus_csr' => 'Lingkungan, Pendidikan',
                'kontak' => '0215208899',
                'alamat' => 'Gedung Energi Hijau Lt. 12, Kawasan SCBD Lot 9, Jakarta Selatan',
                'legalitas' => 'legalitas/nib-energi-bersih.pdf',
            ],
            'cakrawala_digital' => [
                'email' => 'csr@telkomdigital.co.id',
                'name' => 'Dimas Prakoso (Community Impact Manager)',
                'status' => 'Disetujui',
                'catatan' => null,
                'nama_perusahaan' => 'PT Cakrawala Digital Sejahtera',
                'nib' => '8120007741258',
                'fokus_csr' => 'Pendidikan, Sosial, Kebudayaan',
                'kontak' => '02180861234',
                'alamat' => 'Cakrawala Tech Hub Lt. 10, Jl. Jend. Gatot Subroto Kav. 52, Jakarta',
                'legalitas' => 'legalitas/nib-cakrawala-digital.pdf',
            ],
            'pangan_sehat' => [
                'email' => 'csr@pangansehat.co.id',
                'name' => 'Dewi Anggraini (Head of Social Responsibility)',
                'status' => 'Disetujui',
                'catatan' => null,
                'nama_perusahaan' => 'PT Pangan Sehat Sejahtera Tbk',
                'nib' => '8120003344556',
                'fokus_csr' => 'Kesehatan, Sosial, Olahraga',
                'kontak' => '0318412233',
                'alamat' => 'Jl. Raya Rungkut Industri No. 24, Surabaya',
                'legalitas' => 'legalitas/nib-pangan-sehat.pdf',
            ],
            'logistik_prima' => [
                'email' => 'csr@logistikprima.co.id',
                'name' => 'Arif Hidayat (External Relations Director)',
                'status' => 'Disetujui',
                'catatan' => null,
                'nama_perusahaan' => 'PT Logistik Prima Maritim',
                'nib' => '8120006655443',
                'fokus_csr' => 'Lingkungan, Sosial, Olahraga',
                'kontak' => '0313294455',
                'alamat' => 'Graha Maritim Lt. 6, Jl. Perak Timur No. 180, Surabaya',
                'legalitas' => 'legalitas/nib-logistik-prima.pdf',
            ],
            'karya_farma' => [
                'email' => 'csr@farmasikarya.co.id',
                'name' => 'dr. Maya Puspita (Medical & CSR Lead)',
                'status' => 'Disetujui',
                'catatan' => null,
                'nama_perusahaan' => 'PT Karya Farma Nusantara',
                'nib' => '8120009988776',
                'fokus_csr' => 'Kesehatan, Pendidikan',
                'kontak' => '0224207788',
                'alamat' => 'Jl. Pajajaran No. 76, Bandung',
                'legalitas' => 'legalitas/nib-karya-farma.pdf',
            ],
            'graha_hijau' => [
                'email' => 'csr@propertihijau.co.id',
                'name' => 'Reza Firmansyah (Corporate Communications)',
                'status' => 'Menunggu',
                'catatan' => null,
                'nama_perusahaan' => 'PT Graha Hijau Properti',
                'nib' => '8120005511992',
                'fokus_csr' => 'Lingkungan, Sosial',
                'kontak' => '02129905544',
                'alamat' => 'Green Office Park BSD City Blok B No. 7, Tangerang',
                'legalitas' => 'legalitas/nib-graha-hijau.pdf',
            ],
            'mitra_pangan' => [
                'email' => 'csr@teknopangan.co.id',
                'name' => 'Agus Setiawan (Direktur Operasional)',
                'status' => 'Ditolak',
                'catatan' => 'Nomor Induk Berusaha (NIB) pada lampiran tidak terbaca jelas dan belum mencantumkan NPWP perusahaan.',
                'nama_perusahaan' => 'CV Mitra Pangan Lokal',
                'nib' => '8120001100229',
                'fokus_csr' => 'Sosial, Kesehatan',
                'kontak' => '0274512390',
                'alamat' => 'Jl. Magelang KM 4,2 No. 55, Yogyakarta',
                'legalitas' => 'legalitas/nib-mitra-pangan.pdf',
            ],
        ];

        foreach ($sponsorSpecs as $key => $spec) {
            $legalPath = $this->ensurePdf($spec['legalitas'], 'DOKUMEN LEGALITAS PERUSAHAAN (NIB)', [
                'Perusahaan: ' . $spec['nama_perusahaan'],
                'NIB: ' . $spec['nib'],
                'Fokus CSR: ' . $spec['fokus_csr'],
                'PIC: ' . $spec['name'],
            ]);

            $user = User::firstOrCreate(
                ['email' => $spec['email']],
                [
                    'name' => $spec['name'],
                    'password' => Hash::make('Password123!'),
                    'role' => 'sponsor',
                    'status_verifikasi' => $spec['status'],
                    'catatan_verifikasi' => $spec['catatan'],
                ]
            );

            $sponsors[$key] = SponsorProfile::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'nama_perusahaan' => $spec['nama_perusahaan'],
                    'nib' => $spec['nib'],
                    'fokus_csr' => $spec['fokus_csr'],
                    'kontak' => $spec['kontak'],
                    'alamat' => $spec['alamat'],
                    'dokumen_legalitas' => $legalPath,
                ]
            );
        }

        // 4. Kategori Event
        $cats = Category::all()->keyBy('nama_kategori');

        // 5. Tambah 16 Event Profesional di Semua 6 Kategori & Semua 7 Status
        $events = [];

        $eventSpecs = [
            // --- 6 Event Baru untuk Organizer Utama (Komunitas Aksi Muda) ---
            'tengger_draft' => [
                'org' => 'utama',
                'cat' => 'Sosial',
                'judul' => 'Ekspedisi Air Bersih Pegunungan Tengger 2027',
                'deskripsi' => 'Pembangunan sistem pipanisasi gravitasi, filter air bersih komunal, dan edukasi pengelolaan sumber mata air bagi warga tiga dusun di lereng Tengger.',
                'lokasi' => 'Kecamatan Tosari, Pasuruan, Jawa Timur',
                'penerima_manfaat' => '420 kepala keluarga lereng Tengger',
                'tanggal_pelaksanaan' => now()->addDays(65),
                'target_dana' => 45000000,
                'benefit_sponsor' => "- Prasasti peresmian bak penampungan air atas nama perusahaan\n- Laporan dampak sosial dan video dokumenter lapangan\n- Publikasi siaran pers bersama pemerintah desa",
                'bank' => ['BCA', '8290123456', 'Komunitas Aksi Muda'],
                'status' => 'Draft',
            ],
            'wirausaha_menunggu' => [
                'org' => 'utama',
                'cat' => 'Pendidikan',
                'judul' => 'Akademi Wirausaha Pemuda Pesisir Jawa Timur',
                'deskripsi' => 'Pelatihan intensif manajemen usaha olahan hasil laut, pengemasan higienis, serta pemasaran digital untuk 120 pemuda dan ibu rumah tangga pesisir.',
                'lokasi' => 'Pelabuhan Perikanan Brondong, Lamongan',
                'penerima_manfaat' => '120 pemuda & pelaku UMKM pesisir',
                'tanggal_pelaksanaan' => now()->addDays(48),
                'target_dana' => 35000000,
                'benefit_sponsor' => "- Branding modul pelatihan dan kit peserta\n- Sesi sharing mentor bisnis dari eksekutif perusahaan\n- Liputan media lokal dan katalog produk UMKM binaan",
                'bank' => ['Mandiri', '1400098765432', 'Komunitas Aksi Muda'],
                'status' => 'Menunggu Verifikasi',
            ],
            'futsal_revisi' => [
                'org' => 'utama',
                'cat' => 'Olahraga',
                'judul' => 'Turnamen Futsal Pelajar & Kampanye Anti-Narkoba Surabaya',
                'deskripsi' => 'Kompetisi olahraga antarpelajar tingkat SMA se-Surabaya yang dipadukan dengan seminar pencegahan penyalahgunaan narkotika dan pembinaan karakter atlet muda.',
                'lokasi' => 'GOR Pancasila, Surabaya',
                'penerima_manfaat' => '640 pelajar SMA/SMK dari 32 sekolah',
                'tanggal_pelaksanaan' => now()->addDays(35),
                'target_dana' => 28000000,
                'benefit_sponsor' => "- Penempatan logo pada jersey panitia, papan skor, dan backdrop lapangan\n- Hak pembukaan booth edukasi & produk perusahaan\n- Penyebutan resmi oleh MC di seluruh pertandingan",
                'bank' => ['BRI', '001101234567890', 'Komunitas Aksi Muda'],
                'status' => 'Perlu Revisi',
                'revisi_catatan' => 'Mohon lampirkan surat izin keramaian sementara dari pengelola GOR dan rincian rencana alokasi hadiah pembinaan.',
            ],
            'batik_terverifikasi' => [
                'org' => 'utama',
                'cat' => 'Kebudayaan',
                'judul' => 'Festival Kuliner & Batik UMKM Kampung Lawas Maspati',
                'deskripsi' => 'Pelestarian kampung sejarah melalui pameran batik tulis warga, workshop membatik bagi pelajar, serta kurasi produk kuliner tradisional untuk meningkatkan omzet UMKM.',
                'lokasi' => 'Kampung Lawas Maspati, Bubutan, Surabaya',
                'penerima_manfaat' => '85 perajin batik & pelaku kuliner tradisional',
                'tanggal_pelaksanaan' => now()->addDays(22),
                'target_dana' => 40000000,
                'benefit_sponsor' => "- Logo eksklusif pada gapura festival, panggung budaya, dan goodie bag\n- Sesi demonstrasi batik kolaborasi karyawan perusahaan\n- Eksposur media sosial dan kanal berita kota",
                'bank' => ['BCA', '8290123456', 'Komunitas Aksi Muda'],
                'status' => 'Terverifikasi',
            ],
            'klinik_stunting_terlaksana' => [
                'org' => 'utama',
                'cat' => 'Kesehatan',
                'judul' => 'Klinik Gizi Keliling & Pencegahan Stunting Kenjeran',
                'deskripsi' => 'Layanan skrining tumbuh kembang balita, konsultasi dokter gizi, pemberian paket makanan tambahan bergizi selama 30 hari, serta kelas memasak MPASI untuk ibu balita.',
                'lokasi' => 'Balai RW 04 Tambak Wedi, Kenjeran, Surabaya',
                'penerima_manfaat' => '320 balita & ibu hamil berisiko stunting',
                'tanggal_pelaksanaan' => now()->subDays(21),
                'target_dana' => 32000000,
                'benefit_sponsor' => "- Branding mobil klinik gizi dan paket nutrisi anak\n- Data statistik perbaikan gizi terukur untuk laporan CSR tahunan\n- Dokumentasi foto & testimoni penerima manfaat",
                'bank' => ['Mandiri', '1400098765432', 'Komunitas Aksi Muda'],
                'status' => 'Terlaksana',
                'tanggal_selesai' => now()->subDays(17),
                'batas_laporan' => now()->subDays(3),
            ],
            'terumbu_karang_selesai' => [
                'org' => 'utama',
                'cat' => 'Lingkungan',
                'judul' => 'Rehabilitasi Terumbu Karang & Edukasi Bahari Situbondo',
                'deskripsi' => 'Transplantasi 1.200 fragmen terumbu karang menggunakan metode biorock serta pelatihan wisata bahari ramah lingkungan bagi kelompok sadar wisata pesisir.',
                'lokasi' => 'Pantai Pasir Putih, Situbondo, Jawa Timur',
                'penerima_manfaat' => '250 nelayan & pegiat wisata bahari',
                'tanggal_pelaksanaan' => now()->subMonths(4)->subDays(10),
                'target_dana' => 50000000,
                'benefit_sponsor' => "- Penamaan zona transplantasi terumbu karang atas nama korporasi\n- Pemantauan pertumbuhan karang berkala 6 bulan\n- Video dokumenter bawah air resolusi 4K",
                'bank' => ['BCA', '8290123456', 'Komunitas Aksi Muda'],
                'status' => 'Selesai',
                'tanggal_selesai' => now()->subMonths(4)->subDays(5),
                'batas_laporan' => now()->subMonths(4)->addDays(9),
            ],

            // --- 10 Event Baru untuk 3 Organizer Baru ---
            'itn_draft' => [
                'org' => 'bem_itn',
                'cat' => 'Pendidikan',
                'judul' => 'Kelas Robotika & IoT untuk Siswa SMK Pinggiran',
                'deskripsi' => 'Pengenalan perakitan mikrokontroler dan sensor lingkungan sederhana bagi siswa jurusan teknik di lima SMK mitra sekitar Surabaya Timur.',
                'lokasi' => 'Aula Teknik Elektro ITN, Surabaya',
                'penerima_manfaat' => '180 siswa SMK jurusan teknik',
                'tanggal_pelaksanaan' => now()->addDays(55),
                'target_dana' => 30000000,
                'benefit_sponsor' => "- Logo pada modul praktikum dan perangkat kit IoT\n- Kesempatan rekrutmen magang talenta muda SMK\n- Liputan media kampus dan publikasi resmi",
                'bank' => ['BNI', '0293847561', 'BEM Institut Teknologi Nusantara'],
                'status' => 'Draft',
            ],
            'itn_revisi' => [
                'org' => 'bem_itn',
                'cat' => 'Sosial',
                'judul' => 'Desa Binaan Energi Surya & Lampu Jalan Mandiri',
                'deskripsi' => 'Pemasangan 20 unit penerangan jalan umum tenaga surya di jalur akses sekolah dan pasar desa yang belum terjangkau jaringan listrik memadai.',
                'lokasi' => 'Desa Sumberbrantas, Bumiaji, Kota Batu',
                'penerima_manfaat' => '950 warga desa pegunungan',
                'tanggal_pelaksanaan' => now()->addDays(42),
                'target_dana' => 55000000,
                'benefit_sponsor' => "- Stiker logo perusahaan pada seluruh tiang PJU tenaga surya\n- Laporan perhitungan penghematan emisi karbon\n- Seremoni serah terima bersama perangkat desa",
                'bank' => ['BNI', '0293847561', 'BEM Institut Teknologi Nusantara'],
                'status' => 'Perlu Revisi',
                'revisi_catatan' => 'Spesifikasi teknis kapasitas baterai panel surya perlu dirinci di deskripsi agar sponsor korporasi dapat menilai daya tahan proyek.',
            ],
            'itn_terverifikasi' => [
                'org' => 'bem_itn',
                'cat' => 'Olahraga',
                'judul' => 'Nusantara Green Marathon & Edukasi Bebas Sampah Plastik',
                'deskripsi' => 'Lari amal 10K lintas kawasan hijau kota dengan konsep zero single-use plastic untuk menggalang kesadaran gaya hidup sehat dan pengurangan limbah botol.',
                'lokasi' => 'Kawasan Taman Bungkul – Dharmahusada, Surabaya',
                'penerima_manfaat' => '1.200 pelari & komunitas olahraga kota',
                'tanggal_pelaksanaan' => now()->addDays(28),
                'target_dana' => 60000000,
                'benefit_sponsor' => "- Logo utama pada jersey lari, medali finisher, dan start/finish gate\n- Water station eksklusif bermerek perusahaan\n- Eksposur media partner regional",
                'bank' => ['BNI', '0293847561', 'BEM Institut Teknologi Nusantara'],
                'status' => 'Terverifikasi',
            ],
            'itn_dilaporkan' => [
                'org' => 'bem_itn',
                'cat' => 'Pendidikan',
                'judul' => 'Kampus Mengajar: Digitalisasi Perpustakaan Sekolah Dasar',
                'deskripsi' => 'Pemasangan komputer perpustakaan, sistem katalog buku luring, dan pelatihan literasi komputer bagi guru serta siswa kelas 4–6 SD.',
                'lokasi' => 'SDN Kedung Cowek I & II, Surabaya',
                'penerima_manfaat' => '480 siswa dan 24 guru SD',
                'tanggal_pelaksanaan' => now()->subDays(28),
                'target_dana' => 36000000,
                'benefit_sponsor' => "- Plakat pojok digital atas nama perusahaan sponsor\n- Dokumentasi serah terima perangkat dan pelatihan guru\n- Laporan evaluasi peningkatan literasi siswa",
                'bank' => ['BNI', '0293847561', 'BEM Institut Teknologi Nusantara'],
                'status' => 'Dilaporkan',
                'tanggal_selesai' => now()->subDays(20),
                'batas_laporan' => now()->subDays(6),
            ],
            'lestari_menunggu' => [
                'org' => 'yayasan_lestari',
                'cat' => 'Lingkungan',
                'judul' => 'Restorasi Hutan Bambu & Penguatan Daerah Resapan Citarum',
                'deskripsi' => 'Penanaman 2.500 rumpun bambu penahan erosi di bantaran hulu sungai disertai pelatihan kerajinan bambu bernilai ekspor bagi warga sekitar.',
                'lokasi' => 'Kecamatan Kertasari, Kabupaten Bandung',
                'penerima_manfaat' => '310 petani & warga bantaran hulu Citarum',
                'tanggal_pelaksanaan' => now()->addDays(38),
                'target_dana' => 65000000,
                'benefit_sponsor' => "- Papan informasi kawasan konservasi dengan logo sponsor\n- Laporan koordinat GPS penanaman dan estimasi serapan karbon\n- Program employee volunteering akhir pekan",
                'bank' => ['Mandiri', '1300044556677', 'Yayasan Lestari Nusantara'],
                'status' => 'Menunggu Verifikasi',
            ],
            'lestari_terverifikasi' => [
                'org' => 'yayasan_lestari',
                'cat' => 'Lingkungan',
                'judul' => 'Bank Sampah Terpadu & Komposter Organik Pasar Tradisional',
                'deskripsi' => 'Pengadaan unit pencacah kompos dan sistem bank sampah digital untuk mengolah 3 ton limbah organik pasar harian menjadi pupuk siap pakai.',
                'lokasi' => 'Pasar Caringin & Sekitarnya, Bandung',
                'penerima_manfaat' => '600 pedagang pasar & petani urban',
                'tanggal_pelaksanaan' => now()->addDays(19),
                'target_dana' => 45000000,
                'benefit_sponsor' => "- Branding unit rumah kompos dan gerobak pilah sampah\n- Laporan bulanan volume sampah terkelola (tonase)\n- Kontribusi nyata pengurangan timbulan TPA regional",
                'bank' => ['Mandiri', '1300044556677', 'Yayasan Lestari Nusantara'],
                'status' => 'Terverifikasi',
            ],
            'lestari_terlaksana' => [
                'org' => 'yayasan_lestari',
                'cat' => 'Kesehatan',
                'judul' => 'Sanitasi Sehat & Instalasi Air Layak Minum Sekolah Dasar',
                'deskripsi' => 'Pembangunan fasilitas cuci tangan pakai sabun (CTPS), renovasi sanitasi sekolah, serta pemasangan mesin ultrafiltrasi air minum siap konsumsi bagi siswa.',
                'lokasi' => '3 SDN di Kecamatan Ciparay, Kabupaten Bandung',
                'penerima_manfaat' => '760 siswa dan tenaga pendidik SD',
                'tanggal_pelaksanaan' => now()->subDays(12),
                'target_dana' => 38000000,
                'benefit_sponsor' => "- Logo pada stasiun air minum higienis dan spanduk edukasi PHBS\n- Laporan hasil uji laboratorium kualitas air minum\n- Dokumentasi peresmian bersama dinas pendidikan",
                'bank' => ['Mandiri', '1300044556677', 'Yayasan Lestari Nusantara'],
                'status' => 'Terlaksana',
                'tanggal_selesai' => now()->subDays(7),
                'batas_laporan' => now()->addDays(7),
            ],
            'literasi_menunggu' => [
                'org' => 'rumah_baca',
                'cat' => 'Kebudayaan',
                'judul' => 'Revitalisasi Sanggar Wayang Kulit & Arsip Sastra Jawa Muda',
                'deskripsi' => 'Pelatihan dalang muda, digitalisasi naskah sastra daerah, dan pementasan edukatif bagi pelajar untuk menjaga warisan budaya tak benda.',
                'lokasi' => 'Pendopo Taman Budaya, Bantul, Yogyakarta',
                'penerima_manfaat' => '220 seniman muda & pelajar sanggar budaya',
                'tanggal_pelaksanaan' => now()->addDays(45),
                'target_dana' => 32000000,
                'benefit_sponsor' => "- Pencantuman logo pada panggung pementasan & buku arsip digital\n- Undangan VIP malam apresiasi budaya\n- Liputan media seni dan budaya nasional",
                'bank' => ['BSI', '7008899112', 'Rumah Baca & Literasi Indonesia'],
                'status' => 'Menunggu Verifikasi',
            ],
            'literasi_terverifikasi' => [
                'org' => 'rumah_baca',
                'cat' => 'Sosial',
                'judul' => 'Taman Baca Terapung & Perahu Pustaka Kepulauan Madura',
                'deskripsi' => 'Pengadaan 2.000 buku bacaan bermutu, rak kedap air, serta operasional perahu pustaka keliling untuk anak-anak di gugus pulau kecil.',
                'lokasi' => 'Kepulauan Sapeken, Sumenep, Jawa Timur',
                'penerima_manfaat' => '900 anak sekolah kepulauan',
                'tanggal_pelaksanaan' => now()->addDays(32),
                'target_dana' => 42000000,
                'benefit_sponsor' => "- Penamaan lambung Perahu Pustaka atas nama perusahaan\n- Stempel eksklusif sponsor pada halaman depan seluruh buku\n- Film pendek dokumentasi perjalanan literasi kepulauan",
                'bank' => ['BSI', '7008899112', 'Rumah Baca & Literasi Indonesia'],
                'status' => 'Terverifikasi',
            ],
            'literasi_selesai' => [
                'org' => 'rumah_baca',
                'cat' => 'Pendidikan',
                'judul' => 'Pelatihan Guru Daerah 3T & Paket Modul Numerasi Interaktif',
                'deskripsi' => 'Lokakarya metode pengajaran matematika kreatif selama 5 hari dan distribusi 150 kotak alat peraga numerasi untuk guru SD di wilayah terluar.',
                'lokasi' => 'Kabupaten Pacitan & Gunungkidul',
                'penerima_manfaat' => '150 guru SD dan 3.200 siswa',
                'tanggal_pelaksanaan' => now()->subMonths(5)->subDays(6),
                'target_dana' => 48000000,
                'benefit_sponsor' => "- Branding kotak alat peraga numerasi di 60 sekolah dasar\n- Laporan dampak peningkatan nilai pre-test dan post-test siswa\n- Publikasi laporan tahunan dampak pendidikan",
                'bank' => ['BSI', '7008899112', 'Rumah Baca & Literasi Indonesia'],
                'status' => 'Selesai',
                'tanggal_selesai' => now()->subMonths(5)->subDays(2),
                'batas_laporan' => now()->subMonths(5)->addDays(12),
            ],
        ];

        foreach ($eventSpecs as $key => $spec) {
            $event = Event::firstOrCreate(
                [
                    'organizer_id' => $organizers[$spec['org']]->id,
                    'judul' => $spec['judul'],
                ],
                [
                    'category_id' => $cats[$spec['cat']]->id,
                    'deskripsi' => $spec['deskripsi'],
                    'lokasi' => $spec['lokasi'],
                    'penerima_manfaat' => $spec['penerima_manfaat'],
                    'tanggal_pelaksanaan' => $spec['tanggal_pelaksanaan'],
                    'target_dana' => $spec['target_dana'],
                    'benefit_sponsor' => $spec['benefit_sponsor'],
                    'nama_bank' => $spec['bank'][0],
                    'nomor_rekening' => $spec['bank'][1],
                    'atas_nama_rekening' => $spec['bank'][2],
                    'status' => $spec['status'],
                    'tanggal_selesai' => $spec['tanggal_selesai'] ?? null,
                    'batas_laporan' => $spec['batas_laporan'] ?? null,
                ]
            );

            $events[$key] = $event;

            if ($spec['status'] === 'Perlu Revisi' && ! empty($spec['revisi_catatan'])) {
                EventVerification::firstOrCreate(
                    ['event_id' => $event->id, 'status' => 'Ditolak'],
                    [
                        'admin_id' => $verifikatorAdmin->id,
                        'catatan' => $spec['revisi_catatan'],
                        'tanggal_verifikasi' => now()->subDays(2),
                    ]
                );
            } elseif (in_array($spec['status'], ['Terverifikasi', ...Event::POST_EVENT_STATUSES], true)) {
                EventVerification::firstOrCreate(
                    ['event_id' => $event->id, 'status' => 'Disetujui'],
                    [
                        'admin_id' => $adminMain->id,
                        'catatan' => 'Proposal lengkap, dokumen legalitas aktif, dan metode rekening pencairan terverifikasi.',
                        'tanggal_verifikasi' => Carbon::parse($event->tanggal_pelaksanaan)->subDays(20),
                    ]
                );
            }
        }

        // 6. Komitmen, Pembayaran Escrow, Invoice & Sebaran 6 Bulan Penuh
        $m5 = now()->subMonths(5)->startOfMonth()->addDays(12); // e.g. Jul
        $m4 = now()->subMonths(4)->startOfMonth()->addDays(14); // e.g. Aug
        $m3 = now()->subMonths(3)->startOfMonth()->addDays(10); // e.g. Sep
        $m2 = now()->subMonths(2)->startOfMonth()->addDays(15); // e.g. Oct
        $m1 = now()->subMonths(1)->startOfMonth()->addDays(11); // e.g. Nov
        $m0 = now()->subDays(2);                                // Bulan berjalan (Dec)

        // Pastikan organizer utama juga memiliki kontribusi di 6 bulan terakhir (termasuk m5, m4, m3, m2)
        // dan seluruh kategori serta status escrow terwakili dengan realistis.
        $commitmentSpecs = [
            // --- Bulan -5 (Juli): Event Selesai Rumah Baca + Terumbu Karang tahap awal (Komunitas Aksi Muda) ---
            [
                'event' => 'literasi_selesai', 'sponsor' => 'bank_nusantara', 'nominal' => 20000000, 'klaim' => 20000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Dukungan penuh program pelatihan guru daerah 3T.',
                'status' => 'Diterima', 'pay' => 'Terverifikasi', 'disburse' => 'Disalurkan',
                'bank' => $briEscrow, 'invoice' => 'INV-SPO-DEMO-0501', 'at' => $m5,
            ],
            [
                'event' => 'literasi_selesai', 'sponsor' => 'cakrawala_digital', 'nominal' => 15000000, 'klaim' => 15000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Sponsoring paket modul numerasi digital sekolah.',
                'status' => 'Diterima', 'pay' => 'Terverifikasi', 'disburse' => 'Disalurkan',
                'bank' => $bsiEscrow, 'invoice' => 'INV-SPO-DEMO-0502', 'at' => $m5->copy()->addDays(2),
            ],
            [
                'event' => 'literasi_selesai', 'sponsor' => 'maju', 'nominal' => 13000000, 'klaim' => 13000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Komitmen CSR bidang pendidikan untuk Pacitan dan Gunungkidul.',
                'status' => 'Diterima', 'pay' => 'Terverifikasi', 'disburse' => 'Disalurkan',
                'bank' => $briEscrow, 'invoice' => 'INV-SPO-DEMO-0503', 'at' => $m5->copy()->addDays(4),
            ],
            [
                'event' => 'terumbu_karang_selesai', 'sponsor' => 'energi_bersih', 'nominal' => 22000000, 'klaim' => 22000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Tahap 1 program restorasi ekosistem terumbu karang Situbondo.',
                'status' => 'Diterima', 'pay' => 'Terverifikasi', 'disburse' => 'Disalurkan',
                'bank' => $briEscrow, 'invoice' => 'INV-SPO-DEMO-0504', 'at' => $m5->copy()->addDays(6),
            ],

            // --- Bulan -4 (Agustus): Pelunasan Terumbu Karang (Komunitas Aksi Muda) ---
            [
                'event' => 'terumbu_karang_selesai', 'sponsor' => 'logistik_prima', 'nominal' => 18000000, 'klaim' => 18000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Dukungan CSR maritim berkelanjutan untuk kelompok nelayan.',
                'status' => 'Diterima', 'pay' => 'Terverifikasi', 'disburse' => 'Disalurkan',
                'bank' => $briEscrow, 'invoice' => 'INV-SPO-DEMO-0401', 'at' => $m4,
            ],
            [
                'event' => 'terumbu_karang_selesai', 'sponsor' => 'maju', 'nominal' => 10000000, 'klaim' => 10000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Dukungan edukasi wisata bahari ramah lingkungan.',
                'status' => 'Diterima', 'pay' => 'Terverifikasi', 'disburse' => 'Disalurkan',
                'bank' => $bsiEscrow, 'invoice' => 'INV-SPO-DEMO-0402', 'at' => $m4->copy()->addDays(3),
            ],

            // --- Bulan -3 (September): Sanitasi SD (Yayasan Lestari) & Klinik Stunting tahap awal (Komunitas Aksi Muda) ---
            [
                'event' => 'lestari_terlaksana', 'sponsor' => 'karya_farma', 'nominal' => 20000000, 'klaim' => 20000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Pengadaan instalasi air layak minum dan stasiun cuci tangan.',
                'status' => 'Diterima', 'pay' => 'Terverifikasi', 'disburse' => 'Disalurkan',
                'bank' => $briEscrow, 'invoice' => 'INV-SPO-DEMO-0301', 'at' => $m3,
            ],
            [
                'event' => 'lestari_terlaksana', 'sponsor' => 'pangan_sehat', 'nominal' => 18000000, 'klaim' => 18000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Dukungan program sanitasi dan edukasi hidup bersih anak SD.',
                'status' => 'Diterima', 'pay' => 'Terverifikasi', 'disburse' => 'Disalurkan',
                'bank' => $bsiEscrow, 'invoice' => 'INV-SPO-DEMO-0302', 'at' => $m3->copy()->addDays(2),
            ],
            [
                'event' => 'klinik_stunting_terlaksana', 'sponsor' => 'maju', 'nominal' => 12000000, 'klaim' => 12000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Kontribusi tahap awal paket nutrisi balita Kenjeran.',
                'status' => 'Diterima', 'pay' => 'Terverifikasi', 'disburse' => 'Disalurkan',
                'bank' => $briEscrow, 'invoice' => 'INV-SPO-DEMO-0303', 'at' => $m3->copy()->addDays(5),
            ],

            // --- Bulan -2 (Oktober): Lanjutan Klinik Stunting & Kampus Mengajar (BEM ITN) ---
            [
                'event' => 'klinik_stunting_terlaksana', 'sponsor' => 'pangan_sehat', 'nominal' => 14000000, 'klaim' => 15000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Dukungan MPASI bergizi dan pemeriksaan dokter spesialis anak.',
                'status' => 'Diterima', 'pay' => 'Terverifikasi', 'disburse' => 'Disalurkan',
                'bank' => $briEscrow, 'invoice' => 'INV-SPO-DEMO-0201', 'at' => $m2,
                'catatan_admin' => 'Nominal disesuaikan mengikuti mutasi aktual rekening escrow (Rp 14.000.000 setelah biaya kliring).',
            ],
            [
                'event' => 'klinik_stunting_terlaksana', 'sponsor' => 'karya_farma', 'nominal' => 6000000, 'klaim' => 6000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Penyediaan suplemen vitamin dan timbangan digital posyandu.',
                'status' => 'Diterima', 'pay' => 'Terverifikasi', 'disburse' => 'Disalurkan',
                'bank' => $bsiEscrow, 'invoice' => 'INV-SPO-DEMO-0202', 'at' => $m2->copy()->addDays(2),
            ],
            [
                'event' => 'itn_dilaporkan', 'sponsor' => 'cakrawala_digital', 'nominal' => 22000000, 'klaim' => 22000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Pengadaan 6 unit komputer perpustakaan dan jaringan lokal.',
                'status' => 'Diterima', 'pay' => 'Terverifikasi', 'disburse' => 'Disalurkan',
                'bank' => $briEscrow, 'invoice' => 'INV-SPO-DEMO-0203', 'at' => $m2->copy()->addDays(4),
            ],
            [
                'event' => 'itn_dilaporkan', 'sponsor' => 'bank_nusantara', 'nominal' => 14000000, 'klaim' => 14000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Pelatihan literasi digital guru dan pengadaan buku bacaan.',
                'status' => 'Diterima', 'pay' => 'Terverifikasi', 'disburse' => 'Disalurkan',
                'bank' => $bsiEscrow, 'invoice' => 'INV-SPO-DEMO-0204', 'at' => $m2->copy()->addDays(6),
            ],

            // --- Bulan -1 (November): Event Terverifikasi lintas organizer ---
            [
                'event' => 'batik_terverifikasi', 'sponsor' => 'cakrawala_digital', 'nominal' => 15000000, 'klaim' => 15000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Sponsoring panggung utama festival budaya & UMKM Maspati.',
                'status' => 'Diterima', 'pay' => 'Terverifikasi', 'disburse' => 'Disalurkan',
                'bank' => $briEscrow, 'invoice' => 'INV-SPO-DEMO-0101', 'at' => $m1,
            ],
            [
                'event' => 'itn_terverifikasi', 'sponsor' => 'pangan_sehat', 'nominal' => 25000000, 'klaim' => 25000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Sponsor utama booth hidrasi ramah lingkungan Green Marathon.',
                'status' => 'Diterima', 'pay' => 'Terverifikasi', 'disburse' => 'Disalurkan',
                'bank' => $briEscrow, 'invoice' => 'INV-SPO-DEMO-0102', 'at' => $m1->copy()->addDays(2),
            ],
            [
                'event' => 'lestari_terverifikasi', 'sponsor' => 'energi_bersih', 'nominal' => 20000000, 'klaim' => 20000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Dukungan mesin pencacah kompos organik Pasar Caringin.',
                'status' => 'Diterima', 'pay' => 'Terverifikasi', 'disburse' => 'Menunggu Penyaluran',
                'bank' => $bsiEscrow, 'invoice' => 'INV-SPO-DEMO-0103', 'at' => $m1->copy()->addDays(4),
            ],
            [
                'event' => 'literasi_terverifikasi', 'sponsor' => 'bank_nusantara', 'nominal' => 18000000, 'klaim' => 18000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Pengadaan 1.000 buku bacaan anak kepulauan Sumenep.',
                'status' => 'Diterima', 'pay' => 'Terverifikasi', 'disburse' => 'Disalurkan',
                'bank' => $briEscrow, 'invoice' => 'INV-SPO-DEMO-0104', 'at' => $m1->copy()->addDays(6),
            ],

            // --- Bulan Berjalan (Desember): Lengkap status Menunggu Penyaluran, Menunggu Verifikasi, & Ditolak ---
            [
                'event' => 'batik_terverifikasi', 'sponsor' => 'bank_nusantara', 'nominal' => 12000000, 'klaim' => 12000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Dukungan penguatan kemasan & QRIS bagi 85 pelaku UMKM Maspati.',
                'status' => 'Diterima', 'pay' => 'Terverifikasi', 'disburse' => 'Menunggu Penyaluran',
                'bank' => $briEscrow, 'invoice' => 'INV-SPO-DEMO-0001', 'at' => $m0,
            ],
            [
                'event' => 'batik_terverifikasi', 'sponsor' => 'logistik_prima', 'nominal' => 8000000, 'klaim' => 8000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Transfer escrow sudah dikirim via BRI untuk tenda pameran batik.',
                'status' => 'Menunggu Tanggapan', 'pay' => 'Menunggu Verifikasi', 'disburse' => 'Belum Siap',
                'bank' => $briEscrow, 'invoice' => null, 'at' => now()->subDay(),
            ],
            [
                'event' => 'batik_terverifikasi', 'sponsor' => 'sinergi', 'nominal' => 5000000, 'klaim' => 5000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Mohon verifikasi ulang bukti transfer tahap pertama kami.',
                'status' => 'Menunggu Tanggapan', 'pay' => 'Ditolak', 'disburse' => 'Belum Siap',
                'bank' => $bsiEscrow, 'invoice' => null, 'at' => now()->subDays(3),
                'catatan_admin' => 'Lampiran tangkapan layar transfer terpotong di bagian tanggal & nominal. Silakan unggah ulang resi utuh.',
            ],
            [
                'event' => 'itn_terverifikasi', 'sponsor' => 'logistik_prima', 'nominal' => 15000000, 'klaim' => 15000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Dukungan logistik acara & stasiun daur ulang botol.',
                'status' => 'Diterima', 'pay' => 'Terverifikasi', 'disburse' => 'Menunggu Penyaluran',
                'bank' => $briEscrow, 'invoice' => 'INV-SPO-DEMO-0002', 'at' => now()->subDays(2),
            ],
            [
                'event' => 'itn_terverifikasi', 'sponsor' => 'energi_bersih', 'nominal' => 10000000, 'klaim' => 10000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Menunggu konfirmasi Admin atas transfer BSI escrow.',
                'status' => 'Menunggu Tanggapan', 'pay' => 'Menunggu Verifikasi', 'disburse' => 'Belum Siap',
                'bank' => $bsiEscrow, 'invoice' => null, 'at' => now()->subHours(18),
            ],
            [
                'event' => 'lestari_terverifikasi', 'sponsor' => 'sinergi', 'nominal' => 12000000, 'klaim' => 12000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Pengadaan 40 tempat sampah terpilah untuk blok pasar.',
                'status' => 'Diterima', 'pay' => 'Terverifikasi', 'disburse' => 'Menunggu Penyaluran',
                'bank' => $bsiEscrow, 'invoice' => 'INV-SPO-DEMO-0003', 'at' => now()->subDays(3),
            ],
            [
                'event' => 'literasi_terverifikasi', 'sponsor' => 'cakrawala_digital', 'nominal' => 14000000, 'klaim' => 14000000,
                'bentuk' => 'Dana Tunai', 'catatan' => 'Penyediaan 10 tablet baca luring & panel surya portabel perahu.',
                'status' => 'Menunggu Tanggapan', 'pay' => 'Menunggu Verifikasi', 'disburse' => 'Belum Siap',
                'bank' => $briEscrow, 'invoice' => null, 'at' => now()->subHours(10),
            ],
        ];

        foreach ($commitmentSpecs as $idx => $spec) {
            $event = $events[$spec['event']];
            $sponsor = $sponsors[$spec['sponsor']];
            $ts = $spec['at'];

            $proofPath = $this->ensurePdf(
                "payments/bukti/demo-transfer-{$spec['event']}-{$spec['sponsor']}.pdf",
                'BUKTI TRANSFER ESCROW SPONSORA',
                [
                    'Pengirim: ' . $sponsor->nama_perusahaan,
                    'Kegiatan: ' . $event->judul,
                    'Rekening Tujuan: ' . $spec['bank']->label(),
                    'Nominal Klaim: Rp ' . number_format($spec['klaim'], 0, ',', '.'),
                    'Tanggal Transfer: ' . $ts->format('d M Y'),
                ]
            );

            $disbursePath = null;
            if ($spec['disburse'] === 'Disalurkan') {
                $disbursePath = $this->ensurePdf(
                    "disbursements/bukti/demo-penyaluran-{$spec['event']}-{$spec['sponsor']}.pdf",
                    'BUKTI PENYALURAN DANA ESCROW KE ORGANIZER',
                    [
                        'Penerima: ' . $event->organizer->nama_organisasi,
                        'Rekening Tujuan: ' . $event->nama_bank . ' ' . $event->nomor_rekening . ' a.n. ' . $event->atas_nama_rekening,
                        'Sumber Dana Sponsor: ' . $sponsor->nama_perusahaan,
                        'Nominal Disalurkan: Rp ' . number_format($spec['nominal'], 0, ',', '.'),
                        'Tanggal Penyaluran: ' . $ts->copy()->addDay()->format('d M Y'),
                    ]
                );
            }

            $verified = $spec['pay'] === 'Terverifikasi';
            $rejected = $spec['pay'] === 'Ditolak';

            $commitment = Commitment::updateOrCreate(
                ['event_id' => $event->id, 'sponsor_id' => $sponsor->id],
                [
                    'nominal' => $spec['nominal'],
                    'nominal_klaim' => $spec['klaim'],
                    'nominal_tervalidasi' => $verified ? $spec['nominal'] : null,
                    'bentuk_dukungan' => $spec['bentuk'],
                    'catatan' => $spec['catatan'],
                    'status' => $spec['status'],
                    'status_pembayaran' => $spec['pay'],
                    'bukti_pembayaran' => $proofPath,
                    'tanggal_bukti' => $ts,
                    'nomor_invoice' => $spec['invoice'],
                    'tanggal_validasi' => $verified ? $ts->copy()->addHours(6) : null,
                    'validated_by' => ($verified || $rejected) ? $adminMain->id : null,
                    'catatan_admin' => $spec['catatan_admin'] ?? ($verified ? 'Mutasi rekening escrow terverifikasi sesuai.' : null),
                    'status_penyaluran' => $spec['disburse'],
                    'nominal_disalurkan' => $spec['disburse'] === 'Disalurkan' ? $spec['nominal'] : null,
                    'rekening_penyaluran' => $spec['disburse'] === 'Disalurkan'
                        ? "{$event->nama_bank} {$event->nomor_rekening} a.n. {$event->atas_nama_rekening}"
                        : null,
                    'bukti_penyaluran' => $disbursePath,
                    'tanggal_penyaluran' => $spec['disburse'] === 'Disalurkan' ? $ts->copy()->addDay() : null,
                    'disalurkan_oleh' => $spec['disburse'] === 'Disalurkan' ? $verifikatorAdmin->id : null,
                    'catatan_penyaluran' => $spec['disburse'] === 'Disalurkan' ? 'Dana telah diteruskan ke rekening resmi organizer.' : null,
                    'tanggal_pengajuan' => $ts,
                ]
            );

            // Pertahankan timestamp historis agar grafik Pendanaan 6 bulan terakhir terisi merata
            DB::table('commitments')->where('id', $commitment->id)->update([
                'created_at' => $ts,
                'updated_at' => $ts,
            ]);

            $payment = Payment::updateOrCreate(
                ['commitment_id' => $commitment->id, 'bukti_transfer' => $proofPath],
                [
                    'bank_account_id' => $spec['bank']->id,
                    'rekening_tujuan' => $spec['bank']->label(),
                    'nama_pengirim' => $sponsor->nama_perusahaan,
                    'nominal_transfer' => $spec['klaim'],
                    'nominal_tervalidasi' => $verified ? $spec['nominal'] : null,
                    'tanggal_transfer' => $ts->toDateString(),
                    'status' => $spec['pay'],
                    'catatan_admin' => $spec['catatan_admin'] ?? ($verified ? 'Dana masuk sesuai mutasi.' : null),
                    'verified_by' => ($verified || $rejected) ? $adminMain->id : null,
                    'tanggal_verifikasi' => ($verified || $rejected) ? $ts->copy()->addHours(6) : null,
                ]
            );

            DB::table('payments')->where('id', $payment->id)->update([
                'created_at' => $ts,
                'updated_at' => $ts,
            ]);
        }

        // 7. Laporan Keuangan, Laporan Hasil Program, Audit Nota & Review Sponsor

        // A. Klinik Gizi Keliling & Pencegahan Stunting Kenjeran (Status: Terlaksana — Skenario Revisi Sponsor)
        $klinikEvent = $events['klinik_stunting_terlaksana'];
        $klinikKeu = Report::updateOrCreate(
            ['event_id' => $klinikEvent->id, 'jenis' => 'keuangan'],
            [
                'metode_pelaporan' => 'form',
                'status' => 'Perlu Revisi',
                'status_verifikasi_admin' => 'Disetujui',
                'catatan_admin' => 'Nota awal telah diteruskan ke sponsor untuk ditinjau.',
                'verified_by' => $adminMain->id,
                'verified_at' => now()->subDays(10),
                'tanggal_kirim' => now()->subDays(10),
            ]
        );
        $klinikItems = [
            ['uraian' => 'Paket Makanan Tambahan Bergizi (MPASI) 320 Balita x 30 Hari', 'nominal' => 16500000, 'status_admin' => 'Valid', 'nota' => 'bukti/demo-klinik-mpasi.pdf'],
            ['uraian' => 'Honorarium Dokter Gizi & Konselor Laktasi (4 Sesi)', 'nominal' => 6000000, 'status_admin' => 'Valid', 'nota' => 'bukti/demo-klinik-dokter.pdf'],
            ['uraian' => 'Pengadaan Timbangan Digital Bayi & Alat Ukur Tinggi Badan', 'nominal' => 5200000, 'status_admin' => 'Valid', 'nota' => 'bukti/demo-klinik-alat.pdf'],
            ['uraian' => 'Operasional Mobil Klinik Keliling & Cetak Buku KIA', 'nominal' => 4300000, 'status_admin' => 'Valid', 'nota' => 'bukti/demo-klinik-operasional.pdf'],
        ];
        $klinikItemModels = [];
        foreach ($klinikItems as $i) {
            $notaPath = $this->ensurePdf($i['nota'], 'NOTA PENGELUARAN KEUANGAN', [
                'Kegiatan: ' . $klinikEvent->judul,
                'Uraian: ' . $i['uraian'],
                'Nominal: Rp ' . number_format($i['nominal'], 0, ',', '.'),
            ]);
            $klinikItemModels[] = ReportItem::firstOrCreate(
                ['report_id' => $klinikKeu->id, 'uraian' => $i['uraian']],
                [
                    'nominal' => $i['nominal'],
                    'bukti_berkas' => $notaPath,
                    'status_admin' => $i['status_admin'],
                    'diperiksa_oleh' => $adminMain->id,
                    'tanggal_diperiksa' => now()->subDays(10),
                ]
            );
        }
        ReportItemReview::updateOrCreate(
            ['report_item_id' => $klinikItemModels[0]->id, 'sponsor_id' => $sponsorMain->id],
            ['status' => 'Valid', 'catatan' => 'Sesuai dengan jumlah penerima manfaat.']
        );
        ReportItemReview::updateOrCreate(
            ['report_item_id' => $klinikItemModels[3]->id, 'sponsor_id' => $sponsorMain->id],
            ['status' => 'Kurang Bukti', 'catatan' => 'Mohon lampirkan rincian faktur percetakan buku KIA secara terpisah dari biaya BBM.']
        );
        ReportReview::updateOrCreate(
            ['report_id' => $klinikKeu->id, 'sponsor_id' => $sponsorMain->id],
            [
                'status' => 'Perlu Revisi',
                'catatan' => 'Pos operasional mobil klinik & cetak buku KIA perlu dipisahkan notanya agar audit biaya cetak lebih transparan.',
                'tanggal_tanggapan' => now()->subDays(8),
            ]
        );
        ReportReview::updateOrCreate(
            ['report_id' => $klinikKeu->id, 'sponsor_id' => $sponsors['pangan_sehat']->id],
            [
                'status' => 'Diterima',
                'catatan' => 'Alokasi paket MPASI sudah sesuai standar gizi yang disepakati.',
                'tanggal_tanggapan' => now()->subDays(9),
            ]
        );

        $klinikDok = $this->ensurePdf('dokumentasi/demo-klinik-gizi.pdf', 'DOKUMENTASI KEGIATAN KLINIK GIZI', [
            'Kegiatan: ' . $klinikEvent->judul,
            'Peserta Hadir: 320 Balita & Ibu',
            'Lokasi: Kenjeran, Surabaya',
        ]);
        $klinikHasil = Report::updateOrCreate(
            ['event_id' => $klinikEvent->id, 'jenis' => 'hasil_program'],
            [
                'metode_pelaporan' => 'form',
                'ringkasan' => 'Klinik gizi keliling sukses dilaksanakan di 4 titik RW wilayah Kenjeran dengan keterlibatan 12 tenaga kesehatan dan kader posyandu setempat.',
                'capaian_hasil' => '320 balita menerima pemeriksaan antropometri lengkap serta paket MPASI harian selama 30 hari; 84% ibu peserta mengikuti kelas memasak menu sehat.',
                'kendala' => 'Curah hujan tinggi pada hari kedua menyebabkan jadwal pos pemeriksaan bergeser 45 menit dari rencana awal.',
                'berkas_dokumentasi' => $klinikDok,
                'status' => 'Dikirim',
                'status_verifikasi_admin' => 'Disetujui',
                'verified_by' => $adminMain->id,
                'verified_at' => now()->subDays(10),
                'tanggal_kirim' => now()->subDays(10),
            ]
        );
        ReportReview::updateOrCreate(
            ['report_id' => $klinikHasil->id, 'sponsor_id' => $sponsors['pangan_sehat']->id],
            [
                'status' => 'Diterima',
                'catatan' => 'Capaian skrining balita dan partisipasi kader sangat baik.',
                'tanggal_tanggapan' => now()->subDays(9),
            ]
        );
        $klinikKeu->refreshStatusFromReviews();
        $klinikHasil->refreshStatusFromReviews();

        // B. Rehabilitasi Terumbu Karang Situbondo (Status: Selesai — Semua Sponsor Setujui Kedua Laporan)
        $karangEvent = $events['terumbu_karang_selesai'];
        $this->seedCompletedReports($karangEvent, $adminMain, [
            ['uraian' => 'Fabrikasi 30 Rangka Biorock & Pengadaan 1.200 Fragmen Karang', 'nominal' => 23500000, 'nota' => 'bukti/demo-karang-biorock.pdf'],
            ['uraian' => 'Sewa Perahu Penyelam, Peralatan Selam & Keselamatan Tim', 'nominal' => 11500000, 'nota' => 'bukti/demo-karang-selam.pdf'],
            ['uraian' => 'Pelatihan Ekowisata Bahari Kelompok Nelayan Pasir Putih', 'nominal' => 8500000, 'nota' => 'bukti/demo-karang-pelatihan.pdf'],
            ['uraian' => 'Dokumentasi Bawah Air & Papan Informasi Zona Konservasi', 'nominal' => 6500000, 'nota' => 'bukti/demo-karang-dok.pdf'],
        ], [
            'mode' => 'form',
            'ringkasan' => 'Penanaman 1.200 fragmen terumbu karang pada 30 unit struktur biorock di perairan Pasir Putih Situbondo berjalan sesuai rencana dengan tingkat kelulusan awal 96%.',
            'capaian_hasil' => 'Luas area rehabilitasi mencapai 1.500 m2 dan 45 anggota pokdarwis lokal kini tersertifikasi sebagai pemandu wisata snorkeling ramah karang.',
            'kendala' => 'Arus pasang di hari ketiga memperlambat penurunan 4 unit rangka biorock sehingga tim menambah 1 sesi penyelaman pada pagi berikutnya.',
            'dok_path' => 'dokumentasi/demo-terumbu-karang.pdf',
        ], [$sponsors['energi_bersih'], $sponsors['logistik_prima'], $sponsorMain], now()->subMonths(4));

        // C. Pelatihan Guru Daerah 3T — Rumah Baca (Status: Selesai — Mode Dokumen PDF)
        $guruEvent = $events['literasi_selesai'];
        $this->seedCompletedReports($guruEvent, $verifikatorAdmin, [
            ['uraian' => 'Produksi & Distribusi 150 Kotak Alat Peraga Numerasi SD', 'nominal' => 21000000, 'nota' => 'bukti/demo-guru-peraga.pdf'],
            ['uraian' => 'Akomodasi & Transportasi 150 Guru Peserta Wilayah 3T (5 Hari)', 'nominal' => 16500000, 'nota' => 'bukti/demo-guru-akomodasi.pdf'],
            ['uraian' => 'Honorarium Fasilitator Kurikulum & Cetak Modul Pembelajaran', 'nominal' => 7500000, 'nota' => 'bukti/demo-guru-modul.pdf'],
            ['uraian' => 'Evaluasi Pre-Test, Post-Test & Dokumentasi Program', 'nominal' => 3000000, 'nota' => 'bukti/demo-guru-eval.pdf'],
        ], [
            'mode' => 'dokumen',
            'ringkasan' => 'Laporan lengkap evaluasi peningkatan kompetensi numerasi 150 guru SD di wilayah Pacitan dan Gunungkidul terlampir dalam dokumen PDF resmi.',
            'pdf_path' => 'laporan_hasil/demo-lpj-guru-3t.pdf',
            'pdf_name' => 'LPJ-Pelatihan-Guru-3T-2026.pdf',
        ], [$sponsors['bank_nusantara'], $sponsors['cakrawala_digital'], $sponsorMain], now()->subMonths(5));

        // D. Kampus Mengajar: Digitalisasi Perpustakaan SD — BEM ITN (Status: Dilaporkan — 1 dari 2 Sponsor Sudah Setujui)
        $itnEvent = $events['itn_dilaporkan'];
        $itnKeu = Report::updateOrCreate(
            ['event_id' => $itnEvent->id, 'jenis' => 'keuangan'],
            [
                'metode_pelaporan' => 'form',
                'status' => 'Dikirim',
                'status_verifikasi_admin' => 'Disetujui',
                'catatan_admin' => 'Seluruh faktur pembelian komputer dan buku bacaan valid.',
                'verified_by' => $adminMain->id,
                'verified_at' => now()->subDays(14),
                'tanggal_kirim' => now()->subDays(14),
            ]
        );
        $itnItems = [
            ['uraian' => 'Pengadaan 6 Unit Komputer Desktop & Perangkat Jaringan Perpustakaan', 'nominal' => 24000000, 'nota' => 'bukti/demo-itn-pc.pdf'],
            ['uraian' => 'Pengadaan 450 Buku Pengayaan Literasi & Rak Besi Perpustakaan', 'nominal' => 8500000, 'nota' => 'bukti/demo-itn-buku.pdf'],
            ['uraian' => 'Instalasi Sistem Katalog Digital & Pelatihan Operator Sekolah', 'nominal' => 3500000, 'nota' => 'bukti/demo-itn-pelatihan.pdf'],
        ];
        foreach ($itnItems as $i) {
            $notaPath = $this->ensurePdf($i['nota'], 'NOTA PENGELUARAN DIGITALISASI SEKOLAH', [
                'Kegiatan: ' . $itnEvent->judul,
                'Uraian: ' . $i['uraian'],
                'Nominal: Rp ' . number_format($i['nominal'], 0, ',', '.'),
            ]);
            $itemModel = ReportItem::firstOrCreate(
                ['report_id' => $itnKeu->id, 'uraian' => $i['uraian']],
                [
                    'nominal' => $i['nominal'],
                    'bukti_berkas' => $notaPath,
                    'status_admin' => 'Valid',
                    'diperiksa_oleh' => $adminMain->id,
                    'tanggal_diperiksa' => now()->subDays(14),
                ]
            );
            ReportItemReview::updateOrCreate(
                ['report_item_id' => $itemModel->id, 'sponsor_id' => $sponsors['cakrawala_digital']->id],
                ['status' => 'Valid', 'catatan' => 'Spesifikasi perangkat sesuai RAB.']
            );
        }
        ReportReview::updateOrCreate(
            ['report_id' => $itnKeu->id, 'sponsor_id' => $sponsors['cakrawala_digital']->id],
            [
                'status' => 'Diterima',
                'catatan' => 'Rincian pengadaan perangkat keras dan buku sangat jelas.',
                'tanggal_tanggapan' => now()->subDays(10),
            ]
        );

        $itnDok = $this->ensurePdf('dokumentasi/demo-kampus-mengajar.pdf', 'DOKUMENTASI DIGITALISASI PERPUSTAKAAN', [
            'Kegiatan: ' . $itnEvent->judul,
            'Sekolah Mitra: SDN Kedung Cowek I & II',
        ]);
        $itnHasil = Report::updateOrCreate(
            ['event_id' => $itnEvent->id, 'jenis' => 'hasil_program'],
            [
                'metode_pelaporan' => 'form',
                'ringkasan' => 'Perpustakaan digital di SDN Kedung Cowek I dan II telah resmi beroperasi dengan 6 unit komputer katalog serta 450 judul buku baru.',
                'capaian_hasil' => 'Rata-rata kunjungan perpustakaan meningkat 3 kali lipat dalam dua minggu pertama dan seluruh 24 guru telah mahir mengelola peminjaman digital.',
                'kendala' => 'Tidak ada kendala berarti; jaringan listrik sekolah telah ditambah stabilizer oleh pihak komite sekolah.',
                'berkas_dokumentasi' => $itnDok,
                'status' => 'Dikirim',
                'status_verifikasi_admin' => 'Disetujui',
                'verified_by' => $adminMain->id,
                'verified_at' => now()->subDays(14),
                'tanggal_kirim' => now()->subDays(14),
            ]
        );
        ReportReview::updateOrCreate(
            ['report_id' => $itnHasil->id, 'sponsor_id' => $sponsors['cakrawala_digital']->id],
            [
                'status' => 'Diterima',
                'catatan' => 'Dampak kunjungan perpustakaan sangat positif.',
                'tanggal_tanggapan' => now()->subDays(10),
            ]
        );
        $itnKeu->refreshStatusFromReviews();
        $itnHasil->refreshStatusFromReviews();

        // E. Sanitasi Sehat & Air Layak Minum SD — Yayasan Lestari (Status: Terlaksana — Menunggu Verifikasi Admin)
        $sanitasiEvent = $events['lestari_terlaksana'];
        $sanitasiKeu = Report::updateOrCreate(
            ['event_id' => $sanitasiEvent->id, 'jenis' => 'keuangan'],
            [
                'metode_pelaporan' => 'form',
                'status' => 'Menunggu Verifikasi',
                'status_verifikasi_admin' => 'Menunggu',
                'catatan_admin' => null,
                'tanggal_kirim' => now()->subDay(),
            ]
        );
        foreach ([
            ['uraian' => 'Pemasangan 3 Unit Mesin Ultrafiltrasi Air Siap Minum Sekolah', 'nominal' => 21500000, 'nota' => 'bukti/demo-sanitasi-filter.pdf'],
            ['uraian' => 'Pembangunan 6 Stasiun Cuci Tangan Pakai Sabun (CTPS)', 'nominal' => 11200000, 'nota' => 'bukti/demo-sanitasi-ctps.pdf'],
            ['uraian' => 'Uji Laboratorium Kualitas Air & Edukasi PHBS Siswa', 'nominal' => 5300000, 'nota' => 'bukti/demo-sanitasi-lab.pdf'],
        ] as $i) {
            $notaPath = $this->ensurePdf($i['nota'], 'NOTA PENGELUARAN SANITASI SEKOLAH', [
                'Kegiatan: ' . $sanitasiEvent->judul,
                'Uraian: ' . $i['uraian'],
                'Nominal: Rp ' . number_format($i['nominal'], 0, ',', '.'),
            ]);
            ReportItem::firstOrCreate(
                ['report_id' => $sanitasiKeu->id, 'uraian' => $i['uraian']],
                [
                    'nominal' => $i['nominal'],
                    'bukti_berkas' => $notaPath,
                    'status_admin' => 'Belum Diperiksa',
                ]
            );
        }

        $sanitasiPdf = $this->ensurePdf('laporan_hasil/demo-lpj-sanitasi-ciparay.pdf', 'LAPORAN HASIL PROGRAM SANITASI SD', [
            'Kegiatan: ' . $sanitasiEvent->judul,
            'Lokasi: 3 SDN Kecamatan Ciparay, Bandung',
            'Status Air Minum: Memenuhi Baku Mutu Permenkes',
        ]);
        Report::updateOrCreate(
            ['event_id' => $sanitasiEvent->id, 'jenis' => 'hasil_program'],
            [
                'metode_pelaporan' => 'dokumen',
                'ringkasan' => 'Seluruh instalasi air siap minum dan stasiun CTPS di 3 SD telah diuji laboratorium dan mulai dimanfaatkan 760 siswa setiap hari.',
                'berkas_laporan' => $sanitasiPdf,
                'berkas_laporan_nama' => 'LPJ-Sanitasi-Air-Minum-Ciparay-2026.pdf',
                'berkas_laporan_ukuran' => Storage::disk('local')->size($sanitasiPdf),
                'status' => 'Menunggu Verifikasi',
                'status_verifikasi_admin' => 'Menunggu',
                'catatan_admin' => null,
                'tanggal_kirim' => now()->subDay(),
            ]
        );
        $sanitasiEvent->fresh()?->syncReportingStatus();

        // 8. Notifikasi Kontekstual untuk Admin, Organizer, dan Sponsor
        $notifItems = [
            [$adminMain->id, '2 proposal baru dari Yayasan Lestari Nusantara & Rumah Baca menunggu verifikasi.', route('admin.proposal')],
            [$adminMain->id, '3 bukti transfer escrow baru menunggu konfirmasi pembayaran Sponsor.', route('admin.pembayaran')],
            [$adminMain->id, 'Yayasan Lestari Nusantara mengajukan laporan keuangan & hasil program untuk diverifikasi.', route('admin.pelaporan.show', $sanitasiEvent)],
            [$verifikatorAdmin->id, 'Forum Pemuda Pesisir Bali dan PT Graha Hijau Properti mendaftar dan menunggu verifikasi akun.', route('admin.akun')],
            [$existingOrganizerUser->id, 'PT Maju Bersama Nusantara meminta revisi pada laporan keuangan "Klinik Gizi Keliling & Pencegahan Stunting Kenjeran".', route('organizer.laporan.show', $klinikEvent)],
            [$existingOrganizerUser->id, 'Proposal "Turnamen Futsal Pelajar & Kampanye Anti-Narkoba Surabaya" perlu revisi dari Admin.', route('organizer.proposals')],
            [$existingOrganizerUser->id, 'Pembayaran PT Bank Nusantara Tbk sebesar Rp 12.000.000 telah diverifikasi Admin dan siap disalurkan.', route('organizer.komitmen')],
            [$sponsorMainUser->id, 'Laporan pertanggungjawaban "Rehabilitasi Terumbu Karang & Edukasi Bahari Situbondo" telah selesai disetujui seluruh sponsor.', route('sponsor.laporan.show', $karangEvent)],
            [$sponsorSecondUser->id, 'Bukti transfer Anda pada "Festival Kuliner & Batik UMKM Kampung Lawas Maspati" ditolak Admin; silakan unggah ulang resi utuh.', route('sponsor.riwayat')],
            [$sponsors['bank_nusantara']->user_id, 'Invoice INV-SPO-DEMO-0001 telah terbit untuk komitmen Anda pada Festival Kuliner & Batik UMKM.', route('sponsor.inbox')],
            [$sponsors['bank_nusantara']->user_id, 'Laporan "Kampus Mengajar: Digitalisasi Perpustakaan Sekolah Dasar" menunggu tanggapan Anda.', route('sponsor.laporan.show', $itnEvent)],
        ];

        foreach ($notifItems as [$uid, $pesan, $url]) {
            Notifikasi::firstOrCreate(
                ['user_id' => $uid, 'pesan' => $pesan],
                ['url' => $url, 'status_baca' => false]
            );
        }
    }

    /**
     * Membuat laporan keuangan + hasil program lengkap yang telah disetujui Admin dan seluruh Sponsor.
     *
     * @param  array<int, array{uraian:string, nominal:int, nota:string}>  $items
     * @param  array<string, string>  $hasilConfig
     * @param  array<int, SponsorProfile>  $sponsorList
     */
    private function seedCompletedReports(Event $event, User $admin, array $items, array $hasilConfig, array $sponsorList, Carbon $verifiedAt): void
    {
        $keuangan = Report::updateOrCreate(
            ['event_id' => $event->id, 'jenis' => 'keuangan'],
            [
                'metode_pelaporan' => 'form',
                'status' => 'Diterima',
                'status_verifikasi_admin' => 'Disetujui',
                'catatan_admin' => 'Seluruh nota dan realisasi anggaran terverifikasi lengkap.',
                'verified_by' => $admin->id,
                'verified_at' => $verifiedAt->copy()->addDays(4),
                'tanggal_kirim' => $verifiedAt->copy()->addDays(4),
            ]
        );

        foreach ($items as $item) {
            $notaPath = $this->ensurePdf($item['nota'], 'NOTA PENGELUARAN TERVERIFIKASI', [
                'Kegiatan: ' . $event->judul,
                'Uraian: ' . $item['uraian'],
                'Nominal: Rp ' . number_format($item['nominal'], 0, ',', '.'),
            ]);

            $itemModel = ReportItem::firstOrCreate(
                ['report_id' => $keuangan->id, 'uraian' => $item['uraian']],
                [
                    'nominal' => $item['nominal'],
                    'bukti_berkas' => $notaPath,
                    'status_admin' => 'Valid',
                    'diperiksa_oleh' => $admin->id,
                    'tanggal_diperiksa' => $verifiedAt->copy()->addDays(4),
                ]
            );

            foreach ($sponsorList as $sp) {
                ReportItemReview::updateOrCreate(
                    ['report_item_id' => $itemModel->id, 'sponsor_id' => $sp->id],
                    ['status' => 'Valid', 'catatan' => 'Bukti pengeluaran sesuai dan transparan.']
                );
            }
        }

        if ($hasilConfig['mode'] === 'dokumen') {
            $pdfPath = $this->ensurePdf($hasilConfig['pdf_path'], 'LAPORAN PERTANGGUNGJAWABAN HASIL PROGRAM', [
                'Kegiatan: ' . $event->judul,
                'Penyelenggara: ' . $event->organizer->nama_organisasi,
                'Ringkasan: ' . $hasilConfig['ringkasan'],
            ]);

            $hasil = Report::updateOrCreate(
                ['event_id' => $event->id, 'jenis' => 'hasil_program'],
                [
                    'metode_pelaporan' => 'dokumen',
                    'ringkasan' => $hasilConfig['ringkasan'],
                    'berkas_laporan' => $pdfPath,
                    'berkas_laporan_nama' => $hasilConfig['pdf_name'],
                    'berkas_laporan_ukuran' => Storage::disk('local')->size($pdfPath),
                    'status' => 'Diterima',
                    'status_verifikasi_admin' => 'Disetujui',
                    'catatan_admin' => 'Dokumen LPJ resmi lengkap dengan data evaluasi dampak.',
                    'verified_by' => $admin->id,
                    'verified_at' => $verifiedAt->copy()->addDays(4),
                    'tanggal_kirim' => $verifiedAt->copy()->addDays(4),
                ]
            );
        } else {
            $dokPath = $this->ensurePdf($hasilConfig['dok_path'], 'DOKUMENTASI HASIL PROGRAM', [
                'Kegiatan: ' . $event->judul,
                'Penyelenggara: ' . $event->organizer->nama_organisasi,
                'Lokasi: ' . $event->lokasi,
            ]);

            $hasil = Report::updateOrCreate(
                ['event_id' => $event->id, 'jenis' => 'hasil_program'],
                [
                    'metode_pelaporan' => 'form',
                    'ringkasan' => $hasilConfig['ringkasan'],
                    'capaian_hasil' => $hasilConfig['capaian_hasil'],
                    'kendala' => $hasilConfig['kendala'],
                    'berkas_dokumentasi' => $dokPath,
                    'status' => 'Diterima',
                    'status_verifikasi_admin' => 'Disetujui',
                    'catatan_admin' => 'Dokumentasi dan capaian hasil program terverifikasi lengkap.',
                    'verified_by' => $admin->id,
                    'verified_at' => $verifiedAt->copy()->addDays(4),
                    'tanggal_kirim' => $verifiedAt->copy()->addDays(4),
                ]
            );
        }

        foreach ($sponsorList as $sp) {
            ReportReview::updateOrCreate(
                ['report_id' => $keuangan->id, 'sponsor_id' => $sp->id],
                [
                    'status' => 'Diterima',
                    'catatan' => 'Laporan keuangan lengkap, akuntabel, dan seluruh bukti nota sesuai.',
                    'tanggal_tanggapan' => $verifiedAt->copy()->addDays(6),
                ]
            );
            ReportReview::updateOrCreate(
                ['report_id' => $hasil->id, 'sponsor_id' => $sp->id],
                [
                    'status' => 'Diterima',
                    'catatan' => 'Laporan hasil kegiatan sangat memuaskan dan berdampak nyata.',
                    'tanggal_tanggapan' => $verifiedAt->copy()->addDays(6),
                ]
            );
        }

        $keuangan->refreshStatusFromReviews();
        $hasil->refreshStatusFromReviews();
        $event->fresh()?->syncReportingStatus();
    }

    /**
     * Menghasilkan dokumen PDF 1.4 valid pada Storage::disk('local') bila belum ada.
     *
     * @param  array<int, string>  $lines
     */
    private function ensurePdf(string $path, string $title, array $lines): string
    {
        $disk = Storage::disk('local');
        if ($disk->exists($path)) {
            return $path;
        }

        $escape = fn (string $text): string => str_replace(
            ['\\', '(', ')'],
            ['\\\\', '\\(', '\\)'],
            preg_replace('/[^\x20-\x7E]/', ' ', $text) ?? ''
        );

        $streamLines = [
            'BT',
            '/F1 14 Tf',
            '48 760 Td',
            '(' . $escape('SPONSORA PLATFORM - ' . $title) . ') Tj',
            '/F1 10 Tf',
            '0 -28 Td',
        ];

        foreach ($lines as $line) {
            $streamLines[] = '(' . $escape($line) . ') Tj';
            $streamLines[] = '0 -18 Td';
        }

        $streamLines[] = '0 -12 Td';
        $streamLines[] = '(Dokumen Demo Resmi Terverifikasi Sistem Sponsora) Tj';
        $streamLines[] = 'ET';

        $stream = implode("\n", $streamLines);

        $objects = [
            1 => "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
            2 => "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
            3 => "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n",
            4 => "4 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n{$stream}\nendstream\nendobj\n",
            5 => "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];
        foreach ($objects as $num => $obj) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $obj;
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        foreach ($objects as $num => $_) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$num]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        $disk->put($path, $pdf);

        return $path;
    }
}
