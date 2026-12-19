# List Fitur NiagaKu

NiagaKu dibangun bertahap. **Fase 1** adalah MVP dashboard sesuai SRS awal (FR-01 s.d. FR-12, NFR-01 s.d. NFR-10) dan menjadi batasan proyek akademik. **Fase 2 "NiagaKu Pro"** adalah perluasan scope atas permintaan pengguna pada 18 Desember 2026, dikerjakan setelah Fase 1 selesai dan stabil. Enam fitur yang sebelumnya dicatat sebagai tidak dibuat — payment gateway, pengiriman/resi, multi-tenant SaaS, aplikasi mobile native, akuntansi lengkap, dan sinkronisasi real-time marketplace — sekarang masuk Fase 2, bukan Fase 1.

Semua nama provider di Fase 2 adalah **usulan**, bukan akses yang sudah dimiliki. Setiap integrasi membutuhkan akun dan persetujuan atas nama pengguna/usaha pengguna sendiri.

## A. Fase 1 — MVP Dashboard (rilis pertama, sesuai SRS)

### 1. Autentikasi & Keamanan (FR-01)
- Login penjual (email + kata sandi)
- Logout
- Dashboard terproteksi: tanpa login diarahkan ke halaman login
- Kata sandi ter-hash, tidak disimpan teks biasa
- Data satu toko hanya bisa dilihat pemilik akunnya

### 2. Manajemen Produk (FR-02, FR-11)
- Tambah produk (nama, harga, stok, kategori, batas stok minimum)
- Daftar produk + pencarian kata kunci
- Ubah produk
- Hapus produk (soft delete, riwayat transaksi tetap aman)

### 3. Transaksi Penjualan (FR-03, FR-04, FR-11)
- Catat transaksi manual maksimal 3 langkah (produk, jumlah, harga, tanggal, kanal)
- Total dihitung otomatis oleh sistem
- Ubah dan hapus transaksi (dengan konfirmasi)
- Daftar transaksi + pencarian
- Stok berkurang otomatis saat transaksi dicatat, kembali saat dihapus/diubah (asumsi, perlu konfirmasi)

### 4. Dashboard Kinerja (FR-05, FR-06, FR-07, FR-08)
- Ringkasan total pendapatan dan jumlah transaksi
- Pilihan periode: hari ini, minggu ini, bulan ini
- Filter kanal: semua, Shopee, Tokopedia, TikTok Shop, WhatsApp
- Grafik tren penjualan (pendapatan dari waktu ke waktu)
- Daftar produk terlaris (unit terjual + pendapatan per produk)
- Ringkasan jumlah produk stok menipis

### 5. Impor Data (FR-09)
- Impor transaksi dari berkas CSV laporan marketplace
- Pratinjau sebelum simpan
- Baris tidak valid ditolak dan dilaporkan per nomor baris
- Anti-duplikat: impor berkas yang sama tidak menggandakan transaksi
- Template CSV standar NiagaKu
- Impor CSV tetap dipertahankan di Fase 2 sebagai jalur cadangan bila API marketplace belum disetujui atau sedang bermasalah

### 6. Peringatan Stok (FR-10)
- Penanda produk stok menipis di daftar produk
- Batas minimum per produk (nilai awal 5)

### 7. Katalog Pelanggan (FR-12, fondasi IMAH WANGI)
- Katalog produk publik tanpa login
- Pilih produk dan pesan lewat WhatsApp penjual
- Label "Habis" untuk produk stok 0
- Di Fase 1 pembayaran terjadi di luar sistem; checkout berbayar di dalam sistem baru ada di Fase 2

### 8. Non-fungsional
- Dashboard tampil < 3 detik pada koneksi biasa
- Responsif di laptop dan ponsel (web responsif; aplikasi mobile native masuk Fase 2)
- Data tersimpan permanen di database

## B. Fase 2 — NiagaKu Pro (setelah MVP Fase 1 stabil)

Urutan di bawah adalah urutan pengerjaan yang realistis berdasarkan dependensi teknis, bukan urutan permintaan. Pendaftaran partner marketplace (fitur 6) dimulai sejak awal Fase 2 karena proses persetujuannya paling lama, tetapi implementasinya menunggu persetujuan resmi keluar.

### 1. Multi-tenant SaaS (fondasi Fase 2)
- Pendaftaran mandiri: toko baru mendaftar, verifikasi email, membuat tenant/toko sendiri (onboarding)
- Isolasi data per tenant: setiap data (produk, transaksi, pesanan, jurnal) terikat tenant; tenant satu tidak bisa melihat atau mengubah data tenant lain
- Peran pengguna per tenant: owner, admin, staf, dengan hak akses berbeda (mis. staf tidak bisa melihat laporan keuangan/akuntansi)
- Undangan anggota tim lewat email
- Paket langganan (mis. gratis/dasar/pro) dengan batas kuota per paket: jumlah produk, transaksi per bulan, anggota tim, koneksi marketplace
- Billing langganan: tagihan berkala, masa tenggang, penurunan paket otomatis bila tidak dibayar; pembayaran langganan memakai payment gateway fitur 2 (sebelum itu verifikasi manual)
- Panel admin platform: daftar tenant, status langganan, penangguhan tenant yang melanggar ketentuan

