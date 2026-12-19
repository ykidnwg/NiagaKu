# 06 — Perancangan UI/UX NiagaKu

## 1. Prinsip tampilan

1. **Bahasa penjual, bukan bahasa programmer.** Label memakai "Pendapatan", "Transaksi", "Stok", "Kanal", "Produk Terlaris". Tidak ada istilah seperti "record", "entity", atau "submit".
2. **Angka penting terlihat duluan.** Dashboard dibuka, yang pertama terbaca adalah pendapatan dan jumlah transaksi periode ini.
3. **Catat transaksi secepat mungkin** (NFR-04): tombol "Catat Transaksi" selalu terlihat di dashboard, form pendek, nilai default masuk akal.
4. **Rapi di ponsel dan laptop** (NFR-05). Penjual sering mengecek dari HP di sela kegiatan.
5. **Konsisten dengan fondasi IMAH WANGI**: Tailwind CSS 4, Lucide untuk ikon, Framer Motion seperlunya untuk transisi halus, bukan animasi yang memperlambat.

6. **Acuan visual utama (dipilih user 18 Desember 2026): referensi No. 4** di `referensi-visual/ACUAN-UTAMA-no4-dashboard-analitik-toko.png` (dashboard analitik toko gaya Salesline). Ciri yang diikuti: sidebar putih bersih dengan menu berikon dan aksen hijau, kartu metrik ringkas (label kecil, angka besar, mini bar/indikator naik-turun), grafik garis penjualan di area utama, panel laporan berbentuk donat di kanan, daftar riwayat penjualan ringkas. Warna dasar putih/abu sangat muda, hijau sebagai satu-satunya aksen utama, tanpa gradien mencolok.

## 2. Sitemap

### 2.1 Fase 1 — MVP (FR-01 s.d. FR-12, tetap)

```text
/                         Katalog publik (FR-12) — tanpa login
/login                    Login penjual (FR-01)
/dashboard                Ringkasan, grafik, terlaris, stok menipis (FR-05/06/07/10)
/produk                   Daftar produk + cari + penanda menipis (FR-02/10/11)
/produk/baru              Tambah produk
/produk/[id]/ubah         Ubah produk
/transaksi                Daftar transaksi + filter + cari (FR-04/08/11)
/transaksi/baru           Catat transaksi (FR-03)
/transaksi/[id]/ubah      Koreksi transaksi (FR-04)
/impor                    Impor CSV + riwayat impor (FR-09)
```

Semua route selain `/` dan `/login` terproteksi. Membuka route terproteksi tanpa login diarahkan ke `/login`, dan setelah login kembali ke halaman tujuan semula bila memungkinkan.

### 2.2 Fase 2 — NiagaKu Pro

Enam fitur yang dulu non-goals masuk Fase 2. Route berikut hanya tampil untuk tenant dengan paket yang mengizinkannya; tenant paket dasar tetap melihat menu Fase 1 saja (menu Pro boleh tampil terkunci dengan ajakan upgrade, bukan error).

```text
/daftar                     Onboarding tenant baru: buat akun + toko (multi-tenant)
/onboarding                 Lengkapi profil toko, pilih paket, hubungkan kanal pertama
/checkout/[orderId]         Checkout & pembayaran pesanan (payment gateway)
/pembayaran/[orderId]       Status bayar: menunggu / lunas / gagal / kedaluwarsa
/pengiriman                 Daftar resi + status kirim + cari nomor resi
/pengiriman/baru            Buat resi (pilih kurir, alamat, berat, layanan)
/pengiriman/[id]            Detail & lacak resi (riwayat status)
/langganan                  Paket aktif, kuota terpakai, upgrade/downgrade
/langganan/tagihan          Riwayat tagihan & status bayar langganan (billing)
/koneksi-marketplace        Koneksi Shopee/Tokopedia/TikTok Shop + status sync
/koneksi-marketplace/log    Log sinkronisasi & error per kanal
/akuntansi                  Ringkasan akuntansi periode berjalan
/akuntansi/jurnal           Jurnal umum (otomatis dari transaksi + manual)
/akuntansi/buku-besar       Buku besar per akun
/akuntansi/laba-rugi        Laporan laba-rugi per periode
/akuntansi/neraca           Neraca per tanggal
```

