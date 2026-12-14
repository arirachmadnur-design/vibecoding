# PRD — Smart Koperasi System
### Inventaris & Kasir Koperasi Kampus (Tema 3)

## 1. Ringkasan
Smart Koperasi System adalah aplikasi POS (Point of Sales) untuk koperasi kampus. Sistem melacak stok barang secara riil, menyediakan keranjang belanja di aplikasi kasir, dan menyediakan REST API untuk perhitungan total belanja dan mutasi stok.

Stok yang sama dipakai oleh dua saluran penjualan: **kasir di toko** dan **pembelian online**. Karena itu, fokus utama sistem adalah **integritas transaksi multi-item**: satu checkout hanya boleh berhasil seluruhnya atau gagal seluruhnya (*all-or-nothing*), sehingga stok tidak pernah berantakan.

Sistem juga mengelola master data barang (fisik maupun jasa), supplier, serta barang masuk yang dapat berisi banyak barang dalam satu nota. Setiap perubahan stok — termasuk koreksi saat nota diedit atau dihapus — selalu tercatat di mutasi stok.

## 2. Tujuan
1. Mencatat data barang dan stok koperasi secara akurat dan real-time.
2. Menyediakan aplikasi kasir dengan keranjang belanja yang cepat dipakai.
3. Menyediakan REST API untuk perhitungan total dan mutasi stok.
4. Menjamin transaksi multi-item bersifat atomik: jika satu barang gagal, seluruh transaksi dibatalkan (rollback).
5. Menyediakan riwayat mutasi stok dan laporan untuk admin.
6. Mencatat barang masuk multi-item per nota, termasuk koreksi stok saat nota diedit atau dihapus.

## 3. Masalah Utama (The 30% Hard Problem)

**Fokus:** integritas transaksi multi-item dan rollback.

**Skenario:** kasir men-checkout 5 jenis barang. Di tengah proses penyimpanan, barang ke-4 ternyata stoknya sudah habis karena dibeli lewat sistem online.

**Risiko tanpa penanganan:** barang 1–3 sudah terpotong stoknya dan tercatat terjual, barang 4–5 gagal. Akibatnya stok tidak cocok dengan transaksi, ada transaksi setengah jadi, dan stok bisa bernilai minus.

**Solusi yang diterapkan:**

| Lapisan | Teknik | Fungsi |
|---|---|---|
| 1. Transaksi database | `DB::transaction()` pada tabel InnoDB | Semua perubahan dalam satu unit; jika ada error, otomatis rollback |
| 2. Penguncian baris | `lockForUpdate()` (pessimistic locking) | Barang yang sedang di-checkout dikunci; transaksi lain (kasir atau online) harus menunggu |
| 3. Urutan penguncian | Kunci barang berurutan berdasarkan `id` | Mencegah *deadlock* saat dua transaksi mengunci barang yang sama |
| 4. Validasi ulang di dalam transaksi | Cek stok setelah baris terkunci, bukan sebelum | Stok yang dicek adalah stok terbaru, bukan stok saat keranjang dibuat |
| 5. Harga dari server | Harga diambil dari database, bukan dari klien | Total tidak bisa dimanipulasi dari aplikasi kasir |
| 6. Idempotency key | Kode unik per checkout | Tombol bayar yang terklik dua kali tidak membuat transaksi ganda |
| 7. Batasan database | Kolom `stok` UNSIGNED | Pertahanan terakhir: stok tidak bisa minus walau ada bug |
| 8. Retry deadlock | `DB::transaction(..., 3)` | Jika terjadi deadlock, transaksi diulang otomatis maksimal 3 kali |

## 4. Teknologi
| Bagian | Teknologi |
|---|---|
| Backend & REST API | PHP 8.2+ (disarankan 8.3), Laravel versi terbaru, Laravel Sanctum (token API) |
| Klien App Kasir | Blade, HTML, Bootstrap 5, JavaScript (fetch API) yang memanggil REST API |
| Database | MySQL/MariaDB dengan engine InnoDB (wajib, agar transaksi dan locking berfungsi) |
| Pengujian | PHPUnit / Pest (Feature Test) |
| Alat bantu | Composer, Node.js, OpenCode |

> Catatan: Laravel versi terbaru tidak berjalan di PHP 8.0. Pastikan `php -v` menunjukkan versi 8.2 atau lebih baru sebelum membuat proyek.

## 5. Pengguna dan Hak Akses
Hanya ada dua role. Tidak ada halaman registrasi publik; akun dibuat oleh Admin.

