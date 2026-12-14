<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MutasiStok;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MutasiStokController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        if ($request->user()->role !== 'admin') {
            return response()->json([
                'status' => 'gagal',
                'pesan' => 'Anda tidak memiliki akses ke mutasi stok.',
            ], 403);
        }

        $query = MutasiStok::with(['barang', 'user'])->orderByDesc('created_at');

        if ($request->filled('barang_id')) {
            $query->where('barang_id', $request->integer('barang_id'));
        }

        if ($request->filled('tipe')) {
            $query->where('tipe', $request->string('tipe'));
        }

        $mutasis = $query->paginate(50)->withQueryString();

        return response()->json([
            'status' => 'berhasil',
            'data' => collect($mutasis->items())->map(fn (MutasiStok $m) => [
                'id' => $m->id,
                'barang_id' => $m->barang_id,
                'nama_barang' => $m->barang?->nama_barang,
                'tipe' => $m->tipe,
                'jumlah' => (int) $m->jumlah,
                'stok_sebelum' => (int) $m->stok_sebelum,
                'stok_sesudah' => (int) $m->stok_sesudah,
                'referensi_tipe' => $m->referensi_tipe,
                'referensi_id' => $m->referensi_id,
                'user' => $m->user?->name,
                'keterangan' => $m->keterangan,
                'waktu' => $m->created_at?->toIso8601String(),
            ])->values(),
            'meta' => [
                'current_page' => $mutasis->currentPage(),
                'last_page' => $mutasis->lastPage(),
                'total' => $mutasis->total(),
            ],
        ]);
    }
}
