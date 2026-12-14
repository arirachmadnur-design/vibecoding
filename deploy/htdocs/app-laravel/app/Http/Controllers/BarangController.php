<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Kategori;
use App\Support\NamaNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BarangController extends Controller
{
    public function index(Request $request)
    {
        $query = Barang::with(['kategori', 'supplierTerakhir']);

        if ($request->filled('cari')) {
            $cari = trim((string) $request->input('cari'));
            $normal = NamaNormalizer::normalisasi($cari);

            $query->where(function ($sub) use ($cari, $normal) {
                $sub->where('nama_normal', 'like', '%'.$normal.'%')
                    ->orWhere('nama_barang', 'like', '%'.$cari.'%')
                    ->orWhere('kode_barang', 'like', '%'.$cari.'%')
                    ->orWhere('barcode', 'like', '%'.$cari.'%');
            });
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->integer('kategori_id'));
        }

        if ($request->query('jenis') === 'jasa') {
            $query->where('is_jasa', true);
        } elseif ($request->query('jenis') === 'barang') {
            $query->where('is_jasa', false);
        }

        if ($request->query('status') === 'aktif') {
            $query->where('is_aktif', true);
        } elseif ($request->query('status') === 'nonaktif') {
            $query->where('is_aktif', false);
        }

        $barangs = $query->orderBy('nama_barang')->get();
        $kategoris = Kategori::orderBy('nama_kategori')->get();

        $statistik = [
            'total' => Barang::count(),
            'jasa' => Barang::where('is_jasa', true)->count(),
            'menipis' => Barang::where('is_jasa', false)
                ->where('is_aktif', true)
                ->whereColumn('stok', '<=', 'stok_minimum')
                ->count(),
            'nonaktif' => Barang::where('is_aktif', false)->count(),
        ];

        return view('barang.index', compact('barangs', 'kategoris', 'statistik'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_barang' => [
                'required', 'string', 'max:255',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $normal = NamaNormalizer::normalisasi((string) $value);

                    if (Barang::where('nama_normal', $normal)->exists()) {
                        $fail('Nama barang sudah digunakan.');
                    }
                },
            ],
            'kategori_id' => 'required|exists:kategori,id',
            'satuan' => 'required|string|max:50',
            'harga_beli' => 'required|numeric|min:0',
            'harga_jual' => 'required|numeric|min:0|gte:harga_beli',
            'stok_minimum' => 'required|integer|min:0',
            'barcode' => 'nullable|string|max:255|unique:barang,barcode',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'is_aktif' => 'nullable|boolean',
            'is_jasa' => 'nullable|boolean',
        ]);

        $validated['kode_barang'] = $this->generateKodeBarang();
        $validated['is_aktif'] = $request->boolean('is_aktif', true);
        $validated['is_jasa'] = $request->boolean('is_jasa');

        // Barang jasa tidak memiliki stok fisik.
        if ($validated['is_jasa']) {
            $validated['stok'] = 0;
            $validated['stok_minimum'] = 0;
        }

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')->store('barang', 'public');
        }

        Barang::create($validated);

        return redirect()->route('barang.index')->with('success', 'Barang berhasil ditambahkan.');
    }

    public function update(Request $request, Barang $barang)
    {
        $validated = $request->validate([
            'nama_barang' => [
                'required', 'string', 'max:255',
                function (string $attribute, mixed $value, \Closure $fail) use ($barang) {
                    $normal = NamaNormalizer::normalisasi((string) $value);

                    if (Barang::where('nama_normal', $normal)->whereKeyNot($barang->getKey())->exists()) {
                        $fail('Nama barang sudah digunakan.');
                    }
                },
            ],
            'kategori_id' => 'required|exists:kategori,id',
            'satuan' => 'required|string|max:50',
            'harga_beli' => 'required|numeric|min:0',
            'harga_jual' => 'required|numeric|min:0|gte:harga_beli',
            'stok_minimum' => 'required|integer|min:0',
            'barcode' => 'nullable|string|max:255|unique:barang,barcode,'.$barang->id,
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'is_aktif' => 'nullable|boolean',
            'is_jasa' => 'nullable|boolean',
        ]);

        $isJasa = $request->boolean('is_jasa');

        if ($isJasa && ! $barang->is_jasa && $barang->stok > 0) {
            throw ValidationException::withMessages([
                'is_jasa' => 'Barang dengan stok lebih dari 0 tidak bisa diubah menjadi jasa. Kosongkan stok lewat Penyesuaian Stok terlebih dahulu.',
            ]);
        }

        $validated['is_aktif'] = $request->boolean('is_aktif');
        $validated['is_jasa'] = $isJasa;

        if ($isJasa) {
            $validated['stok_minimum'] = 0;
        }

        if ($request->hasFile('foto')) {
            if ($barang->foto) {
                Storage::disk('public')->delete($barang->foto);
            }
            $validated['foto'] = $request->file('foto')->store('barang', 'public');
        }

        $barang->update($validated);

        return redirect()->route('barang.index')->with('success', 'Barang berhasil diperbarui.');
    }

    public function destroy(Barang $barang)
    {
        // Barang yang sudah pernah ditransaksikan tidak boleh dihapus.
        if ($barang->detailTransaksi()->exists()) {
            $barang->update(['is_aktif' => false]);

            return redirect()->route('barang.index')
                ->with('success', 'Barang dinonaktifkan karena memiliki riwayat transaksi.');
        }

        if ($barang->foto) {
            Storage::disk('public')->delete($barang->foto);
        }

        $barang->delete();

        return redirect()->route('barang.index')->with('success', 'Barang berhasil dihapus.');
    }

    private function generateKodeBarang(): string
    {
        $next = (int) Barang::max('id') + 1;

        do {
            $kode = 'BRG-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $next++;
        } while (Barang::where('kode_barang', $kode)->exists());

        return $kode;
    }
}
