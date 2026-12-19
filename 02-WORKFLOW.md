# 02 — Workflow Bisnis dan Pengguna NiagaKu

Dokumen ini menjelaskan alur kerja utama dari sudut pandang penjual, lalu alur teknisnya. Bagian 1–10 adalah alur **Fase 1 (MVP dashboard sesuai SRS)**, dirujuk ke FR terkait. Bagian 11–17 adalah alur **Fase 2 "NiagaKu Pro"** (perluasan scope: multi-tenant, payment gateway, pengiriman/resi, akuntansi, sinkronisasi marketplace API resmi, mobile native) yang dikerjakan setelah Fase 1 stabil. Semua provider yang disebut di Fase 2 adalah usulan dan membutuhkan akun/persetujuan atas nama pengguna.

## 1. Peta alur utama Fase 1

Ada empat alur inti yang dipakai penjual setiap hari/minggu:

1. **Pantau dashboard** — buka NiagaKu, lihat ringkasan, grafik, produk terlaris, stok menipis (FR-05, FR-06, FR-07, FR-10).
2. **Catat transaksi manual** — penjualan dari WhatsApp atau yang tidak tercatat di laporan marketplace (FR-03).
3. **Impor CSV** — unduh laporan dari marketplace, impor ke NiagaKu (FR-09).
4. **Kelola produk** — tambah/ubah produk dan stok (FR-02).

Alur pendukung: login/logout (FR-01), koreksi transaksi (FR-04), pencarian (FR-11), katalog pelanggan (FR-12).

Peta alur Fase 2 ada di bagian 11.

## 2. Alur pantau dashboard (FR-05, FR-06, FR-07, FR-08, FR-10)

```mermaid
flowchart TD
    A[Penjual membuka NiagaKu] --> B{Sudah login?}
    B -- Belum --> C[Halaman login FR-01]
    C --> D{Email & kata sandi benar?}
    D -- Salah --> E[Pesan error, tetap di login]
    E --> C
    D -- Benar --> F[Dashboard]
    B -- Sudah --> F
    F --> G[Tampil ringkasan: pendapatan, jumlah transaksi, produk menipis]
    G --> H[Tampil grafik tren + produk terlaris]
    H --> I{Penjual mengubah filter?}
    I -- Periode / kanal --> J[Data dimuat ulang sesuai filter FR-08]
    J --> G
    I -- Tidak --> K[Selesai memantau]
```

Catatan alur:

- Filter periode (hari ini/minggu ini/bulan ini) dan kanal berlaku untuk semua angka di dashboard secara konsisten. Mengubah satu filter memperbarui ringkasan, grafik, dan produk terlaris sekaligus, supaya tidak ada angka yang saling bertentangan.
- Keadaan kosong (belum ada transaksi pada periode itu) menampilkan angka 0 dan ajakan mencatat transaksi pertama, bukan halaman error.

## 3. Alur catat transaksi manual (FR-03, NFR-04)

Targetnya maksimal tiga langkah dari dashboard: klik "Catat Transaksi" → isi form → simpan.

```mermaid
flowchart TD
    A[Dashboard] --> B[Klik Catat Transaksi]
    B --> C[Form: produk, jumlah, harga, tanggal, kanal]
    C --> D[Harga terisi otomatis dari produk, tanggal = hari ini]
    D --> E{Validasi lolos?}
    E -- Tidak --> F[Error per field, data tidak hilang]
    F --> C
    E -- Ya --> G{Stok cukup?}
    G -- Tidak --> H[Peringatan stok tidak cukup]
    H --> C
    G -- Ya --> I[Simpan transaksi, stok berkurang]
    I --> J[Kembali ke daftar transaksi / dashboard terbarui]
```

Keputusan alur:

