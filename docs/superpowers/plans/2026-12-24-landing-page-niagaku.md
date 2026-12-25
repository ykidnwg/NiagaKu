# Landing Page NiagaKu Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Tamu yang membuka `/` melihat landing page NiagaKu yang lengkap, responsif, dan beranimasi CSS, lalu diarahkan ke `/login` lewat CTA "Masuk"; pengguna terautentikasi tetap dialihkan ke `/dashboard`.

**Architecture:** Closure rute `/` di `routes/web.php` memilih redirect dashboard untuk pengguna login atau view `welcome` untuk tamu. `welcome.blade.php` berdiri sendiri tanpa layout aplikasi dan tanpa JavaScript, hanya memuat `resources/css/app.css`. Seluruh style landing dibatasi di bawah `.landing-page`; style aplikasi lain tidak berubah.

**Tech Stack:** Laravel Blade, Tailwind CSS 4, CSS animations, PHPUnit feature tests, Vite.

**Spec:** `docs\superpowers\specs\2026-12-24-landing-page-niagaku-design.md` (semua copy, warna, dan perilaku diambil dari spec ini).

## File Structure

| File | Aksi | Tanggung jawab |
|---|---|---|
| `routes/web.php` | Ubah closure `/` | Tamu mendapat view `welcome`; pengguna login tetap diarahkan ke `dashboard`. |
| `tests/Feature/LandingPageTest.php` | Buat | Mengunci perilaku rute, copy inti, preview, FAQ native, dan halaman bebas JavaScript. |
| `resources/views/welcome.blade.php` | Ganti total | Markup landing mandiri yang semantik, semua hook anchor dan animasi. |
| `resources/css/app.css` | Tambah style `.landing-page` | Token warna, layout statis, pratinjau, responsif, motion, focus, reduced motion. |

Tidak ada file baru lain. Jangan mengubah controller, model, migration, seeder, `resources/js/app.js`, dependency, atau aset publik.

---

### Task 1: Rute landing untuk tamu

**Files:**
- Create: `tests/Feature/LandingPageTest.php`
- Modify: `routes/web.php`

**Interfaces:**
- Consumes: route bernama `login` dan `dashboard`, model `App\Models\User`.
- Produces: `GET /` → `200` view `welcome` untuk tamu; redirect ke `route('dashboard')` untuk pengguna login.

- [ ] **Step 1: Tulis test rute yang gagal**

Buat `tests/Feature/LandingPageTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_landing_page(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_authenticated_user_is_redirected_to_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertRedirect(route('dashboard'));
    }
}
```

- [ ] **Step 2: Jalankan test untuk memastikan test rute tamu gagal**

Run: `php artisan test --filter=LandingPageTest`

Expected: `test_guest_can_view_landing_page` FAIL karena rute saat ini mengalihkan tamu ke login; `test_authenticated_user_is_redirected_to_dashboard` PASS.

- [ ] **Step 3: Ubah closure `/` di `routes/web.php`**

Ganti closure root dengan:

```php
Route::get('/', fn () => Auth::check()
    ? redirect()->route('dashboard')
    : view('welcome'));
```

Pastikan `Auth` sudah di-import di bagian atas file; jika belum, tambahkan `use Illuminate\Support\Facades\Auth;`.

- [ ] **Step 4: Jalankan test rute**

Run: `php artisan test --filter=LandingPageTest`

Expected: 2 test PASS.

- [ ] **Step 5: Commit task 1**

```powershell
git add routes/web.php tests/Feature/LandingPageTest.php
git commit -m "feat: serve landing page for guests"
```

---

### Task 2: Landing statis lengkap dan responsif

**Files:**
- Modify: `tests/Feature/LandingPageTest.php`
- Modify: `resources/views/welcome.blade.php`
- Modify: `resources/css/app.css`

**Interfaces:**
- Consumes: `route('login')`, class `.landing-page` pada `<body>`, dan style Tailwind yang sudah ada.
- Produces: seluruh struktur dan copy dari bagian "Struktur dan copy" di spec, dengan hook berikut untuk Task 3: `.landing-highlight`, `.landing-enter`, `.landing-reveal`, `.landing-float`, `.landing-float--late`, `.landing-chart-line`, `.landing-float-products`, `.landing-float-stock`.

