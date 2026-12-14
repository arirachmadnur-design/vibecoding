<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BarangController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Barang::with('kategori')->where('is_aktif', true);

        if ($request->filled('cari')) {
            $cari = $request->string('cari');
            $query->where(function ($q) use ($cari) {
                $q->where('nama_barang', 'like', '%'.$cari.'%')
                    ->orWhere('kode_barang', 'like', '%'.$cari.'%')
                    ->orWhere('barcode', 'like', '%'.$cari.'%');
            });
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->integer('kategori_id'));
        }

        $barangs = $query->orderBy('nama_barang')->get();

        return response()->json([
            'status' => 'berhasil',
            'data' => $barangs->map(fn (Barang $barang) => $this->format($barang))->values(),
        ]);
    }

    public function show(Barang $barang): JsonResponse
    {
        if (! $barang->is_aktif) {
            return response()->json([
                'status' => 'gagal',
                'pesan' => 'Barang tidak aktif.',
            ], 404);
        }

        return response()->json([
            'status' => 'berhasil',
            'data' => $this->format($barang),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function format(Barang $barang): array
    {
        return [
            'id' => $barang->id,
            'kode_barang' => $barang->kode_barang,
            'barcode' => $barang->barcode,
            'nama_barang' => $barang->nama_barang,
            'kategori_id' => $barang->kategori_id,
            'kategori' => $barang->kategori?->nama_kategori,
            'satuan' => $barang->satuan,
            'harga_jual' => (int) $barang->harga_jual,
            'stok' => (int) $barang->stok,
            'stok_minimum' => (int) $barang->stok_minimum,
            'stok_menipis' => $barang->apakah_stok_menipis,
            'is_jasa' => (bool) $barang->is_jasa,
            'ikon' => $barang->ikon_kategori,
            'foto' => $barang->foto,
        ];
    }
}
