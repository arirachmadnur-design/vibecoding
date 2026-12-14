<?php

namespace App\Models;

use App\Support\NamaNormalizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barang extends Model
{
    protected $table = 'barang';

    protected $fillable = [
        'kode_barang',
        'barcode',
        'nama_barang',
        'nama_normal',
        'kategori_id',
        'satuan',
        'harga_beli',
        'harga_jual',
        'stok',
        'stok_minimum',
        'foto',
        'is_aktif',
        'is_jasa',
        'supplier_terakhir_id',
    ];

    protected $casts = [
        'is_aktif' => 'boolean',
        'is_jasa' => 'boolean',
        'harga_beli' => 'integer',
        'harga_jual' => 'integer',
        'stok' => 'integer',
        'stok_minimum' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $barang) {
            $barang->nama_normal = NamaNormalizer::normalisasi($barang->nama_barang);
        });
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }

    public function supplierTerakhir(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_terakhir_id');
    }

    public function barangMasuk(): HasMany
    {
        return $this->hasMany(BarangMasuk::class);
    }

    public function detailTransaksi(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class);
    }

    public function mutasiStok(): HasMany
    {
        return $this->hasMany(MutasiStok::class);
    }

    public function getApakahStokMenipisAttribute(): bool
    {
        return ! $this->is_jasa && $this->stok <= $this->stok_minimum;
    }

    /**
     * URL publik foto barang, atau null jika belum ada foto.
     */
    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto ? asset('storage/'.$this->foto) : null;
    }

    public function getIkonKategoriAttribute(): string
    {
        $kategori = mb_strtolower($this->kategori?->nama_kategori ?? '', 'UTF-8');

        return match (true) {
            str_contains($kategori, 'alat tulis') => 'bi-pencil-square',
            str_contains($kategori, 'buku'), str_contains($kategori, 'kertas') => 'bi-journal-text',
            str_contains($kategori, 'makanan') => 'bi-bag',
            str_contains($kategori, 'minuman') => 'bi-cup-straw',
            str_contains($kategori, 'kebutuhan') => 'bi-basket',
            str_contains($kategori, 'kuliah'), str_contains($kategori, 'elektronik') => 'bi-laptop',
            str_contains($kategori, 'merchandise') => 'bi-shop',
            default => 'bi-box',
        };
    }
}
