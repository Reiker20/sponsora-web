<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            if (! Schema::hasColumn('events', 'nama_bank')) {
                $table->string('nama_bank', 60)->nullable()->after('cover');
            }
            if (! Schema::hasColumn('events', 'nomor_rekening')) {
                $table->string('nomor_rekening', 40)->nullable()->after('nama_bank');
            }
            if (! Schema::hasColumn('events', 'atas_nama_rekening')) {
                $table->string('atas_nama_rekening', 100)->nullable()->after('nomor_rekening');
            }
            if (! Schema::hasColumn('events', 'qris_image')) {
                $table->string('qris_image')->nullable()->after('atas_nama_rekening');
            }
        });

        Schema::table('commitments', function (Blueprint $table) {
            if (! Schema::hasColumn('commitments', 'status_pembayaran')) {
                $table->string('status_pembayaran', 30)->default('Belum Dibayar')->after('status');
            }
            if (! Schema::hasColumn('commitments', 'bukti_pembayaran')) {
                $table->string('bukti_pembayaran')->nullable()->after('status_pembayaran');
            }
            if (! Schema::hasColumn('commitments', 'catatan_pembayaran')) {
                $table->text('catatan_pembayaran')->nullable()->after('bukti_pembayaran');
            }
            if (! Schema::hasColumn('commitments', 'tanggal_bukti')) {
                $table->timestamp('tanggal_bukti')->nullable()->after('catatan_pembayaran');
            }
        });

        Schema::table('commitments', function (Blueprint $table) {
            if (! Schema::hasColumn('commitments', 'nominal_klaim')) {
                $table->unsignedBigInteger('nominal_klaim')->nullable()->after('nominal');
            }
            if (! Schema::hasColumn('commitments', 'nominal_tervalidasi')) {
                $table->unsignedBigInteger('nominal_tervalidasi')->nullable()->after('nominal_klaim');
            }
            if (! Schema::hasColumn('commitments', 'nomor_invoice')) {
                $table->string('nomor_invoice', 50)->nullable()->unique()->after('tanggal_bukti');
            }
            if (! Schema::hasColumn('commitments', 'tanggal_validasi')) {
                $table->timestamp('tanggal_validasi')->nullable()->after('nomor_invoice');
            }
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $cols = array_filter(
                ['nama_bank', 'nomor_rekening', 'atas_nama_rekening', 'qris_image'],
                fn ($col) => Schema::hasColumn('events', $col)
            );
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('commitments', function (Blueprint $table) {
            if (Schema::hasColumn('commitments', 'nomor_invoice')) {
                $table->dropUnique(['nomor_invoice']);
            }
            $cols = array_filter(
                ['nominal_klaim', 'nominal_tervalidasi', 'nomor_invoice', 'tanggal_validasi'],
                fn ($col) => Schema::hasColumn('commitments', $col)
            );
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
