<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class BarangMasuk extends Model
{
    protected $table = 'barang_masuk';

    protected $fillable = [
        'no_nota',
        'no_faktur_supplier',
        'tanggal',
        'supplier_id',
        'barang_id',
        'jumlah',
        'harga_beli',
        'keterangan',
        'user_id',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah' => 'integer',
        'harga_beli' => 'integer',
    ];

    /**
     * Nomor nota otomatis dengan format BM-YYYYMMDD-0001.
     */
    public static function generateNoNota(string|Carbon|\DateTimeInterface|null $tanggal = null): string
    {
        $tanggal = $tanggal ? Carbon::parse($tanggal) : now();
        $prefix = 'BM-'.$tanggal->format('Ymd').'-';

        $terakhir = static::where('no_nota', 'like', $prefix.'%')
            ->orderByDesc('no_nota')
            ->value('no_nota');

        $urut = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return $prefix.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
