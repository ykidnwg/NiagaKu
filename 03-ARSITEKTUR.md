# 03 — Arsitektur Sistem NiagaKu

> Dokumen ini mencakup dua fase. **Fase 1 (MVP)** adalah dashboard penjualan satu toko sesuai SRS FR-01 s.d. FR-12 dan tetap utuh. **Fase 2 "NiagaKu Pro"** menambahkan enam fitur yang sebelumnya non-goals: payment gateway, pengiriman/resi, multi-tenant SaaS, aplikasi mobile native, akuntansi lengkap double-entry, dan sinkronisasi real-time marketplace. Semua nama provider di Fase 2 adalah **usulan/asumsi, belum terhubung**, dan memerlukan akun serta persetujuan atas nama pemilik bisnis (lihat §10.1 dan §10.12).

## 1. Prinsip arsitektur

1. **Satu aplikasi Next.js** untuk frontend dan backend (App Router). Untuk skala Fase 1 (satu toko, proyek mahasiswa), memisah backend terpisah hanya menambah pekerjaan deployment dan CORS tanpa manfaat nyata. Fase 2 tetap memakai satu codebase yang sama, ditambah proses worker terpisah untuk pekerjaan latar belakang (§10.5); pemisahan microservices belum diperlukan.
2. **Modular per fitur** (NFR-08): produk, transaksi, dashboard, impor, katalog. Tiap modul punya komponen, logika, dan query-nya sendiri.
3. **Server yang memegang kebenaran.** Validasi, perhitungan total, pengurangan stok, dan filter kepemilikan toko dilakukan di server. Klien hanya menampilkan dan mengirim input.
4. **TypeScript di semua lapisan** (NFR-06) supaya bentuk data produk/transaksi konsisten dari database sampai UI.

## 2. Diagram arsitektur

Diagram berikut mencakup Fase 1 dan Fase 2. Kotak berlabel "Fase 2" belum ada di MVP.

```mermaid
flowchart TD
    subgraph Klien["Klien"]
        UI[Browser laptop / ponsel: React Server + Client Components, NFR-05]
        MOB[Aplikasi mobile native Fase 2: usulan React Native / Expo]
    end
    subgraph Server["Next.js 16 App Router (satu codebase)"]
        PUB[Route publik: katalog FR-12 + checkout Fase 2]
        DASH[Route terproteksi: dashboard, produk, transaksi, impor]
        SA[Server Actions untuk mutasi form web]
        API[Route Handlers /api Fase 1 dan /api/v1 Fase 2 untuk web + mobile]
        WH[Webhook handler Fase 2: verifikasi signature, simpan raw event]
        SVC[Lapisan service: logika bisnis per modul]
        ADP[Adapter provider Fase 2: payment, shipping, marketplace]
        AUTH[Auth & sesi/token: cek login + konteks tenant/toko]
    end
    subgraph Latar["Proses latar belakang Fase 2"]
        Q[Queue: tabel jobs + worker, atau BullMQ + Redis sebagai asumsi]
        WRK[Worker: sync marketplace, proses webhook, posting jurnal, push]
    end
    DB[(PostgreSQL; SQLite hanya dev Fase 1)]
    WA[WhatsApp penjual - tautan checkout katalog]
    PAY[Payment gateway usulan: Midtrans / Xendit]
    SHIP[Agregator kirim usulan: Biteship / RajaOngkir / KiriminAja]
    MP[API resmi marketplace: Shopee Open Platform / Tokopedia / TikTok Shop]
    PUSH[Push notification: FCM / APNs via Expo]

    UI --> PUB
    UI --> DASH
    DASH --> AUTH
    UI --> SA
    UI --> API
    MOB -->|HTTPS + token akses| API
    SA --> SVC
    API --> SVC
    SVC --> DB
    PUB --> DB
    PUB --> WA
    SVC --> ADP
    ADP --> PAY
    ADP --> SHIP
    ADP --> MP
    PAY -->|webhook| WH
    SHIP -->|webhook| WH
    MP -->|webhook bila tersedia| WH
    WH --> DB
    WH --> Q
    SVC --> Q
    Q --> WRK
    WRK --> SVC
    WRK --> PUSH
```

## 3. Pembagian Server Component, Client Component, Server Action, Route Handler

Aturan praktisnya:

