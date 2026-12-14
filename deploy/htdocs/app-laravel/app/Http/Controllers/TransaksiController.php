<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use Illuminate\Http\Request;

class TransaksiController extends Controller
{
    public function index(Request $request)
    {
        $query = Transaksi::with('user');

        if (auth()->user()->role === 'kasir') {
            $query->where('user_id', auth()->id());
        }

        if ($request->tanggal_awal) {
            $query->where('tanggal', '>=', $request->tanggal_awal);
        }

        if ($request->tanggal_akhir) {
            $query->where('tanggal', '<=', $request->tanggal_akhir);
        }

        if ($request->sumber) {
            $query->where('sumber', $request->sumber);
        }

        $transaksis = $query->orderBy('created_at', 'desc')->get();

        return view('transaksi.index', compact('transaksis'));
    }

    public function show(string $no_transaksi)
    {
        $transaksi = Transaksi::with(['user', 'detailTransaksi.barang'])
            ->where('no_transaksi', $no_transaksi)
            ->firstOrFail();

        $this->authorizeAkses($transaksi);

        return view('transaksi.show', compact('transaksi'));
    }

    public function cetak(string $no_transaksi)
    {
        $transaksi = Transaksi::with(['user', 'detailTransaksi.barang'])
            ->where('no_transaksi', $no_transaksi)
            ->firstOrFail();

        $this->authorizeAkses($transaksi);

        return view('transaksi.cetak', compact('transaksi'));
    }

    private function authorizeAkses(Transaksi $transaksi): void
    {
        if (auth()->user()->role === 'kasir' && $transaksi->user_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki akses ke transaksi ini.');
        }
    }
}