Kamu adalah developer Laravel senior. Bantu saya membangun "Smart Koperasi System" (Inventaris & Kasir Koperasi Kampus) dari awal sampai selesai di proyek Laravel ini. Baca file PRD.md di folder proyek sebagai acuan utama dan ikuti seluruh isinya.

==================================================
A. GAMBARAN UMUM
==================================================
Aplikasi POS untuk koperasi kampus: pelacakan stok barang riil, keranjang belanja, Klien App Kasir, REST API untuk perhitungan total dan mutasi stok, serta database inventaris.
Stok yang sama dipakai oleh dua saluran penjualan: kasir dan pembelian online.

Teknologi:
- PHP 8.2+, Laravel versi terbaru, Laravel Sanctum untuk token API
- Blade, HTML, Bootstrap 5, Bootstrap Icons, JavaScript (fetch API)
- MySQL dengan engine InnoDB (wajib, agar transaksi dan row locking berfungsi)
- Feature Test dengan PHPUnit/Pest
- Jangan memakai React, Vue, atau Tailwind

==================================================
B. MASALAH UTAMA YANG WAJIB DISELESAIKAN
==================================================
Integritas transaksi multi-item dan rollback.
Skenario: kasir checkout 5 jenis barang. Di tengah proses penyimpanan, barang ke-4 ternyata stoknya habis karena dibeli via sistem online. Seluruh transaksi keranjang harus di-rollback (all-or-nothing) agar stok tidak berantakan.

Implementasikan dalam satu class app/Services/CheckoutService.php yang dipakai oleh checkout kasir DAN checkout online, dengan alur:
1. Validasi request memakai Form Request: items tidak kosong, jumlah >= 1, idempotency_key wajib.
2. Jika idempotency_key sudah pernah berhasil dipakai, kembalikan transaksi lama tanpa membuat transaksi baru.
3. Gabungkan item dengan barang_id yang sama, lalu urutkan berdasarkan barang_id.
4. Jalankan DB::transaction(function () { ... }, 3) agar otomatis diulang jika deadlock:
   a. Ambil semua barang dengan lockForUpdate() berurutan berdasarkan id (mencegah deadlock).
   b. Periksa SEMUA item setelah baris terkunci: barang ada, aktif, dan stok >= jumlah. Kumpulkan semua item yang gagal, jangan berhenti di item pertama.
   c. Jika ada yang gagal, lempar App\Exceptions\StokTidakCukupException berisi daftar barang gagal, sehingga seluruh transaksi otomatis rollback.
   d. Hitung harga, subtotal, dan total dari database. Abaikan harga yang dikirim klien.
   e. Pastikan uang bayar >= total.
   f. Simpan transaksi, detail_transaksi, kurangi stok, dan catat mutasi_stok (stok_sebelum dan stok_sesudah).
5. Berhasil: respons 201.
6. Gagal: catat ke tabel log_checkout_gagal DI LUAR transaksi yang di-rollback, lalu respons 409 dengan format:
   { "status": "gagal", "pesan": "Transaksi dibatalkan seluruhnya. Tidak ada stok yang berubah.", "barang_gagal": [ { "barang_id", "nama_barang", "diminta", "tersedia" } ] }
7. Kolom stok di tabel barang bertipe UNSIGNED sebagai pertahanan terakhir agar tidak bisa minus.
8. Barang masuk dan penyesuaian stok juga wajib memakai DB::transaction + lockForUpdate dan tercatat di mutasi_stok.

==================================================
C. ROLE DAN HAK AKSES
==================================================
Hanya 2 role: admin dan kasir. Tidak ada registrasi publik.
- Admin: semua fitur.
- Kasir: Dashboard kasir, Klien App Kasir, Riwayat Transaksi miliknya, Daftar Barang (lihat saja), Profil.
Buat middleware role untuk route web dan API. Akses yang bukan haknya ditolak 403. Akun nonaktif tidak bisa login.

==================================================
D. DATABASE
==================================================
Buat migration, model, relasi, dan seeder sesuai bagian 9 di PRD.md:
users, kategori, barang, supplier, barang_masuk, transaksi, detail_transaksi, mutasi_stok, log_checkout_gagal, dan tabel Sanctum.
Penting:
- barang.stok unsigned integer.
- transaksi.idempotency_key unique, transaksi.sumber enum (kasir, online).
- Kode barang otomatis BRG-0001, nomor transaksi TRX-YYYYMMDD-0001 (dibuat di dalam transaksi database agar tidak bentrok).

==================================================
E. REST API (routes/api.php)
==================================================
Semua respons JSON, dilindungi auth:sanctum kecuali login.
- POST /api/login, POST /api/logout
- GET /api/barang?cari=&kategori_id=
- GET /api/barang/{id}
- POST /api/keranjang/hitung  (hitung subtotal, total, kembalian tanpa menyimpan)
- POST /api/checkout  (checkout kasir)
- POST /api/online/checkout  (checkout online, logika sama, sumber = online)
- GET /api/transaksi, GET /api/transaksi/{no_transaksi}
- GET /api/mutasi-stok?barang_id=  (khusus admin)
Gunakan API Resource untuk format respons. Kode status: 201, 401, 403, 409, 422.