| Fitur | Admin | Kasir |
|---|---|---|
| Login / Logout | ✅ | ✅ |
| Dashboard | ✅ lengkap | ✅ ringkasan penjualan miliknya hari ini |
| Kelola kategori, barang, supplier | ✅ CRUD barang fisik & jasa, supplier, kategori | 👁 lihat barang & stok saja |
| Barang masuk (restock) | ✅ | ❌ |
| Penyesuaian stok (stok opname) | ✅ | ❌ |
| Aplikasi kasir (POS) | ✅ | ✅ |
| Riwayat transaksi | ✅ semua | ✅ miliknya sendiri |
| Riwayat mutasi stok | ✅ | ❌ |
| Log checkout gagal | ✅ | ❌ |
| Simulasi pembelian online | ✅ | ❌ |
| Laporan | ✅ | ❌ |
| Kelola pengguna | ✅ | ❌ |
| Profil & ganti password | ✅ | ✅ |

## 6. Fitur Detail

### 6.1 Autentikasi
- Login web (session) dengan username/email dan password, diarahkan ke dashboard sesuai role.
- Login API menghasilkan token Sanctum untuk dipakai Klien App Kasir.
- Middleware role membatasi akses; akun nonaktif tidak bisa login.

### 6.2 Dashboard
- **Admin:** jumlah jenis barang, total stok, barang stok menipis, transaksi & pendapatan hari ini, pendapatan bulan ini, 5 barang terlaris, jumlah checkout gagal hari ini, perbandingan penjualan kasir vs online.
- **Kasir:** jumlah transaksi dan total penjualan miliknya hari ini, tombol "Buka Kasir".

### 6.3 Master Data (Admin)
- **Kategori:** CRUD; kategori yang masih dipakai tidak boleh dihapus.
- **Barang:** kode barang otomatis (`BRG-0001`), barcode (opsional), nama, kategori, satuan (pcs, pak, botol, dll.), harga beli, harga jual, stok, stok minimum, foto, status aktif, dan **jenis** (barang fisik / jasa).
  - Nama barang unik setelah dinormalisasi (`nama_normal`): kapital, spasi berlebih, dan tag HTML tidak membuat duplikat.
  - Pencarian memakai nama/kode/barcode; filter kategori, jenis, dan status. Tanda warna untuk stok menipis.
  - **Stok tidak bisa diubah dari form barang.** Stok hanya berubah lewat barang masuk, penyesuaian stok, atau checkout.
  - Barang jasa selalu `stok = 0`, tidak tampil sebagai stok menipis, dan dicatat tanpa stok fisik. Barang yang masih punya stok tidak dapat diubah menjadi jasa.
  - Supplier terakhir tampil di daftar barang dan diperbarui otomatis dari barang masuk.
- **Supplier:** CRUD dengan nama unik (`nama_normal`), pencarian nama/telepon/alamat, serta ringkasan jumlah nota, total item, total nilai pembelian, dan tanggal restock terakhir. Supplier yang sudah punya riwayat barang masuk tidak boleh dihapus.

### 6.4 Barang Masuk & Penyesuaian Stok (Admin)
- **Barang masuk multi-item per nota:** tanggal, supplier, no. faktur supplier (opsional), keterangan, dan banyak baris barang (barang, jumlah, harga beli, subtotal).
  - Nomor nota dibuat otomatis dengan format `BM-YYYYMMDD-0001`.
  - Form memakai combobox pencarian (Tom Select) yang memanggil `/admin/saran/barang` dan `/admin/saran/supplier`. Hanya barang aktif non-jasa yang muncul.
  - Harga beli terakhir terisi otomatis saat barang dipilih; subtotal dan total dihitung langsung.
  - Satu nota disimpan dalam satu transaksi database dengan penguncian baris: stok, harga beli, dan supplier terakhir diperbarui, lalu satu mutasi `masuk` dicatat per barang.
- **Edit nota:** mengubah jumlah, menambah barang, atau menghapus barang dari nota. Stok dikoreksi hanya sebesar selisih jumlah lama vs baru; setiap selisih dicatat sebagai mutasi `masuk`/`keluar`. Koreksi ditolak jika pengurangan stok akan membuat stok minus.
- **Hapus nota:** stok dikembalikan sebesar total nota dan dicatat sebagai mutasi `keluar`. Penghapusan ditolak jika stok saat ini tidak mencukupi (misalnya barang sudah terjual).
- Riwayat barang masuk ditampilkan **dikelompokkan per nota** beserta aksi edit/hapus.
- Barang jasa tidak boleh dicatat sebagai barang masuk.
- **Penyesuaian stok (stok opname):** input stok fisik, sistem mencatat selisihnya sebagai mutasi `penyesuaian` beserta alasan.
- Semua proses di atas dijalankan di dalam transaksi database dengan penguncian baris.

