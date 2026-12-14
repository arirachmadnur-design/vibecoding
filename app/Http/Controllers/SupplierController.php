<?php

namespace App\Http\Controllers;

use App\Models\BarangMasuk;
use App\Models\Supplier;
use App\Support\NamaNormalizer;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari', ''));

        $query = Supplier::withCount('barangMasuk')
            ->withMax('barangMasuk as terakhir_masuk', 'tanggal');

        if ($cari !== '') {
            $normal = NamaNormalizer::normalisasi($cari);

            $query->where(function ($sub) use ($cari, $normal) {
                $sub->where('nama_normal', 'like', '%'.$normal.'%')
                    ->orWhere('nama_supplier', 'like', '%'.$cari.'%')
                    ->orWhere('telepon', 'like', '%'.$cari.'%')
                    ->orWhere('alamat', 'like', '%'.$cari.'%');
            });
        }

        $suppliers = $query->orderBy('nama_supplier')->get();

        // Ringkasan pembelian per supplier dalam satu query agar tidak N+1.
        $ringkasan = BarangMasuk::query()
            ->selectRaw('supplier_id, COUNT(DISTINCT no_nota) + SUM(CASE WHEN no_nota IS NULL THEN 1 ELSE 0 END) as total_nota, SUM(jumlah) as total_item, SUM(jumlah * harga_beli) as total_nilai')
            ->groupBy('supplier_id')
            ->get()
            ->keyBy('supplier_id');

        $statistik = [
            'supplier' => Supplier::count(),
            'riwayat' => Supplier::whereHas('barangMasuk')->count(),
            'nota' => (int) BarangMasuk::whereNotNull('no_nota')->distinct()->count('no_nota')
                + BarangMasuk::whereNull('no_nota')->count(),
            'nilai' => (int) (BarangMasuk::selectRaw('COALESCE(SUM(jumlah * harga_beli), 0) as total')->value('total') ?? 0),
        ];

        return view('supplier.index', compact('suppliers', 'ringkasan', 'statistik', 'cari'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_supplier' => [
                'required', 'string', 'max:255',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $normal = NamaNormalizer::normalisasi((string) $value);

                    if (Supplier::where('nama_normal', $normal)->exists()) {
                        $fail('Nama supplier sudah digunakan.');
                    }
                },
            ],
            'telepon' => 'required|string|max:20',
            'alamat' => 'nullable|string',
        ]);

        Supplier::create($request->only(['nama_supplier', 'telepon', 'alamat']));

        return redirect()->route('supplier.index')->with('success', 'Supplier berhasil ditambahkan.');
    }

    public function update(Request $request, Supplier $supplier)
    {
        $request->validate([
            'nama_supplier' => [
                'required', 'string', 'max:255',
                function (string $attribute, mixed $value, \Closure $fail) use ($supplier) {
                    $normal = NamaNormalizer::normalisasi((string) $value);

                    if (Supplier::where('nama_normal', $normal)->whereKeyNot($supplier->getKey())->exists()) {
                        $fail('Nama supplier sudah digunakan.');
                    }
                },
            ],
            'telepon' => 'required|string|max:20',
            'alamat' => 'nullable|string',
        ]);

        $supplier->update($request->only(['nama_supplier', 'telepon', 'alamat']));

        return redirect()->route('supplier.index')->with('success', 'Supplier berhasil diperbarui.');
    }

    public function destroy(Supplier $supplier)
    {
        if ($supplier->barangMasuk()->count() > 0) {
            return redirect()->route('supplier.index')->with('error', 'Supplier tidak bisa dihapus karena masih ada data barang masuk.');
        }

        $supplier->delete();

        return redirect()->route('supplier.index')->with('success', 'Supplier berhasil dihapus.');
    }
}
