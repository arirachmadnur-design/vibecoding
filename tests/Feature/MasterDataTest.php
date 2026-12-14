<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Supplier;
use App\Models\User;
use App\Services\BarangMasukService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'admin'): User
    {
        return User::create([
            'name' => ucfirst($role).' Master',
            'username' => $role.'_md_'.uniqid(),
            'email' => $role.'_md_'.uniqid().'@test.local',
            'password' => bcrypt('password'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function kategori(string $nama = 'Alat Tulis'): Kategori
    {
        return Kategori::firstOrCreate(['nama_kategori' => $nama]);
    }

    private function supplier(string $nama): Supplier
    {
        return Supplier::create([
            'nama_supplier' => $nama,
            'telepon' => '021-555-'.random_int(1000, 9999),
            'alamat' => 'Jl. Master Data No. 1',
        ]);
    }

    private function barang(string $nama, array $attributes = []): Barang
    {
        return Barang::create(array_merge([
            'kode_barang' => 'BRG-'.random_int(1000, 9999).'-'.uniqid(),
            'nama_barang' => $nama,
            'kategori_id' => $this->kategori()->id,
            'satuan' => 'pcs',
            'harga_beli' => 1000,
            'harga_jual' => 2000,
            'stok' => 10,
            'stok_minimum' => 2,
            'is_aktif' => true,
            'is_jasa' => false,
        ], $attributes));
    }

    public function test_halaman_supplier_menampilkan_ringkasan_pembelian_dan_pencarian(): void
    {
        $admin = $this->user();
        $sumber = $this->supplier('UD Sumber Makmur');
        $this->supplier('CV Mandiri Alat Tulis');

        $a = $this->barang('Barang Ringkasan A');
        $b = $this->barang('Barang Ringkasan B');

        app(BarangMasukService::class)->simpan([
            'tanggal' => '2026-02-03',
            'supplier_id' => $sumber->id,
            'no_faktur_supplier' => 'FKT-RINGKAS',
            'items' => [
                ['barang_id' => $a->id, 'jumlah' => 5, 'harga_beli' => 1000],
                ['barang_id' => $b->id, 'jumlah' => 3, 'harga_beli' => 2000],
            ],
        ], $admin->id);

        $this->actingAs($admin)->get('/supplier')
            ->assertOk()
            ->assertSee('UD Sumber Makmur')
            ->assertSee('CV Mandiri Alat Tulis')
            ->assertSee('Supplier Bertransaksi')
            ->assertSee('Total Nota Masuk')
            ->assertSee('Total Nilai Pembelian')
            ->assertSee('Rp 11.000')
            ->assertSee('3 Feb 2026');

        $this->actingAs($admin)->get(route('supplier.index', ['cari' => '  sumber   makmur  ']))
            ->assertOk()
            ->assertSee('UD Sumber Makmur')
            ->assertDontSee('CV Mandiri Alat Tulis');
    }

    public function test_nama_supplier_duplikat_ditolak_dan_supplier_berriwayat_tidak_bisa_dihapus(): void
    {
        $admin = $this->user();
        $supplier = $this->supplier('Toko Segar Jaya');

        $this->actingAs($admin)->post('/supplier', [
            'nama_supplier' => '  toko   segar   jaya ',
            'telepon' => '021-1',
            'alamat' => 'Jl. Test',
        ])->assertSessionHasErrors('nama_supplier');

        $this->assertSame(1, Supplier::count());

        $barang = $this->barang('Barang Untuk Supplier');
        app(BarangMasukService::class)->simpan([
            'tanggal' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'items' => [
                ['barang_id' => $barang->id, 'jumlah' => 1, 'harga_beli' => 1000],
            ],
        ], $admin->id);

        $this->actingAs($admin)->delete('/supplier/'.$supplier->id)
            ->assertRedirect(route('supplier.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('supplier', ['id' => $supplier->id]);
    }

    public function test_halaman_barang_filter_jenis_status_dan_pencarian_normal(): void
    {
        $admin = $this->user();
        $this->barang('Pulpen  Hitam', ['stok' => 50]);
        $this->barang('Jasa Fotokopi', ['is_jasa' => true, 'stok' => 0, 'stok_minimum' => 0]);
        $this->barang('Barang Nonaktif', ['is_aktif' => false]);

        $this->actingAs($admin)->get('/barang?jenis=jasa')
            ->assertOk()
            ->assertSee('Jasa Fotokopi')
            ->assertDontSee('Pulpen  Hitam')
            ->assertDontSee('Barang Nonaktif');

        $this->actingAs($admin)->get('/barang?jenis=barang')
            ->assertOk()
            ->assertSee('Pulpen  Hitam')
            ->assertDontSee('Jasa Fotokopi');

        $this->actingAs($admin)->get('/barang?status=nonaktif')
            ->assertOk()
            ->assertSee('Barang Nonaktif')
            ->assertDontSee('Pulpen  Hitam');

        $this->actingAs($admin)->get('/barang?cari=pulpen+hitam')
            ->assertOk()
            ->assertSee('Pulpen  Hitam')
            ->assertDontSee('Jasa Fotokopi');
    }

    public function test_tambah_barang_jasa_selalu_tanpa_stok(): void
    {
        $admin = $this->user();

        $this->actingAs($admin)->post('/barang', [
            'nama_barang' => 'Jasa Print Warna',
            'kategori_id' => $this->kategori()->id,
            'satuan' => 'lembar',
            'harga_beli' => 100,
            'harga_jual' => 500,
            'stok_minimum' => 99,
            'is_jasa' => '1',
            'is_aktif' => '1',
        ])->assertRedirect(route('barang.index'))->assertSessionHas('success');

        $barang = Barang::where('nama_normal', 'jasa print warna')->firstOrFail();

        $this->assertTrue($barang->is_jasa);
        $this->assertSame(0, $barang->stok);
        $this->assertSame(0, $barang->stok_minimum);
        $this->assertNotEmpty($barang->kode_barang);
    }

    public function test_stok_tidak_bisa_diubah_lewat_form_master_barang(): void
    {
        $admin = $this->user();
        $barang = $this->barang('Barang Stok Tetap', ['stok' => 12]);

        $this->actingAs($admin)->post('/barang', [
            'nama_barang' => 'Barang Baru Injeksi Stok',
            'kategori_id' => $this->kategori()->id,
            'satuan' => 'pcs',
            'harga_beli' => 1000,
            'harga_jual' => 2000,
            'stok_minimum' => 1,
            'stok' => 999,
        ])->assertRedirect(route('barang.index'));

        $baru = Barang::where('nama_normal', 'barang baru injeksi stok')->firstOrFail();
        $this->assertSame(0, $baru->stok);

        $this->actingAs($admin)->put('/barang/'.$barang->id, [
            'nama_barang' => 'Barang Stok Tetap',
            'kategori_id' => $barang->kategori_id,
            'satuan' => 'pcs',
            'harga_beli' => 1000,
            'harga_jual' => 2000,
            'stok_minimum' => 1,
            'stok' => 999,
            'is_aktif' => '1',
        ])->assertRedirect(route('barang.index'));

        $this->assertSame(12, $barang->fresh()->stok);
    }

    public function test_ubah_menjadi_jasa_ditolak_jika_stok_masih_ada(): void
    {
        $admin = $this->user();
        $barang = $this->barang('Barang Akan Jadi Jasa', ['stok' => 4]);

        $this->actingAs($admin)->put('/barang/'.$barang->id, [
            'nama_barang' => 'Barang Akan Jadi Jasa',
            'kategori_id' => $barang->kategori_id,
            'satuan' => 'pcs',
            'harga_beli' => 1000,
            'harga_jual' => 2000,
            'stok_minimum' => 2,
            'is_jasa' => '1',
            'is_aktif' => '1',
        ])->assertSessionHasErrors('is_jasa');

        $barang->refresh();
        $this->assertFalse($barang->is_jasa);
        $this->assertSame(4, $barang->stok);
    }

    public function test_ubah_menjadi_jasa_diizinkan_jika_stok_sudah_nol(): void
    {
        $admin = $this->user();
        $barang = $this->barang('Barang Tanpa Stok', ['stok' => 0, 'stok_minimum' => 3]);

        $this->actingAs($admin)->put('/barang/'.$barang->id, [
            'nama_barang' => 'Barang Tanpa Stok',
            'kategori_id' => $barang->kategori_id,
            'satuan' => 'pcs',
            'harga_beli' => 1000,
            'harga_jual' => 2000,
            'stok_minimum' => 3,
            'is_jasa' => '1',
            'is_aktif' => '1',
        ])->assertRedirect(route('barang.index'))->assertSessionHas('success');

        $barang->refresh();
        $this->assertTrue($barang->is_jasa);
        $this->assertSame(0, $barang->stok_minimum);
    }
}
