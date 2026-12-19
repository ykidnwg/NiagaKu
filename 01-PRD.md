# 01 — Product Requirements Document (PRD) NiagaKu

## 1. Ringkasan produk

NiagaKu adalah web dashboard penjualan marketplace untuk penjual yang berjualan di lebih dari satu kanal (Shopee, Tokopedia, TikTok Shop, WhatsApp). Penjual mengelola data produk dan mencatat transaksi di satu tempat, lalu dashboard menyajikan ringkasan pendapatan, jumlah transaksi, grafik tren penjualan, produk terlaris, dan peringatan stok menipis.

Produk dikembangkan dari fondasi aplikasi katalog IMAH WANGI (Next.js 16, React 19, TypeScript, Tailwind CSS 4). Katalog produk dan checkout WhatsApp yang sudah ada dipakai ulang sebagai fitur pendukung (FR-12), sedangkan dashboard penjualan adalah pengembangan barunya.

Pengembangan dibagi dua fase:

- **Fase 1 — MVP dashboard (sesuai SRS awal).** Seluruh FR-01 s.d. FR-12 dan NFR-01 s.d. NFR-10. Inilah batasan proyek akademik (SRS/Bab I–II) dan tidak berubah oleh revisi ini.
- **Fase 2 — NiagaKu Pro (perluasan scope).** Atas permintaan pengguna pada 18 Desember 2026, enam fitur yang sebelumnya menjadi non-goals dimasukkan sebagai fase lanjutan: payment gateway, pengiriman/resi, multi-tenant SaaS, aplikasi mobile native, akuntansi lengkap, dan sinkronisasi real-time marketplace lewat API resmi partner. Fase 2 dikerjakan hanya setelah Fase 1 selesai dan stabil, dan dibahas lengkap di bagian 10.

Perlu ditegaskan sejak awal: Fase 2 adalah perluasan scope di luar SRS awal, bukan bagian dari janji MVP. Konsekuensinya nyata — waktu pengerjaan jauh lebih panjang (berbulan-bulan, bukan satu semester proyek), ada biaya provider per transaksi dan biaya langganan layanan pihak ketiga, serta perizinan dan persetujuan eksternal yang tidak bisa dikendalikan pengembang: verifikasi bisnis di payment gateway, akun agregator pengiriman, persetujuan developer/partner tiap marketplace, dan akun developer toko aplikasi. Rinciannya di bagian 10.7 dan 10.9.

## 2. Masalah yang diselesaikan

Penjual kecil-menengah yang berjualan di beberapa marketplace menghadapi masalah yang sama:

1. **Data tersebar.** Laporan penjualan ada di aplikasi tiap marketplace dengan format berbeda. Untuk tahu pendapatan hari ini saja, penjual harus membuka tiga aplikasi bergantian.
2. **Catatan manual tidak konsisten.** Sebagian penjual mencatat di buku atau spreadsheet terpisah, sehingga data tidak lengkap dan sulit dibandingkan antar-kanal.
3. **Keputusan tanpa data.** Harga, stok, dan promosi ditentukan dari perkiraan, bukan dari tren penjualan yang sebenarnya. Produk yang sedang naik kehabisan stok, produk yang menurun terus ditumpuk.
4. **Stok menipis ketahuan terlambat.** Tidak ada penanda terpusat untuk produk yang stoknya hampir habis di semua kanal.

NiagaKu menjawabnya dengan memusatkan data produk dan transaksi ke satu dashboard yang cepat dibaca (FR-02, FR-03, FR-05, FR-06, FR-07, FR-10).

## 3. Target pengguna dan persona

### Persona utama: Penjual UMKM multi-kanal

- Menjual produk (mis. parfum, kosmetik, fashion) di 2–4 kanal sekaligus.
- Terbiasa memakai browser dan aplikasi marketplace, tapi tidak punya latar belakang teknis.
- Butuh jawaban cepat: "hari ini laku berapa?", "produk apa yang paling laris?", "stok apa yang mau habis?"
- Tidak mau proses pencatatan yang ribet. Kalau mencatat transaksi terasa merepotkan, dia kembali ke catatan manual dan data dashboard jadi tidak lengkap. Karena itu pencatatan transaksi dibatasi maksimal tiga langkah dari halaman utama (NFR-04).
- Memakai istilah penjualan sehari-hari: pendapatan, transaksi, stok, kanal. Antarmuka tidak boleh memakai istilah pemrograman.

### Persona kedua: Pemilik toko sebagai pengelola data

Orang yang sama dengan persona utama, tapi dalam peran mengelola data: menambah produk, mengimpor CSV laporan marketplace, mengoreksi transaksi yang salah catat. Pada Fase 1 peran penjual dan admin belum dipisahkan secara ketat (sesuai SRS), tapi struktur akun disiapkan agar pemisahan peran bisa ditambahkan di Fase 2 (owner/admin/staf per tenant).

Persona tambahan Fase 2 (tenant baru yang mendaftar mandiri, staf toko, dan pembeli yang checkout) dibahas di bagian 10.2.

### Bukan target pengguna di Fase 1