- [ ] **Step 1: Tambah test konten landing yang gagal**

Tambahkan dua method berikut ke `LandingPageTest`:

```php
public function test_guest_sees_landing_content_and_login_links(): void
{
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('lang="id"', false)
        ->assertSee('<title>NiagaKu — Dashboard Penjualan Multi-Kanal</title>', false)
        ->assertSee('Jualan di banyak kanal. Angkanya tetap satu cerita.')
        ->assertSee('Pratinjau dashboard dengan data contoh')
        ->assertSee('Rp24.850.000')
        ->assertSee('id="fitur"', false)
        ->assertSee('id="cara-kerja"', false)
        ->assertSee('id="tanya-jawab"', false)
        ->assertSee('href="'.route('login').'"', false)
        ->assertSee('Yang penting terlihat, dalam satu pandangan.')
        ->assertSee('Mulai dari transaksi hari ini.');
}

public function test_landing_faq_is_native_and_page_has_no_javascript(): void
{
    $html = $this->get('/')->assertOk()->getContent();
    $view = file_get_contents(resource_path('views/welcome.blade.php'));

    $this->assertSame(3, substr_count($html, '<details'));
    $this->assertStringNotContainsString('<script', $html);
    $this->assertStringNotContainsString('resources/js/app.js', $view);
    $this->assertStringContainsString('Belum. NiagaKu belum melakukan sinkronisasi otomatis dengan marketplace.', $html);
}
```

- [ ] **Step 2: Jalankan test untuk memastikan test konten gagal**

Run: `php artisan test --filter=LandingPageTest`

Expected: dua test rute PASS; dua test konten FAIL karena `welcome.blade.php` masih starter.

- [ ] **Step 3: Ganti total `resources/views/welcome.blade.php`**

Bangun satu dokumen HTML mandiri dengan kontrak berikut:

