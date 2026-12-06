<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->string('metode_pelaporan', 20)->default('form')->after('jenis');
            $table->string('berkas_laporan')->nullable()->after('berkas_dokumentasi');
            $table->string('berkas_laporan_nama')->nullable()->after('berkas_laporan');
            $table->unsignedBigInteger('berkas_laporan_ukuran')->nullable()->after('berkas_laporan_nama');
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn([
                'metode_pelaporan',
                'berkas_laporan',
                'berkas_laporan_nama',
                'berkas_laporan_ukuran',
            ]);
        });
    }
};
