<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransaksiResource;
use App\Models\Transaksi;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Validators\ValidateUnique;
use App\Exports\TransaksiExport;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LaporanController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:admin');
    }

    /**
     * Laporan penjualan ringkasan per metode pembayaran.
     *
     * @return JsonResponse
     */
    public function penjualan(Request $request): JsonResponse
    {
        $query = Transaksi::query();

        if ($request->filled('tanggal_awal')) {
            $query->where('tanggal', '>=', $request->date('tanggal_awal'));
        }

        if ($request->filled('tanggal_akhir')) {
            $query->where('tanggal', '<=', $request->date('tanggal_akhir'));
        }

        $data = $query->selectRaw('metode_pembayaran, COUNT(*) as jumlah, SUM(total) as total, SUM(bayar) as bayar, SUM(kembalian) as kembalian')
            ->groupBy('metode_pembayaran')
            ->get()
            ->keyBy('metode_pembayaran');

        $tunai = $data->get('tunai');
        $qr = $data->get('qr');

        $result = [
            'total_transaksi' => Transaksi::count(),
            'total_pendapatan' => Transaksi::sum('total'),
            'period' => null,
            'per_metode' => [],
        ];

        if ($tunai) {
            $result['per_metode'][] = [
                'metode' => 'tunai',
                'jumlah_transaksi' => $tunai->count() ?? 0,
                'pendapatan' => (int) ($tunai->total ?? 0),
                'bayar_total' => (int) ($tunai->bayar ?? 0),
                'kembalian_total' => (int) ($tunai->kembalian ?? 0),
                'badge' => 'badge-success',
                'badge_text' => 'Tunai',
            ];
        }

        if ($qr) {
            $result['per_metode'][] = [
                'metode' => 'qr',
                'jumlah_transaksi' => $qr->count() ?? 0,
                'pendapatan' => (int) ($qr->total ?? 0),
                'bayar_total' => (int) ($qr->bayar ?? 0),
                'kembalian_total' => (int) ($qr->kembalian ?? 0),
                'badge' => 'badge-primary',
                'badge_text' => 'QR',
            ];
        }

        // Period filter
        if ($request->filled('tanggal_awal') || $request->filled('tanggal_akhir')) {
            $result['period'] = [
                'awal' => $request->filled('tanggal_awal') ? $request->date('tanggal_awal') : null,
                'akhir' => $request->filled('tanggal_akhir') ? $request->date('tanggal_akhir') : null,
            ];
        }

        return response()->json([
            'status' => 'berhasil',
            'data' => $result,
        ]);
    }

    /**
     * Export transaksi ke Excel.
     *
     * @return \Illuminate\Http\RedirectResponse|void
     */
    public function exportExcel(Request $request)
    {
        $query = Transaksi::with(['user', 'detailTransaksi.barang']);

        if ($request->filled('tanggal_awal')) {
            $query->where('tanggal', '>=', $request->date('tanggal_awal'));
        }

        if ($request->filled('tanggal_akhir')) {
            $query->where('tanggal', '<=', $request->date('tanggal_akhir'));
        }

        if ($request->filled('metode_pembayaran')) {
            $query->where('metode_pembayaran', $request->string('metode_pembayaran'));
        }

        $transaksis = $query->get();

        return export(new TransaksiExport($transaksis));
    }

    /**
     * Export transaksi ke PDF.
     *
     * @return \Illuminate\Http\RedirectResponse|void
     */
    public function exportPdf(Request $request)
    {
        $query = Transaksi::with(['user', 'detailTransaksi.barang']);

        if ($request->filled('tanggal_awal')) {
            $query->where('tanggal', '>=', $request->date('tanggal_awal'));
        }

        if ($request->filled('tanggal_akhir')) {
            $query->where('tanggal', '<=', $request->date('tanggal_akhir'));
        }

        if ($request->filled('metode_pembayaran')) {
            $query->where('metode_pembayaran', $request->string('metode_pembayaran'));
        }

        $transaksis = $query->get();

        // Generate PDF using dompdf or similar
        // For now, redirect to Excel export as PDF generation requires additional setup
        return back()->with('info', 'Export PDF belum diimplementasikan. Data bisa diedit ke Excel.');
    }
}