- Harga satuan terisi otomatis dari harga produk, tapi tetap bisa diubah (mis. ada diskon). Yang disimpan adalah harga saat transaksi terjadi, jadi perubahan harga produk nanti tidak mengubah riwayat.
- Kanal wajib dipilih, tidak ada nilai default yang diam-diam salah. Kalau penjual paling sering memakai satu kanal, kanal terakhir yang dipakai boleh dijadikan default (asumsi, perlu dikonfirmasi).
- Setelah simpan, penjual diberi pilihan "catat lagi" untuk pencatatan beruntun.

## 4. Alur impor CSV (FR-09, NFR-10)

Ini alur yang paling menentukan apakah data dashboard lengkap, karena transaksi marketplace jumlahnya banyak.

```mermaid
flowchart TD
    A[Penjual unduh laporan CSV dari marketplace] --> B[Buka halaman Impor di NiagaKu]
    B --> C[Pilih kanal asal + unggah berkas]
    C --> D{Format kolom dikenali?}
    D -- Tidak --> E[Tolak: jelaskan format yang diharapkan + sediakan template]
    D -- Ya --> F[Validasi tiap baris]
    F --> G[Pratinjau: X baris valid, Y baris bermasalah]
    G --> H{Penjual konfirmasi impor?}
    H -- Batal --> I[Tidak ada data yang disimpan]
    H -- Ya --> J[Simpan baris valid, lewati duplikat]
    J --> K[Laporan hasil: berhasil, duplikat dilewati, gagal + alasan]
    K --> L[Dashboard terbarui]
```

Keputusan alur:

- Ada tahap pratinjau sebelum simpan. Penjual tidak boleh kaget datanya berubah tanpa melihat dulu.
- Baris tidak valid tidak menggagalkan seluruh berkas. Yang valid tetap bisa diimpor, yang gagal dilaporkan dengan nomor baris dan alasan (FR-09).
- Duplikat dilewati dan dihitung, bukan disimpan dua kali. Kunci dedup dijelaskan di 04-DATABASE.md.
- Produk pada CSV yang belum ada di NiagaKu: (asumsi) dibuat otomatis sebagai produk baru dengan stok 0 dan ditandai di laporan hasil impor, supaya penjual tinggal melengkapi stoknya. Alternatifnya baris ditolak. Perlu dikonfirmasi karena memengaruhi pengalaman impor pertama.
- Riwayat impor disimpan (kapan, kanal apa, berapa baris berhasil/gagal) agar bisa ditelusuri kalau ada angka yang terasa janggal.

## 5. Alur kelola produk dan stok menipis (FR-02, FR-10, FR-11)

```mermaid
flowchart TD
    A[Halaman Produk] --> B[Daftar produk + pencarian FR-11]
    B --> C{Stok <= batas minimum?}
    C -- Ya --> D[Produk ditandai Menipis FR-10]
    C -- Tidak --> E[Tampilan normal]
    B --> F[Tambah / ubah produk]
    F --> G{Validasi: nama, harga, stok, kategori}
    G -- Gagal --> H[Error per field]
    H --> F
    G -- Lolos --> I[Tersimpan, daftar terbarui]
    B --> J[Hapus produk]
    J --> K[Konfirmasi hapus]
    K --> L[Produk diarsipkan, riwayat transaksi tetap ada]
```

Keputusan alur:

- Hapus produk bersifat arsip (soft delete). Produk hilang dari daftar aktif dan katalog, tapi transaksi lamanya tetap terbaca di laporan. Menghapus riwayat penjualan hanya karena produk dihentikan akan merusak angka historis.
- Penanda menipis muncul di daftar produk dan diringkas di dashboard, supaya terlihat tanpa membuka halaman produk.

## 6. Alur koreksi transaksi (FR-04)

1. Penjual membuka daftar transaksi, mencari transaksi yang salah (FR-11) atau menyaring per kanal/periode (FR-08).
2. Klik ubah, perbaiki jumlah/harga/tanggal/kanal, simpan. Total dan ringkasan dihitung ulang, selisih stok disesuaikan.
3. Atau klik hapus, konfirmasi, transaksi hilang, stok kembali, ringkasan terbarui.