- Pembeli/pelanggan akhir, kecuali melihat katalog publik dan checkout WhatsApp (FR-12). Checkout berbayar di dalam sistem baru menjadi target di Fase 2.
- Perusahaan besar dengan banyak toko dan banyak staf — multi-tenant dan multi-role baru masuk Fase 2, dan itupun diarahkan ke UMKM, bukan korporasi besar.
- Penjual yang mengharapkan sinkronisasi otomatis real-time dari marketplace — di Fase 1 data masuk lewat input manual dan impor CSV; sinkronisasi API resmi partner masuk Fase 2 setelah persetujuan marketplace keluar.

## 4. Goals dan non-goals

Goals dan non-goals dibedakan per fase. Yang menjadi non-goal di Fase 1 bukan berarti ditolak selamanya; enam fitur besar di bawah ini berpindah menjadi goal Fase 2.

### Goals Fase 1 (MVP dashboard, sesuai SRS)

1. Penjual bisa melihat ringkasan kinerja toko (pendapatan, jumlah transaksi) per periode dan per kanal dalam satu tampilan, tanpa membuka aplikasi marketplace satu per satu (FR-05, FR-08).
2. Data produk dan transaksi terpusat dan terstruktur, bisa dicatat manual maupun diimpor dari CSV laporan marketplace (FR-02, FR-03, FR-09).
3. Tren penjualan dan produk terlaris divisualisasikan agar keputusan stok/harga/promosi punya dasar data (FR-06, FR-07).
4. Stok menipis terdeteksi lebih awal lewat peringatan di daftar produk (FR-10).
5. Dashboard hanya bisa diakses pemilik toko setelah login, data antar-toko tidak tercampur (FR-01, NFR-03, NFR-09).

### Goals Fase 2 (NiagaKu Pro, perluasan scope)

1. Banyak toko bisa mendaftar dan memakai NiagaKu secara mandiri sebagai layanan SaaS, dengan data terisolasi per tenant, peran owner/admin/staf, paket, dan billing langganan.
2. Pembeli bisa checkout dan membayar di dalam sistem lewat payment gateway resmi, termasuk refund.
3. Penjual bisa cek ongkir, membuat resi, dan melacak pengiriman dari dalam NiagaKu lewat agregator pengiriman resmi.
4. Pembukuan double-entry terbentuk otomatis dari transaksi, pembayaran, ongkir, dan refund, menghasilkan laba-rugi, neraca, dan arus kas.
5. Data pesanan dan stok tersinkron dengan marketplace lewat API resmi partner (bukan scraping), dengan impor CSV tetap sebagai cadangan.
6. Penjual bisa memantau dan mengelola toko dari aplikasi mobile native dengan push notification dan mode offline terbatas.

### Non-goals Fase 1 (bukan di Fase 1, masuk Fase 2)

- Integrasi API resmi Shopee/Tokopedia/TikTok Shop (sinkronisasi otomatis) — Fase 2, menunggu persetujuan partner.
- Payment gateway, checkout pembayaran di dalam sistem — Fase 2.
- Manajemen pengiriman/resi/logistik — Fase 2.
- Multi-tenant SaaS (banyak toko mendaftar sendiri, billing langganan) — Fase 2.
- Aplikasi mobile native — Fase 2; Fase 1 web responsif saja (NFR-05).
- Fitur akuntansi lengkap (laporan laba-rugi, neraca, arus kas) — Fase 2.

### Non-goals bahkan setelah Fase 2

- Scraping atau pengambilan data marketplace di luar API resmi partner.
- Gudang/WMS kompleks, payroll/HR, manufaktur/MRP.
- Nasihat pajak dan pelaporan SPT; akuntansi Fase 2 hanya pencatatan dan laporan internal, termasuk pencatatan pajak dasar.
- Menjadi marketplace publik bersama; tiap tenant punya katalog/checkout tokonya sendiri.

## 5. User stories dan acceptance criteria — Fase 1

Format: sebagai [pengguna], saya ingin [kebutuhan], supaya [manfaat]. Acceptance criteria ditulis sebagai kondisi yang bisa diuji. User stories Fase 2 ada di bagian 10.3.

### US-01 — Login/logout (FR-01)

Sebagai penjual, saya ingin login ke dashboard, supaya data penjualan toko saya tidak bisa dibuka orang lain.

- Pengguna dengan email dan kata sandi yang benar masuk ke halaman dashboard.
- Kata sandi salah menampilkan pesan error yang jelas, tidak membocorkan apakah email terdaftar atau tidak.
- Membuka URL dashboard tanpa login diarahkan ke halaman login.
- Logout mengakhiri sesi; tombol Back tidak mengembalikan akses ke dashboard.
- Kata sandi tidak disimpan sebagai teks biasa (NFR-03).

### US-02 — Kelola produk (FR-02, FR-11)

Sebagai penjual, saya ingin menambah, mengubah, menghapus, dan mencari produk, supaya data produk di dashboard sama dengan yang saya jual.

