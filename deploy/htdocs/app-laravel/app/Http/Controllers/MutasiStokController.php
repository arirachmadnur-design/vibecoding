<?php

namespace App\Http\Controllers;

use App\Models\MutasiStok;
use Illuminate\Http\Request;

class MutasiStokController extends Controller
{
    public function index(Request $request)
    {
        $query = MutasiStok::with(['barang', 'user']);

        if ($request->barang_id) {
            $query->where('barang_id', $request->barang_id);
        }

        if ($request->tipe) {
            $query->where('tipe', $request->tipe);
        }

        if ($request->tanggal_awal) {
            $query->whereDate('created_at', '>=', $request->tanggal_awal);
        }

        if ($request->tanggal_akhir) {
            $query->whereDate('created_at', '<=', $request->tanggal_akhir);
        }

        $mutasis = $query->orderBy('created_at', 'desc')->get();

        return view('mutasi-stok.index', compact('mutasis'));
    }
}