Transaksi hasil impor CSV juga boleh dikoreksi dengan cara yang sama; tidak ada perlakuan khusus yang membingungkan.

## 7. Alur katalog pelanggan (FR-12)

1. Pelanggan membuka katalog publik tanpa login.
2. Pelanggan memilih satu atau beberapa produk (fondasi multi-produk IMAH WANGI).
3. Klik pesan via WhatsApp; pesan terisi daftar produk dan total perkiraan.
4. Transaksi yang terjadi di WhatsApp dicatat penjual secara manual dengan kanal WhatsApp (alur nomor 3). Di Fase 1 katalog tidak otomatis membuat transaksi, karena pembayaran terjadi di luar sistem. Di Fase 2 katalog yang sama mendapat checkout berbayar di dalam sistem (bagian 13); jalur WhatsApp tetap tersedia sebagai pilihan.

## 8. Sequence diagram alur utama: catat transaksi sampai dashboard terbarui

```mermaid
sequenceDiagram
    actor P as Penjual
    participant UI as Halaman Dashboard (Next.js)
    participant API as Route Handler / Server Action
    participant DB as Database

    P->>UI: Buka dashboard (sudah login)
    UI->>API: Minta ringkasan periode + kanal
    API->>DB: Query agregasi transaksi milik toko ini
    DB-->>API: Total pendapatan, jumlah transaksi, tren, terlaris
    API-->>UI: Data ringkasan
    UI-->>P: Dashboard tampil (< 3 detik, NFR-01)

    P->>UI: Klik Catat Transaksi, isi form, simpan
    UI->>API: POST transaksi (produk, jumlah, harga, tanggal, kanal)
    API->>API: Validasi input + cek sesi dan kepemilikan toko
    API->>DB: Simpan transaksi + kurangi stok (satu transaksi database)
    DB-->>API: Berhasil
    API-->>UI: Transaksi tersimpan
    UI-->>P: Daftar/dashboard terbarui dengan angka baru
```

## 9. Sequence diagram impor CSV

```mermaid
sequenceDiagram
    actor P as Penjual
    participant UI as Halaman Impor
    participant API as Route Handler Impor
    participant DB as Database

    P->>UI: Pilih kanal + unggah CSV
    UI->>API: Kirim berkas untuk divalidasi
    API->>API: Baca header, petakan kolom per kanal
    API->>API: Validasi tiap baris, tandai duplikat
    API-->>UI: Pratinjau: valid / duplikat / gagal + alasan
    P->>UI: Konfirmasi impor
    UI->>API: Jalankan impor
    API->>DB: Simpan transaksi valid + catat riwayat impor
    DB-->>API: Berhasil
    API-->>UI: Laporan hasil impor
    UI-->>P: X berhasil, Y duplikat dilewati, Z gagal
```

## 10. Aturan bisnis yang berlaku di semua alur Fase 1

1. Semua data yang ditampilkan dan diubah adalah data toko milik akun yang sedang login (NFR-09). Tidak ada alur yang menampilkan data toko lain. Di Fase 2 aturan ini menjadi isolasi per tenant (bagian 12).
2. Angka ringkasan selalu dihitung dari transaksi yang tersimpan, bukan dari angka yang diketik terpisah. Satu sumber kebenaran.
3. Harga transaksi adalah harga historis saat transaksi terjadi.
4. Tanggal transaksi boleh tanggal lampau (pencatatan susulan dan impor), tapi tidak boleh tanggal masa depan (asumsi validasi, perlu dikonfirmasi).
5. Di Fase 1 data hanya masuk lewat input penjual atau berkas laporan resmi (NFR-10). Di Fase 2 data marketplace juga boleh masuk lewat API resmi partner setelah persetujuan dan OAuth per toko (bagian 15). Pengambilan data marketplace secara diam-diam/scraping tetap dilarang di semua fase.

---

# Alur Fase 2 — NiagaKu Pro

