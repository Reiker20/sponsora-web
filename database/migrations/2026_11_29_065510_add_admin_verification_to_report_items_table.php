<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** SCRUM-76: Admin memverifikasi nota & rincian penggunaan dana per pos pengeluaran. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('report_items', function (Blueprint $table) {
            // Belum Diperiksa | Valid | Kurang Bukti | Perlu Revisi (selaras dengan tanggapan Sponsor)
            $table->string('status_admin', 30)->default('Belum Diperiksa')->after('bukti_berkas');
            $table->text('catatan_admin')->nullable()->after('status_admin');
            $table->foreignId('diperiksa_oleh')->nullable()->after('catatan_admin')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('tanggal_diperiksa')->nullable()->after('diperiksa_oleh');
        });
    }

    public function down(): void
    {
        Schema::table('report_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diperiksa_oleh');
            $table->dropColumn(['status_admin', 'catatan_admin', 'tanggal_diperiksa']);
        });
    }
};