<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaksi extends Model
{
    protected $table = 'transaksi';
    
    protected $fillable = [
        'no_transaksi',
        'idempotency_key',
        'sumber',
        'metode_pembayaran',
        'user_id',
        'tanggal',
        'total',
        'bayar',
        'kembalian',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'total' => 'integer',
        'bayar' => 'integer',
        'kembalian' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function detailTransaksi(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class);
    }

    public function scopeKasir($query)
    {
        return $query->where('sumber', 'kasir');
    }

    public function scopeOnline($query)
    {
        return $query->where('sumber', 'online');
    }
}