Bagian 11–18 berlaku setelah Fase 1 stabil. Urutan pengerjaan: multi-tenant → payment gateway → pengiriman/resi → akuntansi → sinkronisasi marketplace → mobile native. Pendaftaran partner marketplace dimulai sejak awal Fase 2 karena persetujuannya paling lama.

## 11. Peta alur Fase 2

1. **Onboarding tenant + langganan** — toko baru mendaftar mandiri, memilih paket, membayar langganan (bagian 12).
2. **Checkout + pembayaran** — pembeli membayar lewat payment gateway resmi, status dikonfirmasi webhook (bagian 13).
3. **Pengiriman/resi + retur** — cek ongkir, buat resi, lacak, retur lewat agregator resmi (bagian 14).
4. **Sinkronisasi marketplace** — koneksi OAuth API resmi partner, webhook/polling, penanganan konflik (bagian 15).
5. **Jurnal akuntansi otomatis** — peristiwa bisnis menjadi jurnal double-entry dan laporan keuangan (bagian 16).
6. **Mobile native** — kelola toko dari aplikasi, push notification, offline terbatas (bagian 17).

## 12. Alur onboarding tenant dan langganan (multi-tenant SaaS)

```mermaid
flowchart TD
    A[Pemilik toko membuka halaman daftar] --> B[Isi email, kata sandi, nama toko]
    B --> C[Verifikasi email]
    C --> D[Tenant dibuat, pengguna menjadi owner]
    D --> E[Onboarding: kanal penjualan, alamat toko, produk pertama]
    E --> F{Pilih paket langganan}
    F --> G[Tagihan langganan diterbitkan]
    G --> H{Bayar lewat payment gateway}
    H -- Berhasil, webhook terverifikasi --> I[Paket aktif, kuota berlaku]
    H -- Gagal / kedaluwarsa --> J[Tetap di paket gratis / masa tenggang]
    J --> G
    I --> K[Owner mengundang admin / staf]
    K --> L[Anggota menerima undangan, peran berlaku]
    I --> M{Langganan jatuh tempo berikutnya}
    M -- Terbayar --> I
    M -- Menunggak lewat masa tenggang --> N[Paket diturunkan / akses dibatasi, data tetap tersimpan]
```

Keputusan alur:

- Setiap tenant terisolasi sejak dibuat: semua data terikat tenant dari sesi login, bukan dari ID yang dikirim klien. Mengganti ID di URL/API tidak boleh membuka data tenant lain.
- Peran: owner (semua akses termasuk billing dan kepemilikan), admin (operasional + anggota tim), staf (operasional harian, tanpa akuntansi dan billing).
- Kuota paket ditegakkan saat aksi dilakukan (tambah produk, transaksi, anggota, koneksi marketplace), dengan pesan yang menjelaskan batas dan pilihan naik paket.
- Sebelum payment gateway aktif, pembayaran langganan diverifikasi manual; setelah aktif, status langganan mengikuti webhook pembayaran yang terverifikasi dan idempotent, sama seperti checkout pembeli.
- Tenant yang menunggak tidak datanya dihapus; akses dibatasi/diturunkan paketnya agar bisa pulih setelah membayar.

## 13. Alur checkout dan pembayaran (payment gateway)

Provider adalah usulan (Midtrans/Xendit) dan membutuhkan akun merchant serta verifikasi bisnis atas nama usaha pengguna. Pengembangan dan pengujian memakai sandbox provider lebih dulu; produksi hanya setelah akun merchant aktif.