- **Server Component** untuk halaman yang isinya membaca data: dashboard, daftar produk, daftar transaksi. Data diambil langsung di server, HTML jadi dikirim ke browser. Ini membantu target tampil < 3 detik (NFR-01) dan mengurangi JavaScript di klien.
- **Client Component** hanya untuk bagian interaktif: form transaksi, filter periode/kanal, grafik, pencarian, unggah berkas, dialog konfirmasi. Tandai dengan `"use client"` sesempit mungkin, jangan satu halaman penuh.
- **Server Actions** untuk mutasi dari form: tambah/ubah/hapus produk, catat/ubah/hapus transaksi, login/logout. Alasannya: terintegrasi dengan form React, validasi dan revalidasi halaman (`revalidatePath`) jadi sederhana, tidak perlu menulis endpoint REST untuk tiap form.
- **Route Handlers (`/api/...`)** untuk kebutuhan yang memang berbentuk API: unggah dan pratinjau impor CSV (multipart), data grafik bila dimuat terpisah, dan sebagai kontrak yang jelas bila nanti ada klien lain. Spesifikasinya di 05-API-SPEC.md.

Catatan: Server Actions dan Route Handlers sama-sama memanggil lapisan service yang sama. Logika bisnis tidak boleh ditulis dua kali di dua tempat.

## 4. Lapisan service (logika bisnis)

Setiap modul punya service di server, misalnya:

- `productService` — CRUD produk, pencarian, daftar stok menipis.
- `transactionService` — catat/ubah/hapus transaksi, penyesuaian stok, dedup impor.
- `dashboardService` — agregasi ringkasan, tren, produk terlaris per periode/kanal.
- `importService` — parsing CSV per kanal, validasi baris, pratinjau, eksekusi impor.
- `authService` — verifikasi kredensial, sesi, konteks toko aktif.

Semua service menerima `storeId` dari sesi login sebagai parameter wajib. Tidak ada service yang mengambil data tanpa filter toko. Ini benteng utama NFR-09.

## 5. Struktur folder yang diusulkan

Menyesuaikan struktur App Router dan fondasi IMAH WANGI (`app/`, `components/`, `lib/`):

```text
app/
  (publik)/
    page.tsx                 # katalog pelanggan (FR-12), fondasi IMAH WANGI
    katalog/                 # bila katalog dipisah dari landing
  (auth)/
    login/page.tsx           # FR-01
  (dashboard)/
    layout.tsx               # shell dashboard + penjaga login
    dashboard/page.tsx       # ringkasan, grafik, terlaris (FR-05/06/07)
    produk/page.tsx          # daftar + cari produk (FR-02/11)
    produk/baru/page.tsx
    produk/[id]/ubah/page.tsx
    transaksi/page.tsx       # daftar + filter + cari (FR-04/08/11)
    transaksi/baru/page.tsx  # catat transaksi (FR-03)
    transaksi/[id]/ubah/page.tsx
    impor/page.tsx           # impor CSV (FR-09)
  api/
    impor/pratinjau/route.ts
    impor/route.ts
    dashboard/ringkasan/route.ts   # bila grafik dimuat via API
components/
  ui/                        # komponen dasar: tombol, input, tabel, dialog
  dashboard/                 # kartu ringkasan, grafik tren, daftar terlaris
  produk/                    # form produk, penanda stok menipis
  transaksi/                 # form transaksi, filter kanal/periode
  katalog/                   # komponen katalog warisan IMAH WANGI
lib/
  db.ts                      # koneksi database / klien ORM
  auth.ts                    # sesi dan konteks toko
  format.ts                  # format Rupiah, tanggal
  validasi/                  # skema validasi per modul (mis. Zod)
  services/
    productService.ts
    transactionService.ts
    dashboardService.ts
    importService.ts
  impor/
    pemetaan-kolom.ts        # pemetaan header CSV per kanal
prisma/                      # (asumsi ORM) skema + migration + seed
tests/
  unit/
  e2e/                       # Playwright, lihat 07-E2E-TEST-PLAN.md
```

Nama folder boleh disesuaikan dengan isi repo saat ini; yang penting pemisahan publik vs terproteksi dan modular per fitur tetap terjaga (NFR-08).

## 6. Keputusan teknologi dan alasannya

