<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\HitungKeranjangRequest;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

class KeranjangController extends Controller
{
    public function __construct(private readonly CheckoutService $checkoutService)
    {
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
}
