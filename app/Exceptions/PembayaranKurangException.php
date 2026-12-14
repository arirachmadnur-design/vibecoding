<?php

namespace App\Exceptions;

use RuntimeException;

class PembayaranKurangException extends RuntimeException
{
    public function __construct(
        public int $total,
        public int $bayar,
        string $message = 'Uang bayar kurang.'
    ) {
        parent::__construct($message);
    }
}
