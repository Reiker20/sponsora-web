<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrganizerController;
use App\Http\Controllers\SponsorController;
use App\Http\Controllers\ProgressController;
use Illuminate\Support\Facades\Route;

// ---------- Publik ----------
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/event', [EventController::class, 'index'])->name('events.index');
Route::get('/event/{event}', [EventController::class, 'show'])->name('events.show');

// ---------- Tamu ----------
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login']);
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register']);
    Route::get('/admin/masuk', [AuthController::class, 'showAdminLogin'])->name('admin.login');
    Route::post('/admin/masuk', [AuthController::class, 'adminLogin']);
});

// ---------- Semua pengguna login ----------
Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifikasi');
    Route::get('/berkas/{jenis}/{id}', [FileController::class, 'show'])->name('files.show');
    Route::get('/progres/{event}', [ProgressController::class, 'show'])->name('progress.show');
});

// ---------- Organizer ----------
Route::middleware(['auth', 'role:organizer'])->prefix('organizer')->name('organizer.')->group(function () {
    Route::get('/dashboard', [OrganizerController::class, 'dashboard'])->name('dashboard');
    Route::get('/profil', [OrganizerController::class, 'profil'])->name('profil');
    Route::put('/profil', [OrganizerController::class, 'updateProfil'])->name('profil.update');

    Route::get('/proposal', [OrganizerController::class, 'proposals'])->name('proposals');
    Route::get('/proposal/buat', [OrganizerController::class, 'create'])->name('proposals.create');
    Route::post('/proposal', [OrganizerController::class, 'store'])->name('proposals.store');
    Route::get('/proposal/{event}/ubah', [OrganizerController::class, 'edit'])->name('proposals.edit');
    Route::put('/proposal/{event}', [OrganizerController::class, 'update'])->name('proposals.update');
    Route::delete('/proposal/{event}', [OrganizerController::class, 'destroy'])->name('proposals.destroy');
    Route::post('/proposal/{event}/ajukan', [OrganizerController::class, 'ajukan'])->name('proposals.ajukan');
    Route::post('/proposal/{event}/selesai', [OrganizerController::class, 'selesai'])->name('proposals.selesai');

    Route::get('/komitmen', [OrganizerController::class, 'komitmen'])->name('komitmen');
    // Route::post('/komitmen/{commitment}/keputusan', [OrganizerController::class, 'keputusan'])->name('komitmen.keputusan');
    Route::post('/komitmen/{commitment}/terima', [OrganizerController::class, 'terima'])->name('komitmen.terima');
    Route::post('/komitmen/{commitment}/validasi', [OrganizerController::class, 'validasiDonasi'])->name('komitmen.validasi');
    Route::get('/riwayat', [OrganizerController::class, 'riwayat'])->name('riwayat');

    Route::get('/laporan', [OrganizerController::class, 'laporanIndex'])->name('laporan.index');
    Route::get('/laporan/{event}', [OrganizerController::class, 'laporanShow'])->name('laporan.show');
    Route::post('/laporan/{event}/keuangan', [OrganizerController::class, 'simpanKeuangan'])->name('laporan.keuangan');
    Route::post('/laporan/{event}/hasil', [OrganizerController::class, 'simpanHasil'])->name('laporan.hasil');
});

