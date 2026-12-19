# 08 — Roadmap dan Rencana Sprint NiagaKu

Rencana ini dibuat realistis untuk mahasiswa yang mengerjakan proyek di sela kuliah: sprint mingguan, satu fokus per minggu, dan setiap minggu berakhir dengan sesuatu yang bisa didemokan. Urutannya mengikuti prioritas SRS: pusatkan data dulu, visualisasi berikutnya, katalog terakhir.

Dokumen ini dua fase. **Fase 1 (MVP)** adalah FR-01 s.d. FR-12 sesuai SRS dan tidak berubah. **Fase 2 (NiagaKu Pro)** mengerjakan enam fitur yang dulu non-goals — payment gateway, pengiriman/resi, multi-tenant SaaS, mobile native, akuntansi double-entry, sinkronisasi real-time marketplace — setelah MVP stabil, bertahap per fitur (bagian 3). Semua provider Fase 2 masih usulan yang perlu akun milik pengguna sendiri; belum ada yang terhubung.

## 1. Backlog prioritas (MoSCoW)

### Must have (MVP tidak rilis tanpa ini)

- Login/logout dan proteksi dashboard (FR-01).
- CRUD produk (FR-02).
- Catat, ubah, hapus transaksi (FR-03, FR-04).
- Ringkasan pendapatan dan jumlah transaksi per periode (FR-05).
- Filter kanal (FR-08).
- Database persisten dan filter kepemilikan toko (NFR-02, NFR-09).

### Should have (penting, dikerjakan setelah Must stabil)

- Grafik tren penjualan (FR-06).
- Produk terlaris (FR-07).
- Impor CSV dengan pratinjau dan dedup (FR-09).
- Peringatan stok menipis (FR-10).
- Pencarian produk dan transaksi (FR-11).

### Could have (kalau waktu masih ada)

- Katalog pelanggan terhubung data produk + checkout WhatsApp (FR-12, fondasi sudah ada).
- Rentang tanggal bebas, ekspor laporan CSV.
- "Simpan & catat lagi", kanal terakhir sebagai default.

### Won't have di Fase 1 — masuk Fase 2 NiagaKu Pro

- Multi-tenant SaaS (daftar tenant sendiri, paket, billing), payment gateway, pengiriman/resi, akuntansi double-entry, sinkronisasi real-time marketplace lewat API resmi, aplikasi mobile native. Semuanya direncanakan di bagian 3 dokumen ini; tidak satu pun dikerjakan sebelum MVP Fase 1 stabil, dan tidak ada yang boleh menyusup ke sprint Fase 1.
- Tetap tidak dikerjakan di fase mana pun: scraping marketplace. Sinkronisasi hanya lewat API resmi partner + OAuth, dengan impor CSV sebagai fallback.

## 2. Rencana sprint mingguan

Asumsi: satu pengembang, beberapa sesi coding per minggu. Kalau seminggu hanya dapat sedikit waktu, geser sprint berikutnya, jangan memadatkan dua sprint jadi satu.

### Sprint 0 — Persiapan (beberapa hari)

- Konfirmasi asumsi terbuka: nama resmi, database/ORM, auth, stok otomatis, batas menipis.
- Siapkan database, skema awal (users, stores, channels, products), seed kanal dan akun penjual.
- Pastikan repo jalan lokal dan katalog lama tidak rusak.
- Hasil: aplikasi jalan, database terhubung, belum ada fitur baru yang terlihat.

### Sprint 1 — Auth dan produk (FR-01, FR-02, FR-11 sebagian)

- Login/logout, penjaga route dashboard, konteks toko dari sesi.
- CRUD produk lengkap dengan validasi dan soft delete.
- Daftar produk + pencarian.
- Hasil demo: login, tambah/ubah/hapus produk, logout, dashboard terkunci tanpa login.

### Sprint 2 — Transaksi (FR-03, FR-04, FR-08 sebagian)