### 6.5 Klien App Kasir (POS)
Halaman kasir yang berjalan di browser dan berkomunikasi dengan server **hanya lewat REST API**.
- Cari barang berdasarkan nama, kode, atau barcode; tampil dalam grid kartu dengan stok terkini.
- Keranjang: tambah item, ubah jumlah, hapus item, kosongkan keranjang.
- Setiap keranjang berubah, panggil API hitung total (subtotal, total, jumlah item).
- Input uang bayar, kembalian dihitung oleh API.
- Tombol "Bayar" mengirim checkout dengan idempotency key; tombol dinonaktifkan selama proses.
- Jika checkout **berhasil**: tampil struk siap cetak, keranjang dikosongkan, stok di layar diperbarui.
- Jika checkout **gagal**: tampil modal yang menjelaskan barang mana yang gagal, stok tersedia saat ini, dan jumlah yang diminta. Keranjang **tidak** dikosongkan, sehingga kasir bisa mengurangi jumlah atau menghapus barang lalu mencoba lagi. Tampilkan pesan bahwa tidak ada stok yang terpotong.
- Stok di layar diperbarui otomatis secara berkala (polling setiap 15 detik).
- Barang jasa (mis. fotokopi) dapat dijual tanpa pengecekan/pengurangan stok. Detail transaksi tetap dicatat, tetapi tidak ada mutasi stok untuk barang jasa.

### 6.6 Simulasi Pembelian Online (Admin)
Karena tugas membutuhkan skenario pembelian "via sistem online", sistem menyediakan saluran online sederhana:
- Endpoint API checkout online yang memakai logika checkout yang sama dengan kasir (sumber = `online`).
- Halaman "Simulasi Online" untuk admin: pilih barang dan jumlah, lalu klik "Beli via Online". Dipakai untuk menguji dan mendemokan skenario stok habis saat kasir sedang checkout.

### 6.7 Riwayat Transaksi
- Daftar transaksi dengan filter tanggal dan sumber (kasir/online). Admin melihat semua, kasir hanya miliknya.
- Detail transaksi dan cetak ulang struk.

### 6.8 Riwayat Mutasi Stok (Admin)
- Setiap perubahan stok tercatat: barang, tipe (masuk, keluar, penyesuaian), jumlah, stok sebelum, stok sesudah, referensi (no. transaksi/barang masuk), pengguna, waktu.
- Filter per barang, tipe, dan tanggal. Halaman kartu stok per barang.

### 6.9 Log Checkout Gagal (Admin)
- Setiap checkout yang di-rollback dicatat: waktu, kasir, sumber, isi keranjang, alasan gagal.
- Dicatat **di luar** transaksi yang di-rollback agar log tidak ikut terhapus.
- Menjadi bukti bahwa rollback bekerja saat presentasi.

### 6.10 Laporan (Admin)
- Laporan stok dan nilai persediaan.
- Laporan penjualan per periode, dipisah kasir vs online, beserta barang terlaris.
- Laporan barang masuk dan laporan mutasi stok per periode.
- Semua laporan bisa dicetak.

### 6.11 Kelola Pengguna & Profil
- Admin: CRUD akun (nama, username, email, password, role, status aktif); tidak bisa menghapus akun sendiri.
- Semua pengguna: ubah profil dan password sendiri.

## 7. REST API
Semua respons berformat JSON. Endpoint selain login membutuhkan header `Authorization: Bearer {token}`.

| Method | Endpoint | Fungsi |
|---|---|---|
| POST | `/api/login` | Login, menghasilkan token |
| POST | `/api/logout` | Mencabut token |
| GET | `/api/barang?cari=&kategori_id=` | Daftar barang aktif beserta stok |
| GET | `/api/barang/{id}` | Detail barang |
| POST | `/api/keranjang/hitung` | Menghitung subtotal, total, dan kembalian dari isi keranjang (tanpa menyimpan) |
| POST | `/api/checkout` | Checkout kasir (all-or-nothing) |
| POST | `/api/online/checkout` | Checkout online (logika sama, sumber = online) |
| GET | `/api/transaksi` | Riwayat transaksi |
| GET | `/api/transaksi/{no_transaksi}` | Detail transaksi |
| GET | `/api/mutasi-stok?barang_id=` | Riwayat mutasi stok (admin) |

