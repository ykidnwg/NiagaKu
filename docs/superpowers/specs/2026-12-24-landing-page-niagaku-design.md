# Desain Landing Page NiagaKu

- Tanggal: 2026-12-24
- Status: disetujui
- Cakupan: halaman pemasaran publik di `/`

## Ringkasan

Ganti halaman awal Laravel di `resources/views/welcome.blade.php` dengan landing page NiagaKu yang menjelaskan manfaat dashboard penjualan multi-kanal dan mengarahkan pengunjung ke halaman masuk.

Pendekatan yang dipilih adalah opsi 1: landing pemasaran di `/`. Katalog publik tidak dibuat dalam perubahan ini dan direncanakan terpisah di `/katalog`.

Landing harus terasa seperti halaman produk yang dirancang khusus untuk NiagaKu, bukan template SaaS generik. Fokusnya: tipografi kuat, komposisi editorial, palet hangat yang konsisten dengan emerald NiagaKu, pratinjau dashboard yang dibuat dari HTML/CSS/SVG, serta motion yang halus tanpa mengurangi keterbacaan.

## Tujuan dan batasan

Tujuan:

- Menjelaskan NiagaKu dalam sekali baca: catat produk dan transaksi dari berbagai kanal, lalu lihat performa toko dalam satu dashboard.
- Mengarahkan pengunjung ke `/login` lewat CTA "Masuk".
- Tampil rapi dan cepat di ponsel 360 px hingga desktop lebar.
- Dapat digunakan dengan keyboard, pembaca layar, dan tanpa JavaScript.
- Memakai fitur yang benar-benar tersedia di aplikasi.

Batasan:

- Tidak ada klaim integrasi otomatis, sinkronisasi real-time, impor CSV aktif, testimoni, jumlah pelanggan, atau harga.
- Tidak ada foto stok, logo merek kanal, aset gambar baru, atau dependency baru.
- Tidak mengubah dashboard, autentikasi, produk, transaksi, atau database.
- Tidak membuat route `/katalog` pada perubahan ini.

## Perilaku rute

- `GET /` untuk tamu: menampilkan landing.
- `GET /` untuk pengguna terautentikasi: tetap dialihkan ke `/dashboard`, sama seperti perilaku saat ini.
- Tombol dan tautan "Masuk" mengarah ke `route('login')`.
- Navigasi anchor di halaman: `#fitur`, `#cara-kerja`, `#tanya-jawab`.
- Tidak ada controller baru; cukup closure di `routes/web.php`.

## Metadata halaman

- `<html lang="id">`
- `<title>NiagaKu — Dashboard Penjualan Multi-Kanal</title>`
- `<meta name="description" content="Catat produk dan transaksi dari berbagai kanal penjualan, lalu pantau pendapatan, tren, produk terlaris, dan stok dalam satu dashboard.">`
- Tidak ada tag Open Graph atau gambar berbagi karena belum ada aset gambar yang disetujui.

## Struktur dan copy

### Header

- Sticky di atas dengan latar krem solid dan garis bawah tipis; tanpa blur.
- Kiri: wordmark teks `NiagaKu` berwarna emerald, konsisten dengan wordmark di halaman masuk dan layout aplikasi.
- Desktop: tautan `Fitur`, `Cara kerja`, `Tanya jawab`, lalu `Masuk`.
- Mobile: wordmark dan tombol `Masuk` saja. Tidak ada menu overlay atau JavaScript pembuka menu karena halaman hanya satu halaman linear.
- Tersedia tautan lewati ke konten utama untuk pengguna keyboard.

### Hero

Dua kolom di desktop, satu kolom di ponsel. Teks di kiri, pratinjau dashboard di kanan.

- Eyebrow: `Dashboard penjualan multi-kanal`
- H1: `Jualan di banyak kanal. Angkanya tetap satu cerita.`
- Paragraf: `Catat produk dan transaksi dari kanal yang Anda jual, lalu lihat pendapatan, tren, dan produk terlaris dalam satu dashboard.`
- CTA utama: `Masuk`
- Tautan sekunder: `Lihat cara kerja`
- Frasa `satu cerita` diberi aksen emerald dan garis bawah SVG tipis.

Pratinjau dashboard adalah ilustrasi, bukan screenshot:

- Diberi label terlihat: `Pratinjau dashboard dengan data contoh`.
- Seluruh isi pratinjau memakai `aria-hidden="true"` dan dibungkus elemen semantik dengan label yang menjelaskan bahwa ini contoh tampilan.
- Menampilkan filter `Bulan Ini` dan `Semua Kanal`, metrik contoh `Rp24.850.000`, `186 transaksi`, `312 produk terjual`, grafik garis tujuh titik, daftar singkat produk terlaris, dan penanda `3 produk stok menipis`.
- Dua elemen mengambang memberi kedalaman: kartu `Produk terlaris` dan lencana `Stok menipis`. Di desktop keduanya boleh menimpa tepi panel pratinjau; di ponsel keduanya berada di dalam panel tanpa offset negatif.
- Tidak memakai angka atau nama toko nyata.