- Skema transactions + transaction_items.
- Form catat transaksi ≤ 3 langkah, hitung total di server, stok berkurang.
- Daftar transaksi dengan filter kanal dan periode, ubah/hapus dengan penyesuaian stok.
- Hasil demo: catat penjualan Shopee dan WhatsApp, koreksi satu transaksi, stok berubah benar.

### Sprint 3 — Dashboard (FR-05, FR-06, FR-07, FR-08, FR-10)

- Kartu ringkasan per periode dan kanal.
- Grafik tren, produk terlaris, kartu stok menipis.
- Keadaan kosong dan skeleton loading.
- Hasil demo: satu layar menjawab pendapatan, tren, terlaris, dan stok menipis, semua mengikuti filter yang sama.

### Sprint 4 — Impor CSV (FR-09)

- Template CSV NiagaKu + pemetaan kolom per kanal (cek dari berkas laporan asli).
- Pratinjau, validasi per baris, dedup, laporan hasil, riwayat impor.
- Hasil demo: impor laporan contoh, impor ulang berkas yang sama tanpa duplikat.

### Sprint 5 — Katalog dan pemolesan (FR-12, NFR-01, NFR-05)

- Katalog publik membaca produk dari database, checkout WhatsApp.
- Responsif ponsel untuk alur utama, perbaikan tampilan.
- Cek kinerja dashboard < 3 detik dengan data uji.
- Hasil demo: katalog dan dashboard memakai data produk yang sama.

### Sprint 6 — Pengujian dan rilis

- Jalankan seluruh rencana di 07-E2E-TEST-PLAN.md, perbaiki bug angka dan privasi.
- Seed data demo yang rapi, siapkan skenario presentasi.
- Checklist rilis di bagian 5.
- Hasil: versi siap demo/presentasi.

## 3. Fase 2 — NiagaKu Pro

### 3.1 Urutan yang disarankan dan alasannya

```text
Multi-tenant (fondasi) → Payment gateway → Pengiriman/resi → Akuntansi
                       → Sinkronisasi marketplace → Mobile native
```

1. **Multi-tenant dulu**, karena semua fitur lain menempel pada tenant: pesanan, resi, jurnal, koneksi kanal, dan tagihan semuanya milik tenant. Menambahkannya belakangan berarti membongkar ulang kepemilikan data di semua tabel. Di sinilah juga paket/kuota dan billing disiapkan strukturnya (pembayaran tagihannya menyusul setelah payment gateway).
2. **Payment gateway** berikutnya (usulan Midtrans/Xendit, sandbox dulu), karena checkout adalah pintu uang masuk dan billing langganan memakai jalur yang sama.
3. **Pengiriman/resi** setelah pembayaran, karena resi dibuat untuk pesanan yang sudah lunas (agregator usulan Biteship/RajaOngkir/KiriminAja).
4. **Akuntansi double-entry** setelah transaksi/pembayaran/pengiriman menghasilkan kejadian keuangan yang lengkap untuk dijurnal otomatis; desain bagan akunnya boleh dimulai paralel sejak awal Fase 2.
5. **Sinkronisasi marketplace** implementasinya belakangan karena bergantung pada approval API resmi partner yang waktunya di luar kendali kita — tetapi pengajuannya dimulai sejak hari pertama Fase 2 (lihat 3.3). Selama approval belum turun, impor CSV tetap jalur resmi.
6. **Mobile native terakhir** (usulan React Native/Expo), karena ia mengonsumsi API yang sama; membangunnya sebelum API web stabil berarti mengerjakan ulang dua kali.

Perkiraan kasar untuk mahasiswa/tim kecil paruh waktu: tiap fitur 2–5 minggu, total Fase 2 sekitar 5–8 bulan. Itu perkiraan urutan, bukan janji tanggal; kuliah dan approval provider bisa menggesernya. Satu fitur selesai dan bisa didemokan sebelum fitur berikutnya dimulai.

### 3.2 Sprint/milestone Fase 2

Sprint Fase 2 memakai ritme dua mingguan (lebih longgar dari Fase 1 karena ada integrasi provider dan pengujian webhook). Nomor sprint melanjutkan Fase 1.

#### Sprint 7–8 — Multi-tenant & onboarding (fondasi Pro)