Aplikasi mobile native (usulan React Native/Expo) bukan route web; layarnya dibahas di 4.15 dan memakai API yang sama.

Provider pada Fase 2 masih usulan dan perlu akun milik pengguna sendiri: payment gateway usulan Midtrans/Xendit (sandbox dulu), agregator pengiriman usulan Biteship/RajaOngkir/KiriminAja, sinkronisasi marketplace hanya lewat API resmi partner + OAuth. UI tidak boleh menampilkan seolah-olah provider sudah terhubung sebelum akun dan kredensialnya benar-benar ada; status "Belum terhubung" adalah tampilan yang benar untuk keadaan itu.

## 3. Layout dashboard

- **Sidebar** (laptop): logo NiagaKu, menu Dashboard, Produk, Transaksi, Impor, Lihat Katalog, lalu nama toko + tombol Keluar di bawah. Di Fase 2 menu bertambah dan dikelompokkan agar tidak jadi daftar panjang tanpa struktur: **Jualan** (Dashboard, Produk, Transaksi, Checkout, Pengiriman), **Kanal** (Impor CSV, Koneksi Marketplace), **Keuangan** (Akuntansi, Langganan), lalu Lihat Katalog. Nama toko di bawah sidebar sekaligus penanda tenant aktif; bila satu user tergabung di lebih dari satu toko, di sinilah tempat berpindah toko.
- **Ponsel**: sidebar menjadi menu bawah (bottom navigation) atau hamburger; tombol "Catat Transaksi" tetap mudah dijangkau, misalnya tombol melayang.
- **Header halaman**: judul halaman, filter periode/kanal (di halaman yang relevan), dan aksi utama halaman itu.

## 4. Wireframe deskripsi per halaman

### 4.1 Login (`/login`, FR-01)

- Kartu tengah: logo/nama NiagaKu, input Email, input Kata Sandi (dengan tombol lihat/sembunyikan), tombol "Masuk".
- Error tampil di atas form: "Email atau kata sandi salah."
- Tidak ada tautan daftar publik (akun dibuat pemilik/pengembang, sesuai asumsi PRD).
- State loading: tombol berubah "Memproses..." dan nonaktif agar tidak terkirim dua kali.

### 4.2 Dashboard (`/dashboard`, FR-05, FR-06, FR-07, FR-08, FR-10)

Urutan dari atas:

1. Header: "Dashboard" + nama toko, tombol utama "Catat Transaksi".
2. Bar filter: pilihan periode (Hari Ini | Minggu Ini | Bulan Ini) dan dropdown kanal (Semua Kanal, Shopee, Tokopedia, TikTok Shop, WhatsApp).
3. Baris kartu ringkasan: Pendapatan, Jumlah Transaksi, Produk Terjual, Stok Menipis (klik kartu stok menipis menuju daftar produk terfilter).
4. Grafik tren penjualan (line/bar) mengikuti filter.
5. Dua kolom: Produk Terlaris (daftar 5 teratas: nama, unit terjual, pendapatan) dan Transaksi Terakhir (5 transaksi terbaru, klik menuju daftar transaksi).
6. Keadaan kosong: bila belum ada transaksi sama sekali, tampilkan ajakan "Belum ada transaksi. Catat transaksi pertama atau impor laporan marketplace." dengan dua tombol aksi.

### 4.3 Produk (`/produk`, FR-02, FR-10, FR-11)

- Header: "Produk", tombol "Tambah Produk".
- Kotak pencarian nama produk; chip filter "Semua" dan "Stok Menipis".
- Tabel (laptop) / kartu (ponsel): Nama, Kategori, Harga, Stok, Status, Aksi (Ubah, Hapus).
- Status: label "Menipis" berwarna peringatan bila stok ≤ batas minimum, "Habis" bila stok 0.
- Hapus membuka dialog konfirmasi yang menjelaskan riwayat transaksi tetap tersimpan.
- Keadaan kosong: "Belum ada produk" + tombol tambah; hasil pencarian kosong dibedakan pesannya.