- Produk punya nama, harga, stok, dan kategori.
- Harga dan stok harus angka non-negatif; input tidak valid ditolak dengan pesan per field.
- Pencarian berdasarkan kata kunci menemukan produk dari namanya.
- Menghapus produk yang sudah pernah terjual tidak menghapus riwayat transaksinya (lihat keputusan soft delete di 04-DATABASE.md).

### US-03 — Catat transaksi manual (FR-03, NFR-04)

Sebagai penjual, saya ingin mencatat transaksi penjualan dengan cepat, supaya data dashboard selalu mutakhir tanpa terasa merepotkan.

- Transaksi memuat produk, jumlah, harga satuan, tanggal, dan kanal penjualan.
- Pencatatan selesai maksimal tiga langkah dari halaman utama dashboard.
- Total transaksi dihitung sistem (jumlah × harga satuan), bukan diketik manual.
- Setelah tersimpan, ringkasan dashboard ikut berubah.
- (Asumsi) Stok produk berkurang otomatis sejumlah yang terjual; stok tidak boleh menjadi negatif — transaksi yang melebihi stok ditolak atau diberi peringatan. Perlu dikonfirmasi, lihat bagian 9.

### US-04 — Koreksi transaksi (FR-04)

Sebagai penjual, saya ingin mengubah atau menghapus transaksi yang salah catat, supaya ringkasan penjualan tetap akurat.

- Mengubah jumlah/harga/tanggal/kanal memperbarui total dan ringkasan.
- Menghapus transaksi mengembalikan stok (jika pengurangan stok otomatis dipakai) dan memperbarui ringkasan.
- Ada konfirmasi sebelum menghapus.

### US-05 — Ringkasan kinerja (FR-05, FR-08)

Sebagai penjual, saya ingin melihat total pendapatan dan jumlah transaksi per periode dan per kanal, supaya saya tahu kondisi toko dan kanal mana yang paling menghasilkan.

- Periode bisa dipilih: hari ini, minggu ini, bulan ini (dan rentang tanggal bebas sebagai pengembangan).
- Filter kanal: semua kanal, Shopee, Tokopedia, TikTok Shop, WhatsApp.
- Angka ringkasan sama dengan jumlah transaksi yang tampil pada filter yang sama.
- Periode tanpa transaksi menampilkan angka 0 dan keadaan kosong yang jelas, bukan error.

### US-06 — Grafik tren penjualan (FR-06)

Sebagai penjual, saya ingin melihat grafik tren pendapatan, supaya saya bisa melihat pola naik-turun penjualan.

- Grafik mengikuti filter periode dan kanal yang aktif.
- Sumbu dan tooltip menampilkan tanggal dan nilai pendapatan dalam Rupiah.
- Dashboard dan grafik tampil di bawah 3 detik pada koneksi biasa (NFR-01).

### US-07 — Produk terlaris (FR-07)

Sebagai penjual, saya ingin melihat daftar produk terlaris, supaya saya bisa menyiapkan stok dan promosi untuk produk yang laku.

- Urutan berdasarkan jumlah unit terjual pada periode terpilih.
- Menampilkan nama produk, unit terjual, dan pendapatan produk tersebut.
- Mengikuti filter kanal yang aktif.

### US-08 — Impor CSV (FR-09, NFR-10)

Sebagai penjual, saya ingin mengimpor laporan penjualan dari marketplace dalam bentuk CSV, supaya saya tidak perlu mengetik transaksi satu per satu.

- Pengguna memilih berkas CSV dan kanal asalnya.
- Sistem memvalidasi tiap baris; baris valid disimpan, baris tidak valid ditolak dan dilaporkan (nomor baris + alasan).
- Impor yang sama dua kali tidak menggandakan transaksi (perlu kunci dedup, lihat 04-DATABASE.md).
- Berkas dengan format kolom yang sama sekali tidak dikenal ditolak di awal dengan pesan yang menjelaskan format yang diharapkan.
- Data hanya berasal dari berkas laporan resmi yang diunduh penjual sendiri (NFR-10).

### US-09 — Peringatan stok menipis (FR-10)

Sebagai penjual, saya ingin produk yang stoknya menipis ditandai, supaya saya bisa restok sebelum kehabisan.

- Produk dengan stok di bawah atau sama dengan batas minimum ditandai di daftar produk.
- (Asumsi) Batas minimum bisa diatur per produk, nilai awal misalnya 5. Perlu dikonfirmasi.
- Ada ringkasan jumlah produk menipis di dashboard.

### US-10 — Cari transaksi (FR-11)

Sebagai penjual, saya ingin mencari transaksi berdasarkan kata kunci, supaya saya cepat menemukan catatan penjualan tertentu.

- Pencarian bekerja pada nama produk dan keterangan transaksi.
- Hasil pencarian tetap menghormati filter periode/kanal yang aktif.

### US-11 — Katalog pelanggan (FR-12)

Sebagai pelanggan, saya ingin melihat katalog produk dan memesan lewat WhatsApp, supaya saya bisa membeli tanpa membuat akun.

