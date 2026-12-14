<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\MutasiStok;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

class BarangMasukService
{
    /**
     * Simpan satu nota barang masuk yang dapat berisi banyak item.
     *
     * @param  array{tanggal:string, supplier_id:int, no_faktur_supplier?:?string, keterangan?:?string, items:array<int, array{barang_id:int|string, jumlah:int|string, harga_beli:int|string, foto?:UploadedFile|null, hapus_foto?:bool|string|null}>}  $data
     * @return string Nomor nota yang dibuat.
     */
    public function simpan(array $data, ?int $userId = null): string
    {
        $items = $this->normalisasiItems($data['items'] ?? []);
        $supplierId = (int) ($data['supplier_id'] ?? 0);
        $tanggal = $data['tanggal'];
        $noFaktur = $data['no_faktur_supplier'] ?? null;
        $keterangan = $data['keterangan'] ?? null;

        $fileBaru = [];
        $fotoLama = [];

        try {
            $items = $this->simpanFotoBaru($items, $fileBaru);

            $noNota = DB::transaction(function () use ($items, $supplierId, $tanggal, $noFaktur, $keterangan, $userId, &$fotoLama) {
                $barangs = $this->kunciBarang($items->pluck('barang_id')->all());
                $this->pastikanBarangValid($items, $barangs);

                $noNota = BarangMasuk::generateNoNota($tanggal);

                foreach ($items as $item) {
                    /** @var Barang $barang */
                    $barang = $barangs->get($item['barang_id']);
                    $stokSebelum = (int) $barang->stok;
                    $stokSesudah = $stokSebelum + $item['jumlah'];

                    $barangMasuk = BarangMasuk::create([
                        'no_nota' => $noNota,
                        'no_faktur_supplier' => $noFaktur,
                        'tanggal' => $tanggal,
                        'supplier_id' => $supplierId,
                        'barang_id' => $barang->id,
                        'jumlah' => $item['jumlah'],
                        'harga_beli' => $item['harga_beli'],
                        'keterangan' => $keterangan,
                        'user_id' => $userId,
                    ]);

                    $atribut = [
                        'harga_beli' => $item['harga_beli'],
                        'stok' => $stokSesudah,
                        'supplier_terakhir_id' => $supplierId,
                    ];

                    $foto = $this->tentukanFoto($barang, $item, $fotoLama, false);

                    if ($foto['ubah']) {
                        $atribut['foto'] = $foto['foto'];
                    }

                    $barang->update($atribut);

                    MutasiStok::create([
                        'barang_id' => $barang->id,
                        'tipe' => 'masuk',
                        'jumlah' => $item['jumlah'],
                        'stok_sebelum' => $stokSebelum,
                        'stok_sesudah' => $stokSesudah,
                        'referensi_tipe' => 'barang_masuk',
                        'referensi_id' => $barangMasuk->id,
                        'user_id' => $userId,
                        'keterangan' => 'Barang masuk '.$noNota,
                    ]);
                }

                return $noNota;
            });
        } catch (\Throwable $e) {
            $this->hapusFile($fileBaru);
            throw $e;
        }

        // File lama baru dihapus setelah transaksi database benar-benar berhasil.
        $this->hapusFile($fotoLama);

        return $noNota;
    }