| Keputusan | Pilihan | Alasan | Status |
|---|---|---|---|
| Framework | Next.js 16 App Router + React 19 | Sudah jadi fondasi repo (NFR-06); server component cocok untuk dashboard baca-data | Fakta dari repo |
| Bahasa | TypeScript | Konsistensi tipe harga/jumlah/tanggal (NFR-06) | Fakta dari repo |
| Styling | Tailwind CSS 4 | Sudah dipakai repo; cepat untuk UI responsif (NFR-05) | Fakta dari repo |
| Ikon/animasi | Lucide, Framer Motion | Sudah ada di repo; animasi dipakai seperlunya, dashboard utamakan kecepatan | Fakta dari repo |
| Database | PostgreSQL untuk produksi, SQLite untuk pengembangan lokal | Relasional cocok untuk produk-transaksi; SQLite membuat dev/demo tanpa server database | **Asumsi/usulan** |
| ORM | Prisma | Skema deklaratif, migration tercatat, tipe TypeScript otomatis; umum dipakai dengan Next.js | **Asumsi/usulan** |
| Validasi | Zod | Satu skema dipakai di form dan server; pesan error per field | **Asumsi/usulan** |
| Grafik | Recharts atau komponen SVG sendiri | Tren penjualan cukup line/bar chart; pilih yang paling ringan dan mudah | **Asumsi/usulan** |
| Auth | Sesi berbasis cookie httpOnly, kata sandi di-hash (bcrypt/argon2) | Sederhana untuk satu toko di Fase 1; OAuth hanya muncul di Fase 2 untuk koneksi marketplace per toko (§10.7), bukan untuk login user | **Asumsi/usulan** |
| Pengujian e2e | Playwright | Standar untuk Next.js, bisa jalan di CI | **Asumsi/usulan** |

Kalau asumsi database/ORM tidak disetujui, alternatif realistisnya: tetap Prisma tapi SQLite saja untuk demo tugas, atau Drizzle ORM. Yang tidak disarankan: menyimpan data di file JSON/localStorage, karena melanggar NFR-02 (data hilang) dan NFR-09 (privasi).

## 7. Auth dan keamanan (FR-01, NFR-03, NFR-09)

1. **Kata sandi** disimpan sebagai hash (bcrypt atau argon2), tidak pernah teks biasa, tidak pernah dikirim balik ke klien.
2. **Sesi** memakai cookie `httpOnly`, `secure` di produksi, `sameSite=lax`, dengan masa berlaku yang wajar. Logout menghapus sesi di server, bukan cuma di browser.
3. **Penjaga route:** layout grup `(dashboard)` memeriksa sesi di server; tanpa sesi, redirect ke `/login`. Pemeriksaan tidak hanya mengandalkan middleware klien.
4. **Kepemilikan toko:** `storeId` diambil dari sesi, bukan dari body request atau URL. Setiap query produk/transaksi/impor wajib `where: { storeId }`. Mengganti ID produk di URL ke milik toko lain harus menghasilkan 404, bukan data orang lain.
5. **Validasi server selalu jalan** walaupun form di klien sudah memvalidasi. Klien bisa dimanipulasi.
6. **Impor berkas:** batasi ukuran berkas dan tipe `.csv`; jangan pernah mengeksekusi isi berkas; parsing dengan parser CSV yang benar, bukan `split(",")` manual (nama produk bisa mengandung koma).
7. **Pesan error login** generik: "Email atau kata sandi salah", tanpa membedakan mana yang salah.
8. **HTTPS** di produksi. Di Fase 1 tautan WhatsApp katalog adalah satu-satunya jalur keluar ke pihak ketiga; Fase 2 menambah panggilan keluar ke provider payment, pengiriman, dan marketplace, yang diatur di §10.3–§10.7 (kredensial di environment variable/secret manager, token per toko terenkripsi).
9. **Rahasia** (URL database, secret sesi) lewat environment variable, tidak masuk Git (NFR-07).

## 8. Kinerja dan keandalan (NFR-01, NFR-02)

- Agregasi dashboard dihitung di database (SUM, COUNT, GROUP BY), bukan menarik semua transaksi ke memori lalu menjumlah di JavaScript.
- Index pada kolom yang sering difilter: `store_id`, `transaction_date`, `channel_id` (detail di 04-DATABASE.md).
- Mutasi yang menyentuh dua tabel (transaksi + stok) dibungkus transaksi database: berhasil semua atau gagal semua.
- Data tersimpan di database server, jadi memuat ulang halaman atau sesi berakhir tidak menghilangkan data (NFR-02).
- Pagination pada daftar transaksi/produk bila data membesar; untuk MVP cukup batasi hasil per halaman.

## 9. Deployment (gambaran, asumsi)

- Pengembangan lokal: `npm run dev`, database SQLite atau PostgreSQL lokal/Docker.
- Demo/produksi sederhana: Vercel untuk aplikasi Next.js + database PostgreSQL terkelola (mis. Neon/Supabase) adalah jalur paling ringan. Ini usulan, bukan keputusan; yang penting environment variable dan migration dijalankan saat deploy.
- Repositori tetap GitHub yang sama (NFR-07), dengan branch fitur per modul dan commit kecil yang jelas.

## 10. Arsitektur Fase 2 — NiagaKu Pro

