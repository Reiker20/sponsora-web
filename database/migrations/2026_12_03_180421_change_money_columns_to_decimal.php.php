<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $columns = [
        'events'      => ['target_dana' => false],
        'commitments' => [
            'nominal' => false, 'nominal_usulan' => true, 'nominal_klaim' => true,
            'nominal_tervalidasi' => true, 'nominal_disalurkan' => true,
        ],
        'payments'     => ['nominal_transfer' => false, 'nominal_tervalidasi' => true],
        'report_items' => ['nominal' => false],
    ];

    public function up(): void
    {
        foreach ($this->columns as $table => $cols) {
            Schema::table($table, function (Blueprint $t) use ($table, $cols) {
                foreach ($cols as $col => $nullable) {
                    if (Schema::hasColumn($table, $col)) {
                        $c = $t->decimal($col, 15, 2);
                        $nullable ? $c->nullable()->change() : $c->default(0)->change();
                    }
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->columns as $table => $cols) {
            Schema::table($table, function (Blueprint $t) use ($table, $cols) {
                foreach ($cols as $col => $nullable) {
                    if (Schema::hasColumn($table, $col)) {
                        $c = $t->unsignedBigInteger($col);
                        $nullable ? $c->nullable()->change() : $c->change();
                    }
                }
            });
        }
    }
};