```mermaid
sequenceDiagram
    actor B as Pembeli
    participant K as Katalog / Checkout NiagaKu
    participant API as API NiagaKu
    participant PG as Payment Gateway (usulan Midtrans/Xendit)
    participant DB as Database

    B->>K: Pilih produk, isi data + alamat, pilih pengiriman
    K->>API: Buat pesanan (produk, ongkir, total)
    API->>DB: Simpan pesanan menunggu pembayaran + cadangkan stok
    API->>PG: Buat transaksi pembayaran
    PG-->>API: Tautan / instruksi pembayaran
    API-->>K: Tampilkan cara bayar
    B->>PG: Membayar (QRIS / VA / e-wallet / kartu sesuai aktivasi)
    PG->>API: Webhook notifikasi pembayaran
    API->>API: Verifikasi tanda tangan webhook + cek idempotency
    alt Pembayaran berhasil
        API->>DB: Pesanan lunas, stok terpotong permanen, jurnal tercatat
        API-->>B: Konfirmasi pembayaran berhasil
    else Pembayaran gagal / kedaluwarsa
        API->>DB: Pesanan dibatalkan, cadangan stok dilepas
        API-->>B: Info gagal/kedaluwarsa + pilihan coba lagi
    end
```

Keputusan alur:

- Status lunas **hanya** berasal dari webhook yang tanda tangannya terverifikasi, atau pengecekan ulang status ke provider. Halaman "berhasil" di browser pembeli tidak pernah menjadi bukti pembayaran.
- Webhook idempotent: notifikasi yang sama boleh datang berkali-kali; pesanan, pemotongan stok, dan jurnal hanya terjadi sekali.
- Selama menunggu pembayaran, stok dicadangkan dengan batas waktu. Pembayaran gagal/kedaluwarsa melepas cadangan itu agar produk bisa dibeli orang lain.
- Pesanan yang lunas diteruskan ke alur pengiriman (bagian 14). Pesanan belum lunas tidak bisa dibuatkan resi.
- **Refund:** penjual mengajukan refund penuh/sebagian dari pesanan lunas; NiagaKu memanggil API refund provider, mencatat alasan dan statusnya, dan jurnal pembalik dibuat saat refund terkonfirmasi provider. Refund tidak mengubah riwayat pembayaran awal.
- Fee provider dan pencairan dana dicatat per transaksi agar rekonsiliasi dengan laporan provider bisa dilakukan.

## 14. Alur pengiriman, resi, pelacakan, dan retur

Agregator adalah usulan (Biteship/RajaOngkir/KiriminAja) dan membutuhkan akun serta API key atas nama pengguna. Ekspedisi yang tampil adalah yang diaktifkan tenant dan didukung agregator.

```mermaid
flowchart TD
    A[Pesanan lunas masuk daftar siap kirim] --> B[Cek ongkir: alamat asal, tujuan, berat]
    B --> C{Pilihan ekspedisi dan layanan tampil}
    C --> D[Penjual memilih layanan]
    D --> E[Buat pengiriman lewat API agregator]
    E --> F{Berhasil?}
    F -- Gagal --> G[Pesan error jelas, pesanan tetap siap kirim]
    G --> D
    F -- Berhasil --> H[Nomor resi terbit, label dicetak]
    H --> I[Paket diserahkan ke kurir]
    I --> J[Webhook status: diambil, perjalanan, terkirim, gagal kirim]
    J --> K[Status tampil ke penjual dan pembeli + notifikasi]
    K --> L{Barang diretur?}
    L -- Tidak --> M[Selesai]
    L -- Ya --> N[Buat pengiriman retur, resi balik terbit]
    N --> O[Barang kembali, kondisi dicatat]
    O --> P{Refund berlaku?}
    P -- Ya --> Q[Refund lewat payment gateway, jurnal pembalik]
    P -- Tidak --> M
    Q --> M
```

Keputusan alur:

- Ongkir yang dibayar pembeli saat checkout dan ongkir aktual saat membuat resi dicatat terpisah; selisihnya terlihat di laporan/akuntansi, tidak ditelan diam-diam.
- Status pengiriman mengikuti webhook/API agregator. Bila webhook terlambat, penjual bisa memicu pengecekan ulang status (polling) dari halaman pesanan.
- Gagal kirim (alamat tidak ditemukan, pembeli tidak ada) ditandai jelas agar penjual bisa menghubungi pembeli atau mengatur kirim ulang/retur.
- Retur selalu dikaitkan ke pesanan asal; stok hanya kembali setelah kondisi barang dicatat layak jual.