Fase 2 mengubah NiagaKu dari dashboard satu toko menjadi produk SaaS multi-tenant dengan pembayaran, pengiriman, akuntansi, mobile, dan sinkronisasi marketplace. Fase 1 tidak dibongkar: modul produk/transaksi/dashboard/impor/katalog tetap berjalan, hanya konteks kepemilikannya naik dari "satu toko" menjadi "tenant" (§10.6, migrasi data di 04-DATABASE.md §7.2).

### 10.1 Kejujuran status provider

Semua integrasi eksternal di bawah ini adalah **usulan arsitektur, belum terhubung, dan belum ada akun**. Tidak ada satu pun yang bisa diaktifkan hanya dengan menulis kode:

| Fitur | Usulan provider | Yang harus dimiliki user lebih dulu |
|---|---|---|
| Payment gateway | Midtrans atau Xendit | Akun merchant atas nama bisnis, verifikasi bisnis/KYC sesuai ketentuan provider, rekening pencairan; mode sandbox untuk pengembangan, aktivasi produksi setelah verifikasi disetujui provider |
| Pengiriman/resi | Agregator Biteship, RajaOngkir, atau KiriminAja | Akun agregator + API key; saldo/top-up bila provider mensyaratkan untuk pembuatan resi |
| Sync marketplace | API resmi partner: Shopee Open Platform, Tokopedia (Open API partner), TikTok Shop Open Platform | Pendaftaran developer/partner dan persetujuan (approval) tiap platform, lalu OAuth per toko penjual; persetujuan tidak dijamin dan bisa memakan waktu |
| Push notification | FCM (Android) / APNs (iOS), misalnya lewat Expo Push | Akun developer Google Play / Apple Developer untuk rilis aplikasi mobile |
| Queue | Tabel `background_jobs` + worker, atau BullMQ + Redis | Redis terkelola bila memilih BullMQ (asumsi, lihat §10.5) |

Dua larangan tegas untuk sync marketplace: **dilarang scraping** halaman marketplace dan dilarang memakai kredensial/kuki sesi penjual untuk mengakses data di luar API resmi. Bila approval partner belum/tidak didapat, jalur resminya tetap impor CSV Fase 1 (FR-09) sebagai fallback permanen, bukan jalan pintas.

### 10.2 Modul baru

Modul Fase 1 (produk, transaksi, dashboard, impor, katalog) tetap. Modul baru mengikuti pola yang sama: service di server, query selalu terikat konteks tenant, UI memanggil service lewat Server Action (web) atau `/api/v1` (web + mobile).

| Modul | Tanggung jawab | Service usulan |
|---|---|---|
| Tenant & billing | Onboarding tenant, anggota dan peran, paket (`plans`), langganan (`subscriptions`), invoice SaaS, penegakan batas paket (mis. jumlah toko/produk, fitur Pro) | `tenantService`, `billingService` |
| Payment | Checkout katalog dan pembayaran invoice SaaS, status pembayaran, refund; satu pintu ke adapter payment | `paymentService` |
| Shipping | Cek ongkir, buat resi/booking, lacak paket, terima update status | `shippingService` |
| Marketplace sync | Koneksi OAuth per toko, sinkronisasi pesanan/produk/stok, log sinkronisasi, fallback CSV | `marketplaceSyncService` |
| Accounting | Bagan akun, jurnal double-entry, buku besar, laporan laba-rugi/neraca/arus kas | `accountingService` |
| Mobile API | Kontrak `/api/v1` yang sama untuk web dan mobile, auth token, registrasi perangkat/push token | (lapisan API, memakai service yang sama) |
| Notifikasi | Push ke perangkat, misalnya pembayaran masuk, resi berubah status, sync gagal | `notificationService` |

Struktur folder tambahan (melengkapi §5):

```text
app/
  (dashboard)/
    pengaturan/tim/page.tsx        # anggota tenant & peran
    langganan/page.tsx             # paket, invoice SaaS
    pembayaran/page.tsx            # daftar pembayaran & refund
    pengiriman/page.tsx            # resi & pelacakan
    marketplace/page.tsx           # koneksi toko & status sync
    akuntansi/                     # jurnal, buku besar, laporan
  api/
    v1/                            # API berversi web + mobile (05-API-SPEC.md §10)
    webhooks/
      payment/route.ts             # webhook payment gateway
      shipping/route.ts            # webhook agregator kirim
      marketplace/[platform]/route.ts
lib/
  tenant.ts                        # resolusi konteks tenant + query guard
  crypto.ts                        # enkripsi token marketplace (§10.7)
  adapters/
    payment/                       # interface + implementasi per provider
    shipping/
    marketplace/
  services/
    tenantService.ts
    billingService.ts
    paymentService.ts
    shippingService.ts
    marketplaceSyncService.ts
    accountingService.ts
    notificationService.ts
  jobs/                            # definisi job + handler worker
worker/
  index.ts                         # proses worker terpisah dari web
```

