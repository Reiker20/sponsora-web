<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->string('status', 30)->default('Draft')->change();
            $table->string('status_verifikasi_admin', 20)->nullable()->after('status');
            $table->text('catatan_admin')->nullable()->after('status_verifikasi_admin');
            $table->foreignId('verified_by')->nullable()->after('catatan_admin')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn([
                'status_verifikasi_admin',
                'catatan_admin',
                'verified_at',
            ]);
            $table->string('status', 20)->default('Draft')->change();
        });
    }
};
