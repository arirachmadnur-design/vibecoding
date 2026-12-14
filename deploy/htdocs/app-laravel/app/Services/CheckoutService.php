<?php

namespace App\Services;

use App\Exceptions\PembayaranKurangException;
use App\Exceptions\StokTidakCukupException;
use App\Models\Barang;
use App\Models\DetailTransaksi;
use App\Models\LogCheckoutGagal;
use App\Models\MutasiStok;
use App\Models\Pengaturan;
use App\Models\Transaksi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CheckoutService
{
    /**
     * Hitung subtotal/total keranjang tanpa menyimpan apa pun.
     * Harga selalu diambil dari database, bukan dari klien.
     *
     * @param  array<int, array{barang_id:int|string, jumlah:int|string}>  $items
     * @return array{subtotal:int, total:int, jumlah_item:int, bayar:int, kembalian:int, metode_pembayaran:string, items:array<int, array<string, mixed>>}
     */
    public function hitung(array $items, int $bayar = 0, string $metodePembayaran = 'tunai'): array
    {
        $metodePembayaran = $this->normalisasiMetode($metodePembayaran);
        $grouped = $this->gabungkanItem($items);

        if (empty($grouped)) {
            throw new InvalidArgumentException('Keranjang tidak boleh kosong.');
        }

        $barangs = Barang::whereIn('id', array_keys($grouped))
            ->where('is_aktif', true)
            ->get()
            ->keyBy('id');

        $detail = [];
        $total = 0;
        $jumlahItem = 0;

        foreach ($grouped as $barangId => $jumlah) {
            $barang = $barangs[$barangId] ?? null;

            if (! $barang) {
                throw new InvalidArgumentException('Barang tidak ditemukan atau tidak aktif.');
            }

            $subtotal = (int) $barang->harga_jual * $jumlah;
            $total += $subtotal;
            $jumlahItem += $jumlah;

            $detail[] = [
                'barang_id' => $barang->id,
                'nama_barang' => $barang->nama_barang,
                'satuan' => $barang->satuan,
                'jumlah' => $jumlah,
                'harga_jual' => (int) $barang->harga_jual,
                'subtotal' => $subtotal,
                'stok' => (int) $barang->stok,
                'is_jasa' => (bool) $barang->is_jasa,
            ];
        }

        return [
            'subtotal' => $total,
            'total' => $total,
            'jumlah_item' => $jumlahItem,
            'bayar' => $metodePembayaran === 'qr' ? $total : $bayar,
            'kembalian' => $metodePembayaran === 'qr' ? 0 : max(0, $bayar - $total),
            'metode_pembayaran' => $metodePembayaran,
            'items' => $detail,
        ];
    }

    /**
     * Checkout all-or-nothing. Dipakai oleh kasir, simulasi online, dan REST API.
     *
     * @param  array<int, array{barang_id:int|string, jumlah:int|string}>  $items
     * @return array<string, mixed>
     *
     * @throws StokTidakCukupException
     * @throws PembayaranKurangException
     */
    public function checkout(
        array $items,
        ?int $bayar,
        string $sumber = 'kasir',
        ?int $userId = null,
        ?string $idempotencyKey = null,
        string $metodePembayaran = 'tunai'
    ): array {
        $metodePembayaran = $this->normalisasiMetode($metodePembayaran);
        $idempotencyKey = $idempotencyKey ?: (string) Str::uuid();

        // Idempotensi: key yang sama mengembalikan transaksi lama, bukan membuat baru.
        if ($existing = Transaksi::where('idempotency_key', $idempotencyKey)->first()) {
            return $this->formatTransaksi($existing);
        }

        // QR hanya boleh dipakai jika admin sudah mengunggah foto QR.
        if ($metodePembayaran === 'qr' && ! Pengaturan::qrAktif()) {
            throw new InvalidArgumentException('Metode pembayaran QR belum diatur admin.');
        }

        $grouped = $this->gabungkanItem($items);

        if (empty($grouped)) {
            throw new InvalidArgumentException('Keranjang tidak boleh kosong.');
        }

        try {
            return DB::transaction(function () use ($grouped, $bayar, $sumber, $userId, $idempotencyKey, $metodePembayaran) {
                // Kunci baris berurutan berdasarkan id untuk mencegah deadlock.
                $barangs = Barang::whereIn('id', array_keys($grouped))
                    ->where('is_aktif', true)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $gagal = [];
                foreach ($grouped as $barangId => $diminta) {
                    $barang = $barangs[$barangId] ?? null;

                    if (! $barang) {
                        $gagal[] = [
                            'barang_id' => $barangId,
                            'nama_barang' => 'Barang tidak ditemukan atau tidak aktif',
                            'diminta' => $diminta,
                            'tersedia' => 0,
                        ];
                    } elseif (! $barang->is_jasa && (int) $barang->stok < $diminta) {
                        $gagal[] = [
                            'barang_id' => $barangId,
                            'nama_barang' => $barang->nama_barang,
                            'diminta' => $diminta,
                            'tersedia' => (int) $barang->stok,
                        ];
                    }
                }

                if (! empty($gagal)) {
                    throw new StokTidakCukupException($gagal);
                }

                $detailData = [];
                $total = 0;
                foreach ($grouped as $barangId => $diminta) {
                    $barang = $barangs[$barangId];
                    $subtotal = (int) $barang->harga_jual * $diminta;
                    $total += $subtotal;

                    $detailData[] = [
                        'barang_id' => $barangId,
                        'jumlah' => $diminta,
                        'harga_jual' => (int) $barang->harga_jual,
                        'subtotal' => $subtotal,
                    ];
                }

                $uangBayar = $metodePembayaran === 'qr' ? $total : ($bayar ?? $total);

                if ($metodePembayaran !== 'qr' && $uangBayar < $total) {
                    throw new PembayaranKurangException($total, $uangBayar);
                }

                $kembalian = $metodePembayaran === 'qr' ? 0 : $uangBayar - $total;

                $transaksi = Transaksi::create([
                    'no_transaksi' => $this->nomorTransaksi(),
                    'idempotency_key' => $idempotencyKey,
                    'sumber' => $sumber,
                    'metode_pembayaran' => $metodePembayaran,
                    'user_id' => $userId,
                    'tanggal' => now()->toDateString(),
                    'total' => $total,
                    'bayar' => $uangBayar,
                    'kembalian' => $kembalian,
                ]);

                foreach ($detailData as $detail) {
                    $barang = $barangs[$detail['barang_id']];

                    DetailTransaksi::create([
                        'transaksi_id' => $transaksi->id,
                        'barang_id' => $detail['barang_id'],
                        'jumlah' => $detail['jumlah'],
                        'harga_jual' => $detail['harga_jual'],
                        'subtotal' => $detail['subtotal'],
                    ]);

                    // Barang jasa: detail tetap dicatat, tetapi stok tidak diperiksa,
                    // tidak dikurangi, dan tidak membuat mutasi stok.
                    if ($barang->is_jasa) {
                        continue;
                    }

                    $stokSebelum = (int) $barang->stok;
                    $stokSesudah = $stokSebelum - $detail['jumlah'];

                    // Update dengan kondisi stok agar tidak pernah minus.
                    $barang->update(['stok' => $stokSesudah]);

                    MutasiStok::create([
                        'barang_id' => $detail['barang_id'],
                        'tipe' => 'keluar',
                        'jumlah' => $detail['jumlah'],
                        'stok_sebelum' => $stokSebelum,
                        'stok_sesudah' => $stokSesudah,
                        'referensi_tipe' => 'transaksi',
                        'referensi_id' => $transaksi->id,
                        'user_id' => $userId,
                        'keterangan' => 'Checkout '.$sumber.' - '.$transaksi->no_transaksi,
                    ]);
                }

                return $this->formatTransaksi($transaksi);
            }, 3);
        } catch (StokTidakCukupException|PembayaranKurangException $e) {
            // Log dicatat DI LUAR transaksi yang di-rollback.
            $this->catatLogGagal($sumber, $userId, $items, $bayar, $e, $metodePembayaran);

            throw $e;
        } catch (\Throwable $e) {
            $this->catatLogGagal($sumber, $userId, $items, $bayar, $e, $metodePembayaran);

            throw $e;
        }
    }

    private function normalisasiMetode(string $metodePembayaran): string
    {
        $metodePembayaran = strtolower(trim($metodePembayaran));

        if (! in_array($metodePembayaran, ['tunai', 'qr'], true)) {
            throw new InvalidArgumentException('Metode pembayaran harus tunai atau QR.');
        }

        return $metodePembayaran;
    }

    /**
     * @param  array<int, array{barang_id:int|string, jumlah:int|string}>  $items
     * @return array<int, int>
     */
    private function gabungkanItem(array $items): array
    {
        $grouped = [];

        foreach ($items as $item) {
            $barangId = (int) ($item['barang_id'] ?? 0);
            $jumlah = (int) ($item['jumlah'] ?? 0);

            if ($barangId <= 0 || $jumlah <= 0) {
                continue;
            }

            $grouped[$barangId] = ($grouped[$barangId] ?? 0) + $jumlah;
        }

        ksort($grouped);

        return $grouped;
    }

    private function nomorTransaksi(): string
    {
        $prefix = 'TRX-'.now()->format('Ymd').'-';
        $terakhir = Transaksi::where('no_transaksi', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('no_transaksi');

        $urut = 1;
        if ($terakhir) {
            $urut = ((int) substr($terakhir, -4)) + 1;
        }

        return $prefix.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatTransaksi(Transaksi $transaksi): array
    {
        $transaksi->loadMissing('detailTransaksi.barang');

        return [
            'no_transaksi' => $transaksi->no_transaksi,
            'sumber' => $transaksi->sumber,
            'metode_pembayaran' => $transaksi->metode_pembayaran,
            'total' => (int) $transaksi->total,
            'bayar' => (int) $transaksi->bayar,
            'kembalian' => (int) $transaksi->kembalian,
            'tanggal' => $transaksi->tanggal?->toDateString(),
            'items' => $transaksi->detailTransaksi->map(fn (DetailTransaksi $detail) => [
                'barang_id' => $detail->barang_id,
                'nama_barang' => $detail->barang?->nama_barang ?? '-',
                'jumlah' => (int) $detail->jumlah,
                'harga_jual' => (int) $detail->harga_jual,
                'subtotal' => (int) $detail->subtotal,
            ])->values()->all(),
        ];
    }

    private function catatLogGagal(
        string $sumber,
        ?int $userId,
        array $items,
        ?int $bayar,
        \Throwable $e,
        ?string $metodePembayaran = null
    ): void {
        try {
            if ($e instanceof StokTidakCukupException) {
                $alasan = $e->barangGagal;
            } elseif ($e instanceof PembayaranKurangException) {
                $alasan = [
                    'total' => $e->total,
                    'bayar' => $e->bayar,
                    'pesan' => $e->getMessage(),
                ];
            } else {
                $alasan = ['pesan' => $e->getMessage()];
            }

            LogCheckoutGagal::create([
                'user_id' => $userId,
                'sumber' => $sumber,
                'payload' => [
                    'items' => $items,
                    'bayar' => $bayar,
                    'metode_pembayaran' => $metodePembayaran,
                ],
                'alasan' => is_string($alasan) ? $alasan : json_encode($alasan, JSON_UNESCAPED_UNICODE),
            ]);
        } catch (\Throwable) {
            // Jangan sampai kegagalan menulis log menutupi error checkout asli.
        }
    }
}
