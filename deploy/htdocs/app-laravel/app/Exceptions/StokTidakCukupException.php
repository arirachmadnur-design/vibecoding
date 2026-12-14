<?php

namespace App\Exceptions;

use RuntimeException;

class StokTidakCukupException extends RuntimeException
{
    /**
     * @param  array<int, array{barang_id:int, nama_barang:string, diminta:int, tersedia:int}>  $barangGagal
     */
    public function __construct(
        public array $barangGagal,
        string $message = 'Transaksi dibatalkan seluruhnya. Tidak ada stok yang berubah.'
    ) {
        parent::__construct($message);
    }
}
