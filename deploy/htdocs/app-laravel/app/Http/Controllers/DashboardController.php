<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\LogCheckoutGagal;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        return $user->role === 'admin'
            ? $this->adminDashboard()
            : $this->kasirDashboard();
    }

    /**
     * Data chart & tabel dashboard untuk filter tahun (dipanggil via fetch, tanpa reload).
     */
    public function data(Request $request)
    {
        $tahunTersedia = $this->tahunTersedia();
        $tahun = (int) $request->query('tahun');

        if (! in_array($tahun, $tahunTersedia, true)) {
            $tahun = $tahunTersedia[0] ?? (int) now()->year;
        }

        return response()->json($this->chartData($tahun, $tahunTersedia));
    }

    private function adminDashboard()
    {
        $today = now()->toDateString();
        $awalBulan = now()->startOfMonth()->toDateString();
        $akhirBulan = now()->endOfMonth()->toDateString();
        $awalBulanLalu = now()->subMonthNoOverflow()->startOfMonth()->toDateString();
        $akhirBulanLalu = now()->subMonthNoOverflow()->endOfMonth()->toDateString();

        // ---- Statistik utama (bulan ini vs bulan lalu) ----
        $pendapatanBulanIni = (int) Transaksi::whereBetween('tanggal', [$awalBulan, $akhirBulan])->sum('total');
        $pendapatanBulanLalu = (int) Transaksi::whereBetween('tanggal', [$awalBulanLalu, $akhirBulanLalu])->sum('total');

        $transaksiBulanIni = Transaksi::whereBetween('tanggal', [$awalBulan, $akhirBulan])->count();
        $transaksiBulanLalu = Transaksi::whereBetween('tanggal', [$awalBulanLalu, $akhirBulanLalu])->count();

        $barangTerjualBulanIni = (int) $this->detailQuery()
            ->whereBetween('transaksi.tanggal', [$awalBulan, $akhirBulan])
            ->sum('detail_transaksi.jumlah');

        $barangTerjualBulanLalu = (int) $this->detailQuery()
            ->whereBetween('transaksi.tanggal', [$awalBulanLalu, $akhirBulanLalu])
            ->sum('detail_transaksi.jumlah');

        $gagalBulanIni = LogCheckoutGagal::whereBetween('created_at', [
            now()->startOfMonth(), now()->endOfMonth(),
        ])->count();

        $gagalBulanLalu = LogCheckoutGagal::whereBetween('created_at', [
            now()->subMonthNoOverflow()->startOfMonth(),
            now()->subMonthNoOverflow()->endOfMonth(),
        ])->count();

        $perubahan = [
            'pendapatan' => $this->persen($pendapatanBulanIni, $pendapatanBulanLalu),
            'transaksi' => $this->persen($transaksiBulanIni, $transaksiBulanLalu),
            'barang' => $this->persen($barangTerjualBulanIni, $barangTerjualBulanLalu),
            'gagal' => $this->persen($gagalBulanIni, $gagalBulanLalu),
        ];

        // ---- Ringkasan stok & hari ini ----
        $totalBarang = Barang::where('is_aktif', true)->count();
        $totalStok = (int) Barang::where('is_aktif', true)->where('is_jasa', false)->sum('stok');
        $stokMenipis = Barang::where('is_aktif', true)
            ->where('is_jasa', false)
            ->whereColumn('stok', '<=', 'stok_minimum')
            ->count();

        $transaksiHariIni = Transaksi::where('tanggal', $today)->count();
        $pendapatanHariIni = (int) Transaksi::where('tanggal', $today)->sum('total');
        $checkoutGagalHariIni = LogCheckoutGagal::whereDate('created_at', $today)->count();

        // ---- Kasir terbaik bulan ini ----
        $kasirTerbaik = Transaksi::query()
            ->join('users', 'transaksi.user_id', '=', 'users.id')
            ->where('transaksi.sumber', 'kasir')
            ->whereBetween('transaksi.tanggal', [$awalBulan, $akhirBulan])
            ->groupBy('users.id', 'users.name')
            ->selectRaw('users.id, users.name, COUNT(*) as total_transaksi, SUM(transaksi.total) as total_pendapatan')
            ->orderByDesc('total_pendapatan')
            ->first();

        // ---- Kasir vs online bulan ini ----
        $sumber = Transaksi::whereBetween('tanggal', [$awalBulan, $akhirBulan])
            ->selectRaw('sumber, COUNT(*) as jumlah, SUM(total) as total')
            ->groupBy('sumber')
            ->get()
            ->keyBy('sumber');

        $kasirCount = (int) ($sumber['kasir']->jumlah ?? 0);
        $kasirTotal = (int) ($sumber['kasir']->total ?? 0);
        $onlineCount = (int) ($sumber['online']->jumlah ?? 0);
        $onlineTotal = (int) ($sumber['online']->total ?? 0);

        // ---- Barang terbaru (lightbox) ----
        $barangTerbaru = Barang::with('kategori')
            ->where('is_aktif', true)
            ->latest()
            ->limit(4)
            ->get();

        // ---- Transaksi terbaru (DataTables) ----
        $transaksiTerbaru = Transaksi::with('user')
            ->latest('tanggal')
            ->latest('id')
            ->limit(50)
            ->get();

        // ---- Log checkout gagal hari ini ----
        $logGagalTerbaru = LogCheckoutGagal::with('user')
            ->whereDate('created_at', $today)
            ->latest()
            ->limit(5)
            ->get();

        // ---- Data chart awal ----
        $tahunTersedia = $this->tahunTersedia();
        $tahunAktif = $tahunTersedia[0] ?? (int) now()->year;
        $chart = $this->chartData($tahunAktif, $tahunTersedia);

        return view('dashboard.admin', compact(
            'pendapatanBulanIni',
            'transaksiBulanIni',
            'barangTerjualBulanIni',
            'gagalBulanIni',
            'perubahan',
            'totalBarang',
            'totalStok',
            'stokMenipis',
            'transaksiHariIni',
            'pendapatanHariIni',
            'checkoutGagalHariIni',
            'kasirTerbaik',
            'kasirCount',
            'kasirTotal',
            'onlineCount',
            'onlineTotal',
            'barangTerbaru',
            'transaksiTerbaru',
            'logGagalTerbaru',
            'tahunTersedia',
            'tahunAktif',
            'chart',
        ));
    }

    private function kasirDashboard()
    {
        $today = now()->toDateString();
        $userId = auth()->id();

        $transaksiHariIni = Transaksi::where('tanggal', $today)
            ->where('user_id', $userId)
            ->count();

        $pendapatanHariIni = (int) Transaksi::where('tanggal', $today)
            ->where('user_id', $userId)
            ->sum('total');

        $barangTerjualHariIni = (int) $this->detailQuery()
            ->where('transaksi.user_id', $userId)
            ->where('transaksi.tanggal', $today)
            ->sum('detail_transaksi.jumlah');

        $transaksiTerakhir = Transaksi::where('user_id', $userId)
            ->latest('tanggal')
            ->latest('id')
            ->limit(5)
            ->get();

        return view('dashboard.kasir', compact(
            'transaksiHariIni',
            'pendapatanHariIni',
            'barangTerjualHariIni',
            'transaksiTerakhir'
        ));
    }

    /**
     * Query dasar detail transaksi + transaksi (dipakai agregasi jumlah unit).
     */
    private function detailQuery()
    {
        return DB::table('detail_transaksi')
            ->join('transaksi', 'detail_transaksi.transaksi_id', '=', 'transaksi.id');
    }

    private function tahunTersedia(): array
    {
        $min = Transaksi::min('tanggal');
        $max = Transaksi::max('tanggal');

        if (! $min || ! $max) {
            return [(int) now()->year];
        }

        $tahunAwal = (int) substr((string) $min, 0, 4);
        $tahunAkhir = (int) substr((string) $max, 0, 4);

        return range($tahunAkhir, $tahunAwal);
    }

    private function chartData(int $tahun, array $tahunTersedia): array
    {
        $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        $currentRows = Transaksi::whereBetween('tanggal', ["{$tahun}-01-01", "{$tahun}-12-31"])
            ->selectRaw($this->monthExpr('tanggal') . ' as bulan, SUM(total) as total')
            ->groupBy('bulan')
            ->pluck('total', 'bulan');

        $tahunSebelumnya = $tahun - 1;

        $previousRows = Transaksi::whereBetween('tanggal', ["{$tahunSebelumnya}-01-01", "{$tahunSebelumnya}-12-31"])
            ->selectRaw($this->monthExpr('tanggal') . ' as bulan, SUM(total) as total')
            ->groupBy('bulan')
            ->pluck('total', 'bulan');

        $current = [];
        $previous = [];

        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $current[] = (int) ($currentRows->get($bulan) ?? 0);
            $previous[] = (int) ($previousRows->get($bulan) ?? 0);
        }

        // Bar chart: total pendapatan 5 tahun terakhir.
        $tahunAkhirBar = max($tahun, $tahunTersedia[0] ?? $tahun);
        $tahunAwalBar = $tahunAkhirBar - 4;
        $barLabels = range($tahunAwalBar, $tahunAkhirBar);

        $barRows = Transaksi::whereBetween('tanggal', ["{$tahunAwalBar}-01-01", "{$tahunAkhirBar}-12-31"])
            ->selectRaw($this->yearExpr('tanggal') . ' as tahun, SUM(total) as total')
            ->groupBy('tahun')
            ->pluck('total', 'tahun');

        $barTotals = array_map(
            fn ($tahunBar) => (int) ($barRows->get($tahunBar) ?? 0),
            $barLabels
        );

        // Barang terlaris pada tahun terpilih.
        $topBarang = DB::table('detail_transaksi')
            ->join('barang', 'detail_transaksi.barang_id', '=', 'barang.id')
            ->join('transaksi', 'detail_transaksi.transaksi_id', '=', 'transaksi.id')
            ->whereBetween('transaksi.tanggal', ["{$tahun}-01-01", "{$tahun}-12-31"])
            ->groupBy('barang.id', 'barang.kode_barang', 'barang.nama_barang')
            ->selectRaw('barang.id, barang.kode_barang, barang.nama_barang, SUM(detail_transaksi.jumlah) as total_terjual, SUM(detail_transaksi.subtotal) as total_pendapatan')
            ->orderByDesc('total_terjual')
            ->limit(100)
            ->get()
            ->map(fn ($row) => [
                'id' => (int) $row->id,
                'kode_barang' => $row->kode_barang,
                'nama_barang' => $row->nama_barang,
                'total_terjual' => (int) $row->total_terjual,
                'total_pendapatan' => (int) $row->total_pendapatan,
            ])
            ->values();

        // Penjualan per kategori.
        $kategoriRows = DB::table('detail_transaksi')
            ->join('barang', 'detail_transaksi.barang_id', '=', 'barang.id')
            ->join('kategori', 'barang.kategori_id', '=', 'kategori.id')
            ->join('transaksi', 'detail_transaksi.transaksi_id', '=', 'transaksi.id')
            ->whereBetween('transaksi.tanggal', ["{$tahun}-01-01", "{$tahun}-12-31"])
            ->groupBy('kategori.id', 'kategori.nama_kategori')
            ->selectRaw('kategori.nama_kategori, SUM(detail_transaksi.jumlah) as total_terjual, SUM(detail_transaksi.subtotal) as total_pendapatan')
            ->orderByDesc('total_pendapatan')
            ->get();

        $totalKategori = (int) $kategoriRows->sum('total_pendapatan');

        $kategori = $kategoriRows->map(fn ($row) => [
            'nama_kategori' => $row->nama_kategori,
            'total_terjual' => (int) $row->total_terjual,
            'total_pendapatan' => (int) $row->total_pendapatan,
            'persen' => $totalKategori > 0
                ? round(((int) $row->total_pendapatan / $totalKategori) * 100, 1)
                : 0,
        ])->values();

        return [
            'tahun' => $tahun,
            'tahunSebelumnya' => $tahunSebelumnya,
            'tahunTersedia' => $tahunTersedia,
            'line' => [
                'labels' => $labels,
                'current' => $current,
                'previous' => $previous,
            ],
            'bar' => [
                'labels' => $barLabels,
                'totals' => $barTotals,
            ],
            'topBarang' => $topBarang,
            'pie' => $topBarang->take(5)->values(),
            'kategori' => $kategori,
        ];
    }

    private function persen(int|float $sekarang, int|float $sebelum): float
    {
        if ($sebelum <= 0) {
            return $sekarang > 0 ? 100.0 : 0.0;
        }

        return round((($sekarang - $sebelum) / $sebelum) * 100, 1);
    }

    /**
     * Ekspresi bulan yang kompatibel MySQL & SQLite (test).
     */
    private function monthExpr(string $column): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%m', {$column}) AS INTEGER)"
            : "MONTH({$column})";
    }

    /**
     * Ekspresi tahun yang kompatibel MySQL & SQLite (test).
     */
    private function yearExpr(string $column): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%Y', {$column}) AS INTEGER)"
            : "YEAR({$column})";
    }
}
