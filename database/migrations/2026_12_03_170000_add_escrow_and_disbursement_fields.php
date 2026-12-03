<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->string('nomor_rekening', 30)->nullable()->change();
            if (! Schema::hasColumn('bank_accounts', 'qris_image')) {
                $table->string('qris_image')->nullable()->after('atas_nama');
            }
        });

        Schema::table('payments', function (Blueprint $table) {
            if (! Schema::hasColumn('payments', 'nominal_tervalidasi')) {
                $table->unsignedBigInteger('nominal_tervalidasi')->nullable()->after('nominal_transfer');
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
            if (! Schema::hasColumn('commitments', 'validated_by')) {
                $table->foreignId('validated_by')->nullable()->after('tanggal_validasi')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('commitments', 'catatan_admin')) {
                $table->text('catatan_admin')->nullable()->after('validated_by');
            }
            if (! Schema::hasColumn('commitments', 'status_penyaluran')) {
                $table->string('status_penyaluran', 30)->default('Belum Siap')->after('catatan_admin');
            }
            if (! Schema::hasColumn('commitments', 'nominal_disalurkan')) {
                $table->unsignedBigInteger('nominal_disalurkan')->nullable()->after('status_penyaluran');
            }
            if (! Schema::hasColumn('commitments', 'rekening_penyaluran')) {
                $table->string('rekening_penyaluran')->nullable()->after('nominal_disalurkan');
            }
            if (! Schema::hasColumn('commitments', 'bukti_penyaluran')) {
                $table->string('bukti_penyaluran')->nullable()->after('rekening_penyaluran');
            }
            if (! Schema::hasColumn('commitments', 'tanggal_penyaluran')) {
                $table->timestamp('tanggal_penyaluran')->nullable()->after('bukti_penyaluran');
            }
            if (! Schema::hasColumn('commitments', 'disalurkan_oleh')) {
                $table->foreignId('disalurkan_oleh')->nullable()->after('tanggal_penyaluran')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('commitments', 'catatan_penyaluran')) {
                $table->text('catatan_penyaluran')->nullable()->after('disalurkan_oleh');
            }
        });
    }

    public function down(): void
    {
        Schema::table('commitments', function (Blueprint $table) {
            if (Schema::hasColumn('commitments', 'disalurkan_oleh')) {
                $table->dropConstrainedForeignId('disalurkan_oleh');
            }
            if (Schema::hasColumn('commitments', 'validated_by')) {
                $table->dropConstrainedForeignId('validated_by');
            }
            $cols = array_filter([
                'catatan_admin', 'status_penyaluran', 'nominal_disalurkan',
                'rekening_penyaluran', 'bukti_penyaluran', 'tanggal_penyaluran', 'catatan_penyaluran',
            ], fn ($col) => Schema::hasColumn('commitments', $col));

            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'nominal_tervalidasi')) {
                $table->dropColumn('nominal_tervalidasi');
            }
        });

        Schema::table('bank_accounts', function (Blueprint $table) {
            if (Schema::hasColumn('bank_accounts', 'qris_image')) {
                $table->dropColumn('qris_image');
            }
        });
    }
};