### 4.4 Form produk (`/produk/baru`, `/produk/[id]/ubah`)

- Field: Nama Produk, Kategori, Harga (input angka dengan awalan Rp), Stok, Batas Minimum Stok, toggle "Tampil di katalog".
- Error per field di bawah input. Tombol "Simpan" dan "Batal".
- Setelah simpan, kembali ke daftar dengan pesan sukses singkat (toast/banner).

### 4.5 Transaksi (`/transaksi`, FR-04, FR-08, FR-11)

- Header: "Transaksi", tombol "Catat Transaksi", tautan "Impor CSV".
- Filter: periode, kanal, pencarian kata kunci.
- Tabel/kartu: Tanggal, Produk, Kanal (label berwarna per kanal), Jumlah, Total, Sumber (Manual/Impor), Aksi (Ubah, Hapus).
- Baris total di bawah daftar mengikuti filter aktif, supaya penjual bisa mencocokkan dengan ringkasan dashboard.
- Pagination atau "muat lebih banyak" bila data panjang.

### 4.6 Form transaksi (`/transaksi/baru`, FR-03, NFR-04)

Satu layar pendek, urutan field mengikuti cara penjual berpikir:

1. Produk (dropdown dengan pencarian).
2. Jumlah (angka, tombol +/- di ponsel).
3. Harga Satuan (terisi otomatis dari produk, bisa diubah).
4. Total (dihitung otomatis, tampil besar, tidak bisa diketik).
5. Kanal (pilihan tombol: Shopee, Tokopedia, TikTok Shop, WhatsApp).
6. Tanggal (default hari ini).
7. Keterangan (opsional, boleh dikosongkan).
8. Tombol "Simpan Transaksi" dan pilihan "Simpan & Catat Lagi".

### 4.7 Impor (`/impor`, FR-09)

Alur tiga tahap dalam satu halaman:

1. **Pilih berkas:** dropdown kanal asal, area unggah CSV (klik atau seret), tautan "Unduh template CSV", penjelasan kolom wajib.
2. **Pratinjau:** ringkasan "40 baris: 35 valid, 3 duplikat, 2 bermasalah", tabel baris bermasalah (nomor baris + alasan), tombol "Impor 35 Transaksi" dan "Batal".
3. **Hasil:** laporan berhasil/duplikat/gagal, tombol "Lihat Transaksi" dan "Impor Berkas Lain".

Di bawahnya: riwayat impor (waktu, kanal, nama berkas, hasil).

### 4.8 Katalog publik (`/`, FR-12)

Mempertahankan tampilan katalog IMAH WANGI: grid produk, pemilihan multi-produk, tombol pesan WhatsApp. Penyesuaian minimal: data produk diambil dari database NiagaKu, produk nonaktif/terhapus tidak tampil, produk stok 0 diberi label "Habis" dan tidak bisa dipilih (keputusan ini perlu dikonfirmasi; alternatifnya disembunyikan).

### 4.9 Onboarding tenant (`/daftar`, `/onboarding`, Fase 2 multi-tenant)

- `/daftar`: nama pemilik, email, kata sandi, nama toko. Setelah daftar, user langsung jadi pemilik (owner) tenant barunya; tidak ada langkah persetujuan manual.
- `/onboarding` tiga langkah pendek yang bisa dilewati sebagian: (1) profil toko (nama, kota asal kirim, nomor WhatsApp), (2) pilih paket (dasar gratis/berbayar, lihat 4.12), (3) hubungkan kanal pertama — pilihan impor CSV (langsung bisa) atau koneksi marketplace (bila API resmi sudah disetujui). Ada tombol "Lewati, atur nanti".
- Tenant baru yang belum punya data melihat keadaan kosong yang sama seperti MVP, bukan halaman error. Data tenant lain tidak pernah muncul, termasuk di pencarian dan katalog.
- Undangan anggota tim (bila dikerjakan): pemilik mengundang lewat email, peran sederhana Pemilik/Admin/Staf. Staf tidak melihat menu Langganan dan Akuntansi.