- `<html lang="id">`; `<head>` memuat charset, viewport, title dan meta description persis seperti bagian "Metadata halaman" di spec, preconnect `https://fonts.bunny.net`, font `https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700`, dan `@vite('resources/css/app.css')`. Jangan muat `resources/js/app.js`; jangan tulis tag `<script>`.
- `<body class="landing-page antialiased">`. Tambahkan tautan lewati ke `#konten` yang terlihat saat fokus, lalu `<header>`, `<main id="konten">`, beberapa `<section>`, dan `<footer>`.
- Header sticky dengan latar krem solid, garis bawah tipis, tanpa blur dan tanpa menu overlay. Wordmark teks `NiagaKu` menaut ke `url('/')`; navigasi desktop ke `#fitur`, `#cara-kerja`, `#tanya-jawab`; semua tautan/tombol `Masuk` memakai `href="{{ route('login') }}"`. Navigasi anchor disembunyikan di bawah `md` sehingga header mobile hanya wordmark dan `Masuk`.
- Hero memakai `<section aria-labelledby="...">` dengan eyebrow, H1 persis dari spec, paragraf, CTA utama `Masuk` ke login, dan tautan sekunder `Lihat cara kerja` ke `#cara-kerja`. Bungkus frasa `satu cerita` dengan `<span class="landing-highlight">` dan garis bawah SVG tipis `aria-hidden="true"`. Beri kelas `.landing-enter` pada eyebrow, H1, paragraf, grup CTA, dan pratinjau secara berurutan (detail delay di Task 3).
- Pratinjau dashboard: `<figure>` dengan `<figcaption>` terlihat berisi `Pratinjau dashboard dengan data contoh`; seluruh isi visual dibungkus elemen `aria-hidden="true"`. Tampilkan chip `Bulan Ini` dan `Semua Kanal`, metrik `Rp24.850.000`, `186 transaksi`, `312 produk terjual`, grafik SVG tujuh titik dengan `<path class="landing-chart-line" pathLength="1" stroke-dasharray="1" ...>`, daftar produk terlaris dari spec, dan penanda `3 produk stok menipis`. Dua elemen mengambang berkelas `.landing-float`: kartu `.landing-float-products` (`Produk terlaris`) dan lencana `.landing-float-stock` (`Stok menipis`, boleh memakai `.landing-float--late`). Di desktop keduanya boleh menimpa tepi panel; di bawah `md` keduanya berada di dalam panel tanpa offset negatif. Sembunyikan hanya detail sekunder di layar kecil; ketiga metrik utama tetap terlihat. Jangan memakai gambar eksternal, logo kanal, atau angka toko nyata.
- Strip kanal: label `Kanal yang bisa Anda catat`, pil teks `Shopee`, `Tokopedia`, `TikTok Shop`, `WhatsApp`, dan keterangan `Pilih kanal saat mencatat transaksi.` Tanpa logo kanal.
- Fitur: `<section id="fitur" aria-labelledby="...">` dengan H2 `Yang penting terlihat, dalam satu pandangan.` dan pengantar persis dari spec. Lima kartu `article.landing-card.landing-reveal` dengan judul dan isi persis dari daftar fitur spec, masing-masing dengan ilustrasi HTML/CSS/SVG kecil yang relevan (chip filter/periode, sparkline, baris peringkat produk, status `Aman`/`Menipis`/`Habis`, atau baris transaksi multi-produk).
- Cara kerja: `<section id="cara-kerja" aria-labelledby="...">` dengan `<ol>` tiga langkah persis dari spec, masing-masing bernomor dan berkelas `.landing-reveal`.
- Tanya jawab: `<section id="tanya-jawab" aria-labelledby="...">` dengan tiga `<details class="landing-reveal">`; pertanyaan dan jawaban persis dari spec. Pakai `<summary>` native untuk pertanyaan. Buka `<details>` pertama dengan atribut `open`; dua lainnya tertutup. Tanpa JavaScript.
- CTA akhir dan footer persis dari spec: blok hijau hutan dengan H2 `Mulai dari transaksi hari ini.`, paragraf, dan tombol krem `Masuk`; footer berisi wordmark, tagline, tautan `Masuk`, dan `© {{ date('Y') }} NiagaKu`. Jangan menambah tautan sosial, alamat, atau halaman legal.
- Hanya satu `<h1>`; heading section `<h2>`; judul kartu `<h3>`. Semua tautan/tombol memiliki target sentuh minimal 44 px.

- [ ] **Step 4: Tambah style statis `.landing-page` di `resources/css/app.css`**

Tambahkan setelah aturan yang sudah ada tanpa mengubah style aplikasi lain. Semua selector dibatasi di bawah `.landing-page`:

- Definisikan variabel warna dari spec: `--landing-cream: #F7F5EF`, `--landing-paper: #FFFFFF`, `--landing-ink: #10231A`, `--landing-muted: #55645C`, `--landing-emerald: #047857`, `--landing-amber: #B45309`, `--landing-line: #E4E0D5`, `--landing-forest: #0E2A20`. Set latar utama, warna teks, dan font `"Instrument Sans", ui-sans-serif, system-ui, sans-serif` pada `.landing-page`.
- Layout: konten maksimal sekitar 1200 px dengan padding samping responsif; hero dua kolom asimetris 7/5 pada `min-width: 1024px`, satu kolom di bawahnya. Bento grid 12 kolom: kartu 1 span 7, kartu 2 span 5, kartu 3–5 span 4 pada desktop; dua kolom pada 768–1023 px dengan kartu terakhir span 2; satu kolom di bawah 768 px. Langkah kerja tiga kolom pada `min-width: 1024px`, bertumpuk sebelumnya.
- Header sticky memakai latar krem solid dan border bawah `--landing-line`; `#fitur, #cara-kerja, #tanya-jawab { scroll-margin-top: 5.5rem; }`.
- Tipografi editorial: H1 besar, tracking rapat, line-height rendah; body 16–18 px; label kecil untuk eyebrow. Palet ketat dari spec; radius kartu 16–24 px; hindari bayangan berat dan gradien besar.
- Kartu bergaya permukaan putih dengan border `--landing-line`; tombol utama emerald dengan teks terang; tombol krem pada blok penutup; pil kanal/status memakai radius penuh dan ukuran kecil. `.landing-highlight` memakai warna emerald dan posisi relatif untuk garis bawah SVG.
- Pratinjau: panel putih berlapis dengan border, header jendela/filter, grid metrik, grafik SVG responsif, daftar produk; posisikan `.landing-float-products` dan `.landing-float-stock` secara absolut hanya pada `min-width: 768px` atau lebih; di bawahnya `position: static` dan tetap di dalam panel. Pastikan dekorasi tidak pernah membuat lebar melebihi viewport.
- Semua tautan, tombol, dan `summary` memiliki `:focus-visible` dengan outline emerald 2 px dan offset. `summary` memiliki target sentuh memadai dan kursor pointer. Jangan menyembunyikan konten informatif pada mode CSS apa pun.

