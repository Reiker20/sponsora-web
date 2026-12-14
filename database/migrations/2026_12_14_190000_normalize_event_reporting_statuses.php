<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $events = DB::table('events')
            ->whereIn('status', ['Selesai', 'Dilaporkan'])
            ->get(['id', 'status']);

        foreach ($events as $event) {
            $reports = DB::table('reports')
                ->where('event_id', $event->id)
                ->get(['jenis', 'status', 'status_verifikasi_admin'])
                ->keyBy('jenis');

            $keuangan = $reports->get('keuangan');
            $hasil = $reports->get('hasil_program');

            if ($keuangan && $hasil && $keuangan->status === 'Diterima' && $hasil->status === 'Diterima') {
                $nextStatus = 'Selesai';
            } elseif (
                $keuangan && $hasil
                && in_array($keuangan->status, ['Dikirim', 'Diterima'], true)
                && in_array($hasil->status, ['Dikirim', 'Diterima'], true)
                && ($keuangan->status_verifikasi_admin ?? null) !== 'Perlu Revisi'
                && ($hasil->status_verifikasi_admin ?? null) !== 'Perlu Revisi'
            ) {
                $nextStatus = 'Dilaporkan';
            } else {
                $nextStatus = 'Terlaksana';
            }

            if ($event->status !== $nextStatus) {
                DB::table('events')
                    ->where('id', $event->id)
                    ->update(['status' => $nextStatus]);
            }
        }
    }

    public function down(): void
    {
        DB::table('events')
            ->where('status', 'Terlaksana')
            ->update(['status' => 'Selesai']);
    }
};