### 4.10 Checkout & pembayaran (`/checkout/[orderId]`, `/pembayaran/[orderId]`, Fase 2 payment gateway)

- Ringkasan pesanan di kiri/atas: item + jumlah + harga, subtotal, ongkos kirim, diskon, total besar yang jelas. Total dihitung server; halaman hanya menampilkan.
- Pilihan pembayaran berupa daftar radio yang mudah disentuh: Virtual Account (BCA, BRI, Mandiri), e-wallet (OVO, DANA, GoPay), QRIS. Metode yang sedang gangguan dari provider ditandai nonaktif dengan keterangan, bukan hilang diam-diam.
- Tombol "Bayar Sekarang" membuka halaman pembayaran provider (usulan Midtrans/Xendit) atau menampilkan nomor VA/kode QR di halaman status, tergantung metode. Selama mode sandbox, ada label jelas "Mode uji coba (sandbox) — pembayaran tidak nyata" agar tidak ada yang mengira uang sungguhan bergerak.
- Halaman status bayar menampilkan satu dari empat keadaan dengan bahasa manusia:
  - **Menunggu pembayaran:** nomor VA/kode QR, batas waktu bayar, tombol "Cek status" dan "Ganti metode pembayaran".
  - **Lunas:** centang, waktu bayar, tombol lihat pesanan/pengiriman.
  - **Gagal:** alasan umum ("Pembayaran ditolak bank/e-wallet") + tombol "Coba bayar lagi" yang membuat percobaan baru, bukan mengulang percobaan lama.
  - **Kedaluwarsa:** batas waktu lewat, tombol "Buat pembayaran baru"; stok yang sempat ditahan dilepas dan itu disebutkan.
- Status di halaman ini mengikuti webhook provider, bukan sekadar kembalinya browser dari halaman provider. Bila webhook belum datang, tampil "Kami sedang memastikan pembayaranmu…" dengan cek status berkala, bukan langsung mengklaim lunas.

### 4.11 Pengiriman (`/pengiriman`, `/pengiriman/baru`, `/pengiriman/[id]`, Fase 2)

- Daftar resi: nomor resi, pesanan/penerima, kurir + layanan, kota tujuan, status terakhir, tanggal buat. Filter status (Menunggu pickup, Dalam perjalanan, Terkirim, Bermasalah/retur) dan pencarian nomor resi/nama penerima.
- Buat resi: pilih pesanan atau isi manual (nama, alamat, kota/kecamatan, kode pos, telepon penerima), berat + dimensi, lalu pilihan kurir/layanan beserta ongkir hasil cek tarif agregator (usulan Biteship/RajaOngkir/KiriminAja). Ongkir yang dipilih ditampilkan sebelum konfirmasi; tidak ada biaya tersembunyi setelah klik.
- Detail/lacak: garis waktu status dari kurir (diterima, transit, out for delivery, terkirim + nama penerima bila ada), tombol cetak label, dan tautan lacak resmi kurir bila tersedia.
- Keadaan khusus: alamat tidak dikenali agregator → error per field dengan saran perbaikan; tarif gagal dimuat → pesan + tombol coba lagi, form tidak kosong; resi gagal dibuat di provider → pesanan tetap ada, status "Resi belum dibuat", bisa dicoba lagi tanpa membuat pesanan ganda.
- Kosong: "Belum ada pengiriman. Buat resi pertama dari pesanan yang sudah lunas."

### 4.12 Langganan, paket & billing (`/langganan`, `/langganan/tagihan`, Fase 2)