### 2. Payment Gateway (checkout berbayar)
- Checkout di dalam sistem dari katalog: keranjang, data pembeli, alamat, pilihan pengiriman, ringkasan total
- Pembayaran lewat provider resmi — usulan Midtrans atau Xendit; butuh akun merchant atas nama usaha pengguna, verifikasi bisnis/KYC provider, dan mode sandbox untuk pengujian sebelum produksi
- Metode pembayaran sesuai yang diaktifkan provider (mis. QRIS, virtual account, e-wallet, kartu) — ketersediaan tergantung persetujuan provider
- Webhook notifikasi pembayaran dengan verifikasi tanda tangan (signature) dan idempotency agar notifikasi ganda tidak menggandakan status/pesanan
- Status pembayaran: menunggu, berhasil, gagal, kedaluwarsa; pesanan hanya diteruskan ke pengiriman setelah pembayaran berhasil terkonfirmasi webhook
- Refund (penuh/sebagian) lewat API provider dengan pencatatan alasan dan statusnya
- Rekonsiliasi: daftar transaksi pembayaran, biaya (fee) provider, dan pencairan dana dicatat agar cocok dengan laporan provider

### 3. Pengiriman dan Resi
- Cek ongkir beberapa ekspedisi lewat agregator resmi — usulan Biteship, RajaOngkir, atau KiriminAja; butuh akun dan API key atas nama pengguna
- Buat pengiriman dan nomor resi (AWB) dari pesanan yang sudah dibayar, termasuk label pengiriman untuk dicetak
- Lacak status paket (diambil kurir, dalam perjalanan, terkirim, gagal kirim) lewat API dan webhook status dari agregator
- Notifikasi status ke pembeli dan penjual
- Retur: buat pengiriman balik, catat kondisi barang kembali, kaitkan dengan refund bila berlaku
- Pengaturan alamat asal/gudang toko dan pilihan ekspedisi yang diaktifkan per tenant

### 4. Akuntansi Lengkap (double-entry)
- Bagan akun (chart of accounts) bawaan yang bisa disesuaikan per tenant: kas/bank, piutang, persediaan, pendapatan, beban ongkir, biaya payment gateway, dsb.
- Jurnal otomatis dari peristiwa bisnis: penjualan, pembayaran diterima, biaya gateway, ongkir, refund, retur, dan biaya langganan NiagaKu
- Jurnal manual untuk transaksi di luar sistem (mis. sewa, gaji, modal masuk) dengan validasi debit = kredit
- Buku besar per akun
- Laporan laba-rugi, neraca, dan arus kas per periode
- Tutup periode: periode yang sudah ditutup tidak bisa diubah sembarangan; koreksi lewat jurnal pembalik/penyesuaian
- Pencatatan pajak dasar (mis. nominal PPN yang dipungut/dibayar bila tenant memang memungutnya) — hanya pencatatan, bukan nasihat atau pelaporan pajak

### 5. Sinkronisasi Marketplace (API resmi partner)
- Koneksi toko Shopee lewat Shopee Open Platform dan Tokopedia/TikTok Shop lewat API partner resmi masing-masing
- Syarat mutlak: pendaftaran dan persetujuan (approval) sebagai developer/partner oleh tiap marketplace, lalu OAuth per toko — penjual memberi izin akses tokonya sendiri, token disimpan terenkripsi dan diperbarui (refresh) sesuai aturan platform
- Sinkronisasi pesanan, status pesanan, dan stok lewat webhook platform dan/atau polling berkala sesuai batas (rate limit) API resmi
- Penanganan konflik data: aturan prioritas sumber data (mis. status pesanan mengikuti marketplace, stok mengikuti NiagaKu) dan catatan sinkronisasi yang bisa ditelusuri
- **Dilarang** mengambil data dengan scraping atau cara lain yang melanggar ketentuan (ToS) marketplace
- Impor CSV Fase 1 tetap tersedia sebagai cadangan selama persetujuan partner belum keluar atau koneksi API bermasalah
- Kanal WhatsApp tidak punya API penjualan marketplace; transaksi WhatsApp tetap dicatat manual atau lewat checkout NiagaKu Fase 2

### 6. Aplikasi Mobile Native
- Aplikasi Android/iOS — usulan React Native dengan Expo, memakai API yang sama dengan web agar data konsisten
- Fitur inti: dashboard ringkas, daftar pesanan, catat transaksi, cek stok, status pengiriman, laporan ringkas
- Push notification: pesanan baru, pembayaran berhasil, stok menipis, status pengiriman berubah
- Mode offline terbatas: data terakhir bisa dilihat tanpa koneksi; perubahan saat offline diantrekan dan disinkronkan saat koneksi kembali, dengan aturan konflik yang jelas
- Rilis lewat Google Play dan App Store membutuhkan akun developer atas nama pengguna dan mengikuti proses review tiap toko aplikasi

### 7. Peningkatan pendukung Fase 2 (dari daftar fase berikutnya sebelumnya)
- Rentang tanggal bebas + perbandingan periode (bulan ini vs bulan lalu)
- Ekspor laporan CSV/PDF
- Satu transaksi berisi banyak produk di UI manual
- Notifikasi stok menipis via email/WhatsApp
- Harga modal + perhitungan keuntungan per produk (menjadi masukan akuntansi)
- Pendapatan bersih setelah potongan admin marketplace dan biaya payment gateway

## C. Tetap di Luar Cakupan (bahkan setelah Fase 2)

- Scraping atau pengambilan data marketplace di luar API resmi partner, termasuk bot yang meniru login penjual
- Gudang/WMS kompleks (multi-gudang besar, bin location, wave picking) — stok Fase 2 tetap stok per tenant sederhana
- Payroll, HR, dan absensi karyawan
- Manufaktur/MRP (resep produksi, bahan baku bertingkat)
- Nasihat pajak, pengisian/pelaporan SPT, dan audit keuangan — akuntansi Fase 2 hanya pencatatan dan laporan internal
- Menjadi marketplace sendiri (mempertemukan banyak penjual dan pembeli dalam satu etalase publik bersama) — tiap tenant tetap punya katalog/checkout tokonya sendiri
- Pinjaman, paylater, atau layanan keuangan lain di luar pembayaran lewat provider resmi
