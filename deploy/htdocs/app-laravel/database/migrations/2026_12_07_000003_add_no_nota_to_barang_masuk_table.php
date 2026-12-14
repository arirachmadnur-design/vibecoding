<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barang_masuk', function (Blueprint $table) {
            $table->string('no_nota')->nullable();
            $table->string('no_faktur_supplier')->nullable();
            $table->index('no_nota');
        });

        $counter = [];

        DB::table('barang_masuk')
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get(['id', 'tanggal'])
            ->each(function ($row) use (&$counter) {
                $tanggal = $row->tanggal
                    ? Carbon::parse($row->tanggal)->format('Ymd')
                    : now()->format('Ymd');

                $counter[$tanggal] = ($counter[$tanggal] ?? 0) + 1;

                $noNota = 'BM-'.$tanggal.'-'.str_pad((string) $counter[$tanggal], 4, '0', STR_PAD_LEFT);

                DB::table('barang_masuk')->where('id', $row->id)->update(['no_nota' => $noNota]);
            });
    }

    public function down(): void
    {
        Schema::table('barang_masuk', function (Blueprint $table) {
            $table->dropIndex(['no_nota']);
            $table->dropColumn(['no_nota', 'no_faktur_supplier']);
        });
    }
};