- Kartu paket aktif di atas: nama paket, status (Aktif/Masa tenggang/Berakhir), tanggal perpanjangan berikutnya, dan pemakaian kuota dengan batang sederhana (mis. produk 18/50, transaksi bulan ini 137/500, anggota tim 2/3, kanal terhubung 1/3).
- Perbandingan tiga paket dalam tabel/kartu sejajar: harga per bulan, kuota, fitur Pro yang termasuk. Paket aktif ditandai; tombol upgrade/downgrade jelas akibatnya (upgrade berlaku sekarang dengan selisih tagihan, downgrade berlaku periode berikutnya — teksnya ditulis di dialog konfirmasi, bukan di catatan kaki).
- Riwayat tagihan: periode, nominal, status (Lunas/Menunggu/Gagal), tautan unduh invoice bila ada. Tagihan langganan dibayar lewat payment gateway yang sama dengan checkout (4.10).
- Kuota habis tidak membuat data hilang: tambah produk/transaksi baru ditolak dengan pesan yang menyebut kuotanya dan tombol upgrade; data lama tetap bisa dilihat dan diekspor.
- Masa tenggang: banner di dashboard "Langganan berakhir 3 hari lalu, perpanjang agar fitur Pro tetap jalan" sebelum fitur Pro benar-benar dimatikan. Data tidak dihapus saat paket turun.

### 4.13 Koneksi marketplace (`/koneksi-marketplace`, Fase 2 sinkronisasi real-time)

- Satu kartu per kanal (Shopee, Tokopedia, TikTok Shop): status koneksi (Terhubung / Belum terhubung / Perlu hubungkan ulang), nama toko di kanal itu, terakhir sync ("18 Des 2026, 21.40 WIB"), dan ringkasan hasil sync terakhir (mis. "12 pesanan baru, 0 gagal").
- Tombol per kanal: "Hubungkan" (memulai OAuth resmi marketplace di tab/jendela provider), "Sync sekarang", "Putuskan". Putuskan membuka dialog konfirmasi yang menjelaskan data yang sudah masuk tetap tersimpan, sync berhenti, dan token dicabut.
- Token kedaluwarsa/dicabut tampil sebagai "Perlu hubungkan ulang" berwarna peringatan dengan tombol hubungkan ulang — bukan error teknis. Selama terputus, banner kecil mengingatkan impor CSV tetap bisa dipakai (fallback resmi, bukan jalan pintas).
- Log sinkronisasi (`/koneksi-marketplace/log`): waktu, kanal, jenis (pesanan/produk/stok), hasil, dan pesan error bahasa manusia untuk yang gagal, dengan tombol "Coba lagi" untuk kegagalan sementara. Detail teknis (kode error provider) boleh tampil kecil untuk keperluan dukungan, tidak mendominasi.
- Konflik data (mis. stok di NiagaKu dan marketplace berbeda saat sync) tidak ditimpa diam-diam: tampil di log sebagai "Perlu ditinjau" dengan nilai kedua sisi dan pilihan nilai mana yang dipakai. Aturan bawaan yang disarankan: pesanan dari marketplace selalu masuk, stok mengikuti NiagaKu sebagai sumber utama.
- Tidak ada tombol atau teks yang menyiratkan pengambilan data tanpa izin. Koneksi hanya lewat API resmi partner + OAuth; scraping dilarang dan tidak ditawarkan sebagai opsi di UI.

### 4.14 Akuntansi (`/akuntansi/*`, Fase 2 double-entry)

- Ringkasan: laba bersih bulan ini, pendapatan, HPP, beban operasional, kas/bank — angka yang sama dengan laporan laba-rugi, bukan hitungan terpisah.
- Jurnal: tabel tanggal, keterangan, akun, debit, kredit; baris jurnal otomatis dari penjualan/pembelian/biaya ditandai sumbernya (tautan ke transaksi/pesanan asal), jurnal manual bisa ditambah lewat form yang menolak simpan bila total debit ≠ kredit, dengan selisihnya ditampilkan.
- Buku besar: pilih akun (Kas, Bank, Piutang, Persediaan, Utang, Modal, Pendapatan, HPP, Beban …), tampil mutasi + saldo berjalan per periode.
- Laba-rugi: pendapatan − HPP = laba kotor, dikurangi beban operasional = laba bersih, per periode, bisa dibandingkan periode sebelumnya. Neraca: aset = kewajiban + ekuitas per tanggal; bila tidak seimbang, itu bug dan UI menampilkannya sebagai peringatan, bukan menyembunyikannya.
- Periode yang sudah ditutup tidak bisa diubah jurnalnya; koreksi lewat jurnal pembalik di periode berjalan. Tombol ekspor CSV/PDF laporan untuk dibagikan ke akuntan/pajak.
- Kosong: tenant baru melihat bagan akun bawaan dan ajakan mencatat transaksi pertama; laporan bernilai 0, bukan error.