## 15. Alur koneksi OAuth marketplace dan sinkronisasi

Sinkronisasi hanya lewat API resmi partner: Shopee Open Platform, API partner resmi Tokopedia, dan API partner resmi TikTok Shop. Prasyaratnya pendaftaran dan persetujuan developer/partner oleh tiap marketplace atas nama pengguna/usaha pengguna. Tanpa persetujuan itu alur ini tidak diaktifkan, dan tidak diganti scraping atau bot login. Impor CSV Fase 1 tetap menjadi cadangan.

```mermaid
sequenceDiagram
    actor P as Penjual (owner/admin tenant)
    participant N as NiagaKu
    participant M as Marketplace (API resmi partner)
    participant DB as Database

    P->>N: Klik Hubungkan toko (Shopee/Tokopedia/TikTok Shop)
    N->>M: Arahkan ke halaman izin OAuth marketplace
    P->>M: Login di marketplace + beri izin akses toko
    M-->>N: Kode otorisasi
    N->>M: Tukar kode menjadi token akses
    N->>DB: Simpan token terenkripsi terikat tenant + toko
    N-->>P: Toko terhubung
    M->>N: Webhook pesanan baru / perubahan status
    N->>N: Verifikasi webhook + cek duplikat
    N->>DB: Simpan/perbarui pesanan + sesuaikan stok
    loop Polling berkala dalam rate limit resmi
        N->>M: Minta data terbaru sejak sinkronisasi terakhir
        M-->>N: Pesanan / status / stok terbaru
        N->>DB: Terapkan dengan aturan konflik, catat log sinkronisasi
    end
```

Keputusan alur:

- Token OAuth milik toko penjual, disimpan terenkripsi, diperbarui (refresh) sesuai aturan platform, dan bisa dicabut penjual dari NiagaKu maupun dari marketplace. Token kedaluwarsa/dicabut menghentikan sinkronisasi dengan pemberitahuan untuk menghubungkan ulang, bukan diam-diam gagal.
- Webhook adalah jalur utama agar data cepat masuk; polling berkala menjadi penambal webhook yang terlewat, tetap dalam batas rate limit API resmi.
- **Konflik data** diselesaikan aturan prioritas tertulis, contoh: status pesanan mengikuti marketplace (sumber pesanan), stok mengikuti NiagaKu (sumber stok terpusat), harga produk mengikuti NiagaKu kecuali diubah dari marketplace secara eksplisit. Setiap penerapan dicatat di log sinkronisasi: kapan, dari kanal apa, apa yang berubah.
- Pesanan yang sama dari webhook dan polling tidak boleh ganda; ID pesanan marketplace menjadi kunci dedup, sama seperti prinsip anti-duplikat impor CSV.
- Kanal WhatsApp tidak disinkronkan dengan cara ini; transaksinya tetap manual atau lewat checkout NiagaKu.

## 16. Alur jurnal akuntansi otomatis

```mermaid
flowchart TD
    A[Peristiwa bisnis terverifikasi] --> B{Jenis peristiwa}
    B -- Penjualan lunas --> C[Jurnal: kas/piutang pembayaran vs pendapatan]
    B -- Fee payment gateway --> D[Jurnal: beban fee vs kas/piutang]
    B -- Ongkir dibayar --> E[Jurnal: beban ongkir vs kas]
    B -- Refund terkonfirmasi --> F[Jurnal pembalik pendapatan vs kas]
    B -- Retur layak jual --> G[Jurnal: persediaan kembali vs beban pokok]
    B -- Langganan NiagaKu --> H[Jurnal: beban langganan vs kas]
    C --> I{Debit sama dengan kredit?}
    D --> I
    E --> I
    F --> I
    G --> I
    H --> I
    I -- Tidak --> J[Jurnal ditolak, ditandai untuk diperiksa]
    I -- Ya --> K[Jurnal tersimpan di buku besar tenant]
    K --> L[Laporan laba-rugi, neraca, arus kas per periode]
    L --> M{Tutup periode}
    M --> N[Periode terkunci, koreksi lewat jurnal penyesuaian]
```

