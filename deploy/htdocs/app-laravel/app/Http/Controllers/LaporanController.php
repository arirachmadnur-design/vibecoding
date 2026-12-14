<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Transaksi;
use App\Models\BarangMasuk;
use App\Models\MutasiStok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    public function index()
    {
        return view('laporan.index');
    }

    public function laporanStok(Request $request)
    {
        $query = Barang::with('kategori')->where('is_aktif', true)->where('is_jasa', false);

        if ($request->kategori_id) {
            $query->where('kategori_id', $request->kategori_id);
        }

        $barangs = $query->orderBy('nama_barang')->get();

        $totalNilaiBeli = $barangs->sum(fn($b) => $b->harga_beli * $b->stok);
        $totalNilaiJual = $barangs->sum(fn($b) => $b->harga_jual * $b->stok);

        return view('laporan.stok', compact('barangs', 'totalNilaiBeli', 'totalNilaiJual'));
    }

    public function exportStokCsv(Request $request)
    {
        $query = Barang::with('kategori')->where('is_aktif', true)->where('is_jasa', false);

        if ($request->kategori_id) {
            $query->where('kategori_id', $request->kategori_id);
        }

        $barangs = $query->orderBy('nama_barang')->get();

        $totalNilaiBeli = $barangs->sum(fn($b) => $b->harga_beli * $b->stok);
        $totalNilaiJual = $barangs->sum(fn($b) => $b->harga_jual * $b->stok);

        $filename = 'laporan-stok-' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($barangs) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Kode', 'Nama', 'Kategori', 'Stok', 'Harga Beli', 'Harga Jual', 'Nilai Jual']);
            foreach ($barangs as $b) {
                fputcsv($handle, [
                    $b->kode_barang,
                    $b->nama_barang,
                    $b->kategori?->nama_kategori ?? '-',
                    $b->stok,
                    $b->harga_beli,
                    $b->harga_jual,
                    $b->harga_jual * $b->stok,
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function laporanPenjualan(Request $request)
    {
        $tanggalAwal = $request->tanggal_awal ?? now()->startOfMonth()->toDateString();
        $tanggalAkhir = $request->tanggal_akhir ?? now()->toDateString();

        $query = Transaksi::whereBetween('tanggal', [$tanggalAwal, $tanggalAkhir]);

        $totalPenjualan = $query->sum('total');
        $totalTransaksi = $query->count();
        $kasirCount = (clone $query)->where('sumber', 'kasir')->count();
        $onlineCount = (clone $query)->where('sumber', 'online')->count();
        $kasirTotal = (clone $query)->where('sumber', 'kasir')->sum('total');
        $onlineTotal = (clone $query)->where('sumber', 'online')->sum('total');

        $barangTerlaris = DB::table('detail_transaksi')
            ->join('barang', 'detail_transaksi.barang_id', '=', 'barang.id')
            ->join('transaksi', 'detail_transaksi.transaksi_id', '=', 'transaksi.id')
            ->whereBetween('transaksi.tanggal', [$tanggalAwal, $tanggalAkhir])
            ->groupBy('barang.id', 'barang.kode_barang', 'barang.nama_barang')
            ->selectRaw('barang.id, barang.kode_barang, barang.nama_barang, SUM(detail_transaksi.jumlah) as total_terjual, SUM(detail_transaksi.subtotal) as total_pendapatan')
            ->orderByDesc('total_terjual')
            ->limit(10)
            ->get();

        return view('laporan.penjualan', compact(
            'tanggalAwal', 'tanggalAkhir', 'totalPenjualan', 'totalTransaksi',
            'kasirCount', 'onlineCount', 'kasirTotal', 'onlineTotal', 'barangTerlaris'
        ));
    }

    public function exportPenjualanCsv(Request $request)
    {
        $tanggalAwal = $request->tanggal_awal ?? now()->startOfMonth()->toDateString();
        $tanggalAkhir = $request->tanggal_akhir ?? now()->toDateString();

        $data = DB::table('detail_transaksi')
            ->join('barang', 'detail_transaksi.barang_id', '=', 'barang.id')
            ->join('transaksi', 'detail_transaksi.transaksi_id', '=', 'transaksi.id')
            ->whereBetween('transaksi.tanggal', [$tanggalAwal, $tanggalAkhir])
            ->select('detail_transaksi.id', 'barang.kode_barang', 'barang.nama_barang', 'detail_transaksi.jumlah', 'detail_transaksi.harga_jual', 'detail_transaksi.subtotal', 'transaksi.tanggal', 'transaksi.sumber')
            ->orderBy('transaksi.tanggal', 'desc')
            ->get();

        $filename = 'laporan-penjualan-' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Tanggal', 'Sumber', 'Kode Barang', 'Nama Barang', 'Jumlah', 'Harga Jual', 'Subtotal']);
            foreach ($data as $row) {
                fputcsv($handle, [
                    $row->tanggal,
                    ucfirst($row->sumber),
                    $row->kode_barang,
                    $row->nama_barang,
                    $row->jumlah,
                    $row->harga_jual,
                    $row->subtotal,
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function laporanBarangMasuk(Request $request)
    {
        $tanggalAwal = $request->tanggal_awal ?? now()->startOfMonth()->toDateString();
        $tanggalAkhir = $request->tanggal_akhir ?? now()->toDateString();

        $barangMasuks = BarangMasuk::with(['barang', 'supplier', 'user'])
            ->whereBetween('tanggal', [$tanggalAwal, $tanggalAkhir])
            ->orderBy('tanggal', 'desc')
            ->get();

        $totalItems = $barangMasuks->sum('jumlah');
        $totalNilai = $barangMasuks->sum(fn($bm) => $bm->jumlah * $bm->harga_beli);

        return view('laporan.barang-masuk', compact('barangMasuks', 'tanggalAwal', 'tanggalAkhir', 'totalItems', 'totalNilai'));
    }

    public function exportBarangMasukCsv(Request $request)
    {
        $tanggalAwal = $request->tanggal_awal ?? now()->startOfMonth()->toDateString();
        $tanggalAkhir = $request->tanggal_akhir ?? now()->toDateString();

        $data = BarangMasuk::with(['barang', 'supplier', 'user'])
            ->whereBetween('tanggal', [$tanggalAwal, $tanggalAkhir])
            ->orderBy('tanggal', 'desc')
            ->get();

        $filename = 'laporan-barang-masuk-' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Tanggal', 'Supplier', 'Kode Barang', 'Nama Barang', 'Jumlah', 'Harga Beli', 'Total']);
            foreach ($data as $row) {
                fputcsv($handle, [
                    $row->tanggal instanceof \Illuminate\Support\Carbon
                        ? $row->tanggal->toDateString()
                        : $row->tanggal,
                    $row->supplier ? $row->supplier->nama_supplier : '-',
                    $row->barang?->kode_barang ?? '-',
                    $row->barang?->nama_barang ?? '-',
                    $row->jumlah,
                    $row->harga_beli,
                    $row->jumlah * $row->harga_beli,
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}