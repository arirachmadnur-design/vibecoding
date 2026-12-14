<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\MutasiStok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PenyesuaianStokController extends Controller
{
    public function index()
    {
        $barangs = Barang::where('is_aktif', true)
            ->where('is_jasa', false)
            ->orderBy('nama_barang')
            ->get();

        return view('penyesuaian-stok.index', compact('barangs'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'barang_id' => [
                'required',
                Rule::exists('barang', 'id')->where('is_jasa', false),
            ],
            'stok_baru' => 'required|integer|min:0',
            'alasan' => 'required|string',
        ]);

        DB::transaction(function () use ($request) {
            $barang = Barang::lockForUpdate()->findOrFail($request->barang_id);
            $stokSebelum = $barang->stok;
            $stokBaru = $request->stok_baru;
            $selisih = $stokBaru - $stokSebelum;

            // Update barang stock
            $barang->update(['stok' => $stokBaru]);

            // Record mutasi stok
            MutasiStok::create([
                'barang_id' => $barang->id,
                'tipe' => 'penyesuaian',
                'jumlah' => abs($selisih),
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $stokBaru,
                'user_id' => auth()->id(),
                'keterangan' => 'Penyesuaian stok: ' . $request->alasan,
            ]);
        });

        return redirect()->route('penyesuaian-stok.index')->with('success', 'Penyesuaian stok berhasil.');
    }
}