- [ ] **Step 5: Jalankan test landing**

Run: `php artisan test --filter=LandingPageTest`

Expected: 4 test PASS.

- [ ] **Step 6: Build dan periksa hasil statis**

Run: `npm run build`

Expected: build sukses tanpa error. Perbaiki masalah layout statis yang terlihat sebelum menambah motion.

- [ ] **Step 7: Commit task 2**

```powershell
git add resources/views/welcome.blade.php resources/css/app.css tests/Feature/LandingPageTest.php
git commit -m "feat: build NiagaKu landing page"
```

---

### Task 3: Motion CSS, polish interaksi, dan verifikasi browser

**Files:**
- Modify: `resources/css/app.css`

**Interfaces:**
- Consumes: hook `.landing-enter`, `.landing-reveal`, `.landing-float`, `.landing-float--late`, `.landing-chart-line`, `.landing-float-products`, `.landing-float-stock` dari markup Task 2.
- Produces: animasi yang hanya aktif pada `prefers-reduced-motion: no-preference`, scroll-driven reveal dengan fallback terlihat, focus/hover polish, dan reduced-motion yang mematikan semua gerak.

- [ ] **Step 1: Tambah motion dan polish di bawah `.landing-page`**

Tambahkan aturan CSS dengan baseline konten selalu terlihat (jangan pernah menaruh `opacity: 0` di luar animasi):

- Di dalam `@media (prefers-reduced-motion: no-preference)`:
  - `.landing-enter` memakai keyframes fade + `translateY(14px)` selama sekitar `650ms` dengan easing keluar dan `both`; elemen berurutan diberi delay bertingkat 80 ms (elemen pertama 0 ms, berikutnya 80/160/240/320 ms). Hanya `transform` dan `opacity`.
  - `.landing-float` bergerak vertikal halus sekitar `translateY(-5px)` dalam 7 detik, `ease-in-out infinite alternate`, tanpa rotasi; `.landing-float--late` memakai delay negatif agar tidak serempak.
- Untuk reveal dan garis grafik, tetap hanya di dalam `@media (prefers-reduced-motion: no-preference)` dan `@supports (animation-timeline: view())`:
  - `.landing-reveal` dianimasikan dengan `animation-timeline: view(); animation-range: entry 0% cover 30%;` dari opacity 0 + `translateY(16px)` ke keadaan akhir. Deklarasikan `animation-timeline` setelah shorthand `animation` agar timeline tidak di-reset.
  - `.landing-chart-line` menganimasikan `stroke-dashoffset` dari `1` ke `0` dengan `animation-timeline: view(); animation-range: entry 10% cover 45%;`. Tanpa dukungan timeline atau `pathLength`, garis tetap tampil penuh karena baseline `stroke-dashoffset: 0`.
  - Di luar `@supports`, jangan menetapkan opacity awal atau dashoffset tersembunyi.
- Hover hanya di dalam `@media (hover: hover) and (pointer: fine)` dan `prefers-reduced-motion: no-preference`: kartu terangkat 2 px dan warna border berubah halus; transisi hanya `transform` dan `border-color`; jangan mengubah ukuran layout.
- Di dalam `@media (prefers-reduced-motion: reduce)`: matikan semua animasi dan transisi pada `.landing-page`, `.landing-page *`, serta pseudo-elemennya (`animation: none !important; transition: none !important;`), dan pastikan konten berada di keadaan akhir yang terlihat.