### Strip kanal

- Label: `Kanal yang bisa Anda catat`
- Pil teks: `Shopee`, `Tokopedia`, `TikTok Shop`, `WhatsApp`
- Keterangan singkat: `Pilih kanal saat mencatat transaksi.`
- Memakai teks biasa tanpa logo resmi agar tidak terkesan sebagai kemitraan atau integrasi.

### Fitur

Judul bagian: `Yang penting terlihat, dalam satu pandangan.`
Pengantar: `Dari ringkasan sampai stok menipis, semua yang rutin dicek sudah ada di tempatnya.`

Bento lima kartu, seluruh ilustrasi dibuat dari HTML/CSS/SVG:

1. `Ringkasan yang bisa disaring` - `Pilih periode Hari Ini, Minggu Ini, atau Bulan Ini, lalu saring berdasarkan kanal untuk melihat performa tiap sumber penjualan.`
2. `Tren penjualan` - `Grafik garis mengikuti periode dan kanal terpilih, jadi naik-turun penjualan mudah dibaca.`
3. `Produk terlaris` - `Lima produk dengan jumlah terjual terbanyak pada periode dan kanal yang sama.`
4. `Stok dalam pantauan` - `Tandai produk berstatus Aman, Menipis, atau Habis, dan ketahui produk yang perlu segera diisi ulang.`
5. `Transaksi multi-produk` - `Catat beberapa produk dalam satu transaksi. Setelah disimpan, stok produk berkurang sesuai jumlah yang terjual.`

### Cara kerja

Tiga langkah bernomor:

1. `Siapkan produk` - `Isi nama produk, harga, stok awal, dan batas stok minimum.`
2. `Catat transaksi` - `Pilih tanggal, kanal, produk, jumlah, dan harga satuan. Stok mengikuti transaksi yang disimpan.`
3. `Pantau dashboard` - `Ganti periode atau kanal untuk membaca pendapatan, tren, produk terlaris, dan stok menipis.`

### Tanya jawab

Memakai elemen native `<details>`/`<summary>`, tanpa JavaScript.

- `Apakah NiagaKu terhubung otomatis ke Shopee, Tokopedia, TikTok Shop, atau WhatsApp?`
  - `Belum. NiagaKu belum melakukan sinkronisasi otomatis dengan marketplace. Produk dan transaksi dicatat manual di dalam aplikasi.`
- `Kanal apa saja yang tersedia?`
  - `Kanal yang tersedia antara lain Shopee, Tokopedia, TikTok Shop, dan WhatsApp. Pilih kanal setiap kali mencatat transaksi agar ringkasan bisa disaring.`
- `Apa yang terjadi pada stok setelah transaksi disimpan?`
  - `Stok produk berkurang sesuai jumlah yang terjual. Produk dengan stok nol ditandai Habis, sedangkan yang mencapai batas minimum ditandai Menipis.`

### CTA akhir dan footer

Blok penutup berlatar hijau hutan gelap:

- H2: `Mulai dari transaksi hari ini.`
- Paragraf: `Masuk ke dashboard, catat penjualan, dan lihat toko Anda lebih jelas.`
- CTA: `Masuk` dengan tombol krem terang.
- Footer: wordmark `NiagaKu`, `Dashboard penjualan untuk penjual multi-kanal.`, tautan `Masuk`, dan `© <tahun berjalan> NiagaKu`.

Tidak ada tautan sosial, alamat, atau halaman legal yang belum tersedia.

## Arah visual

- Konsep: editorial commerce yang terang dan hangat, dengan ketelitian data. Bukan dark mode, bukan glassmorphism, bukan gradient ungu, dan bukan halaman katalog berisi foto produk.
- Palet:
  - Latar utama krem hangat `#F7F5EF`
  - Permukaan putih `#FFFFFF`
  - Teks utama hijau arang `#10231A`
  - Teks sekunder `#55645C`
  - Aksen utama emerald `#047857`
  - Aksen hangat amber `#B45309` hanya untuk penanda stok atau detail kecil
  - Garis krem gelap `#E4E0D5`
  - Blok penutup hijau hutan `#0E2A20`
- Tipografi: `Instrument Sans` untuk seluruh halaman. Headline memakai ukuran besar dengan tracking rapat dan line-height rendah; body tetap 16-18 px dengan lebar baris nyaman.
- Font dimuat melalui Bunny Fonts seperti halaman awal yang sudah ada, dengan preconnect dan fallback font sistem. Tidak ada font baru.
- Lebar konten maksimal sekitar 1200 px. Hero memakai pembagian asimetris 7/5; bento memakai grid 12 kolom dengan susunan 7/5 lalu 4/4/4.
- Detail visual berasal dari tipografi, garis tipis, label kecil, kartu pratinjau berlapis, dan ilustrasi SVG. Hindari bayangan berat, sudut terlalu membulat pada semua elemen, ikon dekoratif berlebihan, dan gradien besar.
- Radius 16-24 px untuk kartu, pil hanya untuk chip kanal, status, dan label kecil.
- Tidak ada foto atau logo pihak ketiga.

