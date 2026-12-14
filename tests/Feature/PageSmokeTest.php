<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\DetailTransaksi;
use App\Models\Kategori;
use App\Models\Supplier;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    private function buatData(): array
    {
        $admin = User::create([
            'name' => 'Admin Smoke',
            'username' => 'admin_smoke',
            'email' => 'admin_smoke@test.local',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kasir = User::create([
            'name' => 'Kasir Smoke',
            'username' => 'kasir_smoke',
            'email' => 'kasir_smoke@test.local',
            'password' => bcrypt('password'),
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $kategori = Kategori::create(['nama_kategori' => 'Smoke Kategori', 'keterangan' => 'Tes']);
        Supplier::create(['nama_supplier' => 'Smoke Supplier', 'telepon' => '021-1', 'alamat' => 'Tes']);

        $barang = Barang::create([
            'kode_barang' => 'SMK-001',
            'nama_barang' => 'Barang Smoke',
            'kategori_id' => $kategori->id,
            'satuan' => 'pcs',
            'harga_beli' => 1000,
            'harga_jual' => 2000,
            'stok' => 10,
            'stok_minimum' => 2,
            'is_aktif' => true,
        ]);

        $transaksi = Transaksi::create([
            'no_transaksi' => 'TRX-SMOKE-0001',
            'idempotency_key' => 'smoke-key',
            'sumber' => 'kasir',
            'user_id' => $kasir->id,
            'tanggal' => now()->toDateString(),
            'total' => 2000,
            'bayar' => 5000,
            'kembalian' => 3000,
        ]);

        DetailTransaksi::create([
            'transaksi_id' => $transaksi->id,
            'barang_id' => $barang->id,
            'jumlah' => 1,
            'harga_jual' => 2000,
            'subtotal' => 2000,
        ]);

        return [$admin, $kasir, $barang];
    }

    public function test_semua_halaman_admin_dapat_dibuka(): void
    {
        [$admin] = $this->buatData();

        $this->actingAs($admin);

        foreach ([
            '/',
            '/kategori',
            '/barang',
            '/supplier',
            '/barang-masuk',
            '/penyesuaian-stok',
            '/kasir',
            '/transaksi',
            '/transaksi/TRX-SMOKE-0001',
            '/transaksi/TRX-SMOKE-0001/cetak',
            '/mutasi-stok',
            '/log-checkout-gagal',
            '/simulasi-online',
            '/laporan',
            '/laporan/stok',
            '/laporan/penjualan',
            '/laporan/barang-masuk',
            '/laporan/export/stok-csv',
            '/laporan/export/penjualan-csv',
            '/laporan/export/barang-masuk-csv',
            '/pengguna',
            '/profil',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_layout_admin_menampilkan_sidebar_topbar_dan_breadcrumb(): void
    {
        [$admin] = $this->buatData();

        $response = $this->actingAs($admin)->get('/');

        $response->assertOk()
            ->assertSee('sk-sidebar', false)
            ->assertSee('sk-topbar', false)
            ->assertSee('sk-breadcrumb', false)
            ->assertSee('sk-offcanvas', false)
            ->assertSee('Smart Koperasi System')
            ->assertSee('Master Data')
            ->assertSee('Inventaris')
            ->assertSee('Pengguna')
            ->assertSee('&copy; 2026 Smart Koperasi System', false);
    }

    public function test_menu_kasir_tidak_menampilkan_menu_admin(): void
    {
        [, $kasir] = $this->buatData();

        $response = $this->actingAs($kasir)->get('/');

        $response->assertOk()
            ->assertSee('Daftar Barang')
            ->assertSee('Riwayat Transaksi')
            ->assertDontSee('Master Data')
            ->assertDontSee('Log Checkout Gagal')
            ->assertDontSee('Simulasi Online')
            ->assertDontSee('Pengguna');
    }

    public function test_halaman_kasir_dan_pembatasan_akses(): void
    {
        [, $kasir] = $this->buatData();

        $this->actingAs($kasir);

        foreach (['/', '/kasir', '/transaksi', '/transaksi/TRX-SMOKE-0001', '/barang', '/profil'] as $url) {
            $this->get($url)->assertOk();
        }

        foreach (['/kategori', '/supplier', '/barang-masuk', '/penyesuaian-stok', '/mutasi-stok', '/log-checkout-gagal', '/simulasi-online', '/laporan', '/pengguna'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }
}
