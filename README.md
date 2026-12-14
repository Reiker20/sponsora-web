# Sponsora

**Satu ruang untuk dampak nyata.**

Sponsora adalah platform web *marketplace* kemitraan sponsorship dan penyaluran *Corporate Social Responsibility* (CSR) yang mempertemukan penyelenggara kegiatan sosial (**Organizer**: HIMA/UKM, komunitas, NGO/NPO) dengan perusahaan mitra (**Sponsor**) melalui mekanisme **Rekening Bersama (*Platform Escrow*)**, **verifikasi dua arah**, serta **pelaporan pertanggungjawaban satu pintu** yang transparan dan akuntabel.

<p align="left">
  <img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.2+" />
  <img src="https://img.shields.io/badge/Laravel-12-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 12" />
  <img src="https://img.shields.io/badge/Tailwind_CSS-CDN-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white" alt="Tailwind CSS" />
  <img src="https://img.shields.io/badge/Alpine.js-CDN-8BC0D0?style=flat-square&logo=alpinedotjs&logoColor=black" alt="Alpine.js" />
  <img src="https://img.shields.io/badge/PDF-DomPDF_3.1-D93025?style=flat-square&logo=adobeacrobatreader&logoColor=white" alt="DomPDF 3.1" />
  <img src="https://img.shields.io/badge/PHPUnit_11-135_Passing-16A34A?style=flat-square&logo=phpunit&logoColor=white" alt="PHPUnit 135 Passing" />
  <img src="https://img.shields.io/badge/SDG_17-Partnerships_for_the_Goals-19486A?style=flat-square" alt="SDG 17" />
</p>

- **Tema:** SDG 17 — Kemitraan untuk Mencapai Tujuan (*Partnerships for the Goals*)
- **Mata Kuliah:** Proyek Perangkat Lunak (PPL) — Kelompok 6
- **Metode Pengembangan:** Agile Scrum

---

## Daftar Isi