- Katalog bisa dibuka tanpa login.
- Produk yang tampil berasal dari data produk yang sama dengan dashboard.
- Tombol pesan mengarahkan ke WhatsApp penjual dengan isi pesan berisi produk yang dipilih (memakai fondasi IMAH WANGI).

## 6. Scope per fase

### Fase 1 — MVP (wajib jalan untuk rilis pertama, batasan SRS)

| Fitur | FR | Alasan masuk MVP |
|---|---|---|
| Login/logout | FR-01 | Gerbang keamanan semua fitur lain |
| CRUD produk + pencarian | FR-02, FR-11 | Data dasar yang dirujuk transaksi |
| Catat/ubah/hapus transaksi | FR-03, FR-04 | Sumber semua angka dashboard |
| Ringkasan pendapatan & transaksi | FR-05 | Nilai utama produk |
| Filter kanal | FR-08 | Pembeda multi-kanal |
| Grafik tren | FR-06 | Visualisasi inti |
| Produk terlaris | FR-07 | Dasar keputusan stok |
| Impor CSV | FR-09 | Tanpa ini data manual terlalu berat |
| Peringatan stok menipis | FR-10 | Murah dibuat, manfaat langsung |
| Katalog + checkout WhatsApp | FR-12 | Fondasi sudah ada dari IMAH WANGI |

Sebenarnya seluruh FR-01 s.d. FR-12 masuk MVP karena SRS memang dirancang sebagai satu kesatuan proyek. Urutan pengerjaannya yang bertahap (lihat 08-ROADMAP.md), bukan fiturnya yang dibuang.

### Fase 2 — NiagaKu Pro (perluasan scope di luar SRS, setelah Fase 1 stabil)

Enam fitur utama, diurutkan berdasarkan dependensi teknis (rincian dan alasan urutan di bagian 10.1):

| Urutan | Fitur | Ketergantungan utama |
|---|---|---|
| 2.0 | Multi-tenant SaaS (isolasi tenant, peran owner/admin/staf, paket + billing) | Fondasi semua fitur Fase 2 lain |
| 2.1 | Payment gateway (checkout, webhook, refund) | Akun merchant + verifikasi bisnis provider |
| 2.2 | Pengiriman/resi (cek ongkir, buat resi, lacak, retur) | Akun agregator + API key; pesanan berbayar dari 2.1 |
| 2.3 | Akuntansi double-entry (jurnal otomatis, laba-rugi, neraca, arus kas) | Peristiwa transaksi/pembayaran/ongkir/refund dari 2.1–2.2 |
| 2.4 | Sinkronisasi marketplace API resmi partner | Persetujuan developer/partner tiap marketplace (proses terlama, pendaftaran dimulai sejak awal Fase 2) |
| 2.5 | Aplikasi mobile native (React Native/Expo, push, offline terbatas) | API web yang sudah stabil |

Peningkatan pendukung yang ikut Fase 2:

- Rentang tanggal bebas dan perbandingan periode (bulan ini vs bulan lalu).
- Ekspor laporan ke CSV/PDF.
- Multi-item dalam satu transaksi secara penuh di UI (skema database sudah disiapkan, lihat 04-DATABASE.md).
- Notifikasi stok menipis (email/WhatsApp).
- Harga modal, perhitungan keuntungan per produk, dan pendapatan bersih setelah potongan admin marketplace/biaya gateway.

## 7. Metrik sukses

### Metrik Fase 1

Karena Fase 1 adalah proyek mahasiswa dengan satu toko, metriknya dibuat realistis dan bisa diukur saat demo/pengujian:

1. **Fungsional:** seluruh skenario e2e per FR di 07-E2E-TEST-PLAN.md lulus.
2. **Kecepatan catat:** transaksi baru tercatat maksimal 3 langkah dari dashboard (NFR-04), diuji manual dengan stopwatch langkah, bukan perasaan.
3. **Kinerja:** halaman dashboard tampil < 3 detik pada koneksi biasa dengan data uji (NFR-01).
4. **Akurasi angka:** total ringkasan, grafik, dan produk terlaris cocok dengan hitungan manual dari data uji yang sama.
5. **Impor:** CSV contoh dengan baris valid dan tidak valid terimpor benar: yang valid masuk, yang invalid dilaporkan, tidak ada duplikat saat diimpor ulang.
6. **Keamanan dasar:** dashboard tidak bisa dibuka tanpa login; data toko lain tidak bisa diakses dengan mengganti ID di URL.

Metrik produk jangka panjang (kalau nanti dipakai penjual sungguhan): frekuensi login mingguan, jumlah transaksi tercatat per minggu, dan persentase transaksi yang masuk lewat impor dibanding manual. Dicatat sebagai wacana, bukan target MVP.

### Metrik Fase 2

