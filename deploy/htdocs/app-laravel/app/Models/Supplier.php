<?php

namespace App\Models;

use App\Support\NamaNormalizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $table = 'supplier';

    protected $fillable = [
        'nama_supplier',
        'nama_normal',
        'telepon',
        'alamat',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $supplier) {
            $supplier->nama_normal = NamaNormalizer::normalisasi($supplier->nama_supplier);
        });
    }

    public function barangMasuk(): HasMany
    {
        return $this->hasMany(BarangMasuk::class);
    }

    public function barangTerakhir(): HasMany
    {
        return $this->hasMany(Barang::class, 'supplier_terakhir_id');
    }
}
