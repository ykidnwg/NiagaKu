# 07 — Rencana Pengujian NiagaKu (Unit, Integration, E2E)

## 1. Strategi pengujian

Pengujian dibagi tiga lapis, dari yang paling cepat dan sempit ke yang paling menyerupai pengguna asli:

| Lapis | Alat (usulan) | Yang diuji | Kapan jalan |
|---|---|---|---|
| Unit | Vitest | Fungsi murni: hitung total, format Rupiah, validasi skema, pemetaan kolom CSV, dedup key, penentuan periode | Setiap perubahan kode, cepat |
| Integration | Vitest + database uji | Service + database: catat transaksi mengurangi stok, agregasi dashboard, impor menyimpan baris valid, filter kepemilikan toko | Sebelum commit fitur |
| E2E | Playwright | Alur pengguna utuh di browser: login, CRUD produk, catat transaksi, filter, impor, katalog | Sebelum rilis/demo, dan di CI bila ada |
| E2E Fase 2 (web) | Playwright + mock provider | Checkout, pengiriman, onboarding/langganan, koneksi marketplace, akuntansi — melawan sandbox/mock, bukan provider produksi | Sebelum tiap fitur Pro dirilis |
| E2E mobile (Fase 2) | Maestro atau Detox (usulan, pilih satu) | Login, dashboard, push notification, offline-sync di emulator/perangkat uji | Sebelum rilis aplikasi mobile |

Prinsipnya: logika hitung diuji di unit/integration supaya e2e tidak perlu mengulang semua kombinasi angka. E2E membuktikan alur pengguna benar-benar jalan dari klik sampai angka berubah.

Aturan Fase 2: tidak ada test yang menembak provider produksi atau memakai uang sungguhan. Payment gateway diuji di sandbox provider (usulan Midtrans/Xendit) atau mock webhook; agregator pengiriman (usulan Biteship/RajaOngkir/KiriminAja) dan API marketplace diuji dengan mock/sandbox sampai akun dan approval resmi pengguna tersedia. Webhook diuji dengan payload contoh bertanda tangan (signature) yang dibuat di lingkungan uji, termasuk payload duplikat dan signature salah.

## 2. Data uji (seed khusus pengujian)

Database uji terpisah dari database pengembangan, di-reset sebelum rangkaian e2e. Isi seed:

- User penjual uji + toko uji, dan user kedua + toko kedua (untuk uji privasi NFR-09).
- Empat kanal: Shopee, Tokopedia, TikTok Shop, WhatsApp.
- Produk: minimal 4, termasuk satu stok menipis (stok 3, batas 5), satu stok 0, satu nonaktif.
- Transaksi: tersebar di minimal 3 kanal dan beberapa tanggal (hari ini, minggu ini, bulan lalu) dengan total yang mudah dihitung manual, agar ringkasan/tren/terlaris bisa diverifikasi angkanya.
- Berkas CSV contoh: satu berkas valid penuh, satu berkas campuran (valid + duplikat + baris rusak), satu berkas format salah.

Tanggal data uji dibuat relatif terhadap hari pengujian berjalan (mis. "hari ini", "3 hari lalu"), bukan tanggal tetap, supaya filter periode tidak basi.

### Data uji tambahan Fase 2

