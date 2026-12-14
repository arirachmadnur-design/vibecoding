<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\DetailTransaksi;
use App\Models\Kategori;
use App\Models\LogCheckoutGagal;
use App\Models\MutasiStok;
use App\Models\Pengaturan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $role = 'kasir'): User
    {
        return User::create([
            'name' => ucfirst($role).' Test',
            'username' => $role.'_'.uniqid(),
            'email' => $role.'_'.uniqid().'@test.local',
            'password' => bcrypt('password'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function buatBarang(string $kode, int $stok, int $harga = 10000): Barang
    {
        $kategori = Kategori::firstOrCreate(['nama_kategori' => 'Kategori Test']);

        return Barang::create([
            'kode_barang' => $kode,
            'nama_barang' => 'Barang '.$kode,
            'kategori_id' => $kategori->id,
            'satuan' => 'pcs',
            'harga_beli' => max(0, $harga - 1000),
            'harga_jual' => $harga,
            'stok' => $stok,
            'stok_minimum' => 2,
            'is_aktif' => true,
        ]);
    }

    /** @test */
    public function test_checkout_lima_barang_semua_stok_cukup_berhasil(): void
    {
        $kasir = $this->buatUser('kasir');
        $barangs = collect([
            $this->buatBarang('T-001', 10, 10000),
            $this->buatBarang('T-002', 10, 15000),
            $this->buatBarang('T-003', 10, 20000),
            $this->buatBarang('T-004', 10, 25000),
            $this->buatBarang('T-005', 10, 30000),
        ]);

        $response = $this->actingAs($kasir)->postJson('/kasir/checkout', [
            'idempotency_key' => 'sukses-'.uniqid(),
            'metode_pembayaran' => 'tunai',
            'items' => [
                ['barang_id' => $barangs[0]->id, 'jumlah' => 2],
                ['barang_id' => $barangs[1]->id, 'jumlah' => 1],
                ['barang_id' => $barangs[2]->id, 'jumlah' => 1],
                ['barang_id' => $barangs[3]->id, 'jumlah' => 1],
                ['barang_id' => $barangs[4]->id, 'jumlah' => 1],
            ],
            'bayar' => 200000,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'berhasil')
            ->assertJsonPath('data.total', 110000)
            ->assertJsonPath('data.kembalian', 90000);

        $this->assertDatabaseCount('transaksi', 1);
        $this->assertDatabaseCount('detail_transaksi', 5);
        $this->assertDatabaseCount('log_checkout_gagal', 0);

        $this->assertDatabaseHas('barang', ['id' => $barangs[0]->id, 'stok' => 8]);
        $this->assertDatabaseHas('barang', ['id' => $barangs[1]->id, 'stok' => 9]);

        $this->assertSame(5, MutasiStok::where('referensi_tipe', 'transaksi')->count());
    }

    /** @test */
    public function test_checkout_gagal_total_jika_satu_barang_stok_nol(): void
    {
        $kasir = $this->buatUser('kasir');
        $barangs = collect([
            $this->buatBarang('G-001', 10),
            $this->buatBarang('G-002', 10),
            $this->buatBarang('G-003', 10),
            $this->buatBarang('G-004', 0),
            $this->buatBarang('G-005', 1),
        ]);

        $response = $this->actingAs($kasir)->postJson('/kasir/checkout', [
            'idempotency_key' => 'gagal-'.uniqid(),
            'metode_pembayaran' => 'tunai',
            'items' => $barangs->map(fn (Barang $b) => ['barang_id' => $b->id, 'jumlah' => 1])->all(),
            'bayar' => 200000,
        ]);

        $response->assertStatus(409)
            ->assertJsonPath('status', 'gagal')
            ->assertJsonPath('pesan', 'Transaksi dibatalkan seluruhnya. Tidak ada stok yang berubah.');

        $this->assertDatabaseCount('transaksi', 0);
        $this->assertDatabaseCount('detail_transaksi', 0);
        $this->assertSame(0, MutasiStok::count());

        foreach ($barangs as $barang) {
            $this->assertDatabaseHas('barang', ['id' => $barang->id, 'stok' => $barang->stok]);
        }

        $this->assertSame(1, LogCheckoutGagal::count());
    }

    /** @test */
    public function test_pembelian_online_menghabiskan_stok_lalu_checkout_kasir_gagal(): void
    {
        $admin = $this->buatUser('admin');
        $kasir = $this->buatUser('kasir');
        $barangs = collect([
            $this->buatBarang('O-001', 10),
            $this->buatBarang('O-002', 10),
            $this->buatBarang('O-003', 10),
            $this->buatBarang('O-004', 1),
            $this->buatBarang('O-005', 10),
        ]);

        // Simulasi online memakai QR, jadi admin harus sudah mengunggah QR.
        Pengaturan::simpan('qr_foto', 'pengaturan/qr-test.png');

        $this->actingAs($admin)->postJson('/simulasi-online/checkout', [
            'metode_pembayaran' => 'qr',
            'items' => [['barang_id' => $barangs[3]->id, 'jumlah' => 1]],
        ])->assertStatus(201);

        $this->assertDatabaseHas('barang', ['id' => $barangs[3]->id, 'stok' => 0]);

        $response = $this->actingAs($kasir)->postJson('/kasir/checkout', [
            'idempotency_key' => 'online-kasir-'.uniqid(),
            'metode_pembayaran' => 'tunai',
            'items' => $barangs->map(fn (Barang $b) => ['barang_id' => $b->id, 'jumlah' => 1])->all(),
            'bayar' => 200000,
        ]);

        $response->assertStatus(409);

        // Stok barang 1-3 tidak boleh berubah.
        $this->assertDatabaseHas('barang', ['id' => $barangs[0]->id, 'stok' => 10]);
        $this->assertDatabaseHas('barang', ['id' => $barangs[1]->id, 'stok' => 10]);
        $this->assertDatabaseHas('barang', ['id' => $barangs[2]->id, 'stok' => 10]);

        // Hanya transaksi online yang tersimpan.
        $this->assertDatabaseCount('transaksi', 1);
        $this->assertDatabaseHas('transaksi', ['sumber' => 'online']);
    }

    /** @test */
    public function test_idempotency_key_sama_hanya_membuat_satu_transaksi(): void
    {
        $kasir = $this->buatUser('kasir');
        $barang = $this->buatBarang('I-001', 10);
        $key = 'idem-'.uniqid();

        $payload = [
            'idempotency_key' => $key,
            'metode_pembayaran' => 'tunai',
            'items' => [['barang_id' => $barang->id, 'jumlah' => 1]],
            'bayar' => 10000,
        ];

        $this->actingAs($kasir)->postJson('/kasir/checkout', $payload)->assertStatus(201);
        $this->actingAs($kasir)->postJson('/kasir/checkout', $payload)->assertStatus(201);

        $this->assertDatabaseCount('transaksi', 1);
        $this->assertDatabaseCount('detail_transaksi', 1);
        $this->assertDatabaseHas('barang', ['id' => $barang->id, 'stok' => 9]);
    }

    /** @test */
    public function test_harga_palsu_dari_klien_diabaikan(): void
    {
        $kasir = $this->buatUser('kasir');
        $barang = $this->buatBarang('H-001', 10, 10000);

        $response = $this->actingAs($kasir)->postJson('/kasir/checkout', [
            'idempotency_key' => 'harga-'.uniqid(),
            'metode_pembayaran' => 'tunai',
            'items' => [[
                'barang_id' => $barang->id,
                'jumlah' => 1,
                'harga_jual' => 1,
                'subtotal' => 1,
            ]],
            'bayar' => 10000,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.total', 10000);

        $this->assertDatabaseHas('detail_transaksi', [
            'barang_id' => $barang->id,
            'harga_jual' => 10000,
            'subtotal' => 10000,
        ]);
    }

    /** @test */
    public function test_uang_bayar_kurang_menghasilkan_422_tanpa_perubahan_stok(): void
    {
        $kasir = $this->buatUser('kasir');
        $barang = $this->buatBarang('B-001', 10, 10000);

        $response = $this->actingAs($kasir)->postJson('/kasir/checkout', [
            'idempotency_key' => 'bayar-'.uniqid(),
            'metode_pembayaran' => 'tunai',
            'items' => [['barang_id' => $barang->id, 'jumlah' => 1]],
            'bayar' => 5000,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('status', 'gagal');

        $this->assertDatabaseHas('barang', ['id' => $barang->id, 'stok' => 10]);
        $this->assertDatabaseCount('transaksi', 0);
        $this->assertDatabaseCount('detail_transaksi', 0);
    }

    /** @test */
    public function test_kasir_tidak_boleh_mengakses_endpoint_admin(): void
    {
        $kasir = $this->buatUser('kasir');

        $this->actingAs($kasir)->get('/mutasi-stok')->assertForbidden();
        $this->actingAs($kasir)->get('/log-checkout-gagal')->assertForbidden();
        $this->actingAs($kasir)->get('/pengguna')->assertForbidden();
        $this->actingAs($kasir)->postJson('/simulasi-online/checkout', [
            'items' => [['barang_id' => 1, 'jumlah' => 1]],
        ])->assertForbidden();

        Sanctum::actingAs($kasir);
        $this->getJson('/api/mutasi-stok')->assertForbidden();
    }

    /** @test */
    public function test_exception_di_tengah_penyimpanan_merollback_semua_perubahan(): void
    {
        $kasir = $this->buatUser('kasir');
        $barangs = collect([
            $this->buatBarang('E-001', 10),
            $this->buatBarang('E-002', 10),
            $this->buatBarang('E-003', 10),
            $this->buatBarang('E-004', 10),
            $this->buatBarang('E-005', 10),
        ]);

        $counter = 0;
        $listener = function () use (&$counter) {
            $counter++;
            if ($counter === 4) {
                throw new \RuntimeException('Simulasi kegagalan saat menyimpan detail ke-4');
            }
        };

        Event::listen('eloquent.creating: '.DetailTransaksi::class, $listener);

        try {
            $response = $this->actingAs($kasir)->postJson('/kasir/checkout', [
                'idempotency_key' => 'exception-'.uniqid(),
                'metode_pembayaran' => 'tunai',
                'items' => $barangs->map(fn (Barang $b) => ['barang_id' => $b->id, 'jumlah' => 1])->all(),
                'bayar' => 200000,
            ]);
        } finally {
            Event::forget('eloquent.creating: '.DetailTransaksi::class);
        }

        $response->assertStatus(500);

        $this->assertDatabaseCount('transaksi', 0);
        $this->assertDatabaseCount('detail_transaksi', 0);
        $this->assertSame(0, MutasiStok::count());

        foreach ($barangs as $barang) {
            $this->assertDatabaseHas('barang', ['id' => $barang->id, 'stok' => 10]);
        }

        $this->assertSame(1, LogCheckoutGagal::count());
    }

    /** @test */
    public function test_api_login_dan_checkout_dengan_token_sanctum(): void
    {
        $kasir = $this->buatUser('kasir');
        $barang = $this->buatBarang('A-001', 10, 10000);

        $login = $this->postJson('/api/login', [
            'identifier' => $kasir->username,
            'password' => 'password',
        ])->assertOk();

        $token = $login->json('data.token');
        $this->assertNotEmpty($token);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/barang')
            ->assertOk()
            ->assertJsonPath('status', 'berhasil');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/keranjang/hitung', [
                'items' => [['barang_id' => $barang->id, 'jumlah' => 1]],
                'bayar' => 10000,
            ])
            ->assertOk()
            ->assertJsonPath('data.total', 10000)
            ->assertJsonPath('data.kembalian', 0);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/checkout', [
                'idempotency_key' => 'api-'.uniqid(),
                'metode_pembayaran' => 'tunai',
                'items' => [['barang_id' => $barang->id, 'jumlah' => 1]],
                'bayar' => 10000,
            ])
            ->assertStatus(201)
            ->assertJsonPath('status', 'berhasil');

        $this->assertDatabaseHas('barang', ['id' => $barang->id, 'stok' => 9]);
        $this->assertDatabaseCount('transaksi', 1);
    }

    /** @test */
    public function test_checkout_qr_stok_cukup_berhasil_dengan_bayar_otomatis_total(): void
    {
        $kasir = $this->buatUser('kasir');
        $barang = $this->buatBarang('QR-001', 10, 25000);

        Pengaturan::simpan('qr_foto', 'pengaturan/qr-test.png');
        Sanctum::actingAs($kasir);

        $response = $this->postJson('/api/checkout', [
            'idempotency_key' => 'qr-'.uniqid(),
            'metode_pembayaran' => 'qr',
            'items' => [['barang_id' => $barang->id, 'jumlah' => 2]],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'berhasil')
            ->assertJsonPath('data.metode_pembayaran', 'qr')
            ->assertJsonPath('data.total', 50000)
            ->assertJsonPath('data.bayar', 50000)
            ->assertJsonPath('data.kembalian', 0);

        $this->assertDatabaseHas('transaksi', [
            'metode_pembayaran' => 'qr',
            'total' => 50000,
            'bayar' => 50000,
            'kembalian' => 0,
        ]);
        $this->assertDatabaseHas('barang', ['id' => $barang->id, 'stok' => 8]);
    }

    /** @test */
    public function test_checkout_barang_jasa_tidak_mengurangi_stok_dan_tidak_membuat_mutasi(): void
    {
        $kasir = $this->buatUser('kasir');
        $fisik = $this->buatBarang('J-001', 10, 10000);

        $kategori = Kategori::firstOrCreate(['nama_kategori' => 'Kategori Test']);

        $jasa = Barang::create([
            'kode_barang' => 'J-002',
            'nama_barang' => 'Jasa Fotokopi',
            'kategori_id' => $kategori->id,
            'satuan' => 'lembar',
            'harga_beli' => 100,
            'harga_jual' => 500,
            'stok' => 0,
            'stok_minimum' => 0,
            'is_aktif' => true,
            'is_jasa' => true,
        ]);

        $response = $this->actingAs($kasir)->postJson('/kasir/checkout', [
            'idempotency_key' => 'jasa-'.uniqid(),
            'metode_pembayaran' => 'tunai',
            'items' => [
                ['barang_id' => $fisik->id, 'jumlah' => 1],
                ['barang_id' => $jasa->id, 'jumlah' => 25],
            ],
            'bayar' => 50000,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.total', 22500)
            ->assertJsonPath('data.kembalian', 27500);

        // Detail jasa tetap tersimpan, tetapi stoknya tidak berubah.
        $this->assertDatabaseCount('detail_transaksi', 2);
        $this->assertDatabaseHas('barang', ['id' => $fisik->id, 'stok' => 9]);
        $this->assertDatabaseHas('barang', ['id' => $jasa->id, 'stok' => 0]);

        // Hanya barang fisik yang menghasilkan mutasi stok.
        $this->assertSame(1, MutasiStok::count());
        $this->assertDatabaseHas('mutasi_stok', [
            'barang_id' => $fisik->id,
            'tipe' => 'keluar',
            'jumlah' => 1,
            'stok_sebelum' => 10,
            'stok_sesudah' => 9,
        ]);
        $this->assertDatabaseMissing('mutasi_stok', ['barang_id' => $jasa->id]);
    }
}
