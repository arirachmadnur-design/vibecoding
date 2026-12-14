<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBarangMasukRequest;
use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\Supplier;
use App\Services\BarangMasukService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class BarangMasukController extends Controller
{
    public function __construct(private readonly BarangMasukService $barangMasukService)
    {
    }

    public function index()
    {
        $barangMasuks = BarangMasuk::with(['barang', 'supplier', 'user'])
            ->orderBy('tanggal', 'desc')
            ->orderByDesc('id')
            ->get();

        // Satu baris tabel mewakili satu nota (bisa berisi banyak barang).
        $notaGroups = $barangMasuks
            ->groupBy(fn (BarangMasuk $bm) => $bm->no_nota ?: 'tanpa-nota-'.$bm->id)
            ->sortByDesc(fn (Collection $items) => $items->max('tanggal'))
            ->values();

        // Pulihkan baris form setelah validasi gagal.
        $itemLama = collect(old('items', []))
            ->filter(fn ($item) => is_array($item) && ! empty($item['barang_id']))
            ->values();

        $barangAwal = $this->ambilBarang($itemLama);
        $barangAwalData = $this->dataBarang($barangAwal);

        $supplierAwal = old('supplier_id')
            ? Supplier::find(old('supplier_id'))
            : null;

        return view('barang-masuk.index', compact(
            'barangMasuks',
            'notaGroups',
            'itemLama',
            'barangAwal',
            'barangAwalData',
            'supplierAwal'
        ));
    }

    public function store(StoreBarangMasukRequest $request): RedirectResponse
    {
        try {
            $noNota = $this->barangMasukService->simpan(
                $request->validated(),
                $request->user()?->id
            );
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['items' => $e->getMessage()]);
        }

        return redirect()
            ->route('barang-masuk.index')
            ->with('success', 'Barang masuk '.$noNota.' berhasil dicatat.');
    }

    public function edit(string $noNota)
    {
        $rows = BarangMasuk::with(['barang', 'supplier'])
            ->where('no_nota', $noNota)
            ->orderBy('id')
            ->get();

        if ($rows->isEmpty()) {
            return redirect()
                ->route('barang-masuk.index')
                ->with('error', 'Nota barang masuk tidak ditemukan.');
        }

        $pertama = $rows->first();

        $itemLama = collect(old('items', []))
            ->filter(fn ($item) => is_array($item) && ! empty($item['barang_id']))
            ->values();

        if ($itemLama->isEmpty()) {
            $itemLama = $rows->map(fn (BarangMasuk $bm) => [
                'barang_id' => $bm->barang_id,
                'jumlah' => $bm->jumlah,
                'harga_beli' => $bm->harga_beli,
            ])->values();
        }

        $barangAwal = $this->ambilBarang($itemLama);
        $barangAwalData = $this->dataBarang($barangAwal);

        $supplierAwal = old('supplier_id')
            ? Supplier::find(old('supplier_id'))
            : ($pertama->supplier ?? Supplier::find($pertama->supplier_id));

        $tanggalDefault = $pertama->tanggal?->toDateString();
        $noFakturDefault = $pertama->no_faktur_supplier;
        $keteranganDefault = $pertama->keterangan;

        return view('barang-masuk.edit', compact(
            'noNota',
            'itemLama',
            'barangAwal',
            'barangAwalData',
            'supplierAwal',
            'tanggalDefault',
            'noFakturDefault',
            'keteranganDefault'
        ));
    }

    public function update(StoreBarangMasukRequest $request, string $noNota): RedirectResponse
    {
        try {
            $this->barangMasukService->perbarui(
                $noNota,
                $request->validated(),
                $request->user()?->id
            );
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['items' => $e->getMessage()]);
        }

        return redirect()
            ->route('barang-masuk.index')
            ->with('success', 'Nota '.$noNota.' berhasil diperbarui dan stok sudah dikoreksi.');
    }

    public function destroy(string $noNota): RedirectResponse
    {
        try {
            $this->barangMasukService->hapus($noNota, request()->user()?->id);
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('barang-masuk.index')
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('barang-masuk.index')
            ->with('success', 'Nota '.$noNota.' dihapus dan stok sudah dikoreksi.');
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $items
     * @return Collection<int, Barang>
     */
    private function ambilBarang(Collection $items): Collection
    {
        return Barang::whereIn('id', $items->pluck('barang_id')->filter()->unique()->all())
            ->get()
            ->keyBy('id');
    }

    /**
     * @param  Collection<int, Barang>  $barangAwal
     * @return Collection<int, array<string, mixed>>
     */
    private function dataBarang(Collection $barangAwal): Collection
    {
        return $barangAwal->map(fn (Barang $barang) => [
            'id' => $barang->id,
            'kode_barang' => $barang->kode_barang,
            'nama_barang' => $barang->nama_barang,
            'satuan' => $barang->satuan,
            'harga_beli' => (int) $barang->harga_beli,
            'stok' => (int) $barang->stok,
            'kategori' => $barang->kategori?->nama_kategori,
            'foto_url' => $barang->foto_url,
            'ikon' => $barang->ikon_kategori,
        ])->values();
    }
}