- **Tenant:** minimal dua tenant lengkap (toko A dan toko B) masing-masing dengan produk, transaksi, pesanan, resi, jurnal, dan koneksi kanal sendiri, plus satu user yang tergabung di kedua tenant dan satu user staf tanpa akses langganan/akuntansi. ID data kedua tenant diketahui test agar akses silang bisa dicoba secara sengaja.
- **Paket:** definisi tiga paket uji (dasar/toko/pro) dengan kuota kecil yang mudah mentok (mis. paket dasar: 5 produk, 20 transaksi/bulan, 1 kanal), satu tenant di tiap paket, satu tenant masa tenggang, satu tenant langganan berakhir.
- **Pembayaran:** pesanan uji dengan total mudah dihitung (mis. Rp77.000 termasuk ongkir dan diskon), payload webhook sandbox/mock untuk status lunas, gagal, dan kedaluwarsa, payload yang sama persis untuk uji duplikat, dan payload dengan signature salah.
- **Pengiriman:** alamat penerima valid dan tidak valid (kecamatan/kode pos salah), respons tarif mock beberapa kurir, payload webhook status (pickup, transit, terkirim, retur) termasuk urutan status yang datang tidak berurutan.
- **Marketplace:** mock OAuth (izin diberikan, izin ditolak), mock API pesanan/produk/stok, token yang bisa dibuat kedaluwarsa, dan data konflik yang disiapkan (stok marketplace ≠ stok NiagaKu, pesanan yang sama datang lewat webhook dan polling).
- **Akuntansi:** bagan akun bawaan, rangkaian transaksi uji satu bulan dengan hitungan manual yang sudah disiapkan di berkas test (pendapatan, HPP, beban, laba bersih, saldo tiap akun), termasuk satu retur/refund dan satu jurnal manual.
- **Mobile:** akun uji yang sama dengan web, perangkat/emulator dengan izin notifikasi, dan cara mematikan jaringan di tengah alur (mode pesawat/emulator) untuk uji offline-sync.

## 3. Skenario E2E per FR

Setiap skenario ditulis: langkah → hasil yang diharapkan. ID skenario memakai kode FR agar bisa ditelusuri ke SRS.

### E2E-FR01 — Login dan proteksi dashboard

1. Buka `/dashboard` tanpa login → diarahkan ke `/login`.
2. Login dengan kata sandi salah → pesan "Email atau kata sandi salah", tetap di halaman login.
3. Login dengan kredensial benar → masuk dashboard, nama toko tampil.
4. Logout → kembali ke login; buka `/dashboard` lagi → diarahkan ke login.

### E2E-FR02 — CRUD produk

1. Login, buka Produk, tambah produk baru (nama, kategori, harga, stok, batas minimum) → produk muncul di daftar dengan nilai yang benar.
2. Tambah produk dengan harga negatif → ditolak, error tampil di field harga, data tidak tersimpan.
3. Ubah harga dan stok produk → daftar menampilkan nilai baru.
4. Hapus produk → dialog konfirmasi → produk hilang dari daftar aktif.
5. Produk yang dihapus tapi pernah terjual: transaksi lamanya tetap tampil di daftar transaksi dan ringkasan historis tidak berubah.

### E2E-FR03 — Catat transaksi manual

1. Dari dashboard klik "Catat Transaksi" (langkah 1), pilih produk, jumlah 2, kanal Shopee, tanggal hari ini (langkah 2 isi form), klik Simpan (langkah 3) → transaksi tersimpan.
2. Total tampil = 2 × harga satuan, dihitung sistem.
3. Stok produk berkurang 2.
4. Ringkasan dashboard periode hari ini bertambah sebesar total transaksi dan jumlah transaksi +1.
5. Catat transaksi dengan jumlah melebihi stok → ditolak dengan peringatan, stok dan ringkasan tidak berubah.

### E2E-FR04 — Koreksi transaksi

1. Ubah jumlah transaksi yang ada → total, stok, dan ringkasan menyesuaikan selisihnya.
2. Hapus transaksi → konfirmasi → transaksi hilang, stok kembali, ringkasan berkurang sesuai total transaksi itu.

### E2E-FR05 — Ringkasan per periode

1. Dengan data uji yang diketahui totalnya, pilih periode Hari Ini → pendapatan dan jumlah transaksi sama dengan hitungan manual transaksi hari ini.
2. Ganti ke Minggu Ini dan Bulan Ini → angka berubah sesuai data uji masing-masing periode.
3. Periode tanpa transaksi → angka 0 dan keadaan kosong tampil, bukan error.

### E2E-FR06 — Grafik tren

1. Buka dashboard periode Bulan Ini → grafik tampil dengan titik per hari, termasuk hari bernilai 0.
2. Arahkan kursor/sentuh titik grafik → tooltip menampilkan tanggal dan pendapatan yang benar.
3. Ganti filter kanal → grafik berubah mengikuti kanal terpilih.

### E2E-FR07 — Produk terlaris

