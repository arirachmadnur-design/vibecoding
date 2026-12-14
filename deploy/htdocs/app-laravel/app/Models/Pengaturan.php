<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $fillable = [
        'kunci',
        'nilai',
        'diperbarui_oleh',
    ];

    public function diperbaruiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diperbarui_oleh');
    }

    /**
     * Ambil nilai pengaturan berdasarkan kunci.
     */
    public static function ambil(string $kunci, ?string $default = null): ?string
    {
        return static::query()->where('kunci', $kunci)->value('nilai') ?? $default;
    }

    /**
     * Simpan (buat/perbarui) satu pengaturan beserta pencatat perubahan.
     */
    public static function simpan(string $kunci, ?string $nilai, ?int $userId = null): self
    {
        return static::query()->updateOrCreate(
            ['kunci' => $kunci],
            ['nilai' => $nilai, 'diperbarui_oleh' => $userId]
        );
    }

    /**
     * QR dianggap aktif hanya jika admin sudah mengunggah fotonya.
     */
    public static function qrAktif(): bool
    {
        return filled(static::ambil('qr_foto'));
    }

    /**
     * Data QR siap pakai untuk API dan halaman kasir.
     *
     * @return array{aktif: bool, foto_url: string|null, nama_merchant: string|null, petunjuk: string|null}
     */
    public static function qrPayload(): array
    {
        $foto = static::ambil('qr_foto');

        return [
            'aktif' => filled($foto),
            'foto_url' => $foto ? asset('storage/'.$foto) : null,
            'nama_merchant' => static::ambil('qr_nama_merchant'),
            'petunjuk' => static::ambil('qr_petunjuk'),
        ];
    }
}