### 4.15 Layar mobile native (Fase 2, usulan React Native/Expo)

Aplikasi mobile adalah pendamping, bukan pengganti semua halaman web. Layar utama:

1. **Login** — email/kata sandi yang sama dengan web, sesi aman di perangkat; bila user punya lebih dari satu toko, pilih toko setelah login.
2. **Dashboard** — kartu pendapatan & transaksi hari ini/bulan ini, stok menipis, grafik tren sederhana; tarik untuk memuat ulang.
3. **Transaksi** — daftar + catat transaksi cepat (alur ≤ 3 langkah yang sama), detail transaksi.
4. **Pesanan & pengiriman** — pesanan masuk, status bayar, daftar resi, lacak; tombol buat resi untuk pesanan lunas.
5. **Notifikasi** — pesanan baru, pembayaran lunas/gagal, resi terkirim/bermasalah, stok menipis, sync marketplace gagal, langganan hampir berakhir. Ketuk notifikasi membuka layar terkait (deep link), bukan sekadar membuka aplikasi.
6. **Scan/label** — pindai barcode/QR produk untuk cek stok dan harga, pindai nomor resi untuk membuka lacak, cetak/bagikan label pengiriman (PDF) bila relevan dengan printer yang dimiliki penjual.
7. **Lainnya** — produk, koneksi marketplace (status saja; hubungkan OAuth boleh diarahkan ke web), langganan (status; pembayaran mengikuti aturan toko aplikasi bila nanti dipublikasikan), keluar.

Keadaan offline: data terakhir yang dimuat tetap bisa dilihat dengan label "Terakhir diperbarui …"; catat transaksi saat offline masuk antrean dan terkirim saat online lagi, dengan status antrean yang terlihat dan peringatan bila server menolak (mis. stok habis) agar penjual bisa mengoreksi, bukan hilang diam-diam.


## 5. Komponen yang dibutuhkan

| Komponen | Dipakai di |
|---|---|
| AppShell (sidebar/bottom nav + header) | Semua halaman dashboard |
| StatCard | Ringkasan dashboard |
| PeriodFilter, ChannelFilter | Dashboard, transaksi |
| TrendChart | Dashboard |
| TopProductsList | Dashboard |
| DataTable responsif (tabel → kartu) | Produk, transaksi, riwayat impor |
| SearchInput | Produk, transaksi |
| ProductForm, TransactionForm | Form tambah/ubah |
| ChannelBadge | Transaksi, filter |
| LowStockBadge | Produk, dashboard |
| ConfirmDialog | Hapus produk/transaksi |
| EmptyState | Semua daftar dan dashboard kosong |
| Toast/Banner sukses-error | Setelah simpan/hapus/impor |
| FileUpload + ImportPreview | Impor CSV |
| Skeleton loading | Dashboard, daftar |
| PaymentMethodList, PaymentStatus | Checkout & status bayar (Fase 2) |
| ShipmentTable, TrackingTimeline, RatePicker | Pengiriman (Fase 2) |
| PlanCard, QuotaBar, InvoiceTable | Langganan & billing (Fase 2) |
| ChannelConnectionCard, SyncLogTable | Koneksi marketplace (Fase 2) |
| JournalTable, LedgerTable, ReportTable | Akuntansi (Fase 2) |
| OnboardingSteps, StoreSwitcher | Onboarding & multi-tenant (Fase 2) |