1. Buka dashboard → daftar terlaris urut dari unit terjual terbanyak pada periode aktif.
2. Catat transaksi produk peringkat bawah dalam jumlah besar → setelah simpan, urutan terlaris berubah sesuai hitungan.

### E2E-FR08 — Filter kanal

1. Di dashboard pilih kanal Shopee → ringkasan, grafik, terlaris hanya menghitung transaksi Shopee.
2. Di daftar transaksi pilih kanal WhatsApp → hanya transaksi WhatsApp yang tampil, total bawah daftar cocok.
3. Kembali ke Semua Kanal → angka kembali ke total keseluruhan.

### E2E-FR09 — Impor CSV

1. Unggah CSV campuran (valid + duplikat + rusak) untuk kanal Shopee → pratinjau menampilkan jumlah valid, duplikat, dan baris bermasalah beserta alasannya; belum ada data tersimpan.
2. Konfirmasi impor → laporan hasil cocok dengan pratinjau; transaksi valid muncul di daftar dengan sumber "Impor".
3. Impor berkas yang sama sekali lagi → semua baris terdeteksi duplikat, tidak ada transaksi baru, ringkasan tidak berubah.
4. Unggah berkas format salah → ditolak dengan penjelasan format yang diharapkan.
5. Batalkan di tahap pratinjau → tidak ada data yang tersimpan.

### E2E-FR10 — Peringatan stok menipis

1. Produk seed stok 3 batas 5 tampil dengan label "Menipis" di daftar produk.
2. Kartu stok menipis di dashboard menunjukkan jumlah yang benar; klik kartu → daftar produk terfilter menipis.
3. Tambah stok produk itu di atas batas → label menipis hilang dan hitungan dashboard berkurang.

### E2E-FR11 — Pencarian

1. Cari produk dengan sebagian namanya → hanya produk yang cocok yang tampil.
2. Cari transaksi dengan kata kunci nama produk/keterangan → hasil cocok dan tetap menghormati filter kanal/periode aktif.
3. Cari kata yang tidak ada → keadaan kosong "tidak ada hasil" dengan opsi reset.

### E2E-FR12 — Katalog pelanggan

1. Buka `/` tanpa login → katalog tampil, hanya produk aktif.
2. Produk stok 0 berlabel habis dan tidak bisa dipilih (atau tidak tampil, sesuai keputusan UI final).
3. Pilih produk, klik pesan WhatsApp → tautan WhatsApp terbuka dengan isi pesan berisi produk terpilih.

### E2E-NFR — Non-fungsional yang diuji lewat e2e/manual

- **NFR-01 kinerja:** dashboard dengan data uji tampil < 3 detik (ukur dengan Playwright timing / Lighthouse sederhana).
- **NFR-02 keandalan:** catat transaksi, muat ulang halaman, logout-login → data tetap ada.
- **NFR-03/NFR-09 keamanan & privasi:** login sebagai toko A, coba buka URL ubah produk/transaksi milik toko B → 404; API mengembalikan 404/401, bukan data toko B.
- **NFR-04 kemudahan:** pencatatan transaksi dari dashboard selesai dalam ≤ 3 langkah (dihitung pada E2E-FR03).
- **NFR-05 responsif:** rangkaian alur utama (login, dashboard, catat transaksi) dijalankan pada viewport ponsel (mis. 390×844) dan laptop (1280×800) tanpa elemen tumpang tindih atau aksi yang tidak terjangkau.

## 3A. Skenario E2E Fase 2 — NiagaKu Pro

ID memakai awalan `E2E-P2`. Skenario Fase 1 di atas tetap wajib lulus; Fase 2 menambah, bukan mengganti. Semua skenario provider berjalan di sandbox/mock (lihat strategi di bagian 1).

### E2E-P2-01 — Checkout & pembayaran (payment gateway sandbox)

