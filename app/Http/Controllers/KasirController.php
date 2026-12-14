<?php

namespace App\Http\Controllers;

use App\Exceptions\PembayaranKurangException;
use App\Exceptions\StokTidakCukupException;
use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\HitungKeranjangRequest;
use App\Models\Barang;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class KasirController extends Controller
{
    public function __construct(private readonly CheckoutService $checkoutService)
    {
    }

    public function index(Request $request)
    {
        // Token Sanctum untuk klien POS (REST API). Hanya satu token POS aktif per user.
        $request->user()->tokens()->where('name', 'pos-web')->delete();
        $token = $request->user()->createToken('pos-web')->plainTextToken;

        return view('kasir.index', compact('token'));
    }

    public function getBarang(Request $request): JsonResponse
    {
        $query = Barang::with('kategori')->where('is_aktif', true);

        if ($request->filled('cari')) {
            $cari = $request->string('cari');
            $query->where(function ($q) use ($cari) {
                $q->where('nama_barang', 'like', '%'.$cari.'%')
                    ->orWhere('kode_barang', 'like', '%'.$cari.'%')
                    ->orWhere('barcode', 'like', '%'.$cari.'%');
            });
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->integer('kategori_id'));
        }

        /** @var \Illuminate\Database\Eloquent\Collection<int, Barang> $barangs */
        $barangs = $query->orderBy('nama_barang')->limit(60)->get();

        return response()->json([
            'status' => 'berhasil',
            'data' => $barangs->map(fn ($barang) => [
                'id' => $barang->id,
                'kode_barang' => $barang->kode_barang,
                'nama_barang' => $barang->nama_barang,
                'satuan' => $barang->satuan,
                'harga_jual' => (int) $barang->harga_jual,
                'stok' => (int) $barang->stok,
                'stok_minimum' => (int) $barang->stok_minimum,
                'stok_menipis' => $barang->apakah_stok_menipis,
                'is_jasa' => (bool) $barang->is_jasa,
                'ikon' => $barang->ikon_kategori,
                'foto' => $barang->foto,
                'kategori' => $barang->kategori?->nama_kategori,
            ])->values(),
        ]);
    }

    public function hitung(HitungKeranjangRequest $request): JsonResponse
    {
        try {
            $hasil = $this->checkoutService->hitung(
                $request->input('items', []),
                $request->integer('bayar', 0),
                $request->input('metode_pembayaran', 'tunai')
            );
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'status' => 'gagal',
                'pesan' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'status' => 'berhasil',
            'data' => $hasil,
        ]);
    }

    public function checkout(CheckoutRequest $request): JsonResponse
    {
        $metodePembayaran = (string) $request->input('metode_pembayaran', 'tunai');

        // QR selalu dibayar penuh: nominal dihitung di server, bukan dari klien.
        // Jangan kirim 0 dari $request->integer('bayar') karena akan dianggap kurang bayar.
        $bayar = $metodePembayaran === 'qr' ? null : $request->integer('bayar');

        try {
            $hasil = $this->checkoutService->checkout(
                $request->input('items', []),
                $bayar,
                'kasir',
                $request->user()->id,
                $request->string('idempotency_key')->toString(),
                $metodePembayaran
            );
        } catch (StokTidakCukupException $e) {
            return response()->json([
                'status' => 'gagal',
                'pesan' => $e->getMessage(),
                'barang_gagal' => $e->barangGagal,
            ], 409);
        } catch (PembayaranKurangException $e) {
            return response()->json([
                'status' => 'gagal',
                'pesan' => $e->getMessage(),
                'total' => $e->total,
                'bayar' => $e->bayar,
            ], 422);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'status' => 'gagal',
                'pesan' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status' => 'gagal',
                'pesan' => 'Terjadi kesalahan saat memproses transaksi.',
            ], 500);
        }

        return response()->json([
            'status' => 'berhasil',
            'data' => $hasil,
        ], 201);
    }
}
