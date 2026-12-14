<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\Kategori;
use App\Models\MutasiStok;
use App\Models\Supplier;
use App\Models\User;
use App\Support\NamaNormalizer;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Admin Koperasi',
                'email' => 'admin@koperasi.ac.id',
                'password' => 'password',
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['username' => 'kasir'],
            [
                'name' => 'Kasir Utama',
                'email' => 'kasir@koperasi.ac.id',
                'password' => 'password',
                'role' => 'kasir',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['username' => 'kasir2'],
            [
                'name' => 'Kasir Cadangan',
                'email' => 'kasir2@koperasi.ac.id',
                'password' => 'password',
                'role' => 'kasir',
                'is_active' => true,
            ]
        );

        $supplierData = [
            'sembako' => [
                'nama_supplier' => 'UD Sumber Makmur (grosir sembako & snack)',
                'telepon' => '021-5550101',
                'alamat' => 'Jl. Raya Kampus No. 12, Depok',
            ],
            'alat_tulis' => [
                'nama_supplier' => 'CV Mandiri Alat Tulis',
                'telepon' => '021-5550202',
                'alamat' => 'Jl. Pendidikan No. 45, Jakarta Selatan',
            ],
            'minuman' => [
                'nama_supplier' => 'Toko Segar Jaya (minuman)',
                'telepon' => '021-5550303',
                'alamat' => 'Jl. Merdeka No. 8, Bekasi',
            ],
            'merch' => [
                'nama_supplier' => 'CV Kampus Merch',
                'telepon' => '021-5550404',
                'alamat' => 'Jl. Kampus Raya No. 21, Depok',
            ],
            'elektronik' => [
                'nama_supplier' => 'Toko Elektronik Maju',
                'telepon' => '021-5550505',
                'alamat' => 'Jl. Teknologi No. 7, Tangerang',
            ],
        ];

        $suppliers = [];

        foreach ($supplierData as $key => $data) {
            $suppliers[$key] = Supplier::updateOrCreate(
                ['nama_normal' => NamaNormalizer::normalisasi($data['nama_supplier'])],
                $data
            );
        }

        $kategoriData = [
            'Alat Tulis' => [
                'keterangan' => 'Pulpen, pensil, penghapus, dan alat tulis lainnya',
                'supplier' => 'alat_tulis',
            ],
            'Buku & Kertas' => [
                'keterangan' => 'Buku tulis, kertas HVS, map, dan perlengkapan cetak',
                'supplier' => 'alat_tulis',
            ],
            'Makanan Ringan' => [
                'keterangan' => 'Snack, biskuit, keripik, dan makanan ringan',
                'supplier' => 'sembako',
            ],
            'Minuman' => [
                'keterangan' => 'Air mineral, teh, kopi, susu, dan minuman kemasan',
                'supplier' => 'minuman',
            ],
            'Kebutuhan Harian' => [
                'keterangan' => 'Tisu, sabun, masker, dan kebutuhan sehari-hari',
                'supplier' => 'sembako',
            ],
            'Perlengkapan Kuliah' => [
                'keterangan' => 'Kalkulator, flashdisk, mouse, dan alat kuliah',
                'supplier' => 'elektronik',
            ],
            'Merchandise Kampus' => [
                'keterangan' => 'Kaos, topi, tumbler, dan souvenir kampus',
                'supplier' => 'merch',
            ],
        ];

        $kategoris = [];

        foreach ($kategoriData as $nama => $data) {
            $kategoris[$nama] = Kategori::updateOrCreate(
                ['nama_kategori' => $nama],
                ['keterangan' => $data['keterangan']]
            );
        }

        $barangData = [
            'Alat Tulis' => [
                ['nama' => 'Pulpen Hitam', 'satuan' => 'pcs', 'beli' => 2000, 'jual' => 3000, 'stok' => 100, 'min' => 20],
                ['nama' => 'Pulpen Biru', 'satuan' => 'pcs', 'beli' => 2000, 'jual' => 3000, 'stok' => 100, 'min' => 20],
                ['nama' => 'Pensil 2B', 'satuan' => 'pcs', 'beli' => 1500, 'jual' => 2500, 'stok' => 80, 'min' => 20],
                ['nama' => 'Penghapus', 'satuan' => 'pcs', 'beli' => 1000, 'jual' => 2000, 'stok' => 60, 'min' => 15],
                ['nama' => 'Penggaris 30 cm', 'satuan' => 'pcs', 'beli' => 2500, 'jual' => 4000, 'stok' => 40, 'min' => 10],
                ['nama' => 'Spidol Whiteboard', 'satuan' => 'pcs', 'beli' => 7000, 'jual' => 10000, 'stok' => 30, 'min' => 8],
                ['nama' => 'Stabilo / Highlighter', 'satuan' => 'pcs', 'beli' => 6000, 'jual' => 9000, 'stok' => 30, 'min' => 8],
                ['nama' => 'Tipe-X Cair', 'satuan' => 'pcs', 'beli' => 5000, 'jual' => 7500, 'stok' => 30, 'min' => 8],
                ['nama' => 'Lem Stick', 'satuan' => 'pcs', 'beli' => 4000, 'jual' => 6000, 'stok' => 30, 'min' => 8],
                ['nama' => 'Gunting Kecil', 'satuan' => 'pcs', 'beli' => 5000, 'jual' => 8000, 'stok' => 20, 'min' => 5],
                ['nama' => 'Stapler Kecil', 'satuan' => 'pcs', 'beli' => 8000, 'jual' => 12000, 'stok' => 15, 'min' => 5],
                ['nama' => 'Isi Staples No.10', 'satuan' => 'pak', 'beli' => 2000, 'jual' => 3500, 'stok' => 40, 'min' => 10],
                ['nama' => 'Map Plastik', 'satuan' => 'pcs', 'beli' => 1500, 'jual' => 2500, 'stok' => 80, 'min' => 20],
                ['nama' => 'Amplop Putih', 'satuan' => 'pak', 'beli' => 8000, 'jual' => 12000, 'stok' => 20, 'min' => 5],
            ],
            'Buku & Kertas' => [
                ['nama' => 'Buku Tulis 38 Lembar', 'satuan' => 'pcs', 'beli' => 3500, 'jual' => 5000, 'stok' => 100, 'min' => 25],
                ['nama' => 'Buku Tulis 58 Lembar', 'satuan' => 'pcs', 'beli' => 5000, 'jual' => 7000, 'stok' => 80, 'min' => 20],
                ['nama' => 'Buku Folio Bergaris', 'satuan' => 'pcs', 'beli' => 12000, 'jual' => 16000, 'stok' => 30, 'min' => 8],
                ['nama' => 'Kertas HVS A4 (rim)', 'satuan' => 'rim', 'beli' => 48000, 'jual' => 55000, 'stok' => 20, 'min' => 5],
                ['nama' => 'Kertas HVS A4 (lembar, eceran)', 'satuan' => 'lembar', 'beli' => 150, 'jual' => 300, 'stok' => 500, 'min' => 100],
                ['nama' => 'Kertas Folio (lembar, eceran)', 'satuan' => 'lembar', 'beli' => 200, 'jual' => 400, 'stok' => 300, 'min' => 100],
                ['nama' => 'Binder / Ordner', 'satuan' => 'pcs', 'beli' => 18000, 'jual' => 25000, 'stok' => 15, 'min' => 5],
                ['nama' => 'Sticky Notes', 'satuan' => 'pcs', 'beli' => 5000, 'jual' => 8000, 'stok' => 30, 'min' => 8],
                ['nama' => 'Jasa Fotokopi per lembar', 'satuan' => 'lembar', 'beli' => 100, 'jual' => 250, 'stok' => 9999, 'min' => 0, 'jasa' => true],
            ],
            'Makanan Ringan' => [
                ['nama' => 'Roti Sobek / Roti Isi', 'satuan' => 'pcs', 'beli' => 4000, 'jual' => 6000, 'stok' => 30, 'min' => 10],
                ['nama' => 'Biskuit Kelapa', 'satuan' => 'bungkus', 'beli' => 2500, 'jual' => 4000, 'stok' => 40, 'min' => 10],
                ['nama' => 'Wafer Cokelat', 'satuan' => 'bungkus', 'beli' => 1500, 'jual' => 2500, 'stok' => 60, 'min' => 15],
                ['nama' => 'Keripik Kentang Kecil', 'satuan' => 'bungkus', 'beli' => 5500, 'jual' => 8000, 'stok' => 40, 'min' => 10],
                ['nama' => 'Keripik Singkong', 'satuan' => 'bungkus', 'beli' => 4000, 'jual' => 6000, 'stok' => 30, 'min' => 10],
                ['nama' => 'Kacang Atom', 'satuan' => 'bungkus', 'beli' => 2500, 'jual' => 4000, 'stok' => 40, 'min' => 10],
                ['nama' => 'Permen (isi 1 bungkus)', 'satuan' => 'bungkus', 'beli' => 6000, 'jual' => 9000, 'stok' => 30, 'min' => 8],
                ['nama' => 'Cokelat Batang', 'satuan' => 'pcs', 'beli' => 4000, 'jual' => 6000, 'stok' => 30, 'min' => 8],
                ['nama' => 'Mi Instan Goreng', 'satuan' => 'bungkus', 'beli' => 3000, 'jual' => 3800, 'stok' => 100, 'min' => 24],
                ['nama' => 'Mi Instan Kuah', 'satuan' => 'bungkus', 'beli' => 2800, 'jual' => 3600, 'stok' => 100, 'min' => 24],
                ['nama' => 'Mi Cup', 'satuan' => 'pcs', 'beli' => 5500, 'jual' => 7500, 'stok' => 40, 'min' => 12],
            ],
            'Minuman' => [
                ['nama' => 'Air Mineral 600 ml', 'satuan' => 'botol', 'beli' => 2500, 'jual' => 4000, 'stok' => 120, 'min' => 24],
                ['nama' => 'Air Mineral Galon Isi Ulang', 'satuan' => 'galon', 'beli' => 12000, 'jual' => 18000, 'stok' => 20, 'min' => 5],
                ['nama' => 'Teh Botol 350 ml', 'satuan' => 'botol', 'beli' => 4000, 'jual' => 5500, 'stok' => 60, 'min' => 12],
                ['nama' => 'Teh Kotak 250 ml', 'satuan' => 'pcs', 'beli' => 3500, 'jual' => 5000, 'stok' => 60, 'min' => 12],
                ['nama' => 'Minuman Isotonik 500 ml', 'satuan' => 'botol', 'beli' => 6000, 'jual' => 8000, 'stok' => 36, 'min' => 12],
                ['nama' => 'Susu Kotak 200 ml', 'satuan' => 'pcs', 'beli' => 4500, 'jual' => 6000, 'stok' => 48, 'min' => 12],
                ['nama' => 'Jus Kemasan 250 ml', 'satuan' => 'pcs', 'beli' => 4000, 'jual' => 5500, 'stok' => 48, 'min' => 12],
                ['nama' => 'Kopi Sachet', 'satuan' => 'sachet', 'beli' => 1200, 'jual' => 2000, 'stok' => 150, 'min' => 30],
                ['nama' => 'Teh Celup Sachet', 'satuan' => 'sachet', 'beli' => 700, 'jual' => 1500, 'stok' => 100, 'min' => 20],
                ['nama' => 'Minuman Energi Sachet', 'satuan' => 'sachet', 'beli' => 1800, 'jual' => 2500, 'stok' => 80, 'min' => 20],
            ],
            'Kebutuhan Harian' => [
                ['nama' => 'Tisu Saku', 'satuan' => 'pak', 'beli' => 2500, 'jual' => 4000, 'stok' => 50, 'min' => 10],
                ['nama' => 'Tisu Wajah', 'satuan' => 'pak', 'beli' => 8000, 'jual' => 12000, 'stok' => 30, 'min' => 8],
                ['nama' => 'Sabun Cuci Tangan Sachet', 'satuan' => 'sachet', 'beli' => 2000, 'jual' => 3000, 'stok' => 40, 'min' => 10],
                ['nama' => 'Hand Sanitizer Kecil', 'satuan' => 'botol', 'beli' => 8000, 'jual' => 12000, 'stok' => 25, 'min' => 6],
                ['nama' => 'Masker Medis (isi 1)', 'satuan' => 'pcs', 'beli' => 500, 'jual' => 1000, 'stok' => 100, 'min' => 20],
                ['nama' => 'Pasta Gigi Kecil', 'satuan' => 'pcs', 'beli' => 6000, 'jual' => 9000, 'stok' => 25, 'min' => 6],
                ['nama' => 'Sikat Gigi', 'satuan' => 'pcs', 'beli' => 4000, 'jual' => 7000, 'stok' => 25, 'min' => 6],
                ['nama' => 'Sampo Sachet', 'satuan' => 'sachet', 'beli' => 500, 'jual' => 1000, 'stok' => 100, 'min' => 20],
                ['nama' => 'Deterjen Sachet', 'satuan' => 'sachet', 'beli' => 1000, 'jual' => 1800, 'stok' => 60, 'min' => 15],
                ['nama' => 'Payung Lipat', 'satuan' => 'pcs', 'beli' => 25000, 'jual' => 38000, 'stok' => 10, 'min' => 3],
            ],
            'Perlengkapan Kuliah' => [
                ['nama' => 'Kalkulator Ilmiah', 'satuan' => 'pcs', 'beli' => 85000, 'jual' => 110000, 'stok' => 8, 'min' => 2],
                ['nama' => 'Flashdisk 32 GB', 'satuan' => 'pcs', 'beli' => 55000, 'jual' => 75000, 'stok' => 10, 'min' => 3],
                ['nama' => 'Kabel Data / Charger', 'satuan' => 'pcs', 'beli' => 20000, 'jual' => 35000, 'stok' => 15, 'min' => 4],
                ['nama' => 'Mouse Kabel', 'satuan' => 'pcs', 'beli' => 30000, 'jual' => 45000, 'stok' => 10, 'min' => 3],
                ['nama' => 'Tinta Spidol Isi Ulang', 'satuan' => 'botol', 'beli' => 8000, 'jual' => 12000, 'stok' => 15, 'min' => 4],
                ['nama' => 'Clipboard', 'satuan' => 'pcs', 'beli' => 7000, 'jual' => 12000, 'stok' => 15, 'min' => 4],
            ],
            'Merchandise Kampus' => [
                ['nama' => 'Kaos Kampus', 'satuan' => 'pcs', 'beli' => 55000, 'jual' => 85000, 'stok' => 20, 'min' => 5],
                ['nama' => 'Topi Kampus', 'satuan' => 'pcs', 'beli' => 25000, 'jual' => 40000, 'stok' => 15, 'min' => 4],
                ['nama' => 'Tumbler Kampus', 'satuan' => 'pcs', 'beli' => 35000, 'jual' => 55000, 'stok' => 15, 'min' => 4],
                ['nama' => 'Gantungan Kunci Kampus', 'satuan' => 'pcs', 'beli' => 6000, 'jual' => 12000, 'stok' => 40, 'min' => 10],
                ['nama' => 'Lanyard / Tali ID Card', 'satuan' => 'pcs', 'beli' => 4000, 'jual' => 8000, 'stok' => 50, 'min' => 10],
                ['nama' => 'Totebag Kampus', 'satuan' => 'pcs', 'beli' => 18000, 'jual' => 30000, 'stok' => 20, 'min' => 5],
            ],
        ];

        $tanggal = now()->toDateString();
        $nomor = 1;

        foreach ($barangData as $namaKategori => $daftarBarang) {
            $kategori = $kategoris[$namaKategori];
            $supplier = $suppliers[$kategoriData[$namaKategori]['supplier']];

            foreach ($daftarBarang as $item) {
                $normal = NamaNormalizer::normalisasi($item['nama']);
                $baru = ! Barang::where('nama_normal', $normal)->exists();

                $attributes = [
                    'kode_barang' => 'BRG-'.str_pad((string) $nomor, 4, '0', STR_PAD_LEFT),
                    'nama_barang' => $item['nama'],
                    'kategori_id' => $kategori->id,
                    'satuan' => $item['satuan'],
                    'harga_beli' => $item['beli'],
                    'harga_jual' => $item['jual'],
                    'stok_minimum' => $item['min'],
                    'is_jasa' => $item['jasa'] ?? false,
                    'supplier_terakhir_id' => $supplier->id,
                ];

                if ($baru) {
                    $attributes['stok'] = $item['stok'];
                    $attributes['is_aktif'] = true;
                }

                $barang = Barang::updateOrCreate(['nama_normal' => $normal], $attributes);

                if ($baru) {
                    $this->catatStokAwal($barang, $supplier, (int) $item['stok'], $tanggal, $admin);
                }

                $nomor++;
            }
        }

        if ($this->command) {
            $this->command->info('Database seeder completed successfully!');
            $this->command->info('Akun login:');
            $this->command->info('   Admin: admin / password');
            $this->command->info('   Kasir: kasir / password');
            $this->command->info('   Kasir 2: kasir2 / password');
            $this->command->info(Barang::count().' barang, '.Kategori::count().' kategori, '.Supplier::count().' supplier.');
        }
    }

    private function catatStokAwal(Barang $barang, Supplier $supplier, int $stok, string $tanggal, User $admin): void
    {
        // Barang jasa tidak memiliki pergerakan stok fisik.
        if ($barang->is_jasa) {
            return;
        }

        $barangMasuk = BarangMasuk::create([
            'no_nota' => BarangMasuk::generateNoNota($tanggal),
            'no_faktur_supplier' => null,
            'tanggal' => $tanggal,
            'supplier_id' => $supplier->id,
            'barang_id' => $barang->id,
            'jumlah' => $stok,
            'harga_beli' => $barang->harga_beli,
            'keterangan' => 'Stok awal',
            'user_id' => $admin->id,
        ]);

        MutasiStok::create([
            'barang_id' => $barang->id,
            'tipe' => 'masuk',
            'jumlah' => $stok,
            'stok_sebelum' => 0,
            'stok_sesudah' => $stok,
            'referensi_tipe' => 'barang_masuk',
            'referensi_id' => $barangMasuk->id,
            'user_id' => $admin->id,
            'keterangan' => 'Stok awal',
        ]);
    }
}