1. Buat pesanan dari katalog/checkout dengan item, ongkir, dan diskon yang totalnya diketahui → ringkasan checkout menampilkan total yang sama dengan hitungan server; mengubah total dari sisi klien tidak mengubah nominal yang ditagih.
2. Pilih Virtual Account, klik Bayar → halaman status menampilkan nomor VA dan batas waktu, status "Menunggu pembayaran", label sandbox tampil selama mode uji.
3. Simulasikan pembayaran lunas di sandbox / kirim webhook lunas bertanda tangan benar → status berubah "Lunas", pesanan siap dikirim, stok berkurang tepat satu kali, transaksi tercatat.
4. Kirim webhook lunas yang sama persis sekali lagi (duplikat) → tidak ada transaksi/stok/jurnal ganda; respons webhook tetap sukses (idempotent).
5. Pesanan kedua: simulasikan pembayaran gagal → status "Gagal" dengan tombol coba lagi; coba lagi membuat percobaan pembayaran baru dan bisa lunas tanpa membuat pesanan baru.
6. Pesanan ketiga: biarkan melewati batas waktu / kirim webhook kedaluwarsa → status "Kedaluwarsa", stok yang ditahan kembali, tombol buat pembayaran baru tersedia.
7. Webhook dengan signature salah atau nominal tidak cocok → ditolak, status pesanan tidak berubah, kejadian tercatat di log.
8. Browser kembali dari halaman provider sebelum webhook datang → halaman status menampilkan "sedang memastikan", bukan mengklaim lunas; setelah webhook masuk, status mengikuti webhook.

### E2E-P2-02 — Pengiriman & resi (agregator sandbox/mock)

1. Dari pesanan lunas, buat resi: isi alamat penerima valid, berat, pilih kurir/layanan dari daftar tarif → ongkir terpilih tampil sebelum konfirmasi; konfirmasi → nomor resi tersimpan dan tampil di daftar pengiriman.
2. Buat resi dengan alamat tidak dikenali → error per field yang bisa diperbaiki, tidak ada resi setengah jadi.
3. Agregator mock mengembalikan error saat buat resi → pesanan tetap ada berstatus "Resi belum dibuat"; coba lagi berhasil tanpa pesanan/resi ganda.
4. Kirim webhook status berurutan pickup → transit → terkirim → halaman lacak menampilkan garis waktu yang benar dan status daftar ikut berubah.
5. Kirim webhook status yang datang tidak berurutan (mis. transit setelah terkirim) dan webhook duplikat → status akhir tidak mundur dan tidak ada riwayat ganda.
6. Cari nomor resi dan filter status "Bermasalah/retur" → hanya resi yang cocok yang tampil.
7. Webhook status dengan signature/token salah → ditolak dan tercatat.

### E2E-P2-03 — Multi-tenant: isolasi & onboarding

1. Daftar tenant baru lewat `/daftar` → onboarding tampil; lewati langkah kanal → masuk dashboard kosong milik tenant itu, bukan data tenant lain.
2. Login sebagai tenant A, coba buka URL produk, transaksi, pesanan, resi, jurnal, dan koneksi milik tenant B (ID diketahui dari seed) → semuanya 404; API juga 404/401, tidak membocorkan keberadaan data.
3. Pencarian, dashboard, katalog publik, dan ekspor tenant A tidak pernah memuat data tenant B.
4. User yang tergabung di dua tenant berpindah toko → seluruh halaman berganti konteks; data toko sebelumnya tidak tertinggal di layar.
5. Staf tanpa peran keuangan membuka `/langganan` dan `/akuntansi` → ditolak (403/redirect dengan penjelasan), menu tidak tampil.
6. Webhook pembayaran/pengiriman/marketplace untuk tenant A tidak mengubah data tenant B walaupun ID pesanan dibuat mirip.

### E2E-P2-04 — Langganan, paket & kuota