### 10.3 Adapter pattern per provider

Kode bisnis tidak boleh memanggil SDK/REST provider secara langsung. Setiap kategori integrasi punya interface internal, dan tiap provider adalah implementasi di baliknya, supaya ganti provider (mis. Midtrans → Xendit) berarti menulis adapter baru, bukan mengubah checkout.

```ts
// lib/adapters/payment/types.ts (gambaran kontrak, bukan kode final)
interface PaymentAdapter {
  createPayment(input: {
    externalId: string;        // ID kita, unik, basis idempotency
    amount: number;            // integer Rupiah
    method?: string;           // mis. qris, va, ewallet — tergantung provider
    customer: { name: string; email?: string; phone?: string };
    expiresAt?: Date;
  }): Promise<{ providerRef: string; checkoutUrl?: string; vaNumber?: string; status: PaymentStatus }>;
  getStatus(providerRef: string): Promise<PaymentStatus>;
  refund(providerRef: string, amount: number, reason: string): Promise<{ providerRef: string; status: string }>;
  verifyWebhook(headers: Headers, rawBody: string): boolean;
  parseWebhook(rawBody: string): { providerEventId: string; providerRef: string; status: PaymentStatus; amount: number };
}
```

Pola yang sama untuk `ShippingAdapter` (`getRates`, `createShipment`, `track`, `verifyWebhook`, `parseWebhook`) dan `MarketplaceAdapter` per platform (`getAuthUrl`, `exchangeCode`, `refreshToken`, `listOrders`, `listProducts`, `updateStock`). Aturan mainnya:

- Status internal dinormalisasi ke enum kita (`pending`, `paid`, `expired`, `failed`, `refunded` untuk payment; `created`, `picked_up`, `in_transit`, `delivered`, `returned`, `cancelled` untuk shipping). Status mentah provider tetap disimpan untuk audit.
- Error provider diterjemahkan ke error internal (`PROVIDER_ERROR` / `PROVIDER_UNAVAILABLE`, lihat 05-API-SPEC.md §2), tidak membocorkan pesan mentah provider ke klien.
- Kredensial provider (server key, API key) hanya di environment variable/secret manager server. Key publik/sandbox dan produksi dipisah; sandbox tidak pernah menyentuh data produksi.
- Adapter dipilih lewat konfigurasi per tenant bila kelak tiap tenant memakai akun merchant sendiri; untuk awal, satu akun merchant platform (model SaaS) lebih sederhana, dan keputusan ini harus dicatat sebelum go-live karena berdampak ke pencairan dana dan kepatuhan.

### 10.4 Webhook handler

Webhook adalah sumber kebenaran status pembayaran/pengiriman, bukan halaman "terima kasih" di browser. Alur handler untuk semua provider:

1. **Terima raw body apa adanya.** Verifikasi signature memakai raw body persis seperti diterima (jangan parse lalu stringify ulang — urutan key bisa berubah dan signature gagal). Cara verifikasi mengikuti dokumentasi provider: misalnya Midtrans memakai `signature_key` = SHA-512 dari `order_id + status_code + gross_amount + server_key`; Xendit memakai header token callback. Detail persisnya wajib dicek ke dokumentasi resmi saat implementasi.
2. **Signature tidak valid → tolak** (`401`), catat percobaan di audit log, jangan proses apa pun.
3. **Simpan raw event dulu** ke tabel event (`payment_webhooks` / `shipment_events` / event marketplace) beserta header relevan dan waktu terima, sebelum logika bisnis jalan. Ini bukti audit dan bahan replay bila pemrosesan gagal.
4. **Idempotency:** provider boleh mengirim event yang sama berkali-kali (retry). Kunci unik `(provider, provider_event_id)` — atau `(provider, provider_ref, status)` bila provider tidak memberi ID event — membuat pengiriman ulang tidak menggandakan efek: pembayaran tidak tercatat dua kali, jurnal tidak terposting dua kali, stok tidak berkurang dua kali.
5. **Balas cepat, proses async.** Handler hanya memverifikasi, menyimpan, memasukkan job ke queue, lalu membalas `200`. Pemrosesan (update status, posting jurnal, kirim push, buat resi otomatis) dikerjakan worker. Handler yang lambat membuat provider menganggap gagal dan mengulang pengiriman.
6. **Cek silang nominal:** jumlah pada webhook harus sama dengan jumlah yang kita buat; selisih → tandai anomali, jangan tandai lunas, masukkan ke antrean peninjauan manual.
7. **Transisi status hanya maju** mengikuti state machine (mis. `paid` tidak boleh kembali ke `pending` karena event lama datang terlambat); event yang datang di luar urutan dicatat tapi tidak mengundurkan status.
8. Endpoint webhook **tidak memakai sesi user**; keamanannya murni signature + HTTPS. Karena itu endpoint ini tidak boleh menerima perintah lain selain event provider.

