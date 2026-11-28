# Sponsora

**Satu ruang untuk dampak nyata.** Sponsora adalah platform web yang mempertemukan penyelenggara kegiatan sosial (HIMA/UKM, komunitas, NGO/NPO) dengan perusahaan yang ingin menyalurkan dana CSR secara mudah, aman, dan transparan.

- **Tema:** SDG 17, Kemitraan untuk Mencapai Tujuan (*Partnerships for the Goals*)
- **Mata kuliah:** Proyek Perangkat Lunak (PPL), Kelompok 6
- **Metode pengembangan:** Agile Scrum (backlog dan sprint dikelola di Jira)

---

## Latar Belakang

Penyelenggara kegiatan sosial sering kesulitan mencari dana, sementara perusahaan punya anggaran CSR yang perlu disalurkan ke kegiatan yang kredibel. Belum ada tempat yang menyatukan keduanya dengan proses yang terverifikasi dan terdokumentasi. Sponsora menjawabnya dengan alur lengkap: publikasi proposal terverifikasi, pendanaan oleh sponsor, validasi dana, sampai laporan pertanggungjawaban.

## Fitur Utama

### Organizer (penyelenggara kegiatan)
- Mengelola profil organisasi dan dokumen legalitas.
- Membuat, mengubah, dan mengajukan proposal event untuk diverifikasi (lengkap dengan rekening bank atau QRIS tujuan donasi).
- Melihat komitmen masuk dari sponsor, memeriksa bukti transfer, lalu memvalidasi nominal yang benar-benar diterima. Invoice terbit otomatis setelah divalidasi.
- Menandai event selesai, lalu menyusun **laporan keuangan** (rincian pengeluaran beserta nota) dan **laporan hasil program** (ringkasan, capaian dan dampak, kendala, dokumentasi).
- Menerima catatan revisi dari sponsor dan mengirim ulang laporan.

### Sponsor (perusahaan)
- Menjelajahi katalog event terverifikasi dengan pencarian dan filter kategori serta kebutuhan dana.
- Melihat detail event, progres dana, benefit, dan organizer.
- Mendanai event lewat pop-up tiga langkah: nominal, metode pembayaran milik organizer, dan unggah bukti transfer.
- Memantau status komitmen di dashboard, mengunduh invoice PDF, dan melihat riwayat kemitraan.
- Memeriksa laporan keuangan dan hasil program, lalu memberi tanggapan (diterima atau perlu revisi, termasuk penilaian per item nota).

### Admin
- Memverifikasi akun Organizer dan Sponsor beserta dokumen legalitasnya.
- Memverifikasi proposal sebelum tayang di katalog (setujui atau tolak dengan catatan).
- Memantau seluruh kegiatan, komitmen dana, dan kepatuhan pelaporan (belum lengkap atau terlambat).

### Fitur lintas peran
- Notifikasi status (lonceng dengan penanda belum dibaca) untuk setiap perubahan proposal, komitmen, akun, dan laporan.
- Berkas privat (legalitas, bukti transfer, nota, dokumentasi) hanya bisa dibuka oleh pihak yang berhak.

## Alur Utama

```
Organizer buat proposal + rekening/QRIS
        ↓ ajukan
Admin verifikasi proposal  ──► tayang di katalog
        ↓
Sponsor danai event (nominal → metode pembayaran → unggah bukti transfer)
        ↓
Organizer validasi bukti & nominal  ──► invoice terbit otomatis, dana terkumpul bertambah
        ↓
Event selesai  ──► batas pelaporan 14 hari
        ↓
Organizer kirim laporan keuangan + laporan hasil program
        ↓
Sponsor menanggapi (diterima / perlu revisi)  ──► status event: Dilaporkan
```

**Status event:** Draft → Menunggu Verifikasi → Terverifikasi (atau Perlu Revisi) → Selesai → Dilaporkan.

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | PHP 8.2+, Laravel 12 |
| Database | MySQL (pengembangan tim) atau SQLite |
| Frontend | Blade, Tailwind CSS (CDN), Alpine.js (CDN), font Poppins |
| Pengujian | PHPUnit 11 (`php artisan test`) |
| Penyimpanan berkas | Disk lokal Laravel (privat) dan disk `public` untuk gambar sampul/QRIS |

> Tampilan memakai Tailwind dan Alpine dari CDN, jadi **butuh koneksi internet** saat aplikasi dibuka. Tidak perlu `npm run dev`.

## Prasyarat

- PHP 8.2 atau lebih baru (ekstensi `pdo_mysql` atau `pdo_sqlite`, `mbstring`, `fileinfo`, `gd` aktif)
- Composer
- MySQL (misalnya lewat XAMPP) atau SQLite
- Git

## Struktur Direktori (ringkas)

```
app/
  Http/Controllers/   AdminController, OrganizerController, SponsorController,
                      EventController, AuthController, FileController, NotificationController
  Models/             User, OrganizerProfile, SponsorProfile, Event, Commitment,
                      Report, ReportItem, ReportReview, Notifikasi, ...
database/
  migrations/         skema tabel
  seeders/            admin, kategori, dan data contoh
resources/views/      admin/, organizer/, sponsor/, events/, layouts/, components/, partials/
routes/web.php        seluruh route (publik, organizer, sponsor, admin)
tests/Feature/        pengujian fitur
document/             PRD, desain sistem, rincian task, dan matriks test case
```

## Tim Pengembang

Kelompok 6, Proyek Perangkat Lunak.

| Nama | Peran |
|---|---|
| Mas Moh Abdulloh Al Wahabi | Product Owner dan Developer |
| Reika Elvaretta Putri Utomo | Scrum Master dan Developer |
| Ahfiya Zukhrotunnabila | Developer |
| Agus Permana | Developer |