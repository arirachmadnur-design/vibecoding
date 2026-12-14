<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\DetailTransaksi;
use App\Models\Kategori;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function data(): array
    {
        $admin = User::create([
            'name' => 'Admin Dashboard',
            'username' => 'admin_dashboard',
            'email' => 'admin_dashboard@test.local',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kasir = User::create([
            'name' => 'Kasir Dashboard',
            'username' => 'kasir_dashboard',
            'email' => 'kasir_dashboard@test.local',
            'password' => bcrypt('password'),
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $kategori = Kategori::create(['nama_kategori' => 'Kategori Dashboard']);

        $barang = Barang::create([
            'kode_barang' => 'DASH-001',
            'nama_barang' => 'Barang Dashboard',
            'kategori_id' => $kategori->id,
            'satuan' => 'pcs',
            'harga_beli' => 1000,
            'harga_jual' => 2000,
            'stok' => 20,
            'stok_minimum' => 2,
            'is_aktif' => true,
        ]);

        $buatTransaksi = function (string $no, string $tanggal, int $jumlah, int $total, string $key) use ($kasir, $barang) {
            $transaksi = Transaksi::create([
                'no_transaksi' => $no,
                'idempotency_key' => $key,
                'sumber' => 'kasir',
                'user_id' => $kasir->id,
                'tanggal' => $tanggal,
                'total' => $total,
                'bayar' => $total + 1000,
                'kembalian' => 1000,
            ]);

            DetailTransaksi::create([
                'transaksi_id' => $transaksi->id,
                'barang_id' => $barang->id,
                'jumlah' => $jumlah,
                'harga_jual' => 2000,
                'subtotal' => $total,
            ]);

            return $transaksi;
        };

        $buatTransaksi('TRX-DASH-0001', now()->toDateString(), 2, 4000, 'dash-key-1');
        $buatTransaksi('TRX-DASH-0002', now()->subYear()->toDateString(), 1, 2000, 'dash-key-2');

        return [$admin, $kasir, $barang];
    }

    public function test_endpoint_data_dashboard_admin_mengembalikan_agregasi_tahun(): void
    {
        [$admin] = $this->data();

        $tahun = (int) now()->year;

        $response = $this->actingAs($admin)->getJson('/dashboard/data?tahun=' . $tahun);

        $response->assertOk()
            ->assertJsonPath('tahun', $tahun)
            ->assertJsonPath('tahunSebelumnya', $tahun - 1)
            ->assertJsonCount(12, 'line.labels')
            ->assertJsonCount(12, 'line.current')
            ->assertJsonCount(5, 'bar.labels')
            ->assertJsonPath('topBarang.0.total_terjual', 2)
            ->assertJsonPath('topBarang.0.total_pendapatan', 4000)
            ->assertJsonPath('kategori.0.total_pendapatan', 4000);

        $this->assertSame(4000, array_sum($response->json('line.current')));
        $this->assertContains($tahun, $response->json('tahunTersedia'));
        $this->assertContains($tahun - 1, $response->json('tahunTersedia'));
    }

    public function test_filter_tahun_mengubah_data_barang_terlaris(): void
    {
        [$admin] = $this->data();

        $tahunLalu = (int) now()->subYear()->year;

        $response = $this->actingAs($admin)->getJson('/dashboard/data?tahun=' . $tahunLalu);

        $response->assertOk()
            ->assertJsonPath('tahun', $tahunLalu)
            ->assertJsonPath('topBarang.0.total_terjual', 1)
            ->assertJsonPath('topBarang.0.total_pendapatan', 2000);
    }

    public function test_dashboard_admin_menampilkan_kartu_chart_dan_tabel(): void
    {
        [$admin] = $this->data();

        $response = $this->actingAs($admin)->get('/');

        $response->assertOk()
            ->assertSee('Pendapatan Bulan Ini')
            ->assertSee('Transaksi Hari Ini')
            ->assertSee('Tren Pendapatan Bulanan')
            ->assertSee('Penjualan per Kategori')
            ->assertSee('Barang Terlaris')
            ->assertSee('Kasir Terbaik')
            ->assertSee('Barang Terbaru')
            ->assertSee('Transaksi Terbaru')
            ->assertSee('chartLine', false)
            ->assertSee('chartKategori', false)
            ->assertSee('chartBar', false)
            ->assertSee('chartPie', false)
            ->assertSee('chartSumber', false)
            ->assertSee('tableTransaksi', false)
            ->assertSee('dataTables.buttons', false);
    }

    public function test_kasir_tidak_boleh_mengakses_endpoint_data_dashboard_admin(): void
    {
        [, $kasir] = $this->data();

        $this->actingAs($kasir)->getJson('/dashboard/data')->assertForbidden();
    }

    public function test_dashboard_kasir_menampilkan_tiga_kartu_dan_transaksi_terakhir(): void
    {
        [, $kasir] = $this->data();

        $response = $this->actingAs($kasir)->get('/');

        $response->assertOk()
            ->assertSee('Dashboard Kasir')
            ->assertSee('Transaksi Hari Ini')
            ->assertSee('Penjualan Hari Ini')
            ->assertSee('Barang Terjual')
            ->assertSee('Buka Kasir')
            ->assertSee('5 Transaksi Terakhir')
            ->assertSee('TRX-DASH-0001')
            ->assertDontSee('Dashboard Admin');
    }
}