- Model tenant, keanggotaan user–tenant, peran sederhana Pemilik/Admin/Staf; semua query lama difilter tenant dari sesi.
- Pendaftaran publik `/daftar`, onboarding `/onboarding`, berpindah toko, undangan anggota.
- Definisi paket + kuota (produk, transaksi, anggota, kanal) dan penegakannya; struktur tagihan disiapkan, pembayaran tagihan menyusul Sprint 9.
- Migrasi data toko Fase 1 menjadi tenant pertama tanpa kehilangan data.
- Hasil demo: dua tenant terpisah total, akses silang 404 (E2E-P2-03), kuota paket dasar benar-benar membatasi.

#### Sprint 9–10 — Payment gateway (sandbox dulu)

- Model pesanan + percobaan pembayaran; checkout VA/e-wallet/QRIS lewat provider usulan (Midtrans/Xendit) di sandbox.
- Webhook: verifikasi signature, idempotency, status menunggu/lunas/gagal/kedaluwarsa, pelepasan stok saat kedaluwarsa.
- Billing langganan memakai jalur pembayaran yang sama; masa tenggang dan banner perpanjangan.
- Hasil demo: checkout sandbox lunas, gagal, dan kedaluwarsa (E2E-P2-01); webhook duplikat tidak menggandakan apa pun. Produksi hanya setelah akun provider pengguna terverifikasi — itu keputusan terpisah, bukan akhir sprint otomatis.

#### Sprint 11–12 — Pengiriman & resi

- Cek tarif, buat resi, cetak label, lacak status lewat agregator usulan (Biteship/RajaOngkir/KiriminAja) di sandbox/mock.
- Webhook status kirim yang idempotent dan tahan urutan acak; daftar resi + filter + pencarian.
- Hasil demo: pesanan lunas → resi terbuat → status bergerak sampai terkirim (E2E-P2-02).

#### Sprint 13–15 — Akuntansi double-entry

- Bagan akun bawaan, jurnal otomatis dari penjualan/pembelian/biaya/refund/ongkir, jurnal manual seimbang.
- Buku besar, laba-rugi, neraca, tutup periode + jurnal pembalik, ekspor laporan.
- Hasil demo: laporan sebulan data uji cocok dengan hitungan manual dan neraca seimbang (E2E-P2-06). Sprint ini paling panjang karena kebenaran angka tidak bisa dikejar-kejar.

#### Sprint 16–18 — Sinkronisasi marketplace (tergantung approval)

- Prasyarat: approval API resmi partner + OAuth untuk minimal satu kanal sudah turun. Bila belum, sprint ini digeser dan impor CSV tetap jadi jalur utama — jangan menggantinya dengan scraping.
- Hubungkan/putuskan kanal, sync pesanan/produk/stok lewat webhook + polling, dedup lintas jalur, log sync, penanganan token kedaluwarsa dan konflik stok.
- Mulai dari satu kanal yang approvalnya turun duluan; kanal lain menyusul dengan pola yang sama.
- Hasil demo: hubungkan toko uji, pesanan masuk otomatis satu kali, token kedaluwarsa tertangani (E2E-P2-05).

#### Sprint 19–21 — Mobile native

- Aplikasi React Native/Expo (usulan): login, dashboard, transaksi, pesanan/pengiriman, notifikasi push, scan barcode/resi, antrean offline-sync.
- API yang dipakai sama dengan web; token sesi aman di perangkat; deep link dari notifikasi.
- Hasil demo: catat transaksi offline di mobile, online lagi, angka web ikut benar (E2E-P2-07). Publikasi ke Play Store/App Store adalah langkah terpisah (akun developer, review, aturan pembayaran dalam aplikasi).

### 3.3 Dependensi perizinan & akun provider — ajukan sejak awal

Hal-hal ini waktunya di luar kendali pengembang, jadi diajukan paralel sejak Sprint 7, bukan saat sprint fiturnya tiba. Semua akun atas nama pengguna/pemilik usaha, bukan atas nama pengembang, dan kredensialnya tidak pernah masuk repo.