    /**
     * Perbarui satu nota. Stok hanya dikoreksi sebesar selisih jumlah lama
     * dan jumlah baru, lalu setiap koreksi dicatat di mutasi stok.
     *
     * @param  array{tanggal:string, supplier_id:int, no_faktur_supplier?:?string, keterangan?:?string, items:array<int, array{barang_id:int|string, jumlah:int|string, harga_beli:int|string, foto?:UploadedFile|null, hapus_foto?:bool|string|null}>}  $data
     */
    public function perbarui(string $noNota, array $data, ?int $userId = null): string
    {
        $items = $this->normalisasiItems($data['items'] ?? []);
        $supplierId = (int) ($data['supplier_id'] ?? 0);
        $tanggal = $data['tanggal'];
        $noFaktur = $data['no_faktur_supplier'] ?? null;
        $keterangan = $data['keterangan'] ?? null;

        $fileBaru = [];
        $fotoLama = [];

        try {
            $items = $this->simpanFotoBaru($items, $fileBaru);

            $noNota = DB::transaction(function () use ($noNota, $items, $supplierId, $tanggal, $noFaktur, $keterangan, $userId, &$fotoLama) {
                $lama = BarangMasuk::where('no_nota', $noNota)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($lama->isEmpty()) {
                    throw new InvalidArgumentException('Nota barang masuk tidak ditemukan.');
                }

                $itemBaruByBarang = $items->keyBy('barang_id');
                $qtyLama = $lama->groupBy('barang_id')->map(fn (Collection $rows) => (int) $rows->sum('jumlah'));
                $qtyBaru = $itemBaruByBarang->map(fn (array $item) => (int) $item['jumlah']);

                $barangIds = $qtyLama->keys()
                    ->merge($qtyBaru->keys())
                    ->unique()
                    ->sort()
                    ->values()
                    ->all();

                $barangs = $this->kunciBarang($barangIds);
                $this->pastikanBarangValid($items, $barangs);

                // Tolak lebih awal jika pengurangan stok akan membuat stok minus.
                foreach ($barangIds as $barangId) {
                    $delta = (int) ($qtyBaru->get($barangId) ?? 0) - (int) ($qtyLama->get($barangId) ?? 0);

                    if ($delta >= 0) {
                        continue;
                    }

                    $barang = $barangs->get($barangId);

                    if (! $barang) {
                        continue;
                    }

                    if ((int) $barang->stok + $delta < 0) {
                        throw new InvalidArgumentException(
                            'Stok '.$barang->nama_barang.' tidak mencukupi untuk koreksi. Stok saat ini '
                            .$barang->stok.', pengurangan '.abs($delta).'.'
                        );
                    }
                }

                $lamaByBarang = $lama->groupBy('barang_id');
                $rowByBarang = [];

                // Sinkronkan baris nota: perbarui yang ada, tambah yang baru.
                foreach ($items as $item) {
                    $group = $lamaByBarang->get($item['barang_id']);
                    $row = $group?->shift();

                    $payload = [
                        'tanggal' => $tanggal,
                        'supplier_id' => $supplierId,
                        'no_faktur_supplier' => $noFaktur,
                        'jumlah' => $item['jumlah'],
                        'harga_beli' => $item['harga_beli'],
                        'keterangan' => $keterangan,
                    ];

                    if ($row) {
                        $row->update($payload);
                    } else {
                        $row = BarangMasuk::create($payload + [
                            'no_nota' => $noNota,
                            'barang_id' => $item['barang_id'],
                            'user_id' => $userId,
                        ]);
                    }

                    $rowByBarang[$item['barang_id']] = $row;
                }

                // Hapus baris lama yang sudah tidak ada di nota baru.
                foreach ($lamaByBarang as $sisa) {
                    foreach ($sisa as $row) {
                        $row->delete();
                    }
                }

                // Barang yang dihapus dari nota tetap perlu referensi ke nota yang masih ada.
                $referensiCadangan = collect($rowByBarang)->first()?->id;

                // Koreksi stok dan catat setiap perubahan.
                foreach ($barangIds as $barangId) {
                    $lamaQty = (int) ($qtyLama->get($barangId) ?? 0);
                    $baruQty = (int) ($qtyBaru->get($barangId) ?? 0);
                    $delta = $baruQty - $lamaQty;
                    $barang = $barangs->get($barangId);

                    if (! $barang) {
                        continue;
                    }

                    $stokSebelum = (int) $barang->stok;
                    $stokSesudah = $stokSebelum + $delta;
                    $itemBaru = $itemBaruByBarang->get($barangId);
                    $atribut = ['stok' => $stokSesudah];

                    if ($itemBaru) {
                        $atribut['harga_beli'] = (int) $itemBaru['harga_beli'];
                        $atribut['supplier_terakhir_id'] = $supplierId;

                        $foto = $this->tentukanFoto($barang, $itemBaru, $fotoLama, true);

                        if ($foto['ubah']) {
                            $atribut['foto'] = $foto['foto'];
                        }
                    }

                    if ($delta !== 0 || $itemBaru) {
                        $barang->update($atribut);
                    }

                    if ($delta === 0) {
                        continue;
                    }

                    MutasiStok::create([
                        'barang_id' => $barangId,
                        'tipe' => $delta > 0 ? 'masuk' : 'keluar',
                        'jumlah' => abs($delta),
                        'stok_sebelum' => $stokSebelum,
                        'stok_sesudah' => $stokSesudah,
                        'referensi_tipe' => 'barang_masuk',
                        'referensi_id' => $rowByBarang[$barangId]->id ?? $referensiCadangan,
                        'user_id' => $userId,
                        'keterangan' => 'Koreksi edit nota '.$noNota,
                    ]);
                }

                return $noNota;
            });
        } catch (\Throwable $e) {
            $this->hapusFile($fileBaru);
            throw $e;
        }

        // File lama baru dihapus setelah transaksi database benar-benar berhasil.
        $this->hapusFile($fotoLama);

        return $noNota;
    }