// ---------- Sponsor ----------
Route::middleware(['auth', 'role:sponsor'])->prefix('sponsor')->name('sponsor.')->group(function () {
    Route::get('/dashboard', [SponsorController::class, 'dashboard'])->name('dashboard');
    Route::get('/riwayat', [SponsorController::class, 'riwayat'])->name('riwayat');
    Route::get('/profil', [SponsorController::class, 'profil'])->name('profil');
    Route::put('/profil', [SponsorController::class, 'updateProfil'])->name('profil.update');

    Route::post('/event/{event}/komitmen', [SponsorController::class, 'storeCommitment'])->name('komitmen.store');
    // Route::post('/komitmen/{commitment}/ajukan-ulang', [SponsorController::class, 'resubmit'])->name('komitmen.resubmit');

    Route::post('/komitmen/{commitment}/bukti-pembayaran', [SponsorController::class, 'unggahBukti'])->name('komitmen.bukti');

    Route::get('/laporan', [SponsorController::class, 'laporanIndex'])->name('laporan.index');
    Route::get('/laporan/{event}', [SponsorController::class, 'laporanShow'])->name('laporan.show');
    Route::get('/laporan/{event}/download', [SponsorController::class, 'laporanDownload'])->name('laporan.download');
    Route::post('/laporan/{report}/tanggapi', [SponsorController::class, 'tanggapi'])->name('laporan.tanggapi');
    // SCRUM-73: unggah bukti transfer
    Route::get('/komitmen/{commitment}/pembayaran', [SponsorController::class, 'pembayaran'])->name('pembayaran');
    Route::post('/komitmen/{commitment}/pembayaran', [SponsorController::class, 'kirimBukti'])->name('pembayaran.store');

    // Inbox & Invoice Sponsor
    Route::get('/inbox', [SponsorController::class, 'inbox'])->name('inbox');
    Route::get('/inbox/{commitment}', [SponsorController::class, 'inboxShow'])->name('inbox.show');
    Route::get('/inbox/{commitment}/download', [SponsorController::class, 'invoiceDownload'])->name('inbox.download');
});

// ---------- Admin ----------
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/akun', [AdminController::class, 'akun'])->name('akun');
    Route::post('/akun/{user}', [AdminController::class, 'akunVerifikasi'])->name('akun.verifikasi');
    Route::get('/proposal', [AdminController::class, 'proposals'])->name('proposal');
    Route::get('/proposal/{event}', [AdminController::class, 'proposalShow'])->name('proposal.show');
    Route::post('/proposal/{event}', [AdminController::class, 'proposalVerifikasi'])->name('proposal.verifikasi');
    Route::get('/kegiatan', [AdminController::class, 'kegiatan'])->name('kegiatan');
    Route::delete('/kegiatan/{event}', [AdminController::class, 'kegiatanDestroy'])->name('kegiatan.destroy');
    Route::get('/komitmen', [AdminController::class, 'komitmen'])->name('komitmen');
    Route::get('/pelaporan', [AdminController::class, 'pelaporan'])->name('pelaporan');
    Route::get('/pelaporan/{event}', [AdminController::class, 'pelaporanShow'])->name('pelaporan.show');
    // SCRUM-76: verifikasi nota & rincian penggunaan dana per pos
    Route::post('/pelaporan/{event}/item/{item}', [AdminController::class, 'pelaporanVerifikasiItem'])->name('pelaporan.item');
    Route::post('/pelaporan/{event}/verifikasi/{report}', [AdminController::class, 'pelaporanVerifikasi'])->name('pelaporan.verifikasi');

    // SCRUM-81: rekening tujuan transfer
    Route::get('/rekening', [AdminController::class, 'rekening'])->name('rekening');
    Route::post('/rekening', [AdminController::class, 'rekeningStore'])->name('rekening.store');
    Route::put('/rekening/{rekening}', [AdminController::class, 'rekeningUpdate'])->name('rekening.update');
    Route::post('/rekening/{rekening}/status', [AdminController::class, 'rekeningToggle'])->name('rekening.toggle');
    Route::delete('/rekening/{rekening}', [AdminController::class, 'rekeningDestroy'])->name('rekening.destroy');

    // SCRUM-74 & Escrow Disbursement: verifikasi dana masuk & penyaluran ke Organizer
    Route::get('/pembayaran', [AdminController::class, 'pembayaran'])->name('pembayaran');
    Route::post('/pembayaran/{payment}', [AdminController::class, 'pembayaranVerifikasi'])->name('pembayaran.verifikasi');
    Route::post('/pembayaran/{payment}/salurkan', [AdminController::class, 'pembayaranSalurkan'])->name('pembayaran.salurkan');
});