**Contoh request checkout:**
```json
{
  "idempotency_key": "b7f3c2e1-9a4d-4c1e-8f2a-1d2e3f4a5b6c",
  "items": [
    { "barang_id": 1, "jumlah": 2 },
    { "barang_id": 4, "jumlah": 1 }
  ],
  "bayar": 50000
}
```

**Respons berhasil (201):**
```json
{
  "status": "berhasil",
  "data": { "no_transaksi": "TRX-20261204-0001", "total": 42000, "bayar": 50000, "kembalian": 8000, "items": [ ... ] }
}
```

**Respons gagal karena stok (409):**
```json
{
  "status": "gagal",
  "pesan": "Transaksi dibatalkan seluruhnya. Tidak ada stok yang berubah.",
  "barang_gagal": [
    { "barang_id": 4, "nama_barang": "Air Mineral 600ml", "diminta": 3, "tersedia": 0 }
  ]
}
```

Kode status lain: 401 (belum login), 403 (bukan haknya), 422 (validasi gagal, misalnya uang bayar kurang).

## 8. Alur Checkout (All-or-Nothing)
1. Validasi format request (Form Request): items tidak kosong, jumlah ≥ 1, idempotency key wajib.
2. Jika idempotency key sudah pernah berhasil dipakai, kembalikan transaksi yang lama (tidak membuat transaksi baru).
3. Gabungkan item dengan `barang_id` yang sama, lalu urutkan berdasarkan `barang_id`.
4. Mulai `DB::transaction()` (maksimal 3 percobaan jika deadlock):
   1. Ambil semua barang dengan `lockForUpdate()` berurutan berdasarkan `id`.
   2. Periksa **semua** item: barang ada, aktif, dan stok ≥ jumlah. Kumpulkan seluruh item yang gagal, jangan berhenti di item pertama.
   3. Jika ada yang gagal → lempar `StokTidakCukupException` → seluruh transaksi di-rollback.
   4. Hitung subtotal dan total dari harga di database; pastikan uang bayar ≥ total.
   5. Simpan `transaksi`, simpan `detail_transaksi`, kurangi stok, catat `mutasi_stok`.
5. Jika berhasil → respons 201.
6. Jika gagal → catat ke `log_checkout_gagal` (di luar transaksi) → respons 409.

Seluruh logika ini berada di satu class `CheckoutService` yang dipakai oleh checkout kasir maupun online.

## 9. Struktur Database
Semua tabel memakai engine **InnoDB**.

**users**: id, name, username (unique), email (unique), password, role (enum: admin, kasir), is_active, timestamps

**kategori**: id, nama_kategori, keterangan (nullable), timestamps

**barang**: id, kode_barang (unique), barcode (nullable, unique), nama_barang, **nama_normal (unique)**, kategori_id (FK), satuan, harga_beli, harga_jual, stok (**unsigned integer**, default 0), stok_minimum (default 5), foto (nullable), is_aktif, **is_jasa (boolean, default false)**, **supplier_terakhir_id (FK nullable)**, timestamps

**supplier**: id, nama_supplier, **nama_normal (unique)**, telepon, alamat (nullable), timestamps

**barang_masuk**: id, **no_nota (mis. `BM-YYYYMMDD-0001`, nullable untuk data lama, diindeks)**, **no_faktur_supplier (nullable)**, tanggal, supplier_id (FK), barang_id (FK), jumlah, harga_beli, keterangan (nullable), user_id (FK), timestamps

**transaksi**: id, no_transaksi (unique, `TRX-YYYYMMDD-0001`), idempotency_key (unique), sumber (enum: kasir, online), user_id (FK, nullable), tanggal, total, bayar, kembalian, timestamps

**detail_transaksi**: id, transaksi_id (FK), barang_id (FK), jumlah, harga_jual, subtotal, timestamps

**mutasi_stok**: id, barang_id (FK), tipe (enum: masuk, keluar, penyesuaian), jumlah, stok_sebelum, stok_sesudah, referensi_tipe (nullable), referensi_id (nullable), user_id (FK, nullable), keterangan (nullable), timestamps

**log_checkout_gagal**: id, user_id (nullable), sumber (enum: kasir, online), payload (json), alasan (json/text), timestamps

**personal_access_tokens**: tabel bawaan Sanctum

