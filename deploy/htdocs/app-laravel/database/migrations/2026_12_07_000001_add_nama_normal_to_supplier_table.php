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
        Schema::table('supplier', function (Blueprint $table) {
            $table->string('nama_normal')->nullable();
        });

        $used = [];

        DB::table('supplier')->orderBy('id')->get(['id', 'nama_supplier'])->each(function ($row) use (&$used) {
            $base = NamaNormalizer::normalisasi($row->nama_supplier);

            if ($base === '') {
                $base = 'supplier-'.$row->id;
            }

            $normal = $base;
            $urut = 2;

            while (isset($used[$normal])) {
                $normal = $base.'-'.$urut;
                $urut++;
            }

            $used[$normal] = true;

            DB::table('supplier')->where('id', $row->id)->update(['nama_normal' => $normal]);
        });

        Schema::table('supplier', function (Blueprint $table) {
            $table->unique('nama_normal');
        });
    }

    public function down(): void
    {
        Schema::table('supplier', function (Blueprint $table) {
            $table->dropUnique(['nama_normal']);
            $table->dropColumn('nama_normal');
        });
    }
};