Komponen dasar (tombol, input, select, dialog) dibuat sekali di `components/ui/` agar konsisten.

## 6. State tampilan: loading, kosong, error

Setiap halaman data wajib punya tiga keadaan selain keadaan normal:

- **Loading:** skeleton berbentuk menyerupai isi halaman, bukan spinner kosong satu layar. Target tampil < 3 detik (NFR-01); skeleton hanya untuk jeda singkat.
- **Kosong:** pesan yang menjelaskan kenapa kosong dan aksi berikutnya. Bedakan "belum ada data sama sekali" vs "tidak ada hasil untuk filter/pencarian ini" (yang kedua menawarkan tombol reset filter).
- **Error:** pesan bahasa manusia ("Gagal memuat data. Coba lagi.") + tombol coba lagi. Detail teknis tidak ditampilkan ke penjual.
- **Form:** error per field, data yang sudah diketik tidak hilang saat validasi gagal, tombol simpan nonaktif selama proses.
- **Gagal bayar / kedaluwarsa (Fase 2):** dibedakan dari error halaman. Pesanan tetap ada, statusnya jelas, dan selalu ada satu aksi berikutnya (coba lagi, ganti metode, buat pembayaran baru). Tidak ada keadaan "uang terpotong tapi status tidak jelas" tanpa penjelasan dan tombol cek status.
- **Sync gagal (Fase 2):** kegagalan sync marketplace/agregator tampil di kartu kanal dan log dengan waktu kejadian dan tombol coba lagi/hubungkan ulang; data lama tetap tampil dengan label terakhir sync, halaman lain tidak ikut error.
- **Kuota/paket (Fase 2):** batas paket ditampilkan sebelum user mentok (batang kuota), dan penolakan karena kuota menyebut batasnya serta menawarkan upgrade — bukan pesan error generik.

## 7. Responsif dan aksesibilitas dasar

- Breakpoint utama: ponsel (< 768px) satu kolom, kartu ringkasan 2 kolom kecil; laptop (≥ 1024px) sidebar + grid penuh.
- Tabel berubah jadi kartu di ponsel; tidak ada scroll horizontal untuk aksi utama.
- Target sentuh tombol minimal sekitar 44px di ponsel.
- Kontras teks cukup; label stok menipis tidak hanya mengandalkan warna, tapi juga teks "Menipis".
- Semua input punya label yang terhubung (`label` + `id`), fokus keyboard terlihat, dialog bisa ditutup dengan Escape.
- Format angka Rupiah konsisten: `Rp85.000`, tanpa desimal. Tanggal format Indonesia: `18 Des 2026`.

## 8. Batas Fase 1 dan Fase 2 di UI

Yang sengaja tidak ada di UI Fase 1 (MVP) — enam fitur pertama di bawah ini masuk Fase 2 NiagaKu Pro dan dirancang di 4.9–4.15:

- Halaman pendaftaran akun publik dan onboarding tenant → Fase 2 (4.9).
- Checkout dan pembayaran payment gateway → Fase 2 (4.10).
- Pengiriman dan resi → Fase 2 (4.11).
- Paket langganan dan billing → Fase 2 (4.12).
- Koneksi dan sinkronisasi marketplace → Fase 2 (4.13), hanya API resmi partner + OAuth.
- Akuntansi double-entry (jurnal, buku besar, laba-rugi, neraca) → Fase 2 (4.14).
- Aplikasi mobile native → Fase 2 (4.15); Fase 1 cukup web responsif.
- Pengaturan multi-pengguna/peran lengkap: Fase 2 cukup peran sederhana Pemilik/Admin/Staf, bukan matriks izin rumit.
- Grafik yang terlalu banyak jenisnya; satu grafik tren yang benar lebih baik daripada lima grafik yang membingungkan.
- Dark mode, kecuali sudah ada dari fondasi dan tidak menambah pekerjaan berarti.
- Scraping marketplace dalam bentuk apa pun: tidak ada di fase mana pun. Jalur data yang sah hanya input manual, impor CSV, dan API resmi partner + OAuth.
