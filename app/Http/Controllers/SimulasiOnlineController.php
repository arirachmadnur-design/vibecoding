<?php

namespace App\Http\Controllers;

use App\Exceptions\StokTidakCukupException;
use App\Http\Requests\OnlineCheckoutRequest;
use App\Models\Barang;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

class SimulasiOnlineController extends Controller
{
    public function __construct(private readonly CheckoutService $checkoutService)
    {
    }

    public function index()
    {
        $barangs = Barang::where('is_aktif', true)
            ->where('is_jasa', false)
            ->orderBy('nama_barang')
            ->get();

        return view('simulasi-online.index', compact('barangs'));
    }

    public function checkout(OnlineCheckoutRequest $request): JsonResponse
    {
        try {
            $hasil = $this->checkoutService->checkout(
                $request->input('items', []),
                null,
                'online',
                $request->user()->id,
                null,
                $request->input('metode_pembayaran', 'qr')
            );
        } catch (StokTidakCukupException $e) {
            return response()->json([
                'status' => 'gagal',
                'pesan' => 'Pembelian online dibatalkan. Tidak ada stok yang berubah.',
                'barang_gagal' => $e->barangGagal,
            ], 409);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'status' => 'gagal',
                'pesan' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status' => 'gagal',
                'pesan' => 'Terjadi kesalahan saat memproses pembelian online.',
            ], 500);
        }

        return response()->json([
            'status' => 'berhasil',
            'data' => $hasil,
        ], 201);
    }
}