- **Multi-tenant:** tenant baru bisa mendaftar dan menyelesaikan onboarding tanpa bantuan pengembang; uji isolasi membuktikan tenant tidak bisa mengakses data tenant lain; tagihan langganan terbit dan terbayar otomatis.
- **Payment gateway:** pembayaran sandbox dan produksi berhasil end-to-end; webhook terverifikasi tanda tangannya dan idempotent (notifikasi ganda tidak menggandakan pesanan/jurnal); refund tercatat dan statusnya cocok dengan provider; selisih rekonsiliasi nol pada periode uji.
- **Pengiriman:** cek ongkir, pembuatan resi, dan pelacakan berhasil untuk ekspedisi yang diaktifkan; perubahan status dari webhook agregator tampil di NiagaKu; retur tercatat sampai barang kembali.
- **Akuntansi:** setiap jurnal seimbang (debit = kredit); laba-rugi, neraca, dan arus kas cocok dengan hitungan manual dari data uji; periode tertutup tidak bisa diubah.
- **Sinkronisasi marketplace:** pesanan dari toko yang terhubung OAuth masuk tanpa duplikat; konflik data tercatat dan terselesaikan sesuai aturan prioritas; tidak ada pengambilan data di luar API resmi.
- **Mobile:** aplikasi lolos review toko aplikasi; push notification terkirim untuk peristiwa penting; data offline tersinkron tanpa kehilangan perubahan saat koneksi kembali.
- **Bisnis:** jumlah tenant aktif berbayar, tingkat perpanjangan langganan (retention), dan biaya provider per transaksi terpantau agar harga paket menutup biaya.

## 8. Risiko dan mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Format CSV tiap marketplace berbeda dan berubah | Impor gagal, penjual frustrasi | Pemetaan kolom per kanal yang terpisah dan mudah diubah; pesan error per baris; sediakan template CSV NiagaKu sebagai format standar |
| Penjual malas mencatat manual | Data tidak lengkap, dashboard menyesatkan | Pencatatan ≤3 langkah (NFR-04), impor CSV sebagai jalur utama, nilai default yang masuk akal (tanggal hari ini, harga dari produk) |
| Duplikat transaksi dari impor berulang | Pendapatan terlihat lebih besar dari aslinya | Kunci dedup dari ID pesanan marketplace bila ada; bila tidak ada, kombinasi tanggal+produk+jumlah+harga+kanal (lihat database) |
| Stok tidak sinkron antar-kanal | Overselling | Jujur di UI bahwa stok adalah catatan terpusat penjual, bukan stok real-time marketplace; peringatan stok menipis membantu |
| Data toko bocor ke akun lain | Pelanggaran privasi (NFR-09) | Semua query wajib difilter store_id dari sesi login, tidak percaya ID dari klien; uji akses silang di e2e |
| Scope membengkak di tengah Fase 1 (API marketplace, payment, dll. diminta masuk MVP) | Proyek akademik tidak selesai | Enam fitur besar dikunci sebagai Fase 2 di dokumen ini; Fase 1 tidak menerima fitur baru di luar FR-01 s.d. FR-12 |
| Fondasi IMAH WANGI berubah arah jadi dashboard | Katalog lama rusak | Katalog dipertahankan sebagai route publik terpisah; dashboard di route terproteksi; jangan hapus komponen katalog yang masih dipakai FR-12 |

Risiko khusus Fase 2:

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Persetujuan partner marketplace lama atau ditolak | Sinkronisasi real-time tidak bisa jalan | Pendaftaran dimulai sejak awal Fase 2; impor CSV tetap jadi jalur utama sampai persetujuan keluar; tidak memakai scraping sebagai jalan pintas |
| Verifikasi bisnis payment gateway/agregator gagal atau lama | Checkout dan resi tidak bisa produksi | Siapkan dokumen usaha sejak awal; kembangkan dan uji di sandbox; jangan janji tanggal rilis sebelum akun produksi aktif |
| Biaya provider (fee pembayaran, ongkir, layanan pihak ketiga) lebih besar dari harga paket | Layanan merugi tiap transaksi | Hitung biaya per transaksi sebelum menetapkan harga paket; fee ditampilkan transparan di laporan tenant |
| Webhook palsu atau berulang (pembayaran/pengiriman/marketplace) | Pesanan dianggap lunas padahal belum, atau data ganda | Verifikasi tanda tangan webhook, idempotency key, dan status hanya berubah dari webhook terverifikasi atau pengecekan ulang ke provider |
| Kebocoran data antar-tenant | Pelanggaran privasi banyak toko sekaligus | Semua query wajib terikat tenant dari sesi; uji isolasi antar-tenant di e2e; token OAuth dan API key disimpan terenkripsi |
| Jurnal akuntansi salah karena peristiwa bisnis tidak lengkap | Laporan keuangan menyesatkan | Jurnal otomatis hanya dari peristiwa terverifikasi; jurnal seimbang divalidasi sistem; tutup periode mengunci data; koreksi lewat jurnal penyesuaian, bukan mengubah riwayat |
| Review toko aplikasi menolak aplikasi mobile | Rilis mobile tertunda | Ikuti pedoman Google Play/App Store sejak awal; siapkan akun developer dan materi rilis lebih dini |
| Beban operasional SaaS (support, uptime, keamanan) di luar kemampuan pengembang tunggal | Tenant kecewa, layanan berhenti | Rilis bertahap per fitur Fase 2, batasi jumlah tenant awal, dan jangan membuka pendaftaran publik sebelum billing dan isolasi data teruji |