## Motion dan overlay

- Tanpa library animasi dan tanpa JavaScript baru.
- Hero: teks masuk dengan fade dan geser vertikal 12-16 px selama 500-700 ms, berurutan dengan jeda 80-100 ms; pratinjau menyusul. Hanya transform dan opacity.
- Elemen mengambang pada pratinjau bergerak vertikal lembut 4-6 px dalam 6-8 detik. Tidak berputar dan tidak berkedip.
- Section reveal: judul dan kartu muncul dengan fade serta geser 16 px menggunakan CSS scroll-driven animation `animation-timeline: view()` di dalam `@supports`. Jika tidak didukung, konten langsung terlihat dalam keadaan akhir.
- Garis grafik utama memakai `pathLength="1"` dan digambar lewat transisi `stroke-dashoffset` saat kartunya masuk viewport; tanpa dukungan scroll timeline, garis tampil penuh.
- Hover hanya untuk perangkat dengan hover: kartu terangkat 2 px dan border berubah warna. Semua tautan dan tombol memiliki `:focus-visible` ring emerald 2 px dengan offset.
- `prefers-reduced-motion: reduce`: semua animasi, transisi, dan gerak mengambang dimatikan; konten langsung tampil.
- Overlay hanya berupa lapisan visual pada pratinjau dashboard. Tidak ada modal, lightbox, menu overlay, atau carousel.

## Responsif dan aksesibilitas

- Mobile-first dari 320-360 px; tanpa scroll horizontal.
- Di bawah 768 px: header hanya wordmark dan `Masuk`; hero satu kolom dan CTA utama serta CTA sekunder ditumpuk selebar kolom; bento satu kolom; langkah kerja bertumpuk; pratinjau disederhanakan dengan menyembunyikan detail sekunder, bukan metrik utama.
- 768-1023 px: bento dua kolom; hero tetap satu kolom sampai ada ruang cukup.
- 1024 px ke atas: hero dua kolom, bento 7/5 dan 4/4/4, langkah kerja tiga kolom.
- Target sentuh minimal 44 px untuk tautan dan tombol.
- Landmark `header`, `main`, `section`, `footer`; satu `h1`; urutan heading benar.
- Kontras teks memenuhi WCAG AA.
- FAQ memakai `<details>` native sehingga bisa dibuka dengan keyboard.
- Halaman tetap menampilkan seluruh konten informatif jika CSS animasi tidak berjalan atau JavaScript dinonaktifkan.

## Cakupan teknis

- `routes/web.php`: ubah closure `/` agar tamu menerima `view('welcome')` dan pengguna terautentikasi tetap diarahkan ke `dashboard`.
- `resources/views/welcome.blade.php`: ganti total dengan markup semantik landing; muat hanya `resources/css/app.css` lewat `@vite`. `resources/js/app.js` tidak dimuat di halaman ini.
- `resources/css/app.css`: tambahkan style dan keyframes yang dibatasi pada `.landing-page`; style layout aplikasi tidak berubah.
- `tests/Feature/LandingPageTest.php`: test baru untuk tamu dan pengguna terautentikasi.
- Tidak ada perubahan pada `resources/js/app.js`, controller, model, migration, seeder, dependency, atau aset publik.

## Verifikasi

- Test fitur: tamu mendapat 200 dan melihat headline, fitur utama, serta tautan `Masuk`; pengguna login dialihkan ke `/dashboard`.
- `php artisan test`
- `vendor\bin\pint --test` atau format file PHP yang disentuh.
- `npm run build`
- Pemeriksaan browser pada lebar 360, 768, dan 1440 px: tidak ada overflow horizontal, hierarki jelas, sticky header tidak menutupi anchor, FAQ bisa dibuka dengan keyboard.
- Pemeriksaan `prefers-reduced-motion`.
- Pemeriksaan Lighthouse aksesibilitas dan praktik terbaik; tidak ada permintaan JavaScript aplikasi dari landing.

## Keputusan yang perlu disetujui

1. Pengguna yang sudah login dan membuka `/` tetap dialihkan ke `/dashboard`, bukan melihat landing.
2. Landing tidak memakai JavaScript, modal, atau menu overlay: FAQ memakai `<details>` native, mobile header hanya wordmark dan `Masuk`, overlay hanya pada pratinjau dashboard, dan motion memakai CSS dengan fallback konten terlihat.
3. Arah visual krem hangat, emerald, hijau arang, dan aksen amber; tanpa foto, logo kanal, atau aset gambar baru; angka dashboard adalah data contoh berlabel jelas.
4. Copy hanya mengklaim fitur yang sudah ada; tidak menyebut impor CSV, sinkronisasi otomatis, testimoni, atau jumlah pengguna.
5. Katalog publik di `/katalog` ditunda ke pekerjaan terpisah.