| Kebutuhan | Untuk fitur | Catatan pengajuan |
|---|---|---|
| Akun payment gateway (usulan Midtrans/Xendit) | Checkout + billing | Sandbox bisa langsung untuk pengembangan; produksi perlu verifikasi usaha/identitas pemilik dan persetujuan provider. Mulai verifikasi jauh sebelum ingin menerima uang sungguhan. |
| Akun agregator pengiriman (usulan Biteship/RajaOngkir/KiriminAja) | Tarif, resi, lacak | Perlu akun dan saldo/metode bayar untuk ongkir produksi; cek kurir dan wilayah layanan yang benar-benar dibutuhkan toko. |
| Approval API resmi partner marketplace (Shopee/Tokopedia/TikTok Shop) | Sinkronisasi real-time | Paling lama dan tidak pasti: pendaftaran developer/partner, peninjauan aplikasi, OAuth. Ajukan paling awal; siapkan rencana bahwa sebagian kanal mungkin tidak memberi akses, dan impor CSV tetap fallback permanen. |
| Akun developer Play Store / App Store | Mobile native | Berbayar dan ada proses review; aturan pembayaran langganan di dalam aplikasi perlu dicek sebelum billing mobile dirancang. |
| Domain + HTTPS produksi, email transaksional | Webhook, onboarding, reset kata sandi | Webhook provider wajib endpoint HTTPS publik yang stabil; siapkan sejak payment gateway mulai diuji di luar localhost. |
| Konsultasi akuntansi/pajak dasar | Akuntansi | Bagan akun dan perlakuan PPN/biaya marketplace sebaiknya dicek ke orang yang paham, sebelum laporan dipakai untuk keputusan nyata. |

### 3.4 Risiko & mitigasi Fase 2

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Approval API marketplace lama/ditolak | Sync real-time tertunda tanpa batas | Ajukan sejak Sprint 7; bangun dengan mock; impor CSV tetap didukung penuh; jangan pernah beralih ke scraping. |
| Webhook hilang, duplikat, atau datang tidak berurutan | Status bayar/kirim salah, data ganda | Verifikasi signature + idempotency key + dedup; status hanya bergerak maju; ada tombol cek status/sync ulang dan log kejadian. |
| Kebocoran data antar-tenant | Kepercayaan pengguna runtuh, masalah hukum | Filter tenant dari sesi di semua query, uji akses silang 404 wajib per fitur (E2E-P2-03), tidak ada ID tenant dari klien yang dipercaya. |
| Uang sungguhan bergerak sebelum siap | Kerugian finansial, sengketa | Sandbox dulu sampai seluruh skenario pembayaran lulus; produksi keputusan eksplisit pemilik dengan akunnya sendiri; nominal selalu dihitung server. |
| Jurnal tidak seimbang / laporan salah | Keputusan bisnis dan pajak salah | Debit = kredit ditegakkan di server/database; laporan diuji melawan hitungan manual; periode ditutup tidak diubah, koreksi lewat jurnal pembalik. |
| Biaya provider (payment, agregator, store) membengkak | Margin paket langganan habis | Hitung biaya per transaksi ke harga paket sejak awal; kuota paket membatasi pemakaian; pantau tagihan provider per tenant. |
| Ruang lingkup melebar (enam fitur besar sekaligus) | Tidak ada yang selesai | Satu fitur per rangkaian sprint sesuai urutan 3.1; fitur berikutnya tidak dimulai sebelum definition of done fitur berjalan terpenuhi. |
| Token OAuth/kredensial bocor | Akun toko pengguna disalahgunakan | Token terenkripsi di server, tidak pernah ke klien/repo/log; putuskan koneksi mencabut token; rotasi bila ada dugaan bocor. |

### 3.5 Definition of Done per fitur Fase 2

Selain Definition of Done umum di bagian 4, tiap fitur Pro selesai bila:

- **Multi-tenant:** isolasi antar-tenant teruji 404 untuk semua data, onboarding tenant baru jalan tanpa bantuan pengembang, kuota paket ditegakkan, data Fase 1 termigrasi utuh.
- **Payment gateway:** skenario sandbox lunas/gagal/kedaluwarsa + webhook duplikat idempotent + signature salah ditolak lulus otomatis; tidak ada jalur yang mengklaim lunas tanpa webhook/cek status provider.
- **Pengiriman:** buat resi, tarif, label, dan lacak jalan di sandbox/mock; webhook status duplikat/tidak berurutan tidak merusak status; kegagalan agregator bisa dicoba lagi tanpa data ganda.
- **Akuntansi:** setiap jurnal seimbang, laba-rugi dan neraca cocok hitungan manual data uji, tutup periode dan jurnal pembalik bekerja.
- **Sinkronisasi marketplace:** hanya API resmi + OAuth, dedup webhook/polling terbukti, token kedaluwarsa dan konflik tertangani di UI, log sync bisa ditelusuri; tidak ada kode scraping.
- **Mobile:** login/dashboard/transaksi/notifikasi/offline-sync lulus di perangkat/emulator uji, angka sama dengan web, logout membersihkan akses data tenant.


## 4. Definition of Done

Satu fitur dianggap selesai bila semua ini terpenuhi:

1. Berfungsi sesuai acceptance criteria di PRD untuk FR terkait.
2. Validasi jalan di server, bukan hanya di form.
3. Data yang diakses selalu milik toko yang login (teruji akses silang untuk fitur baru).
4. Ada keadaan loading, kosong, dan error yang wajar di UI.
5. Rapi di ponsel dan laptop.
6. Skenario e2e FR terkait lulus, atau alasan penundaannya dicatat.
7. Kode ter-commit ke GitHub dengan pesan commit yang jelas (NFR-07), tanpa rahasia/kredensial.
8. Tidak merusak fitur yang sudah jalan sebelumnya (cek cepat alur utama).

## 5. Checklist rilis/demo

- [ ] Semua skenario e2e FR-01 s.d. FR-12 lulus.
- [ ] Akun demo dan data seed siap, kata sandi demo bukan kata sandi pribadi.
- [ ] Berkas CSV contoh siap untuk demo impor (valid, campuran, duplikat).
- [ ] Environment variable produksi terisi, tidak ada rahasia di repo.
- [ ] Migration database terakhir sudah dijalankan di lingkungan tujuan.
- [ ] Dashboard tampil < 3 detik pada data demo.
- [ ] Alur presentasi dilatih: masalah → login → produk → transaksi → impor → dashboard → katalog.
- [ ] Batasan sistem bisa dijelaskan dengan jujur sesuai fase yang didemokan. Fase 1: tanpa API marketplace, data dari input/impor, satu toko. Fase 2: sebutkan fitur Pro mana yang sudah jalan, mana yang masih sandbox/mock, dan provider mana yang belum terhubung — jangan mengklaim terhubung bila baru usulan.
- [ ] (Fase 2) Skenario E2E-P2 fitur yang dirilis lulus, termasuk isolasi antar-tenant dan webhook duplikat/signature salah untuk fitur berwebhook.
- [ ] (Fase 2) Tidak ada kredensial/token provider di repo, log, atau tangkapan layar demo.
- [ ] Cadangan rencana bila internet/demo bermasalah: tangkapan layar atau rekaman alur utama.

## 6. Risiko jadwal

- **Impor CSV paling tidak pasti**, karena format laporan asli tiap marketplace harus dicek. Mulai kumpulkan contoh berkas sejak Sprint 1, jangan menunggu Sprint 4.
- **Grafik** bisa memakan waktu di detail tampilan. Batasi satu jenis grafik tren yang benar; jangan mengejar dashboard analitik lengkap.
- **Katalog** terlihat menggoda untuk dipoles duluan karena fondasinya sudah ada, tapi nilai proyek ada di dashboard. Katalog tetap Sprint 5.
- **Fase 2 jangan dimulai sebelum Fase 1 stabil.** Enam fitur Pro masing-masing sebesar MVP; memulai multi-tenant di tengah sprint Fase 1 akan mengacaukan keduanya. Risiko khusus Fase 2 ada di tabel 3.4.