    /**
     * Hapus satu nota dan koreksi stok barang terkait.
     */
    public function hapus(string $noNota, ?int $userId = null): void
    {
        DB::transaction(function () use ($noNota, $userId) {
            $lama = BarangMasuk::where('no_nota', $noNota)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($lama->isEmpty()) {
                throw new InvalidArgumentException('Nota barang masuk tidak ditemukan.');
            }

            $qtyByBarang = $lama->groupBy('barang_id')->map(fn (Collection $rows) => (int) $rows->sum('jumlah'));
            $barangs = $this->kunciBarang($qtyByBarang->keys()->all());

            // Pastikan semua pengurangan stok aman sebelum mengubah apa pun.
            foreach ($qtyByBarang as $barangId => $qty) {
                $barang = $barangs->get($barangId);

                if (! $barang) {
                    continue;
                }

                if ((int) $barang->stok < $qty) {
                    throw new InvalidArgumentException(
                        'Nota tidak bisa dihapus karena stok '.$barang->nama_barang.' tidak mencukupi. Stok saat ini '
                        .$barang->stok.', dibutuhkan '.$qty.'.'
                    );
                }
            }

            foreach ($qtyByBarang as $barangId => $qty) {
                $barang = $barangs->get($barangId);

                if (! $barang) {
                    continue;
                }

                $stokSebelum = (int) $barang->stok;
                $stokSesudah = $stokSebelum - $qty;

                $barang->update(['stok' => $stokSesudah]);

                MutasiStok::create([
                    'barang_id' => $barangId,
                    'tipe' => 'keluar',
                    'jumlah' => $qty,
                    'stok_sebelum' => $stokSebelum,
                    'stok_sesudah' => $stokSesudah,
                    'referensi_tipe' => 'barang_masuk',
                    'referensi_id' => $lama->firstWhere('barang_id', $barangId)?->id,
                    'user_id' => $userId,
                    'keterangan' => 'Hapus nota '.$noNota,
                ]);
            }

            BarangMasuk::where('no_nota', $noNota)->delete();
        });
    }