## 9. Asumsi yang perlu dikonfirmasi

1. Nama "NiagaKu" dipakai sebagai nama resmi proyek (sebelumnya masih usulan).
2. Stok berkurang otomatis saat transaksi dicatat, dan kembali saat transaksi dihapus/diubah.
3. Batas stok menipis bisa diatur per produk dengan nilai awal 5.
4. Satu transaksi manual pada MVP berisi satu produk (skema mendukung banyak item untuk impor dan fase berikutnya).
5. Mata uang hanya Rupiah, tanpa pajak dan tanpa biaya admin marketplace dalam perhitungan pendapatan Fase 1 (pendapatan = jumlah × harga jual). Pendapatan bersih setelah potongan marketplace/biaya gateway masuk Fase 2 bersama akuntansi.
6. Di Fase 1 akun dibuat oleh pengembang/pemilik toko (tidak ada pendaftaran publik mandiri), karena satu akun = satu toko. Pendaftaran mandiri multi-tenant masuk Fase 2.

Asumsi dan keputusan Fase 2 dirinci di bagian 10.8.

## 10. Fase 2 — NiagaKu Pro (perluasan scope)

### 10.1 Alasan dan kedudukan Fase 2

Fase 1 menjawab kebutuhan memantau kinerja toko, tetapi penjual masih harus keluar dari NiagaKu untuk menerima pembayaran, membuat resi, membukukan keuangan, dan menarik data marketplace. Fase 2 menutup celah itu sehingga NiagaKu menjadi alat operasional toko yang utuh dan bisa ditawarkan ke banyak toko sebagai layanan berlangganan.

Kedudukannya harus jelas: Fase 2 adalah **perluasan scope di luar SRS awal**, diminta pengguna pada 18 Desember 2026. Fase 2 tidak mengubah batasan MVP akademik Fase 1 (FR-01 s.d. FR-12, NFR-01 s.d. NFR-10) dan tidak boleh mengganggu penyelesaian atau pengujian Fase 1. Pengerjaan Fase 2 dimulai setelah Fase 1 selesai dan stabil.

Urutan pengerjaan mengikuti dependensi, bukan urutan permintaan:

1. **Multi-tenant lebih dulu**, karena payment, pengiriman, akuntansi, dan sinkronisasi semuanya harus tahu data ini milik tenant mana dan siapa yang boleh mengaksesnya. Membangun fitur lain sebelum isolasi tenant berarti membongkarnya lagi nanti.
2. **Payment gateway**, karena checkout berbayar adalah sumber pesanan yang kemudian dikirim dan dibukukan; billing langganan tenant juga memakai jalur pembayaran yang sama.
3. **Pengiriman/resi**, karena resi dibuat dari pesanan yang sudah dibayar.
4. **Akuntansi**, karena jurnal otomatis membutuhkan peristiwa yang sudah stabil: penjualan, pembayaran, fee, ongkir, refund, retur.
5. **Sinkronisasi marketplace**, karena implementasinya menunggu persetujuan partner yang berada di luar kendali pengembang. Pendaftarannya dimulai sejak awal Fase 2, kodenya dikerjakan setelah akses resmi diberikan.
6. **Mobile native terakhir**, karena aplikasi mobile memakai API yang sama; API harus stabil dulu agar aplikasi tidak ikut berubah terus.

### 10.2 Persona tambahan Fase 2

- **Tenant baru (pemilik toko yang mendaftar mandiri).** Menemukan NiagaKu, mendaftar, memilih paket, menghubungkan toko marketplace-nya, dan mulai berjualan tanpa dibantu pengembang. Butuh onboarding yang jelas dan harga paket yang transparan.
- **Staf toko.** Membantu operasional harian: memproses pesanan, membuat resi, mencatat transaksi. Tidak boleh melihat laporan keuangan/akuntansi dan tidak bisa mengubah paket langganan. Hak aksesnya diatur owner/admin.
- **Admin toko.** Tangan kanan owner: mengelola produk, pesanan, dan anggota tim, tetapi keputusan billing dan kepemilikan tenant tetap di owner.
- **Pembeli yang checkout.** Membeli dari katalog tenant, membayar lewat payment gateway, menerima nomor resi dan status pengiriman, serta mengajukan retur/refund bila perlu. Tidak wajib membuat akun NiagaKu untuk membeli (keputusan final di 10.8).

### 10.3 User stories dan acceptance criteria Fase 2

#### US-12 — Daftar dan onboarding tenant (multi-tenant)

Sebagai pemilik toko baru, saya ingin mendaftar dan membuat toko saya sendiri, supaya saya bisa memakai NiagaKu tanpa menunggu dibuatkan akun.