### 10.5 Queue dan background job

Pekerjaan yang tidak boleh menghalangi request: sinkronisasi marketplace (bisa ribuan pesanan), pemrosesan webhook, posting jurnal dari transaksi, pengiriman push, refresh token marketplace sebelum kedaluwarsa, dan penagihan langganan berkala.

Usulan bertahap (asumsi, pilih saat implementasi):

- **Tahap awal: tabel `background_jobs` di PostgreSQL + proses worker** yang mengambil job dengan `SELECT ... FOR UPDATE SKIP LOCKED`. Kelebihan: tidak ada infrastruktur baru, job ikut ter-backup bersama database, gampang diaudit. Cukup untuk skala awal SaaS.
- **Bila volume naik: BullMQ + Redis** (asumsi). Lebih matang untuk retry/backoff, job terjadwal, dan konkurensi, tapi menambah satu layanan yang harus dirawat dan di-backup. Migrasi ke sini tidak mengubah handler job, hanya mekanisme antreannya.

Aturan job yang berlaku di kedua pilihan:

- Setiap job punya `type`, `payload` (JSON, berisi ID, bukan salinan data besar), `tenant_id`, status (`pending`, `running`, `succeeded`, `failed`, `dead`), `attempts`, `run_at`, dan `idempotency_key` unik agar job yang sama tidak terdaftar dua kali.
- Handler job harus idempoten: menjalankan ulang job yang sama menghasilkan keadaan akhir yang sama.
- Retry dengan backoff eksponensial dan batas percobaan; job yang habis percobaannya masuk status `dead` dan terlihat di halaman admin/log, bukan hilang diam-diam.
- Job per tenant dibatasi konkurensinya agar satu tenant besar tidak memonopoli worker (keadilan antar-tenant).
- Worker adalah proses terpisah dari aplikasi web (entry `worker/index.ts`), memakai codebase dan service yang sama. Di deployment serverless murni (mis. Vercel) worker persisten tidak bisa jalan; pilihan hosting Fase 2 harus menyediakan proses long-running atau layanan queue terkelola (lihat §10.11).

### 10.6 Multi-tenant SaaS dan isolasi tenant

Modelnya: satu instalasi melayani banyak tenant (bisnis penjual). Satu tenant bisa punya banyak anggota (`tenant_members` dengan peran `owner`, `admin`, `staff`, `viewer`) dan satu atau lebih toko (`stores.tenant_id`). User yang sama bisa menjadi anggota beberapa tenant.

Isolasi adalah syarat keamanan utama Fase 2 — kebocoran data antar-tenant adalah kegagalan terburuk produk SaaS:

1. **`tenant_id` di semua tabel data** (existing dan baru; daftar di 04-DATABASE.md §7). Tidak ada query data tenant tanpa filter `tenant_id`.
2. **Konteks tenant diturunkan server** dari sesi/token + keanggotaan, tidak pernah dari body/query/header klien. Klien boleh *meminta* tenant aktif (mis. memilih workspace), server memverifikasi keanggotaannya setiap request.
3. **Query guard terpusat:** akses data lewat lapisan service/ORM wrapper yang otomatis menyuntikkan `tenant_id` dari konteks, sehingga lupa filter di satu query tidak langsung jadi kebocoran. Query mentah di luar guard dilarang untuk tabel tenant.
4. **Row Level Security (RLS) PostgreSQL sebagai lapis kedua** bila memakai PostgreSQL: policy `tenant_id = current_setting('app.tenant_id')` membuat database sendiri menolak baris tenant lain walau aplikasi lupa filter. Ini alasan Fase 2 praktis mensyaratkan PostgreSQL; SQLite dev Fase 1 tidak punya RLS. RLS adalah asumsi/usulan yang perlu diuji terhadap ORM yang dipilih.
5. **Resolusi tenant dari subdomain atau path:** misalnya `namatoko.niagaku.id` (subdomain, perlu wildcard DNS + sertifikat) atau `niagaku.id/t/namatoko` (path, lebih sederhana). Usulan: mulai dari path + pemilih workspace di dashboard; subdomain menyusul bila kebutuhan branding katalog tenant menuntutnya. Katalog publik tenant (pengembangan FR-12) memakai slug tenant yang unik.
6. **Batas paket ditegakkan di server** (jumlah toko, anggota, produk, fitur Pro seperti akuntansi/sync). UI menyembunyikan menu bukan penegakan; service menolak dengan `402 PAYMENT_REQUIRED`/`403`.
7. **Uji isolasi wajib:** test otomatis yang mencoba membaca/mengubah data tenant B dengan sesi tenant A untuk tiap modul, termasuk lewat ID langsung di URL dan lewat API mobile. Hasil yang benar selalu `404`/`403`, tidak pernah data.

