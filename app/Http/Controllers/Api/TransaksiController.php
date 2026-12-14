<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransaksiResource;
use App\Models\Transaksi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransaksiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Transaksi::with('user')->orderByDesc('created_at');

        if ($request->user()->role === 'kasir') {
            $query->where('user_id', $request->user()->id);
        }

        if ($request->filled('tanggal_awal')) {
            $query->where('tanggal', '>=', $request->date('tanggal_awal'));
        }

        if ($request->filled('tanggal_akhir')) {
            $query->where('tanggal', '<=', $request->date('tanggal_akhir'));
        }

        if ($request->filled('sumber')) {
            $query->where('sumber', $request->string('sumber'));
        }

        if ($request->filled('metode_pembayaran')) {
            $query->where('metode_pembayaran', $request->string('metode_pembayaran'));
        }

        $transaksis = $query->paginate(20)->withQueryString();

        return response()->json([
            'status' => 'berhasil',
            'data' => TransaksiResource::collection($transaksis->items())->resolve(),
            'meta' => [
                'current_page' => $transaksis->currentPage(),
                'last_page' => $transaksis->lastPage(),
                'per_page' => $transaksis->perPage(),
                'total' => $transaksis->total(),
            ],
            'filters' => [
                'sumber' => $request->filled('sumber') ? $request->string('sumber') : null,
                'metode_pembayaran' => $request->filled('metode_pembayaran') ? $request->string('metode_pembayaran') : null,
            ],
        ]);
    }

    public function show(Request $request, string $no_transaksi): JsonResponse
    {
        $transaksi = Transaksi::with(['user', 'detailTransaksi.barang'])
            ->where('no_transaksi', $no_transaksi)
            ->firstOrFail();

        if ($request->user()->role === 'kasir' && $transaksi->user_id !== $request->user()->id) {
            return response()->json([
                'status' => 'gagal',
                'pesan' => 'Anda tidak memiliki akses ke transaksi ini.',
            ], 403);
        }

        return response()->json([
            'status' => 'berhasil',
            'data' => (new TransaksiResource($transaksi))->resolve(),
        ]);
    }
}