- Pendaftaran dengan email + kata sandi dan verifikasi email; onboarding memandu nama toko, kanal penjualan, dan pilihan paket.
- Data tenant baru terisolasi: tidak bisa melihat/mengubah data tenant lain, termasuk dengan mengganti ID di URL/API.
- Owner bisa mengundang admin/staf lewat email dan mengatur perannya; staf tidak bisa membuka akuntansi dan billing.
- Batas kuota paket (produk, transaksi, anggota, koneksi marketplace) ditegakkan sistem dengan pesan yang jelas saat tercapai.
- Tagihan langganan terbit berkala; tenant yang menunggak melewati masa tenggang diturunkan paketnya atau dibatasi aksesnya sesuai ketentuan, tanpa menghapus datanya.

#### US-13 — Checkout dan pembayaran (payment gateway)

Sebagai pembeli, saya ingin membayar pesanan saya di dalam sistem, supaya saya tidak perlu transfer manual dan konfirmasi ke penjual.

- Checkout menampilkan produk, jumlah, ongkir, dan total sebelum pembayaran; stok dicadangkan selama pembayaran menunggu.
- Pembayaran diproses provider resmi usulan Midtrans/Xendit. Akun merchant, verifikasi bisnis, dan pengaktifan metode pembayaran adalah urusan akun pengguna dengan provider; pengembangan dan pengujian memakai sandbox lebih dulu.
- Status pembayaran hanya berubah menjadi berhasil berdasarkan webhook provider yang tanda tangannya terverifikasi (atau pengecekan ulang ke provider), bukan berdasarkan tampilan di browser pembeli.
- Webhook bersifat idempotent: notifikasi yang sama terkirim berulang tidak menggandakan pesanan, stok, maupun jurnal.
- Pembayaran gagal/kedaluwarsa membatalkan reservasi stok dan memberi pembeli pilihan mencoba lagi.
- Refund penuh/sebagian bisa diajukan penjual, diproses lewat provider, dan status serta alasannya tercatat.
- Fee provider dan pencairan dana tercatat untuk rekonsiliasi.

#### US-14 — Buat resi dan lacak pengiriman

Sebagai penjual, saya ingin membuat resi dan melacak paket dari NiagaKu, supaya saya tidak berpindah aplikasi ekspedisi.

- Cek ongkir menampilkan pilihan ekspedisi/layanan dan tarif dari agregator resmi usulan Biteship/RajaOngkir/KiriminAja, memakai akun dan API key pengguna.
- Resi hanya bisa dibuat untuk pesanan yang pembayarannya berhasil; label pengiriman bisa dicetak.
- Status pengiriman diperbarui dari webhook/API agregator dan terlihat oleh penjual dan pembeli.
- Retur bisa dibuat dari pesanan terkirim; kondisi barang kembali dicatat dan dikaitkan ke refund bila berlaku.
- Kegagalan API agregator menampilkan pesan yang jelas dan tidak mengubah status pesanan secara diam-diam.

#### US-15 — Akuntansi double-entry

Sebagai pemilik toko, saya ingin pembukuan terbentuk otomatis dari transaksi toko, supaya saya tahu laba-rugi dan posisi keuangan tanpa mencatat ulang.

- Bagan akun bawaan tersedia dan bisa disesuaikan per tenant.
- Penjualan, pembayaran, fee gateway, ongkir, refund, dan retur menghasilkan jurnal otomatis yang seimbang (debit = kredit).
- Jurnal manual tersedia untuk transaksi di luar sistem, dengan validasi keseimbangan.
- Buku besar, laba-rugi, neraca, dan arus kas bisa dilihat per periode dan cocok dengan jurnal di bawahnya.
- Tutup periode mengunci periode tersebut; koreksi dilakukan lewat jurnal penyesuaian/pembalik, bukan mengedit jurnal lama.
- Pajak dicatat secara dasar bila tenant memungut/membayarnya; sistem tidak memberi nasihat pajak dan tidak melaporkan SPT.

#### US-16 — Sinkronisasi marketplace resmi

Sebagai penjual, saya ingin pesanan dan stok marketplace tersinkron otomatis, supaya saya tidak lagi mengimpor CSV setiap hari.

- Koneksi hanya lewat API resmi partner: Shopee Open Platform untuk Shopee, API partner resmi Tokopedia dan TikTok Shop untuk kanal tersebut.
- Prasyarat di luar kode: pendaftaran dan persetujuan developer/partner oleh tiap marketplace atas nama pengguna/usaha pengguna. Tanpa persetujuan itu fitur ini tidak bisa diaktifkan, dan tidak diganti scraping.
- Penjual menghubungkan tokonya lewat OAuth; token akses disimpan terenkripsi, diperbarui sesuai aturan platform, dan bisa dicabut penjual kapan saja.
- Pesanan masuk lewat webhook platform dan/atau polling dalam batas rate limit resmi, tanpa duplikat.
- Konflik data diselesaikan dengan aturan prioritas yang tertulis (mis. status pesanan mengikuti marketplace, stok mengikuti NiagaKu) dan setiap sinkronisasi tercatat agar bisa ditelusuri.
- Impor CSV Fase 1 tetap berfungsi sebagai cadangan selama persetujuan belum keluar atau API bermasalah.

#### US-17 — Aplikasi mobile native

Sebagai penjual, saya ingin memantau dan mengelola toko dari ponsel, supaya pesanan dan stok bisa ditangani di mana saja.