## 10. Aturan Bisnis
1. Stok tidak boleh minus, dijaga di aplikasi **dan** di database (unsigned).
2. Setiap perubahan stok wajib tercatat di `mutasi_stok`, dan stok_sesudah = stok_sebelum ± jumlah.
3. Checkout bersifat all-or-nothing; tidak boleh ada transaksi tersimpan sebagian.
4. Harga dan total dihitung di server, harga yang dikirim klien diabaikan.
5. Harga di `detail_transaksi` disimpan saat transaksi terjadi.
6. Harga jual tidak boleh lebih kecil dari harga beli.
7. Barang yang sudah pernah ditransaksikan tidak boleh dihapus, hanya dinonaktifkan.
8. Uang bayar harus ≥ total belanja.
9. Barang jasa tidak diperiksa stoknya, tidak mengurangi stok, dan tidak membuat mutasi stok; detail transaksi tetap dicatat.
10. Barang jasa tidak boleh dicatat pada barang masuk dan tidak muncul di saran barang masuk.
11. Nama barang dan supplier unik setelah normalisasi (`nama_normal`), tanpa membedakan kapital atau spasi berlebih.
12. Stok tidak boleh diubah dari form master barang; perubahan hanya lewat barang masuk, penyesuaian stok, atau checkout.
13. Edit nota barang masuk mengoreksi stok sebesar selisih jumlah dan mencatat setiap selisih di `mutasi_stok`.
14. Hapus nota barang masuk mengembalikan stok dan mencatat mutasi `keluar`; ditolak jika stok saat ini tidak mencukupi.
15. Barang dengan stok lebih dari 0 tidak dapat diubah menjadi jasa.

## 11. Tampilan
- Layout: sidebar kiri (bisa diciutkan) + navbar berisi nama, role, logout. Responsif di laptop, tablet, HP.
- Menu Admin: Dashboard · Master Data (Kategori, Barang, Supplier) · Barang Masuk · Penyesuaian Stok · Kasir · Riwayat Transaksi · Mutasi Stok · Log Checkout Gagal · Simulasi Online · Laporan · Pengguna · Profil · Logout
- Menu Kasir: Dashboard · Kasir · Riwayat Transaksi · Daftar Barang · Profil · Logout
- Bahasa Indonesia, format rupiah (Rp 50.000), tanggal Indonesia (04 Desember 2026), notifikasi sukses/gagal, konfirmasi sebelum hapus.

### Efek Tampilan
| Efek | Penerapan |
|---|---|
| **Image Zoom / Lightbox** | Foto barang membesar di tengah layar saat diklik, latar gelap, bisa ditutup dengan tombol X, klik di luar gambar, atau Escape. |
| **Scroll Reveal** | Kartu dashboard, kartu barang, judul halaman, panel laporan muncul dengan Fade In / Slide In (AOS). Tidak dipakai di tabel, form, dan halaman kasir. |
| **Parallax Scrolling** | Halaman login dan banner dashboard; background bergerak lebih lambat dari konten. Dimatikan di layar < 768px. |
| **Hover Zoom** | Kartu barang dan kartu statistik membesar sedikit saat kursor diarahkan; foto membesar di dalam bingkainya. |

Semua animasi dimatikan jika pengguna mengaktifkan `prefers-reduced-motion`.

