<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use Illuminate\Http\JsonResponse;

class PembayaranController extends Controller
{
    /**
     * Informasi metode pembayaran yang tersedia untuk kasir dan admin.
     */
    public function metode(): JsonResponse
    {
        return response()->json([
            'tunai' => [
                'aktif' => true,
            ],
            'qr' => Pengaturan::qrPayload(),
        ]);
    }
}