    /**
     * @param  array<int, array{barang_id:int|string, jumlah:int|string, harga_beli:int|string, foto?:UploadedFile|null, hapus_foto?:bool|string|null}>  $items
     * @return Collection<int, array{barang_id:int, jumlah:int, harga_beli:int, foto:UploadedFile|null, hapus_foto:bool}>
     */
    private function normalisasiItems(array $items): Collection
    {
        $normal = collect($items)
            ->map(fn (array $item) => [
                'barang_id' => (int) ($item['barang_id'] ?? 0),
                'jumlah' => (int) ($item['jumlah'] ?? 0),
                'harga_beli' => (int) round((float) ($item['harga_beli'] ?? 0)),
                'foto' => ($item['foto'] ?? null) instanceof UploadedFile ? $item['foto'] : null,
                'hapus_foto' => ! empty($item['hapus_foto']),
            ])
            ->filter(fn (array $item) => $item['barang_id'] > 0 && $item['jumlah'] > 0)
            ->values();

        if ($normal->isEmpty()) {
            throw new InvalidArgumentException('Nota barang masuk minimal berisi satu item.');
        }

        if ($normal->pluck('barang_id')->duplicates()->isNotEmpty()) {
            throw new InvalidArgumentException('Barang yang sama tidak boleh dipilih lebih dari sekali dalam satu nota.');
        }

        return $normal;
    }

    /**
     * Simpan semua file foto yang diunggah sebelum transaksi database dimulai.
     * Path file dicatat agar bisa dibersihkan jika transaksi gagal.
     *
     * @param  Collection<int, array<string, mixed>>  $items
     * @param  array<int, string>  $fileBaru
     * @return Collection<int, array<string, mixed>>
     */
    private function simpanFotoBaru(Collection $items, array &$fileBaru): Collection
    {
        return $items->map(function (array $item) use (&$fileBaru) {
            if ($item['foto'] instanceof UploadedFile) {
                $path = $item['foto']->store('barang', 'public');

                if ($path === false) {
                    throw new RuntimeException('Foto barang gagal disimpan.');
                }

                $item['foto_baru'] = $path;
                $fileBaru[] = $path;
            }

            unset($item['foto']);

            return $item;
        });
    }

    /**
     * Tentukan perubahan foto untuk satu barang.
     *
     * @param  array<string, mixed>  $item
     * @param  array<int, string>  $fotoLama
     * @return array{ubah:bool, foto:string|null}
     */
    private function tentukanFoto(Barang $barang, array $item, array &$fotoLama, bool $izinkanHapus): array
    {
        if (! empty($item['foto_baru'])) {
            if ($barang->foto) {
                $fotoLama[] = $barang->foto;
            }

            return ['ubah' => true, 'foto' => $item['foto_baru']];
        }

        if ($izinkanHapus && ! empty($item['hapus_foto']) && $barang->foto) {
            $fotoLama[] = $barang->foto;

            return ['ubah' => true, 'foto' => null];
        }

        return ['ubah' => false, 'foto' => null];
    }

    /**
     * Hapus file dari disk publik tanpa mengganggu hasil transaksi.
     *
     * @param  array<int, string|null>  $paths
     */
    private function hapusFile(array $paths): void
    {
        foreach (array_unique(array_filter($paths)) as $path) {
            try {
                Storage::disk('public')->delete($path);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    /**
     * @param  array<int, int|string>  $barangIds
     * @return Collection<int, Barang>
     */
    private function kunciBarang(array $barangIds): Collection
    {
        if (empty($barangIds)) {
            return collect();
        }

        // Kunci baris berurutan berdasarkan id agar terhindar dari deadlock.
        return Barang::whereIn('id', $barangIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }

    /**
     * @param  Collection<int, array{barang_id:int, jumlah:int, harga_beli:int}>  $items
     * @param  Collection<int, Barang>  $barangs
     */
    private function pastikanBarangValid(Collection $items, Collection $barangs): void
    {
        foreach ($items as $item) {
            $barang = $barangs->get($item['barang_id']);

            if (! $barang) {
                throw new InvalidArgumentException('Barang yang dipilih tidak ditemukan.');
            }

            if ($barang->is_jasa) {
                throw new InvalidArgumentException('Barang jasa tidak boleh dicatat sebagai barang masuk.');
            }
        }
    }
}
