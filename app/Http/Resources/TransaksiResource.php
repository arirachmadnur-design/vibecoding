<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Transaksi
 */
class TransaksiResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'no_transaksi' => $this->no_transaksi,
            'sumber' => $this->sumber,
            'metode_pembayaran' => $this->metode_pembayaran,
            'kasir' => $this->user?->name,
            'tanggal' => $this->tanggal?->toDateString(),
            'total' => (int) $this->total,
            'bayar' => (int) $this->bayar,
            'kembalian' => (int) $this->kembalian,
            'items' => $this->whenLoaded('detailTransaksi', fn () => $this->detailTransaksi
                ->map(fn ($detail) => [
                    'barang_id' => $detail->barang_id,
                    'nama_barang' => $detail->barang?->nama_barang ?? '-',
                    'jumlah' => (int) $detail->jumlah,
                    'harga_jual' => (int) $detail->harga_jual,
                    'subtotal' => (int) $detail->subtotal,
                ])
                ->values()
                ->all()),
        ];
    }
}