- [ ] **Step 2: Build aset**

Run: `npm run build`

Expected: build sukses dan kelas motion ada di CSS hasil build.

- [ ] **Step 3: Jalankan server untuk pemeriksaan browser**

Jalankan di terminal terpisah: `php artisan serve --host=127.0.0.1 --port=8000`

Buka `http://127.0.0.1:8000` dengan browser automation yang tersedia (Playwright atau Chrome DevTools MCP).

- [ ] **Step 4: Verifikasi visual dan aksesibilitas di browser**

Periksa dan perbaiki jika gagal:

- Lebar `1440px`: hero dua kolom, pratinjau di kanan dengan dua elemen mengambang tidak menutupi metrik penting, bento 7/5 lalu 4/4/4, langkah kerja tiga kolom, semua section reveal tampil saat digulir, garis grafik tergambar. Tidak ada scroll horizontal.
- Lebar `768px`: hero satu kolom, bento dua kolom dengan kartu terakhir selebar grid, tidak ada elemen terpotong atau scroll horizontal.
- Lebar `360px` (dan cek `320px` bila memungkinkan): header hanya wordmark dan `Masuk`; hero, CTA, bento, langkah, FAQ, dan footer bertumpuk rapi; elemen mengambang berada di dalam panel; tidak ada scroll horizontal dan teks tidak terpotong.
- Keyboard: Tab menampilkan focus ring pada tautan header, CTA hero, summary FAQ, dan CTA akhir; Enter/Space membuka dan menutup `<details>`; tautan anchor mendarat dengan judul tidak tertutup header sticky; tautan lewati memindahkan fokus ke konten utama. Tidak ada overlay/menu yang membutuhkan JavaScript.
- Reduced motion: aktifkan emulasi `prefers-reduced-motion: reduce` lalu reload. Semua konten langsung terlihat, tidak ada elemen mengambang atau garis yang "menggambar", dan tidak ada animasi aktif.
- Jaringan: halaman tidak meminta `resources/js/app.js` atau script aplikasi lain; tidak ada error console; font Instrument Sans termuat dengan fallback sistem yang wajar. Muat ulang dengan JavaScript dinonaktifkan bila tool mendukung, dan pastikan konten yang sama tetap tampil.
- Lighthouse (bila tersedia): jalankan audit aksesibilitas dan best practices; perbaiki audit gagal yang relevan (kontras, landmark, urutan heading, ukuran target sentuh, error console). Jangan mengejar skor dengan mengorbankan desain.
- Catat temuan yang tidak bisa diverifikasi karena keterbatasan tool; jangan mengklaim lulus untuk pemeriksaan yang tidak dijalankan.

- [ ] **Step 5: Jalankan verifikasi akhir**

Run: `php artisan test`

Expected: seluruh test suite PASS.

Run: `vendor\bin\pint --test`

Expected: tidak ada pelanggaran format. Jika gagal, jalankan `vendor\bin\pint` pada file PHP yang disentuh lalu ulangi `php artisan test`.

Run: `npm run build`

Expected: build sukses.

Run: `git status --short`

Expected: hanya `routes/web.php`, `resources/views/welcome.blade.php`, `resources/css/app.css`, `tests/Feature/LandingPageTest.php`, dan dokumen spec/plan yang berubah. Jangan stage artefak QA seperti `.playwright-mcp/`, screenshot, atau file sementara.

- [ ] **Step 6: Commit task 3**

```powershell
git add resources/css/app.css
git commit -m "feat: add landing page motion and interaction polish"
```

---

## Catatan penyelesaian

- Jangan commit `.playwright-mcp/`, `.agents/`, `skills-lock.json`, `AGENTS.md`, `.env`, `database.sqlite`, aset build, atau cache.
- Jangan menambah dependency, JavaScript, gambar, logo kanal, atau route `/katalog`.
- Jika browser automation tidak tersedia di lingkungan eksekusi, selesaikan implementasi dan test otomatis, lalu laporkan pemeriksaan browser yang belum dijalankan sebelum mengklaim QA visual selesai.