### 10.7 Sinkronisasi marketplace (API resmi saja)

- Hanya API resmi partner: Shopee Open Platform, Tokopedia Open API (partner), TikTok Shop Open Platform. **Tidak ada scraping**, tidak ada login memakai kata sandi penjual, tidak ada kuki sesi.
- Alur koneksi: penjual menekan "Hubungkan" → diarahkan ke halaman OAuth platform → menyetujui izin → platform mengembalikan `code` ke callback kita → server menukar `code` menjadi access token + refresh token untuk toko itu. Token disimpan **terenkripsi** (AES-256-GCM dengan kunci di secret manager/KMS, bukan di database yang sama dalam teks biasa), tidak pernah dikirim ke klien, dan tidak ditulis ke log.
- Refresh token dijalankan worker sebelum kedaluwarsa; token yang dicabut/kedaluwarsa menandai koneksi `needs_reauth` dan memberi tahu tenant, bukan gagal diam-diam.
- Sinkronisasi bersifat **inkremental dan terjadwal** (polling berkala per koneksi lewat queue, ditambah webhook platform bila platform menyediakannya — "real-time" di sini berarti mendekati real-time sebatas yang API resmi izinkan, termasuk rate limit-nya). Kursor/watermark per koneksi (waktu/ID terakhir) disimpan di `marketplace_connections`; tiap run dicatat di `sync_logs`.
- Pesanan dari marketplace masuk sebagai `transactions` dengan `external_order_id` dan dedup yang sama seperti impor CSV (04-DATABASE.md §2 butir 7), sehingga sync dan CSV tidak menggandakan data. Pemetaan produk marketplace ↔ produk NiagaKu disimpan eksplisit; produk tak terpetakan masuk antrean peninjauan, tidak ditebak.
- Arah sinkronisasi awal: **tarik pesanan masuk** (read). Dorong stok/harga keluar hanya setelah pemetaan produk terbukti benar, karena kesalahan di arah ini merusak listing penjual.
- Fallback CSV (FR-09) tetap tersedia selamanya, termasuk untuk kanal yang approval-nya belum didapat.

### 10.8 Payment, shipping, akuntansi, mobile — catatan arsitektur

- **Payment:** checkout katalog dan pembayaran invoice SaaS memakai jalur yang sama (`paymentService` + adapter). Pembayaran dibuat di server dengan nominal dari server; klien hanya menerima URL checkout/VA/QR dari provider. Status final hanya dari webhook terverifikasi (§10.4) atau pengecekan status ke provider. Refund hanya oleh peran `owner`/`admin`, tercatat sebagai pembayaran negatif/refund terpisah, dan memicu jurnal pembalik.
- **Shipping:** cek ongkir boleh di-cache singkat (tarif berubah); pembuatan resi adalah mutasi berbayar di agregator sehingga wajib `Idempotency-Key` agar klik ganda tidak membuat dua resi. Status resi diperbarui dari webhook agregator dan/atau polling terjadwal untuk resi aktif.
- **Akuntansi double-entry:** setiap peristiwa keuangan (penjualan lunas, refund, biaya kirim, pembayaran langganan, penyesuaian manual) menghasilkan `journal_entries` dengan `journal_lines` yang total debit = total kredit, divalidasi di service dan constraint database. Jurnal terposting tidak diubah/dihapus; koreksi lewat jurnal pembalik. Laporan (buku besar, laba-rugi, neraca, arus kas) adalah agregasi dari jurnal, bukan tabel ringkasan terpisah yang bisa menyimpang. Pemetaan peristiwa → akun memakai bagan akun bawaan per tenant yang bisa disesuaikan.
- **Mobile native:** usulan React Native + Expo, memakai API `/api/v1` yang sama dengan web (§10.9). Aplikasi mobile tidak mengakses database/provider langsung dan tidak menyimpan rahasia provider. Rilis ke Play Store/App Store memerlukan akun developer dan peninjauan toko aplikasi; itu di luar kendali kode.

### 10.9 API berversi dan auth mobile