1. Tenant baru memilih paket berbayar → tagihan dibuat → bayar lewat sandbox (alur E2E-P2-01) → paket aktif, kuota sesuai paket, riwayat tagihan menampilkan status Lunas.
2. Pembayaran langganan gagal → paket tidak aktif/berubah, tagihan berstatus Gagal, ada jalan mencoba lagi.
3. Tenant paket dasar menambah produk sampai kuota habis → penambahan berikutnya ditolak dengan pesan kuota + ajakan upgrade; produk lama tetap tampil dan bisa diubah.
4. Upgrade paket di tengah periode → kuota baru berlaku dan selisih tagihan sesuai aturan yang ditampilkan di dialog konfirmasi.
5. Downgrade → berlaku periode berikutnya; data yang melebihi kuota paket bawah tidak terhapus, hanya penambahan baru yang dibatasi.
6. Langganan berakhir melewati masa tenggang → fitur Pro nonaktif dengan penjelasan, data Fase 1 tetap bisa diakses, banner perpanjangan tampil; perpanjang → fitur Pro kembali tanpa kehilangan data.

### E2E-P2-05 — Koneksi & sinkronisasi marketplace (API resmi + OAuth, mock)

1. Klik "Hubungkan" Shopee → diarahkan ke OAuth mock → setujui izin → kembali ke NiagaKu, kartu kanal berstatus Terhubung dengan nama toko dan waktu sync pertama.
2. OAuth ditolak/dibatalkan di tengah → status tetap Belum terhubung dengan pesan yang jelas, tidak ada koneksi setengah jadi.
3. Pesanan baru datang lewat webhook mock → masuk sebagai transaksi sumber kanal tersebut tepat satu kali; webhook yang sama dikirim ulang → tidak ganda.
4. Polling sync menemukan pesanan yang sama dengan yang sudah masuk lewat webhook → tetap satu transaksi (dedup lintas jalur).
5. Konflik stok (marketplace ≠ NiagaKu) → tampil di log sebagai "Perlu ditinjau" dengan kedua nilai; memilih nilai NiagaKu/marketplace menerapkan pilihan itu dan mencatatnya; tidak ada penimpaan diam-diam.
6. Token dibuat kedaluwarsa → kartu kanal berubah "Perlu hubungkan ulang", sync berhenti, banner menawarkan impor CSV sebagai fallback; hubungkan ulang → sync jalan lagi dan pesanan selama terputus tertarik (atau dilaporkan celahnya, sesuai kemampuan API resmi).
7. Klik "Putuskan" → konfirmasi → token dicabut di mock, status Belum terhubung, data lama tetap ada.
8. Tidak ada jalur scraping: test memastikan sinkronisasi hanya memanggil endpoint API resmi mock; kegagalan API tidak memicu pengambilan data lewat cara lain.

### E2E-P2-06 — Akuntansi double-entry

1. Catat penjualan, pembelian stok, dan beban operasional pada data uji sebulan → jurnal otomatis terbentuk untuk tiap kejadian, tiap jurnal total debit = total kredit.
2. Buka laba-rugi periode itu → pendapatan, HPP, laba kotor, beban, dan laba bersih sama persis dengan hitungan manual di berkas test.
3. Buku besar akun Kas/Bank dan Persediaan → mutasi dan saldo akhir cocok dengan hitungan manual; neraca per akhir periode seimbang (aset = kewajiban + ekuitas).
4. Retur/refund pesanan → jurnal pembalik terbentuk, laporan berubah sesuai hitungan manual, jurnal asal tidak diubah.
5. Jurnal manual dengan debit ≠ kredit → ditolak simpan dengan selisih ditampilkan; jurnal manual seimbang tersimpan dan masuk laporan.
6. Tutup periode → jurnal periode itu tidak bisa diubah/dihapus; koreksi hanya lewat jurnal pembalik di periode berjalan.
7. Tenant A membuka jurnal/laporan tenant B lewat URL → 404 (bagian dari E2E-P2-03, diulang di sini untuk laporan).

### E2E-P2-07 — Mobile native (usulan React Native/Expo)

