<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\Kategori;
use App\Models\MutasiStok;
use App\Models\Supplier;
use App\Models\User;
use App\Services\BarangMasukService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BarangMasukTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'admin'): User
    {
        return User::create([
            'name' => ucfirst($role).' Barang Masuk',
            'username' => $role.'_bm_'.uniqid(),
            'email' => $role.'_bm_'.uniqid().'@test.local',
            'password' => bcrypt('password'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function supplier(string $nama = 'Supplier Uji'): Supplier
    {
        return Supplier::create([
            'nama_supplier' => $nama.' '.uniqid(),
            'telepon' => '021-555-'.random_int(1000, 9999),
            'alamat' => 'Jl. Supplier Uji',
        ]);
    }

    private function barang(string $kode, int $stok = 10, bool $jasa = false): Barang
    {
        $kategori = Kategori::firstOrCreate(
            ['nama_kategori' => 'Kategori Barang Masuk'],
            ['keterangan' => 'Kategori untuk pengujian']
        );

        return Barang::create([
            'kode_barang' => $kode,
            'nama_barang' => 'Barang '.$kode,
            'kategori_id' => $kategori->id,
            'satuan' => 'pcs',
            'harga_beli' => 1000,
            'harga_jual' => 2000,
            'stok' => $jasa ? 0 : $stok,
            'stok_minimum' => $jasa ? 0 : 2,
            'is_aktif' => true,
            'is_jasa' => $jasa,
        ]);
    }

    /**
     * @param  array<int, array{barang_id:int, jumlah:int, harga_beli:int}>  $items
     */
    private function buatNota(User $admin, Supplier $supplier, array $items, array $extra = []): string
    {
        return app(BarangMasukService::class)->simpan(array_merge([
            'tanggal' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'keterangan' => 'Nota pengujian',
            'items' => $items,
        ], $extra), $admin->id);
    }

    public function test_satu_nota_dapat_berisi_banyak_barang_dan_stok_bertambah(): void
    {
        $admin = $this->user();
        $supplier = $this->supplier();
        $a = $this->barang('BM-001', 10);
        $b = $this->barang('BM-002', 20);

        $response = $this->actingAs($admin)->post('/barang-masuk', [
            'tanggal' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'no_faktur_supplier' => 'FKT-100',
            'keterangan' => 'Restock mingguan',
            'items' => [
                ['barang_id' => $a->id, 'jumlah' => 5, 'harga_beli' => 1200],
                ['barang_id' => $b->id, 'jumlah' => 2, 'harga_beli' => 1500],
            ],
        ]);

        $response->assertRedirect(route('barang-masuk.index'))->assertSessionHas('success');

        $this->assertSame(2, BarangMasuk::count());
        $this->assertSame(1, BarangMasuk::distinct()->count('no_nota'));
        $this->assertSame(2, MutasiStok::count());

        $this->assertDatabaseHas('barang', [
            'id' => $a->id,
            'stok' => 15,
            'harga_beli' => 1200,
            'supplier_terakhir_id' => $supplier->id,
        ]);
        $this->assertDatabaseHas('barang', ['id' => $b->id, 'stok' => 22, 'harga_beli' => 1500]);

        $this->assertDatabaseHas('mutasi_stok', [
            'barang_id' => $a->id,
            'tipe' => 'masuk',
            'jumlah' => 5,
            'stok_sebelum' => 10,
            'stok_sesudah' => 15,
            'referensi_tipe' => 'barang_masuk',
        ]);
        $this->assertDatabaseHas('mutasi_stok', [
            'barang_id' => $b->id,
            'tipe' => 'masuk',
            'jumlah' => 2,
            'stok_sebelum' => 20,
            'stok_sesudah' => 22,
        ]);
    }

    public function test_barang_duplikat_dan_barang_jasa_ditolak_tanpa_perubahan_stok(): void
    {
        $admin = $this->user();
        $supplier = $this->supplier();
        $fisik = $this->barang('BM-010', 10);
        $jasa = $this->barang('BM-011', 0, true);

        $this->actingAs($admin)->post('/barang-masuk', [
            'tanggal' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'items' => [
                ['barang_id' => $fisik->id, 'jumlah' => 1, 'harga_beli' => 1000],
                ['barang_id' => $fisik->id, 'jumlah' => 2, 'harga_beli' => 1000],
            ],
        ])->assertSessionHasErrors('items.0.barang_id');

        $this->actingAs($admin)->post('/barang-masuk', [
            'tanggal' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'items' => [
                ['barang_id' => $jasa->id, 'jumlah' => 1, 'harga_beli' => 100],
            ],
        ])->assertSessionHasErrors('items.0.barang_id');

        $this->assertSame(0, BarangMasuk::count());
        $this->assertSame(0, MutasiStok::count());
        $this->assertDatabaseHas('barang', ['id' => $fisik->id, 'stok' => 10]);
    }

    public function test_payload_form_lama_satu_baris_tetap_diterima(): void
    {
        $admin = $this->user();
        $supplier = $this->supplier();
        $barang = $this->barang('BM-020', 10);

        $this->actingAs($admin)->post('/barang-masuk', [
            'tanggal' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'barang_id' => $barang->id,
            'jumlah' => 3,
            'harga_beli' => 1100,
            'keterangan' => 'Payload lama',
        ])->assertRedirect(route('barang-masuk.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('barang', ['id' => $barang->id, 'stok' => 13]);
        $this->assertSame(1, BarangMasuk::count());
    }

    public function test_saran_barang_dan_supplier_hanya_untuk_admin_dan_menyaring_jasa(): void
    {
        $admin = $this->user();
        $kasir = $this->user('kasir');
        $fisik = $this->barang('SARAN-001', 10);
        $this->barang('SARAN-002', 0, true);
        $supplier = $this->supplier('CV Mandiri');

        $this->actingAs($admin)->getJson('/admin/saran/barang?q=SARAN-001')
            ->assertOk()
            ->assertJsonPath('status', 'berhasil')
            ->assertJsonPath('data.0.id', $fisik->id);

        $this->actingAs($admin)->getJson('/admin/saran/barang?q=SARAN-002')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($admin)->getJson('/admin/saran/supplier?q='.urlencode($supplier->nama_supplier))
            ->assertOk()
            ->assertJsonPath('data.0.id', $supplier->id);

        $this->actingAs($kasir)->getJson('/admin/saran/barang')->assertForbidden();
        $this->actingAs($kasir)->getJson('/admin/saran/supplier')->assertForbidden();
    }

    public function test_index_menampilkan_riwayat_dikelompokkan_per_nota(): void
    {
        $admin = $this->user();
        $supplier = $this->supplier();
        $a = $this->barang('GRUP-001', 10);
        $b = $this->barang('GRUP-002', 10);

        $noNota = $this->buatNota($admin, $supplier, [
            ['barang_id' => $a->id, 'jumlah' => 2, 'harga_beli' => 1000],
            ['barang_id' => $b->id, 'jumlah' => 3, 'harga_beli' => 1000],
        ]);

        $this->actingAs($admin)->get('/barang-masuk')
            ->assertOk()
            ->assertSee($noNota)
            ->assertSee('Barang GRUP-001')
            ->assertSee('Barang GRUP-002')
            ->assertSee(route('barang-masuk.edit', $noNota), false)
            ->assertSee(route('barang-masuk.destroy', $noNota), false);
    }

    public function test_halaman_edit_menampilkan_item_dan_harga_nota(): void
    {
        $admin = $this->user();
        $supplier = $this->supplier();
        $barang = $this->barang('EDIT-001', 10);

        $noNota = $this->buatNota($admin, $supplier, [
            ['barang_id' => $barang->id, 'jumlah' => 5, 'harga_beli' => 1234],
        ]);

        $this->actingAs($admin)->get('/barang-masuk/'.$noNota.'/edit')
            ->assertOk()
            ->assertSee($noNota)
            ->assertSee('Barang EDIT-001')
            ->assertSee('items[0][barang_id]', false)
            ->assertSee('value="5"', false)
            ->assertSee('value="1234"', false);
    }

    public function test_edit_nota_mengoreksi_stok_dan_mencatat_mutasi_selisih(): void
    {
        $admin = $this->user();
        $supplier = $this->supplier();
        $a = $this->barang('EDIT-010', 10);
        $b = $this->barang('EDIT-011', 30);
        $c = $this->barang('EDIT-012', 0);

        $noNota = $this->buatNota($admin, $supplier, [
            ['barang_id' => $a->id, 'jumlah' => 5, 'harga_beli' => 1200],
            ['barang_id' => $b->id, 'jumlah' => 2, 'harga_beli' => 1500],
        ]);

        $this->actingAs($admin)->put('/barang-masuk/'.$noNota, [
            'tanggal' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'keterangan' => 'Setelah edit',
            'items' => [
                ['barang_id' => $a->id, 'jumlah' => 3, 'harga_beli' => 1250],
                ['barang_id' => $c->id, 'jumlah' => 4, 'harga_beli' => 900],
            ],
        ])->assertRedirect(route('barang-masuk.index'))->assertSessionHas('success');

        $this->assertSame(2, BarangMasuk::where('no_nota', $noNota)->count());
        $this->assertDatabaseMissing('barang_masuk', ['no_nota' => $noNota, 'barang_id' => $b->id]);

        $this->assertDatabaseHas('barang', ['id' => $a->id, 'stok' => 13, 'harga_beli' => 1250]);
        $this->assertDatabaseHas('barang', ['id' => $b->id, 'stok' => 30]);
        $this->assertDatabaseHas('barang', ['id' => $c->id, 'stok' => 4, 'harga_beli' => 900]);

        $this->assertDatabaseHas('mutasi_stok', [
            'barang_id' => $a->id,
            'tipe' => 'keluar',
            'jumlah' => 2,
            'stok_sebelum' => 15,
            'stok_sesudah' => 13,
        ]);
        $this->assertDatabaseHas('mutasi_stok', [
            'barang_id' => $b->id,
            'tipe' => 'keluar',
            'jumlah' => 2,
            'stok_sebelum' => 32,
            'stok_sesudah' => 30,
        ]);
        $this->assertDatabaseHas('mutasi_stok', [
            'barang_id' => $c->id,
            'tipe' => 'masuk',
            'jumlah' => 4,
            'stok_sebelum' => 0,
            'stok_sesudah' => 4,
        ]);
    }

    public function test_edit_ditolak_jika_pengurangan_stok_tidak_cukup(): void
    {
        $admin = $this->user();
        $supplier = $this->supplier();
        $a = $this->barang('EDIT-020', 10);
        $b = $this->barang('EDIT-021', 0);

        $noNota = $this->buatNota($admin, $supplier, [
            ['barang_id' => $a->id, 'jumlah' => 10, 'harga_beli' => 1000],
        ]);

        // Stok nota sudah terpakai sebagian oleh penjualan.
        $a->update(['stok' => 4]);

        $this->actingAs($admin)->put('/barang-masuk/'.$noNota, [
            'tanggal' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'items' => [
                ['barang_id' => $a->id, 'jumlah' => 1, 'harga_beli' => 1000],
                ['barang_id' => $b->id, 'jumlah' => 1, 'harga_beli' => 1000],
            ],
        ])->assertSessionHasErrors('items');

        $this->assertDatabaseHas('barang', ['id' => $a->id, 'stok' => 4]);
        $this->assertDatabaseHas('barang', ['id' => $b->id, 'stok' => 0]);
        $this->assertSame(1, BarangMasuk::where('no_nota', $noNota)->count());
    }

    public function test_hapus_nota_mengoreksi_stok_dan_menghapus_semua_baris(): void
    {
        $admin = $this->user();
        $supplier = $this->supplier();
        $a = $this->barang('HAPUS-001', 10);
        $b = $this->barang('HAPUS-002', 5);

        $noNota = $this->buatNota($admin, $supplier, [
            ['barang_id' => $a->id, 'jumlah' => 5, 'harga_beli' => 1100],
            ['barang_id' => $b->id, 'jumlah' => 3, 'harga_beli' => 1200],
        ]);

        $this->actingAs($admin)->delete('/barang-masuk/'.$noNota)
            ->assertRedirect(route('barang-masuk.index'))
            ->assertSessionHas('success');

        $this->assertSame(0, BarangMasuk::where('no_nota', $noNota)->count());
        $this->assertDatabaseHas('barang', ['id' => $a->id, 'stok' => 10]);
        $this->assertDatabaseHas('barang', ['id' => $b->id, 'stok' => 5]);

        $this->assertDatabaseHas('mutasi_stok', [
            'barang_id' => $a->id,
            'tipe' => 'keluar',
            'jumlah' => 5,
            'stok_sebelum' => 15,
            'stok_sesudah' => 10,
        ]);
    }

    public function test_hapus_nota_ditolak_jika_stok_sudah_terpakai(): void
    {
        $admin = $this->user();
        $supplier = $this->supplier();
        $a = $this->barang('HAPUS-010', 10);

        $noNota = $this->buatNota($admin, $supplier, [
            ['barang_id' => $a->id, 'jumlah' => 5, 'harga_beli' => 1100],
        ]);

        $a->update(['stok' => 2]);

        $this->actingAs($admin)->delete('/barang-masuk/'.$noNota)
            ->assertRedirect(route('barang-masuk.index'))
            ->assertSessionHas('error');

        $this->assertSame(1, BarangMasuk::where('no_nota', $noNota)->count());
        $this->assertDatabaseHas('barang', ['id' => $a->id, 'stok' => 2]);
    }

    public function test_nota_tidak_ditemukan_dan_kasir_tidak_boleh_mengubah_barang_masuk(): void
    {
        $admin = $this->user();
        $kasir = $this->user('kasir');

        $this->actingAs($admin)->get('/barang-masuk/BM-TIDAK-ADA/edit')
            ->assertRedirect(route('barang-masuk.index'))
            ->assertSessionHas('error');

        $this->actingAs($kasir)->post('/barang-masuk', [])->assertForbidden();
        $this->actingAs($kasir)->get('/barang-masuk/BM-TIDAK-ADA/edit')->assertForbidden();
        $this->actingAs($kasir)->put('/barang-masuk/BM-TIDAK-ADA', [])->assertForbidden();
        $this->actingAs($kasir)->delete('/barang-masuk/BM-TIDAK-ADA')->assertForbidden();
    }

    public function test_upload_foto_barang_baru_tersimpan_dan_mengisi_foto_barang(): void
    {
        Storage::fake('public');

        $admin = $this->user();
        $supplier = $this->supplier();
        $barang = $this->barang('FOTO-001', 0);

        $this->actingAs($admin)->post('/barang-masuk', [
            'tanggal' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'items' => [
                [
                    'barang_id' => $barang->id,
                    'jumlah' => 5,
                    'harga_beli' => 1000,
                    'foto' => UploadedFile::fake()->image('foto-baru.jpg', 200, 200),
                ],
            ],
        ])->assertRedirect(route('barang-masuk.index'))->assertSessionHasNoErrors();

        $barang->refresh();

        $this->assertNotNull($barang->foto);
        $this->assertStringStartsWith('barang/', $barang->foto);
        Storage::disk('public')->assertExists($barang->foto);
        $this->assertDatabaseHas('barang', ['id' => $barang->id, 'stok' => 5]);
    }

    public function test_ganti_foto_pada_edit_menghapus_file_lama_dan_menyimpan_file_baru(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('barang/foto-lama.jpg', 'foto lama');

        $admin = $this->user();
        $supplier = $this->supplier();
        $barang = $this->barang('FOTO-010', 10);
        $barang->update(['foto' => 'barang/foto-lama.jpg']);

        $noNota = $this->buatNota($admin, $supplier, [
            ['barang_id' => $barang->id, 'jumlah' => 5, 'harga_beli' => 1000],
        ]);

        $this->actingAs($admin)->put('/barang-masuk/'.$noNota, [
            'tanggal' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'items' => [
                [
                    'barang_id' => $barang->id,
                    'jumlah' => 5,
                    'harga_beli' => 1000,
                    'foto' => UploadedFile::fake()->image('foto-baru.png', 200, 200),
                ],
            ],
        ])->assertRedirect(route('barang-masuk.index'))->assertSessionHasNoErrors();

        $barang->refresh();

        $this->assertNotSame('barang/foto-lama.jpg', $barang->foto);
        Storage::disk('public')->assertMissing('barang/foto-lama.jpg');
        Storage::disk('public')->assertExists($barang->foto);
    }

    public function test_hapus_foto_pada_edit_menghapus_file_dan_mengosongkan_kolom_foto(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('barang/foto-hapus.jpg', 'foto lama');

        $admin = $this->user();
        $supplier = $this->supplier();
        $barang = $this->barang('FOTO-020', 10);
        $barang->update(['foto' => 'barang/foto-hapus.jpg']);

        $noNota = $this->buatNota($admin, $supplier, [
            ['barang_id' => $barang->id, 'jumlah' => 5, 'harga_beli' => 1000],
        ]);

        $this->actingAs($admin)->put('/barang-masuk/'.$noNota, [
            'tanggal' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'items' => [
                [
                    'barang_id' => $barang->id,
                    'jumlah' => 5,
                    'harga_beli' => 1000,
                    'hapus_foto' => 1,
                ],
            ],
        ])->assertRedirect(route('barang-masuk.index'))->assertSessionHasNoErrors();

        $barang->refresh();

        $this->assertNull($barang->foto);
        Storage::disk('public')->assertMissing('barang/foto-hapus.jpg');
    }

    public function test_foto_bukan_gambar_atau_lebih_dari_dua_mb_ditolak_tanpa_perubahan_stok(): void
    {
        Storage::fake('public');

        $admin = $this->user();
        $supplier = $this->supplier();
        $barang = $this->barang('FOTO-030', 10);

        $this->actingAs($admin)->post('/barang-masuk', [
            'tanggal' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'items' => [
                [
                    'barang_id' => $barang->id,
                    'jumlah' => 3,
                    'harga_beli' => 1000,
                    'foto' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
                ],
            ],
        ])->assertSessionHasErrors('items.0.foto');

        $this->actingAs($admin)->post('/barang-masuk', [
            'tanggal' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'items' => [
                [
                    'barang_id' => $barang->id,
                    'jumlah' => 3,
                    'harga_beli' => 1000,
                    'foto' => UploadedFile::fake()->image('terlalu-besar.jpg', 200, 200)->size(3000),
                ],
            ],
        ])->assertSessionHasErrors('items.0.foto');

        $this->assertSame(0, BarangMasuk::count());
        $this->assertDatabaseHas('barang', ['id' => $barang->id, 'stok' => 10]);
        $this->assertSame([], Storage::disk('public')->allFiles('barang'));
    }

    public function test_rollback_transaksi_tidak_meninggalkan_file_foto_baru(): void
    {
        Storage::fake('public');

        $admin = $this->user();
        $supplier = $this->supplier();
        $barang = $this->barang('FOTO-040', 10);

        $noNota = $this->buatNota($admin, $supplier, [
            ['barang_id' => $barang->id, 'jumlah' => 10, 'harga_beli' => 1000],
        ]);

        // Stok sudah terpakai sehingga koreksi edit akan ditolak oleh service.
        $barang->update(['stok' => 4]);

        $this->actingAs($admin)->put('/barang-masuk/'.$noNota, [
            'tanggal' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'items' => [
                [
                    'barang_id' => $barang->id,
                    'jumlah' => 1,
                    'harga_beli' => 1000,
                    'foto' => UploadedFile::fake()->image('rollback.jpg', 200, 200),
                ],
            ],
        ])->assertSessionHasErrors('items');

        $this->assertSame([], Storage::disk('public')->allFiles('barang'));
        $this->assertDatabaseHas('barang', ['id' => $barang->id, 'stok' => 4]);
        $this->assertSame(1, BarangMasuk::where('no_nota', $noNota)->count());
    }
}