- Semua endpoint Fase 2 berada di `/api/v1/...`. Versi di path membuat perubahan kontrak tidak mematahkan aplikasi mobile lama yang masih terinstal di ponsel user; versi lama didukung sampai masa transisi yang diumumkan.
- Web tetap memakai sesi cookie httpOnly (§7). Mobile memakai token: login mengembalikan access token berumur pendek + refresh token berumur lebih panjang yang bisa dicabut (disimpan ter-hash di server, dirotasi tiap refresh). Token membawa konteks user; konteks tenant tetap diverifikasi keanggotaannya di server per request.
- Server Actions tetap untuk form web; logika bisnisnya sama-sama di service, jadi perilaku web dan mobile tidak bercabang.
- Rate limiting per IP/user/tenant untuk auth, checkout, dan sync manual; respons `429` dengan petunjuk coba lagi.

### 10.10 Observability dan audit log

- **Audit log** (`audit_logs`) untuk tindakan sensitif: login, perubahan peran/anggota, koneksi/putus marketplace, refund, perubahan paket, posting/pembalikan jurnal, perubahan pengaturan pembayaran. Isi: tenant, aktor, aksi, entitas, ringkasan sebelum/sesudah (tanpa rahasia), IP, waktu.
- **Log terstruktur** (JSON) dengan `request_id`, `tenant_id`, `job_id` agar satu alur webhook → job → jurnal bisa ditelusuri. Token, kata sandi, dan signature tidak pernah masuk log.
- **Metrik dan alert** minimum: webhook gagal verifikasi, job `dead`, sync gagal beruntun per koneksi, token marketplace mendekati kedaluwarsa, selisih nominal pembayaran. Alert ke pemilik operasional, bukan hanya tercatat.
- Halaman status internal sederhana: antrean job, sync terakhir per koneksi, webhook terakhir per provider — untuk menjawab "kenapa pesanan saya belum masuk" tanpa membuka database.

### 10.11 Deployment Fase 2 (gambaran, asumsi)

- Aplikasi web Next.js + proses worker + PostgreSQL terkelola; Redis hanya bila memilih BullMQ. Hosting harus mendukung proses long-running untuk worker, atau worker dipisah ke layanan lain (mis. VPS/container) sementara web tetap di platform serverless.
- Wildcard DNS + sertifikat hanya bila memakai subdomain tenant.
- Backup database terjadwal + uji restore; data keuangan dan token terenkripsi membuat backup dan kunci enkripsi harus sama-sama aman dan terpisah.
- Lingkungan sandbox provider dipisah dari produksi (key, webhook URL, dan database contoh sendiri).

### 10.12 Urutan bangun Fase 2 dan dependensi perizinan

Urutan disusun dari yang tidak bergantung pihak luar ke yang paling bergantung:

| Tahap | Isi | Bergantung pada |
|---|---|---|
| 2.0 Fondasi tenant | Migrasi `tenants`/`tenant_members`, `tenant_id` di tabel existing, query guard, peran, uji isolasi | Tidak ada pihak luar |
| 2.1 API v1 + mobile | `/api/v1`, auth token, aplikasi React Native/Expo, push token | Akun developer Play/App Store untuk rilis (bukan untuk pengembangan) |
| 2.2 Akuntansi | Bagan akun, jurnal otomatis dari transaksi Fase 1, buku besar, laporan | Tidak ada pihak luar; perlu keputusan pemetaan akun |
| 2.3 Billing SaaS | Paket, langganan, invoice (pembayaran invoice menunggu 2.4; sebelum itu aktivasi manual oleh admin) | Keputusan harga paket |
| 2.4 Payment gateway | Adapter + checkout + webhook + refund, mulai sandbox | Akun merchant Midtrans/Xendit + verifikasi bisnis untuk produksi |
| 2.5 Pengiriman | Ongkir, resi, lacak, webhook status | Akun agregator Biteship/RajaOngkir/KiriminAja + API key (+ saldo bila disyaratkan) |
| 2.6 Sync marketplace | OAuth per toko, tarik pesanan, log sync, fallback CSV tetap | Approval developer/partner Shopee/Tokopedia/TikTok Shop — **ajukan paling awal** karena di luar kendali dan bisa lama, walau bangunnya terakhir |

Catatan urutan: pengajuan approval marketplace dan verifikasi merchant sebaiknya dimulai sejak Fase 2 disetujui, sejajar dengan pembangunan 2.0–2.3, supaya izin tidak menjadi penghambat di akhir. Selama izin belum turun, fitur terkait berjalan di sandbox/simulator dan CSV, dan UI harus jujur menandai status "menunggu persetujuan provider", bukan seolah sudah terhubung.
