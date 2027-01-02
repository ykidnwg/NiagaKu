# Skenario Presentasi NiagaKu Fase 1

Durasi target: 10-12 menit.

## Persiapan

1. Siapkan database demo bersih. Perintah ini menghapus data lokal:
   `php artisan migrate:fresh --seed`
2. Jalankan aplikasi: `php artisan serve` dan `npm run dev` (atau gunakan build terbaru).
3. Pastikan berkas demo tersedia di `docs/demo/`:
   - `impor-valid.csv`
   - `impor-campuran.csv`
   - `impor-duplikat.csv`
4. Cadangan screenshot tersedia di `docs/demo/backup/` (dashboard, produk stok menipis, transaksi, impor, katalog).
5. Buka `http://127.0.0.1:8000` di browser dengan tampilan bersih.

Akun demo:

- Email: `penjual@niagaku.test`
- Password: `NiagaKu123!`
- Toko: `Toko NiagaKu`

## Alur Demo

1. **Masalah dan solusi (1 menit)**
   Penjual mencatat penjualan dari beberapa kanal secara manual. NiagaKu menyatukan transaksi, stok, ringkasan penjualan, dan katalog WhatsApp dalam satu tempat.
2. **Login dan dashboard (1 menit)**
   Masuk dengan akun demo. Tunjukkan ringkasan penjualan, jumlah transaksi, dan daftar stok menipis.
3. **Produk dan stok menipis (1 menit)**
   Buka `Produk`, tunjukkan label `Menipis` pada `Kaos Polos Katun`, lalu gunakan filter `Stok Menipis`. Jelaskan bahwa stok berkurang otomatis setelah transaksi atau impor.
4. **Catat transaksi (2 menit)**
   Buka `Transaksi` lalu klik `Catat Transaksi`. Isi kanal, tanggal, produk, jumlah, dan simpan. Tunjukkan transaksi muncul, total dihitung, dan stok produk berkurang. Demonstrasikan alur tiga langkah: klik `Catat Transaksi`, isi form, klik `Simpan`.
5. **Impor CSV valid (1 menit)**
   Buka `Impor`, pilih kanal `Shopee`, unggah `docs/demo/impor-valid.csv`, lalu klik `Pratinjau`. Tunjukkan 3 baris valid dikelompokkan menjadi 2 pesanan. Klik `Konfirmasi Impor`; riwayat impor dan transaksi baru muncul.
6. **Impor campuran (1 menit)**
   Unggah `docs/demo/impor-campuran.csv` dengan kanal `Shopee`, lalu klik `Pratinjau`. Tunjukkan baris valid, duplikat pesanan seed, tanggal salah, produk tidak ditemukan, stok tidak cukup, dan nilai tidak valid. Tekan `Batal` untuk membatalkan tanpa menyimpan.
7. **Duplikat (30 detik)**
   Unggah `docs/demo/impor-duplikat.csv` dengan kanal `Shopee`, lalu klik `Pratinjau`. Tunjukkan seluruh baris terdeteksi sebagai duplikat dan tidak menambah transaksi atau mengurangi stok.
8. **Katalog publik dan WhatsApp (1 menit)**
   Buka `/katalog` di jendela penyamaran atau logout. Pilih produk, tunjukkan total perkiraan, lalu klik `Pesan via WhatsApp`. Tunjukkan pesan pesanan sudah terisi dan mengarah ke nomor toko.
9. **Responsif dan penutup (1 menit)**
   Tampilkan dashboard atau katalog pada ukuran ponsel. Tutup dengan batasan Fase 1 dan rencana Fase 2: dukungan multi-toko/multi-pengguna, integrasi kanal, dan pembayaran.

## Poin Batasan yang Perlu Dijelaskan

- Fase 1 dibuat untuk satu toko per akun penjual; isolasi data antar toko sudah disiapkan untuk Fase 2.
- Impor CSV memakai format template NiagaKu, maksimal 2 MB, dan tidak mengambil data langsung dari API marketplace.
- Pesanan katalog diarahkan ke WhatsApp; belum ada pembayaran online di dalam aplikasi.
- Sinkronisasi stok otomatis dengan marketplace belum tersedia.

## Pemulihan Demo

Jika data demo berubah saat presentasi, jalankan ulang `php artisan migrate:fresh --seed` sebelum sesi berikutnya. Jangan menjalankan perintah tersebut pada database produksi.