==================================================
F. FITUR WEB
==================================================
1. Login dan dashboard sesuai role (lihat PRD bagian 6.2).
2. Master data (admin): kategori, supplier, barang (upload foto, barcode, satuan, status aktif, tanda stok menipis). Stok tidak bisa diubah dari form barang. Barang yang pernah ditransaksikan hanya bisa dinonaktifkan, tidak dihapus.
3. Barang masuk dan penyesuaian stok (admin).
4. KLIEN APP KASIR: halaman POS yang berkomunikasi dengan server HANYA lewat REST API memakai fetch:
   - Grid kartu barang dengan pencarian nama/kode/barcode dan stok terkini.
   - Keranjang: tambah, ubah jumlah, hapus, kosongkan. Setiap perubahan memanggil /api/keranjang/hitung.
   - Input uang bayar dan kembalian.
   - Tombol Bayar membuat idempotency_key (crypto.randomUUID()) dan dinonaktifkan selama proses.
   - Berhasil: tampil struk siap cetak, keranjang dikosongkan, stok diperbarui.
   - Gagal 409: tampil modal berisi barang yang gagal, jumlah diminta, dan stok tersedia, dengan pesan bahwa tidak ada stok yang berubah. Keranjang TIDAK dikosongkan.
   - Stok di layar diperbarui otomatis setiap 15 detik.
5. Simulasi Online (admin): pilih barang dan jumlah lalu "Beli via Online", memanggil endpoint checkout online.
6. Riwayat transaksi (filter tanggal dan sumber), detail, cetak ulang struk.
7. Riwayat mutasi stok dan kartu stok per barang (admin).
8. Log checkout gagal (admin).
9. Laporan stok, penjualan (kasir vs online), barang masuk, mutasi stok; semua bisa dicetak.
10. Kelola pengguna (admin) dan profil.

==================================================
G. TAMPILAN DAN FITUR INTERAKTIF
==================================================
Tampilan umum:
- Sidebar kiri yang bisa diciutkan + navbar. Menu sesuai PRD bagian 11.
- Responsif di laptop, tablet, HP. Bahasa Indonesia, format rupiah, tanggal Indonesia, notifikasi sukses/gagal, konfirmasi sebelum hapus.

Tambahkan 5 fitur interaktif berikut. Animasi harus halus, modern, responsif, tidak membuat website berat, dan berfungsi baik di desktop maupun mobile.

1. IMAGE LIGHTBOX / IMAGE ZOOM
- Terapkan pada semua foto barang.
- Saat gambar diklik/disentuh, gambar membesar dan muncul di tengah layar.
- Latar belakang menjadi gelap transparan (overlay hitam opacity sekitar 0.85).
- Tampilkan nama barang di bawah gambar.
- Bisa ditutup dengan tombol X, klik/sentuh di luar gambar, atau tombol Escape.
- Animasi buka/tutup fade dan zoom sekitar 0.3 detik, kursor zoom-in di desktop.
- Di mobile: gambar menyesuaikan lebar layar, mendukung geser (swipe) ke bawah untuk menutup, dan tombol X cukup besar untuk disentuh (minimal 44x44px).
- Saat lightbox terbuka, scroll halaman di belakangnya dikunci.
- Barang tanpa foto memakai placeholder tanpa lightbox.
- Boleh memakai GLightbox via CDN atau JavaScript murni.

2. SCROLL REVEAL ANIMATION
- Gunakan library AOS (Animate On Scroll) via CDN.
- Elemen muncul saat halaman digulir dengan efek Fade In dan Slide In.
- Kartu statistik dashboard: fade-up dengan jeda bertahap 100/200/300/400ms.
- Kartu barang: fade-up. Judul halaman: fade-down. Panel laporan: fade-left / fade-right.
- Durasi 600-800ms, easing ease-out-cubic, once: true.
- Di mobile jarak geser dikurangi (offset kecil, durasi sekitar 500ms) agar tidak terasa lambat.
- JANGAN dipakai di tabel data, form input, dan halaman kasir.

3. SMOOTH SCROLLING
- Semua anchor link (href="#...") di halaman bergulir halus ke tujuannya.
- Gunakan CSS scroll-behavior: smooth, ditambah JavaScript untuk memberi offset setinggi navbar agar bagian tujuan tidak tertutup navbar.
- Tambahkan tombol "Kembali ke Atas" melayang di pojok kanan bawah yang muncul setelah halaman digulir lebih dari 300px, dengan animasi fade, dan bergulir halus ke atas saat diklik.
- Terapkan juga saat berpindah ke bagian laporan dan saat modal gagal checkout menunjuk barang bermasalah di keranjang.
- Jangan membajak scroll bawaan browser (tanpa library scroll-jacking), agar scroll di mobile tetap alami.

