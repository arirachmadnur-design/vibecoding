<?php

use App\Support\NamaNormalizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->string('nama_normal')->nullable();
            $table->boolean('is_jasa')->default(false);
            $table->foreignId('supplier_terakhir_id')
                ->nullable()
                ->constrained('supplier')
                ->nullOnDelete();
        });

        $used = [];

        DB::table('barang')->orderBy('id')->get(['id', 'nama_barang'])->each(function ($row) use (&$used) {
            $base = NamaNormalizer::normalisasi($row->nama_barang);

            if ($base === '') {
                $base = 'barang-'.$row->id;
            }

            $normal = $base;
            $urut = 2;

            while (isset($used[$normal])) {
                $normal = $base.'-'.$urut;
                $urut++;
            }

            $used[$normal] = true;

            DB::table('barang')->where('id', $row->id)->update(['nama_normal' => $normal]);
        });

        Schema::table('barang', function (Blueprint $table) {
            $table->unique('nama_normal');
        });
    }

    public function down(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->dropUnique(['nama_normal']);
            $table->dropConstrainedForeignId('supplier_terakhir_id');
            $table->dropColumn(['nama_normal', 'is_jasa']);
        });
    }
};