- Aplikasi Android/iOS usulan React Native/Expo memakai API dan akun yang sama dengan web; perubahan di mobile terlihat di web dan sebaliknya.
- Dashboard ringkas, pesanan, catat transaksi, stok, dan status pengiriman tersedia di aplikasi.
- Push notification untuk pesanan baru, pembayaran berhasil, stok menipis, dan perubahan status pengiriman.
- Mode offline terbatas: data terakhir bisa dilihat; perubahan saat offline diantrekan, disinkronkan saat koneksi kembali, dan konflik dilaporkan ke pengguna, bukan ditimpa diam-diam.
- Rilis memakai akun developer Google Play/App Store atas nama pengguna dan mengikuti review tiap toko aplikasi.

### 10.4 Goals dan non-goals Fase 2

Goals Fase 2 sudah diringkas di bagian 4. Non-goals yang tetap berlaku bahkan setelah Fase 2 juga di bagian 4: tidak ada scraping marketplace, WMS kompleks, payroll/HR, manufaktur/MRP, nasihat/pelaporan pajak, dan marketplace publik bersama.

### 10.5 Metrik Fase 2

Lihat bagian 7, subbagian Metrik Fase 2.

### 10.6 Risiko Fase 2

Lihat bagian 8, tabel risiko khusus Fase 2. Risiko terbesarnya bukan teknis semata: persetujuan partner marketplace, verifikasi bisnis provider pembayaran/pengiriman, dan biaya provider adalah faktor eksternal yang menentukan apakah dan kapan tiap fitur bisa benar-benar dipakai.

### 10.7 Konsekuensi waktu, biaya, dan perizinan

- **Waktu.** Fase 2 adalah pekerjaan berbulan-bulan bila dikerjakan berurutan oleh pengembang tunggal, di luar waktu menunggu persetujuan eksternal. Tiap fitur (2.0–2.5) sebaiknya dirilis dan diuji sendiri-sendiri, bukan sekaligus.
- **Biaya.** Ada biaya yang melekat pada pemakaian: fee payment gateway per transaksi, ongkir per pengiriman, kemungkinan biaya layanan agregator/API, hosting dan database yang lebih besar untuk banyak tenant, serta biaya akun developer toko aplikasi. Harga paket langganan harus dihitung menutup biaya ini; angka pastinya mengikuti tarif provider saat akun dibuat, bukan diasumsikan di dokumen ini.
- **Perizinan dan akun eksternal.** Semua atas nama pengguna/usaha pengguna, bukan pengembang: akun merchant + verifikasi bisnis payment gateway, akun agregator pengiriman + API key, pendaftaran/approval developer-partner Shopee/Tokopedia/TikTok Shop, dan akun developer Google Play/App Store. Dokumen usaha yang diminta tiap pihak mengikuti ketentuan mereka.
- **Operasional.** SaaS berarti tanggung jawab berkelanjutan: keamanan data banyak tenant, ketersediaan layanan, dukungan pengguna, dan penanganan sengketa pembayaran/refund. Ini berbeda kelas dari proyek akademik Fase 1.

### 10.8 Asumsi dan keputusan yang perlu diambil pengguna

Semua provider di dokumen ini adalah **usulan**, bukan akses yang sudah dimiliki. Keputusan berikut perlu diambil pengguna sebelum fitur terkait dikerjakan:

1. Payment gateway yang dipilih (usulan: Midtrans atau Xendit) dan kesiapan dokumen verifikasi bisnisnya.
2. Agregator pengiriman yang dipilih (usulan: Biteship, RajaOngkir, atau KiriminAja) dan ekspedisi yang diaktifkan.
3. Nama usaha/badan yang dipakai mendaftar partner marketplace, dan kanal mana yang didaftarkan lebih dulu.
4. Struktur paket langganan: nama paket, harga, dan batas kuota tiap paket.
5. Apakah pembeli checkout wajib membuat akun, atau cukup data kontak + alamat (usulan awal: tanpa akun).
6. Bagan akun bawaan dan kebijakan tutup periode yang dipakai tenant.
7. Akun developer toko aplikasi dan nama aplikasi mobile saat rilis.
8. Apakah pendaftaran tenant dibuka untuk publik, atau undangan terbatas dulu selama masa awal Fase 2 (usulan awal: terbatas, untuk mengendalikan beban operasional).

### 10.9 Kejujuran akses eksternal

Dokumen ini tidak mengklaim akses apa pun ke Midtrans, Xendit, Biteship, RajaOngkir, KiriminAja, Shopee Open Platform, API partner Tokopedia/TikTok Shop, Google Play, atau App Store. Nama-nama itu adalah usulan jalur resmi. Setiap integrasi baru bisa dibangun sampai produksi setelah pengguna membuat akun, menyelesaikan verifikasi, dan menerima persetujuan dari pihak terkait. Selama persetujuan belum ada, pengembangan dibatasi pada sandbox/dokumentasi publik pihak tersebut dan jalur cadangan yang sudah ada (impor CSV, checkout WhatsApp) tetap dipakai.