1. Login di aplikasi dengan akun web yang sama → dashboard menampilkan angka yang sama dengan web untuk tenant dan periode yang sama.
2. Catat transaksi dari mobile → muncul di web; catat dari web → muncul di mobile setelah muat ulang.
3. Pesanan baru/pembayaran lunas memicu push notification → ketuk notifikasi membuka layar pesanan terkait; notifikasi sync gagal membuka koneksi marketplace/log.
4. Matikan jaringan, catat transaksi → masuk antrean offline dengan status terlihat; nyalakan jaringan → terkirim satu kali, stok dan ringkasan benar di web.
5. Transaksi offline yang ditolak server saat sync (stok habis) → aplikasi menampilkan penolakan yang bisa dikoreksi, data tidak hilang diam-diam dan tidak terkirim ganda saat dicoba lagi.
6. Pindai barcode produk → stok/harga tampil; pindai nomor resi → lacak terbuka. (Bila fitur scan masuk rilis itu.)
7. Logout → data tenant tidak bisa diakses lagi dari aplikasi; login tenant lain tidak menampilkan sisa data tenant sebelumnya.


## 4. Contoh kerangka Playwright

```ts
import { test, expect } from "@playwright/test";

test.beforeEach(async ({ page }) => {
  await page.goto("/login");
  await page.getByLabel("Email").fill("penjual@uji.id");
  await page.getByLabel("Kata Sandi").fill("kata-sandi-uji");
  await page.getByRole("button", { name: "Masuk" }).click();
  await expect(page).toHaveURL(/dashboard/);
});

test("FR-03 catat transaksi memperbarui ringkasan dan stok", async ({ page }) => {
  await page.getByRole("link", { name: "Catat Transaksi" }).click();
  await page.getByLabel("Produk").selectOption({ label: "Parfum A" });
  await page.getByLabel("Jumlah").fill("2");
  await page.getByRole("button", { name: "Shopee" }).click();
  await page.getByRole("button", { name: "Simpan Transaksi" }).click();
  await expect(page.getByText("Transaksi tersimpan")).toBeVisible();
});
```

Selector memakai label dan role yang terlihat pengguna, bukan class CSS, supaya test tidak rapuh saat tampilan berubah dan sekaligus memaksa aksesibilitas dasar (label form) benar.

## 5. Kriteria lulus

### 5.1 Fase 1 (MVP)

Rilis/demo Fase 1 dinyatakan siap bila:

1. Seluruh skenario E2E-FR01 s.d. FR12 dan E2E-NFR lulus di viewport laptop, dan alur utama lulus di viewport ponsel.
2. Unit dan integration test lulus, terutama perhitungan total, penyesuaian stok, agregasi, dan dedup impor.
3. Tidak ada bug terbuka yang membuat angka ringkasan salah atau data toko lain terlihat. Bug tampilan kecil dicatat, bukan penghalang.
4. Pengujian manual sekali jalan penuh sebagai penjual: login → tambah produk → catat transaksi → impor CSV → cek dashboard → logout, tanpa error dan tanpa perlu membuka database untuk membetulkan data.

### 5.2 Fase 2 (NiagaKu Pro) — per fitur, bukan sekaligus

Fase 2 dirilis bertahap mengikuti roadmap (08-ROADMAP.md). Satu fitur Pro dinyatakan siap bila:

1. Skenario E2E-P2 fitur itu lulus penuh di sandbox/mock, dan skenario Fase 1 tetap lulus (tidak ada regresi angka, stok, atau privasi).
2. E2E-P2-03 (isolasi antar-tenant, akses silang 404) lulus untuk semua data baru fitur itu. Kebocoran antar-tenant adalah bug penghalang rilis, tanpa kecuali.
3. Untuk fitur berwebhook (pembayaran, pengiriman, marketplace): webhook duplikat terbukti idempotent dan webhook signature salah terbukti ditolak, di test otomatis, bukan hanya dicoba manual sekali.
4. Untuk akuntansi: laporan cocok dengan hitungan manual data uji dan neraca seimbang; selisih satu rupiah pun dicari penyebabnya, bukan dibulatkan.
5. Tidak ada kredensial provider di repo atau di test; test memakai kredensial sandbox/mock dari environment uji. Beralih dari sandbox ke produksi adalah langkah terpisah dengan akun provider milik pengguna, bukan bagian dari kelulusan test.
6. Pengujian manual sekali jalan per fitur sebagai penjual (mis. checkout sandbox sampai lunas dan gagal, buat resi sampai terkirim, hubungkan kanal mock sampai sync) tanpa perlu membuka database untuk membetulkan data.
