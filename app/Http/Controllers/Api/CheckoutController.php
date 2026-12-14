<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\PembayaranKurangException;
use App\Exceptions\StokTidakCukupException;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\OnlineCheckoutRequest;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

class CheckoutController extends Controller
{
    public function __construct(private readonly CheckoutService $checkoutService)
    {
    }

    public function store(CheckoutRequest $request): JsonResponse
    {
        $metodePembayaran = (string) $request->input('metode_pembayaran', 'tunai');

        // QR selalu dibayar penuh: nominal dihitung di server.
        $bayar = $metodePembayaran === 'qr' ? null : $request->integer('bayar');

        return $this->proses(
            $request->input('items', []),
            $bayar,
            'kasir',
            $request->user()->id,
            $request->string('idempotency_key')->toString(),
            $metodePembayaran
        );
    }

    public function online(OnlineCheckoutRequest $request): JsonResponse
    {
        if ($request->user()->role !== 'admin') {
            return response()->json([
                'status' => 'gagal',
                'pesan' => 'Hanya admin yang dapat melakukan simulasi pembelian online.',
            ], 403);
        }

        return $this->proses(
            $request->input('items', []),
            null,
            'online',
            $request->user()->id,
            null,
            $request->input('metode_pembayaran', 'qr')
        );
    }

    private function proses(
        array $items,
        ?int $bayar,
        string $sumber,
        int $userId,
        ?string $idempotencyKey,
        string $metodePembayaran
    ): JsonResponse {
        try {
            $hasil = $this->checkoutService->checkout(
                $items,
                $bayar,
                $sumber,
                $userId,
                $idempotencyKey,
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