4. PARALLAX SCROLLING
- Terapkan pada halaman login dan banner header dashboard.
- Halaman login: background bertema koperasi kampus bergerak lebih lambat dari konten, form login di kartu semi-transparan (glassmorphism ringan).
- Banner dashboard: ucapan selamat datang, nama pengguna, dan role, dengan background bergerak lebih lambat sehingga terasa ada kedalaman.
- Gunakan transform translate3d + requestAnimationFrame, JANGAN background-attachment: fixed (berat dan bermasalah di iOS).
- Di layar < 768px parallax dimatikan dan diganti background statis.

5. HOVER ZOOM EFFECT
- Kartu barang dan kartu statistik membesar sedikit saat kursor diarahkan (scale 1.03) dengan bayangan lebih tebal.
- Foto di dalam kartu membesar di dalam bingkainya (scale 1.1, overflow hidden) agar tata letak tidak bergeser.
- Menu sidebar diberi efek hover halus (warna latar berubah dan bergeser sedikit ke kanan).
- Transition 0.3s ease.
- Di perangkat sentuh, gunakan @media (hover: hover) agar efek hover tidak "nyangkut" setelah disentuh; sebagai gantinya beri efek tekan ringan (scale 0.98) saat kartu disentuh.

Ketentuan performa dan kompatibilitas:
- Animasikan hanya properti transform dan opacity (ramah GPU), jangan animasikan width, height, top, atau left.
- Event scroll memakai { passive: true } dan requestAnimationFrame; gunakan IntersectionObserver bila perlu mendeteksi elemen terlihat.
- Gambar memakai loading="lazy" dan ukuran yang proporsional.
- Library dimuat via CDN dengan atribut defer; total JavaScript kustom tetap ringan.
- Simpan kode kustom di public/css/custom.css dan public/js/custom.js, lalu panggil di layout utama dan halaman login.
- Jika pengguna mengaktifkan prefers-reduced-motion, matikan semua animasi, parallax, dan smooth scroll.
- Uji di Chrome desktop dan mode responsif (DevTools) ukuran HP 375px, tablet 768px, dan desktop 1366px.
- Pastikan tidak ada error di console browser.

==================================================
H. PENGUJIAN WAJIB
==================================================
Buat Feature Test di tests/Feature/CheckoutTest.php untuk semua skenario di PRD bagian 12, terutama:
- Checkout 5 barang, barang ke-4 stok 0: respons 409, tidak ada transaksi/detail/mutasi baru, stok kelima barang tidak berubah, ada 1 log gagal.
- Pembelian online menghabiskan stok barang ke-4, lalu kasir checkout 5 barang: kasir mendapat 409 dan stok barang 1-3 tidak berubah.
- Exception tak terduga saat menyimpan detail ke-4: semua perubahan rollback.
- Idempotency key dikirim 2 kali: hanya 1 transaksi.
- Harga palsu dari klien diabaikan.
- Uang bayar kurang: 422.
- Kasir mengakses endpoint admin: 403.
Gunakan database terpisah untuk testing dan trait RefreshDatabase.

==================================================
I. SEEDER
==================================================
Akun admin/password, kasir/password, kasir2/password. 6 kategori koperasi kampus, 3 supplier, 25 barang dengan stok awal yang tercatat sebagai mutasi masuk.

==================================================
J. TAHAPAN PENGERJAAN
==================================================
Kerjakan BERTAHAP. Setelah setiap tahap, BERHENTI dan jelaskan: file yang dibuat/diubah, perintah yang perlu saya jalankan, dan cara mengujinya. Lanjutkan hanya setelah saya mengetik "lanjut".

Tahap 1: Cek versi PHP (minimal 8.2), koneksi database, install Sanctum, Bootstrap 5, layout utama.
Tahap 2: Autentikasi web dan API, role, middleware, seeder, dashboard.
Tahap 3: Master data kategori, supplier, barang.
Tahap 4: Mutasi stok, barang masuk, penyesuaian stok.
Tahap 5: CheckoutService, StokTidakCukupException, dan seluruh REST API.
Tahap 6: Feature test seluruh skenario, jalankan php artisan test sampai semua lulus.
Tahap 7: Klien App Kasir (POS) yang memakai REST API.
Tahap 8: Simulasi online, riwayat transaksi, mutasi stok, log checkout gagal.
Tahap 9: Laporan, kelola pengguna, profil.
Tahap 10: Fitur interaktif (Lightbox, Scroll Reveal, Smooth Scrolling, Parallax, Hover Zoom).
Tahap 11: Pengujian menyeluruh di desktop dan mobile, perbaikan bug, perapian tampilan.

Aturan kerja:
- Kode rapi, gunakan Service class, Form Request, API Resource, dan resource controller.
- Jangan merusak kode dari tahap sebelumnya.
- Jangan pernah mengubah stok di luar transaksi database.
- Pastikan tidak ada error di terminal maupun console browser.