## 12. Pengujian Wajib (Feature Test)
| No | Skenario | Hasil yang diharapkan |
|---|---|---|
| 1 | Checkout 5 barang, semua stok cukup | 201, 1 transaksi, 5 detail, stok 5 barang berkurang, 5 baris mutasi |
| 2 | Checkout 5 barang, barang ke-4 stoknya 0 | 409, **tidak ada** transaksi/detail/mutasi baru, stok kelima barang **tidak berubah**, 1 baris log gagal |
| 3 | Pembelian online menghabiskan stok barang ke-4, lalu kasir checkout 5 barang | Kasir mendapat 409, stok barang 1–3 tidak berubah |
| 4 | Checkout dengan idempotency key yang sama dikirim 2 kali | Hanya 1 transaksi tersimpan |
| 5 | Klien mengirim harga palsu | Total tetap dihitung dari harga database |
| 6 | Uang bayar kurang | 422, tidak ada perubahan stok |
| 7 | Kasir mengakses endpoint admin | 403 |
| 8 | Exception tak terduga di tengah penyimpanan (misalnya saat menyimpan detail ke-4) | Semua perubahan rollback |
| 9 | Checkout barang jasa | 201, detail transaksi jasa tercatat, stok jasa tidak berubah, tidak ada mutasi untuk jasa |
| 10 | Barang masuk 2 barang dalam satu nota | 1 nomor nota, 2 baris nota, 2 mutasi `masuk`, stok/harga beli/supplier terakhir benar |
| 11 | Barang masuk dengan barang duplikat atau barang jasa | Ditolak, tidak ada nota/mutasi baru, stok tidak berubah |
| 12 | Edit nota: ubah jumlah, tambah barang, hapus barang | Stok dikoreksi sesuai selisih, mutasi `masuk`/`keluar` tercatat; ditolak jika stok kurang |
| 13 | Hapus nota | Semua baris nota terhapus, stok dikembalikan, mutasi `keluar` tercatat; ditolak jika stok sudah terpakai |
| 14 | Endpoint saran barang/supplier | Hanya barang aktif non-jasa yang muncul, maksimal 20 baris; kasir mendapat 403 |
| 15 | Form master barang mengirim `stok` | Stok diabaikan; tambah barang jasa selalu stok 0; ubah jadi jasa saat stok > 0 ditolak |
| 16 | Supplier: nama duplikat, pencarian, dan hapus | Duplikat ditolak; pencarian nama/telepon/alamat benar; supplier yang sudah punya riwayat tidak bisa dihapus |

Saat PRD ini diperbarui, seluruh skenario di atas ditutup oleh **51 feature test** (`php artisan test`) dengan **379 assertion**.

## 13. Skenario Demo Presentasi
1. Tampilkan stok 5 barang di halaman kasir; barang ke-4 stoknya 1.
2. Kasir memasukkan kelima barang ke keranjang.
3. Di tab lain, admin membuka Simulasi Online dan membeli barang ke-4.
4. Kasir menekan Bayar → muncul pesan gagal yang menyebut barang ke-4.
5. Buka Riwayat Mutasi Stok: tidak ada mutasi dari kasir, stok barang 1–3 tetap.
6. Buka Log Checkout Gagal: percobaan kasir tercatat beserta alasannya.
7. Kasir menghapus barang ke-4 dari keranjang lalu checkout ulang → berhasil.
8. Jalankan `php artisan test` untuk menunjukkan semua pengujian lulus.

## 14. Seeder
- Akun: `admin` / `password`, `kasir` / `password`, `kasir2` / `password`.
- **7 kategori** koperasi: Alat Tulis, Buku & Kertas, Makanan Ringan, Minuman, Kebutuhan Harian, Perlengkapan Kuliah, Merchandise Kampus.
- **5 supplier** fiktif: UD Sumber Makmur (sembako & snack), CV Mandiri Alat Tulis, Toko Segar Jaya (minuman), CV Kampus Merch, Toko Elektronik Maju.
- **66 barang** termasuk 1 barang jasa (`BRG-0023 Jasa Fotokopi per lembar`), dengan kode otomatis `BRG-0001` dan seterusnya. Tidak memakai nama merek atau gambar unduhan; ikon kategori dipakai sebagai placeholder.
- Stok awal setiap barang non-jasa dicatat sebagai satu nota barang masuk (`BM-YYYYMMDD-0001`) dengan keterangan **Stok awal** sekaligus mutasi `masuk`. Barang jasa tidak memiliki stok/mutasi.
- Seeder **idempotent** (`updateOrCreate`): aman dijalankan berulang tanpa menggandakan barang, supplier, nota, atau mutasi.

## 15. Tahapan Pengerjaan
1. Setup: database, Sanctum, Bootstrap 5, layout utama.
2. Autentikasi web & API, role, middleware, seeder, dashboard.
3. Master data: kategori, supplier, barang (termasuk barang jasa dan normalisasi nama).
4. Mutasi stok, barang masuk multi-item per nota, penyesuaian stok.
5. **CheckoutService + REST API** (hitung total, checkout, online checkout, log gagal).
6. **Feature test** untuk seluruh skenario di bagian 12.
7. Klien App Kasir (POS) yang memakai REST API.
8. Simulasi online, riwayat transaksi, mutasi stok, log checkout gagal.
9. Laporan, kelola pengguna, profil.
10. Efek tampilan (Lightbox, Scroll Reveal, Parallax, Hover Zoom).
11. Penyempurnaan: combobox pencarian barang/supplier, edit/hapus nota dengan koreksi stok, pembaruan halaman master data, dan pengujian menyeluruh.