1. [Latar Belakang & Pilar Utama](#latar-belakang--pilar-utama)
2. [Fitur Utama per Peran](#fitur-utama-per-peran)
3. [Alur Bisnis & Siklus Hidup Status](#alur-bisnis--siklus-hidup-status)
4. [Teknologi yang Digunakan](#teknologi-yang-digunakan)
5. [Prasyarat & Panduan Instalasi](#prasyarat--panduan-instalasi)
6. [Akun Demo Siap Uji](#akun-demo-siap-uji)
7. [Pengujian Otomatis](#pengujian-otomatis)
8. [Struktur Direktori Proyek](#struktur-direktori-proyek)
9. [Dokumentasi Rekayasa Perangkat Lunak](#dokumentasi-rekayasa-perangkat-lunak)
10. [Tim Pengembang](#tim-pengembang)

---

## Latar Belakang & Pilar Utama

Penyelenggara kegiatan sosial kerap menghadapi proses pencarian sponsor yang terfragmentasi dan lambat, sementara perusahaan pemilik anggaran CSR membutuhkan kanal penyaluran yang kredibel, terukur, dan terdokumentasi dengan baik. Sponsora menjembatani keduanya melalui **4 pilar utama**:

1. **Verifikasi Kredibilitas Dua Arah (*Two-Way Screening*):** Admin memeriksa identitas dan dokumen legalitas akun Organizer maupun Sponsor serta kelayakan setiap proposal kegiatan sebelum dipublikasikan ke katalog.
2. **Rekening Bersama (*Platform Escrow*) & Invoice Otomatis:** Dana sponsor disalurkan melalui rekening/QRIS resmi platform Sponsora, diverifikasi mutasinya oleh Admin (termasuk mekanisme koreksi nominal anti-fraud), diterbitkan **Invoice PDF resmi** secara otomatis, lalu disalurkan (*disbursement*) ke rekening Organizer beserta bukti transfer.
3. **Transparansi Multi-Sponsor *Real-Time*:** Halaman progres terpadu (`/progres/{event}`) menampilkan porsi kontribusi tiap sponsor, status tahapan escrow, neraca penggunaan dana (*Surplus / Defisit / Seimbang*), serta linimasa pencapaian kegiatan.
4. **Pertanggungjawaban Satu Pintu (*Two-Stage Reporting Governance*):** Laporan Keuangan dan Laporan Hasil Program diperiksa terlebih dahulu oleh Admin (termasuk audit nota per pos pengeluaran) sebelum diteruskan ke seluruh Sponsor pendana untuk persetujuan akhir atau permintaan revisi.

---

## Fitur Utama per Peran

### Organizer (Penyelenggara Kegiatan)
- **Profil & Legalitas:** Mengelola informasi organisasi (`HIMA/UKM`, `NGO`, `NPO`, `Komunitas`) beserta unggahan dokumen legalitas privat.
- **Manajemen Proposal:** Membuat, mengubah, menghapus (saat `Draft` / `Perlu Revisi`), dan mengajukan proposal kegiatan lengkap dengan rekening bank dan/atau QRIS pencairan dana.
- **Pemantauan Dana & Penyaluran Escrow:** Memantau komitmen masuk, status verifikasi pembayaran oleh Admin, dana siap disalurkan, hingga bukti penyaluran ke rekening organisasi serta grafik pendanaan 6 bulan terakhir.
- **Pelaporan Pertanggungjawaban (Batas 14 Hari):** Menandai kegiatan telah **`Terlaksana`**, lalu menyusun:
  - **Laporan Keuangan Transparan:** Rincian pos pengeluaran dengan nominal presisi desimal (`decimal:2`), lampiran bukti nota per item, serta kalkulasi otomatis total pengeluaran dan sisa dana.
  - **Laporan Hasil Program:** Mendukung dua mode pelaporan — **Formulir Terstruktur** (ringkasan, capaian hasil, kendala, dokumentasi) maupun **Unggah Dokumen LPJ (PDF)**.
- **Tindak Lanjut Revisi:** Menerima catatan perbaikan spesifik dari Admin maupun Sponsor (hingga tingkat pos nota) dan mengajukan ulang laporan untuk diverifikasi kembali.

### Sponsor (Perusahaan Mitra CSR)
- **Eksplorasi Katalog Terverifikasi:** Mencari kegiatan sosial berdasarkan kata kunci serta menyaring berdasarkan kategori (`Kesehatan`, `Lingkungan`, `Pendidikan`, `Sosial`, `Olahraga`, `Kebudayaan`) dan skala target dana.
- **Pendanaan via Escrow Platform:** Memilih rekening/QRIS resmi Sponsora, mengisi nominal & catatan dukungan, mengunggah bukti transfer, serta mengunggah ulang bukti apabila ditolak Admin.
- **Inbox & Invoice Resmi PDF:** Melihat seluruh invoice donasi terverifikasi (`INV-SPO-...`) dan mengunduhnya dalam format PDF resmi (`SimpleInvoicePdf`).
- **Riwayat Kemitraan & Progres Multi-Sponsor:** Memantau seluruh rekam jejak kontribusi CSR serta melacak aliran dana dan status tanggapan antar sponsor pada kegiatan yang didanai.
- **Peninjauan & Unduh Laporan Gabungan PDF:** Mengunduh dokumen **Laporan Pertanggungjawaban Gabungan (PDF)** (`CombinedReportPdf`) serta memberikan tanggapan (`Diterima` atau `Perlu Revisi`, termasuk penilaian per item nota: `Valid`, `Kurang Bukti`, `Perlu Revisi`).

### Admin (Moderator & Pengelola Escrow)
- **Verifikasi Akun & Proposal:** Menyetujui atau menolak akun Organizer/Sponsor (disertai catatan perbaikan) serta memverifikasi proposal sebelum tayang di katalog publik.
- **Manajemen Rekening & QRIS Platform:** Mengelola daftar rekening bank dan kode QRIS resmi escrow yang aktif maupun nonaktif.
- **Verifikasi Dana Masuk & Penyaluran (*Disbursement*):** Memeriksa bukti transfer sponsor, memvalidasi atau menyesuaikan nominal aktual (`nominal_klaim` vs `nominal_tervalidasi`), menerbitkan invoice otomatis, serta menyalurkan dana ke rekening/QRIS Organizer beserta unggahan bukti penyaluran.
- **Kepatuhan Pelaporan & Audit Satu Pintu:** Memantau event yang terlaksana, antrean verifikasi laporan, pelaporan terlambat, melakukan audit nota per pos pengeluaran & rekonsiliasi porsi multi-sponsor, serta menyetujui atau mengembalikan laporan ke Organizer sebelum diteruskan ke Sponsor.

### Keamanan & Fitur Lintas Peran
- **Proteksi Berkas Privat (Anti-IDOR):** Seluruh dokumen sensitif (legalitas, bukti transfer, bukti penyaluran, nota pengeluaran, dokumentasi, dan LPJ PDF) disimpan pada disk `local` privat dan hanya dapat diakses melalui `FileController` sesuai otorisasi kepemilikan/peran.
- **Integritas Transaksi & Presisi Nominal:** Verifikasi pembayaran dilindungi `DB::transaction` dengan penguncian baris (`lockForUpdate()`), didukung middleware `NormalizeMoneyInput` dan helper `Money` untuk presisi desimal.
- **Notifikasi Internal Terpusat:** Pemberitahuan otomatis lintas peran (lonceng dengan penghitung belum dibaca) pada setiap perubahan status akun, proposal, pembayaran escrow, penyaluran, dan pelaporan.

---

## Alur Bisnis & Siklus Hidup Status

### Alur End-to-End Kemitraan & Pelaporan

```mermaid
flowchart TD
    A["Organizer buat proposal + rekening/QRIS pencairan"] --> B["Admin verifikasi proposal"]
    B -->|Perlu Revisi| A
    B -->|Disetujui| C["Event tayang di katalog publik (Terverifikasi)"]
    C --> D["Sponsor transfer ke Rekening/QRIS Escrow Admin + unggah bukti"]
    D --> E["Admin verifikasi mutasi dana & terbitkan Invoice PDF"]
    E -->|Bukti Ditolak| D
    E -->|Terverifikasi| F["Admin salurkan dana (Disbursement) ke rekening Organizer"]
    F --> G["Kegiatan berjalan & Organizer tandai Terlaksana (batas LPJ 14 hari)"]
    G --> H["Organizer ajukan Laporan Keuangan & Laporan Hasil Program"]
    H --> I["Admin audit nota & verifikasi laporan satu pintu"]
    I -->|Perlu Revisi Admin| H
    I -->|Disetujui Admin| J["Kedua laporan diteruskan ke Sponsor (Status Event: Dilaporkan)"]
    J --> K{"Tanggapan seluruh Sponsor pendana"}
    K -->|Ada yang minta Perlu Revisi| L["Status Event otomatis mundur ke Terlaksana"]
    L --> H
    K -->|Semua Sponsor menerima kedua laporan| M["Status Event: Selesai"]
```

### Siklus Status Event (7 Tahap)

```mermaid
stateDiagram-v2
    [*] --> Draft
    Draft --> Menunggu_Verifikasi : Ajukan Proposal
    Menunggu_Verifikasi --> Perlu_Revisi : Admin Minta Revisi
    Perlu_Revisi --> Menunggu_Verifikasi : Perbaiki & Ajukan Ulang
    Menunggu_Verifikasi --> Terverifikasi : Admin Setujui (Tayang di Katalog)
    Terverifikasi --> Terlaksana : Organizer Tandai Terlaksana
    Terlaksana --> Dilaporkan : Kedua Laporan Disetujui Admin (Tanpa Revisi)
    Dilaporkan --> Terlaksana : Revisi dari Sponsor/Admin atau Pengajuan Ulang
    Dilaporkan --> Selesai : Kedua Laporan Diterima Seluruh Sponsor Pendana
    Selesai --> Terlaksana : Sponsor/Admin Meminta Revisi
```

| Status Event | Makna Bisnis |
| :--- | :--- |
| **`Draft`** | Proposal sedang disusun Organizer; masih dapat diubah atau dihapus. |
| **`Menunggu Verifikasi`** | Proposal telah diajukan dan sedang menunggu peninjauan Admin. |
| **`Perlu Revisi`** | Proposal dikembalikan Admin disertai catatan perbaikan wajib. |
| **`Terverifikasi`** | Proposal tayang di katalog publik dan aktif menerima pendanaan Sponsor. |
| **`Terlaksana`** | Pelaksanaan kegiatan fisik selesai; pendanaan ditutup dan masa penyusunan/verifikasi/revisi LPJ (14 hari) berjalan. |
| **`Dilaporkan`** | Laporan Keuangan dan Laporan Hasil Program telah lolos verifikasi Admin dan sedang ditinjau Sponsor (tanpa revisi aktif). |
| **`Selesai`** | Seluruh rangkaian kegiatan dan kedua laporan pertanggungjawaban telah berstatus **`Diterima`** oleh seluruh Sponsor pendana. |

---

## Teknologi yang Digunakan

| Komponen | Teknologi |
| :--- | :--- |
| **Backend** | PHP 8.2+, Laravel 12 |
| **Database** | MySQL 8+ (pengembangan utama) atau SQLite |
| **Frontend** | Blade Template, Tailwind CSS (CDN), Alpine.js (CDN), Font Poppins |
| **Generator PDF** | `barryvdh/laravel-dompdf` (`^3.1`) & generator PDF terstruktur |
| **Penyimpanan Berkas** | Disk `local` (`storage/app/private`) untuk berkas privat & disk `public` untuk sampul/QRIS |
| **Pengujian Otomatis** | PHPUnit 11.5 (`php artisan test`) dengan SQLite `:memory:` |

> **Catatan Operasional Frontend:** Antarmuka aplikasi memuat Tailwind CSS dan Alpine.js melalui CDN sehingga **cukup menjalankan `php artisan serve`** (tidak perlu menjalankan `npm run dev` atau proses build Vite). Pastikan perangkat terhubung ke internet saat membuka aplikasi di browser agar gaya tampilan termuat sempurna.

---

## Prasyarat & Panduan Instalasi

### Prasyarat
- **PHP >= 8.2** dengan ekstensi aktif: `pdo_mysql` (atau `pdo_sqlite`), `mbstring`, `fileinfo`, `gd`, `dom`, `xml`, `openssl`
- **Composer 2+**
- **MySQL** (misalnya melalui XAMPP / Laragon) atau **SQLite**
- **Git**

### Langkah Instalasi (*Quick Start*)

1. **Clone repositori dan masuk ke direktori proyek:**
   ```bash
   git clone https://github.com/Reiker20/sponsora-web.git
   cd sponsora-web
   ```

2. **Pasang dependensi PHP:**
   ```bash
   composer install
   ```

3. **Salin file konfigurasi environment dan buat *application key*:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *(Di Windows PowerShell, gunakan `Copy-Item .env.example .env`)*

4. **Konfigurasi database di file `.env`:**

   - **Opsi A — Menggunakan MySQL (Disarankan untuk pengembangan tim):**
     Buat database kosong (misal `sponsora-web`), lalu atur `.env`:
     ```env
     DB_CONNECTION=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_DATABASE=sponsora-web
     DB_USERNAME=root
     DB_PASSWORD=
     ```

   - **Opsi B — Menggunakan SQLite (Cepat tanpa server MySQL):**
     ```env
     DB_CONNECTION=sqlite
     ```
     Pastikan file `database/database.sqlite` tersedia.

5. **Buat symbolic link storage publik:**
   ```bash
   php artisan storage:link
   ```

6. **Jalankan migrasi database dan isi data demo profesional:**
   ```bash
   php artisan migrate --seed
   ```
   *(Jika hanya ingin menambahkan dataset demo profesional ke database yang sudah terisi tanpa menghapus data lama, jalankan `php artisan db:seed --class=ProfessionalDemoSeeder` — seeder bersifat idempoten).*

7. **Jalankan server pengembangan lokal:**
   ```bash
   php artisan serve
   ```
   Buka aplikasi pada **`http://127.0.0.1:8000`**.

---

## Akun Demo Siap Uji

Setelah menjalankan seeder (`php artisan migrate --seed`), akun berikut siap digunakan untuk menguji seluruh alur lintas peran (halaman masuk umum: `/masuk`, halaman masuk khusus Admin: `/admin/masuk`):

| Peran | Email | Password | Keterangan / Skenario |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@sponsora.com` | `Admin12345!` | Administrator utama (akses penuh moderasi & escrow) |
| **Admin** | `verifikator@sponsora.com` | `Password123!` | Senior Verifikator Escrow |
| **Organizer** | `organizer@sponsora.com` | `Password123!` | Komunitas Aksi Muda (memiliki seluruh 7 status event & skenario revisi) |
| **Organizer** | `bem.its@sponsora.com` | `Password123!` | BEM Institut Teknologi Nusantara (event `Dilaporkan` multi-sponsor) |
| **Organizer** | `yayasan.hijau@sponsora.com` | `Password123!` | Yayasan Lestari Nusantara (laporan `Menunggu Verifikasi` Admin) |
| **Organizer** | `literasi.nusantara@sponsora.com` | `Password123!` | Rumah Baca & Literasi Indonesia (event `Selesai` mode LPJ PDF) |
| **Sponsor** | `sponsor@sponsora.com` | `Password123!` | PT Maju Bersama Nusantara (multi-event, invoice PDF, revisi laporan) |
| **Sponsor** | `sponsor2@sponsora.com` | `Password123!` | PT Sinergi Hijau Indonesia (termasuk skenario unggah ulang bukti ditolak) |
| **Sponsor** | `csr@banknusantara.co.id` | `Password123!` | PT Bank Nusantara Tbk (menunggu peninjauan laporan multi-sponsor) |
| **Sponsor** | `csr@energibersih.co.id` | `Password123!` | PT Energi Bersih Mandiri (komitmen escrow & laporan tuntas) |

*(Tersedia pula akun berstatus `Menunggu` seperti `karangtaruna.bali@sponsora.com` & `csr@propertihijau.co.id` serta akun `Ditolak` untuk menguji moderasi verifikasi akun Admin).*

---

## Pengujian Otomatis

Seluruh pengujian otomatis dijalankan menggunakan database SQLite in-memory (`phpunit.xml`) sehingga aman dan tidak mengubah data lokal Anda:

```bash
# Menjalankan seluruh test suite (135 pengujian, 840 assertions)
php artisan test

# Menjalankan pengujian tertentu berdasarkan nama kelas
php artisan test --filter=EventReportingStatusLifecycleTest
php artisan test --filter=EndToEndAndAntiFraudTest
```

### Cakupan Pengujian (`tests/Feature/`)
- **Siklus Status & Pelaporan:** `EventReportingStatusLifecycleTest`, `AdminPelaporanTest`, `LaporanKeuanganTest`, `LaporanHasilProgramTest`, `SponsorLaporanPdfTest`, `ProgressMultiSponsorTest`
- **Escrow, Pembayaran & Anti-Fraud:** `EndToEndAndAntiFraudTest`, `DirectDonationInvoiceTest`, `PaymentUploadTest`, `PaymentVerificationTest`, `BuktiPembayaranTest`, `BankAccountTest`
- **Proposal, Profil & Otorisasi:** `AjukanProposalVerifikasiTest`, `OrganizerProfileTest`, `SponsorRiwayatTest`, `LoginRedirectTest`

---

## Struktur Direktori Proyek

```text
sponsora-web/
├── app/
│   ├── Http/
│   │   ├── Controllers/        AdminController, AuthController, EventController,
│   │   │                       FileController, HomeController, NotificationController,
│   │   │                       OrganizerController, ProgressController, SponsorController
│   │   └── Middleware/         RoleMiddleware, NormalizeMoneyInput
│   ├── Models/                 User, OrganizerProfile, SponsorProfile, Category, Event,
│   │                           EventVerification, BankAccount, Commitment, Payment,
│   │                           Report, ReportItem, ReportReview, ReportItemReview, Notifikasi
│   └── Support/                Money, SimpleInvoicePdf, CombinedReportPdf
├── database/
│   ├── migrations/             Skema tabel & migrasi normalisasi status event
│   └── seeders/                AdminSeeder, CategorySeeder, BankAccountSeeder,
│                               DatabaseSeeder, ProfessionalDemoSeeder
├── document/                   Dokumen PRD, desain sistem, backlog, dan matriks test case
├── resources/views/
│   ├── admin/                  Panel moderasi akun, proposal, rekening, escrow, & pelaporan
│   ├── organizer/              Dashboard, proposal, komitmen masuk, riwayat, & laporan
│   ├── sponsor/                Dashboard, riwayat, pembayaran, inbox invoice, & laporan
│   ├── events/                 Katalog publik & detail event
│   ├── progress/               Layar progres pendanaan & laporan multi-sponsor
│   ├── pdf/                    Template PDF laporan pertanggungjawaban gabungan
│   ├── components/             Komponen Blade reusable (badge, stat, chart, event-card, dll.)
│   └── layouts/ & partials/    Layout panel/situs, navbar, flash, modal konfirmasi, notifikasi
├── routes/web.php              Definisi seluruh route publik, organizer, sponsor, dan admin
└── tests/                      Unit & Feature test suite (PHPUnit 11)
```

---

## Dokumentasi Rekayasa Perangkat Lunak

Dokumen perencanaan, spesifikasi kebutuhan, arsitektur, dan pengujian proyek tersedia di direktori `document/`:

| Dokumen | Deskripsi |
| :--- | :--- |
| [Product Requirements Document (PRD)](document/PRD.md) | Latar belakang, ruang lingkup MVP, kebutuhan fungsional (`FR-ORG`, `FR-SPO`, `FR-ADM`), dan aturan bisnis |
| [System & UI/UX Design Document](document/DESIGN.md) | Arsitektur sistem *Three-Tier*, perancangan basis data, dan acuan desain antarmuka |
| [Task Breakdown & Scrum Backlog](document/TASK_BREAKDOWN.md) | Rincian pemecahan backlog sprint dan pembagian tugas pengembangan |
| [Matriks Test Case Donasi & Anti-Fraud](document/TEST_CASES_DONASI_DAN_ANTI_FRAUD.md) | Skenario pengujian *end-to-end* alur escrow, invoice, penyaluran, dan ketahanan anti-fraud |

---

## Tim Pengembang

**Kelompok 6 — Mata Kuliah Proyek Perangkat Lunak (PPL)**

| Nama | Peran |
| :--- | :--- |
| Mas Moh Abdulloh Al Wahabi | Product Owner & Developer |
| Reika Elvaretta Putri Utomo | Scrum Master & Developer |
| Ahfiya Zukhrotunnabila | Developer |
| Agus Permana | Developer |