Keputusan alur:

- Jurnal otomatis hanya dibuat dari peristiwa yang sudah terverifikasi: pembayaran lunas dari webhook, refund terkonfirmasi provider, resi/ongkir yang benar-benar dibuat. Pesanan menunggu pembayaran belum menjadi pendapatan.
- Bagan akun bawaan disiapkan per tenant dan bisa disesuaikan owner/admin; staf tidak mengakses akuntansi.
- Jurnal manual (sewa, gaji, modal, dsb.) melewati validasi yang sama: debit harus sama dengan kredit.
- Tutup periode mengunci jurnal periode itu. Kesalahan periode tertutup dikoreksi dengan jurnal penyesuaian/pembalik di periode berjalan, bukan mengedit riwayat.
- Pencatatan pajak bersifat dasar (nominal yang dipungut/dibayar bila tenant memang melakukannya); NiagaKu tidak memberi nasihat pajak dan tidak melaporkan SPT.

## 17. Alur aplikasi mobile native

Usulan teknologi: React Native dengan Expo, memakai API dan akun yang sama dengan web. Rilis memakai akun developer Google Play/App Store atas nama pengguna.

```mermaid
flowchart TD
    A[Penjual membuka aplikasi mobile] --> B{Sudah login?}
    B -- Belum --> C[Login akun tenant yang sama dengan web]
    C --> D[Dashboard ringkas]
    B -- Sudah --> D
    D --> E[Lihat pesanan, stok, status pengiriman]
    E --> F{Ada koneksi?}
    F -- Ya --> G[Data terbaru dari API, perubahan langsung tersimpan]
    F -- Tidak --> H[Mode offline: lihat data terakhir]
    H --> I[Perubahan diantrekan di perangkat]
    I --> J{Koneksi kembali?}
    J -- Ya --> K[Antrean disinkronkan ke API]
    K --> L{Konflik dengan data server?}
    L -- Ya --> M[Tampilkan konflik, penjual memilih data yang benar]
    L -- Tidak --> G
    G --> N[Push notification: pesanan baru, pembayaran, stok menipis, pengiriman]
```

Keputusan alur:

- Mobile bukan sistem terpisah: satu API, satu database, satu aturan peran per tenant. Yang boleh dilakukan staf di web, sama batasnya di mobile.
- Offline bersifat terbatas dan jujur: data terakhir diberi penanda waktu, perubahan antrean terlihat statusnya, dan konflik tidak ditimpa diam-diam.
- Push notification hanya untuk peristiwa yang perlu tindakan: pesanan baru, pembayaran berhasil, stok menipis, status pengiriman berubah.

## 18. Aturan bisnis tambahan Fase 2

1. Isolasi tenant berlaku di semua alur: web, mobile, webhook, dan sinkronisasi. Webhook harus dipetakan ke tenant yang benar sebelum data apa pun diubah.
2. Uang tidak pernah dianggap masuk dari tampilan browser; hanya webhook terverifikasi atau pengecekan ulang ke provider.
3. Semua webhook (pembayaran, pengiriman, marketplace) diverifikasi tanda tangannya dan idempotent.
4. Data marketplace hanya masuk lewat API resmi partner dengan izin OAuth pemilik toko, atau berkas laporan resmi yang diimpor penjual. Scraping dilarang.
5. Riwayat keuangan tidak diedit: koreksi lewat jurnal penyesuaian/pembalik, refund lewat provider, periode tertutup terkunci.
6. Kegagalan layanan pihak ketiga (provider pembayaran, agregator, marketplace) ditampilkan apa adanya dan tidak mengubah status data secara diam-diam; jalur cadangan Fase 1 (impor CSV, checkout WhatsApp) tetap tersedia.
