<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Supplier;
use App\Support\NamaNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SaranController extends Controller
{
    /**
     * Saran barang untuk combobox barang masuk.
     * Hanya barang aktif dan non-jasa yang boleh muncul.
     */
    public function barang(Request $request): JsonResponse
    {
        $cari = trim((string) $request->query('q', ''));

        $query = Barang::with(['kategori', 'supplierTerakhir'])
            ->where('is_aktif', true)
            ->where('is_jasa', false);

        if ($cari !== '') {
            $normal = NamaNormalizer::normalisasi($cari);

            $query->where(function ($sub) use ($cari, $normal) {
                $sub->where('nama_normal', 'like', '%'.$normal.'%')
                    ->orWhere('nama_barang', 'like', '%'.$cari.'%')
                    ->orWhere('kode_barang', 'like', '%'.$cari.'%')
                    ->orWhere('barcode', 'like', '%'.$cari.'%');
            });
        }

        $barangs = $query->orderBy('nama_barang')->limit(20)->get();

        return response()->json([
            'status' => 'berhasil',
            'data' => $barangs->map(fn (Barang $barang) => [
                'id' => $barang->id,
                'kode_barang' => $barang->kode_barang,
                'barcode' => $barang->barcode,
                'nama_barang' => $barang->nama_barang,
                'satuan' => $barang->satuan,
                'harga_beli' => (int) $barang->harga_beli,
                'harga_jual' => (int) $barang->harga_jual,
                'stok' => (int) $barang->stok,
                'stok_minimum' => (int) $barang->stok_minimum,
                'kategori' => $barang->kategori?->nama_kategori,
                'foto_url' => $barang->foto_url,
                'ikon' => $barang->ikon_kategori,
                'supplier_terakhir_id' => $barang->supplier_terakhir_id,
                'supplier_terakhir' => $barang->supplierTerakhir?->nama_supplier,
            ])->values(),
        ]);
    }

    /**
     * Saran supplier untuk combobox barang masuk.
     */
    public function supplier(Request $request): JsonResponse
    {
        $cari = trim((string) $request->query('q', ''));

        $query = Supplier::query();

        if ($cari !== '') {
            $normal = NamaNormalizer::normalisasi($cari);

            $query->where(function ($sub) use ($cari, $normal) {
                $sub->where('nama_normal', 'like', '%'.$normal.'%')
                    ->orWhere('nama_supplier', 'like', '%'.$cari.'%')
                    ->orWhere('telepon', 'like', '%'.$cari.'%');
            });
        }

        $suppliers = $query->orderBy('nama_supplier')->limit(20)->get();

        return response()->json([
            'status' => 'berhasil',
            'data' => $suppliers->map(fn (Supplier $supplier) => [
                'id' => $supplier->id,
                'nama_supplier' => $supplier->nama_supplier,
                'telepon' => $supplier->telepon,
                'alamat' => $supplier->alamat,
            ])->values(),
        ]);
    }
}
