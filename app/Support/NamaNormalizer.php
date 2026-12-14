<?php

namespace App\Support;

class NamaNormalizer
{
    /**
     * Normalisasi nama untuk pencarian/anti-duplikat:
     * buang tag HTML, rapikan spasi berlebih, lalu lowercase.
     */
    public static function normalisasi(?string $nama): string
    {
        $nama = strip_tags((string) $nama);
        $nama = preg_replace('/[\s\x{00A0}]+/u', ' ', $nama) ?? '';
        $nama = trim($nama);

        return mb_strtolower($nama, 'UTF-8');
    }
}
