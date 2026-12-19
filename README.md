# Paket Perancangan NiagaKu

**NiagaKu: Web Dashboard Penjualan Marketplace untuk Pemantauan Kinerja Toko**

Paket dokumen perancangan ini disusun dari SRS yang sudah ada (FR-01 s.d. FR-12, NFR-01 s.d. NFR-10) dan fondasi repositori `github.com/ykidnwg/imah-wangi` (Next.js 16, React 19, TypeScript, Tailwind CSS 4, Framer Motion, Lucide). Tujuannya supaya pembangunan punya acuan yang jelas: apa yang dibangun, bagaimana alurnya, bagaimana datanya disimpan, dan bagaimana membuktikan fitur itu benar-benar jalan.

Pengembangan dibagi dua fase:

- **Fase 1 — MVP dashboard.** Sesuai SRS awal dan menjadi batasan proyek akademik (SRS/Bab I–II): dashboard penjualan, produk, transaksi manual, impor CSV, peringatan stok, katalog + checkout WhatsApp.
- **Fase 2 — NiagaKu Pro.** Perluasan scope atas permintaan pengguna pada 18 Desember 2026, dikerjakan setelah Fase 1 selesai dan stabil. Enam fitur yang sebelumnya non-goals sekarang masuk fase ini: payment gateway, pengiriman/resi, multi-tenant SaaS, aplikasi mobile native, akuntansi lengkap, dan sinkronisasi real-time marketplace lewat API resmi partner.

## Batasan yang berlaku di semua dokumen

- **Fase 1:** tidak ada integrasi API marketplace, payment gateway, dan fitur pengiriman. Data penjualan masuk lewat input manual dan impor berkas CSV (NFR-10), pembayaran katalog terjadi lewat WhatsApp/di luar sistem, dan aplikasi berupa web responsif.
- **Fase 2:** keenam fitur di atas dibangun bertahap dengan urutan multi-tenant → payment gateway → pengiriman/resi → akuntansi → sinkronisasi marketplace → mobile native. Pendaftaran partner marketplace dimulai sejak awal Fase 2 karena persetujuannya paling lama.
- Sinkronisasi marketplace **hanya** lewat API resmi partner (Shopee Open Platform, API partner resmi Tokopedia/TikTok Shop) dengan pendaftaran/approval developer-partner dan OAuth per toko. Scraping atau pengambilan data di luar API resmi dilarang di semua fase; impor CSV tetap menjadi cadangan.
- Semua provider Fase 2 adalah **usulan**, bukan akses yang sudah dimiliki: payment gateway usulan Midtrans/Xendit, agregator pengiriman usulan Biteship/RajaOngkir/KiriminAja, mobile usulan React Native/Expo. Setiap integrasi membutuhkan akun, verifikasi, dan persetujuan atas nama pengguna/usaha pengguna sendiri, dengan biaya provider dan waktu pengerjaan yang dibahas di 01-PRD.md bagian 10.7.
- **Fase 1:** satu akun = satu toko, bukan multi-tenant; struktur data tetap memisahkan data per toko supaya privasi terjaga (NFR-09). **Fase 2:** menjadi multi-tenant SaaS dengan isolasi data per tenant, peran owner/admin/staf, paket, dan billing langganan.
- Kanal penjualan: Shopee, Tokopedia, TikTok Shop, dan WhatsApp.
- Katalog pelanggan + checkout WhatsApp (FR-12) memakai fondasi IMAH WANGI yang sudah ada, prioritasnya di bawah inti dashboard. Checkout berbayar di dalam sistem baru ada di Fase 2.
- Tetap di luar cakupan bahkan setelah Fase 2: scraping marketplace, gudang/WMS kompleks, payroll/HR, manufaktur/MRP, nasihat/pelaporan pajak, dan marketplace publik bersama.

## Isi paket

| File | Isi |
|---|---|
| [00-LIST-FITUR.md](00-LIST-FITUR.md) | Daftar fitur per fase: Fase 1 MVP, Fase 2 NiagaKu Pro (enam fitur + sub-fitur), dan yang tetap di luar cakupan |
| [01-PRD.md](01-PRD.md) | Product Requirements Document: masalah, persona, goals/non-goals per fase, user stories + acceptance criteria Fase 1 dan Fase 2, scope per fase, metrik, risiko, konsekuensi Fase 2 |
| [02-WORKFLOW.md](02-WORKFLOW.md) | Workflow bisnis & pengguna dengan diagram Mermaid: alur Fase 1, lalu alur Fase 2 (onboarding tenant, checkout-bayar + webhook, resi/retur, OAuth marketplace + sinkronisasi, jurnal otomatis, mobile) |
| [03-ARSITEKTUR.md](03-ARSITEKTUR.md) | Arsitektur Next.js Fase 1 + Fase 2: modul, adapter provider, webhook, queue, isolasi tenant, API mobile |
| [04-DATABASE.md](04-DATABASE.md) | ERD dan skema tabel lengkap Fase 1 + Fase 2, migrasi stores ke tenants |
| [05-API-SPEC.md](05-API-SPEC.md) | Endpoint Fase 1 + Fase 2, webhook, idempotency, payload, kode error |
| [06-UI-UX.md](06-UI-UX.md) | Sitemap, halaman web + mobile Fase 1/Fase 2, wireframe, komponen, state |
| [07-E2E-TEST-PLAN.md](07-E2E-TEST-PLAN.md) | Strategi testing, skenario e2e per FR dan enam fitur Fase 2 |
| [08-ROADMAP.md](08-ROADMAP.md) | Roadmap Fase 1 + Fase 2, dependensi perizinan, backlog, definition of done |

Semua dokumen 00–08 sudah diperbarui mencakup Fase 1 dan Fase 2 secara konsisten.

### Template UI Fase 2

Template halaman Fase 2 berikut sudah ada di folder `template/` dengan gaya yang sama seperti template Fase 1 (data contoh, provider belum terhubung):

| Template | Untuk |
|---|---|
| `checkout.html` | Checkout pembeli + pembayaran payment gateway |
| `pengiriman.html` | Cek ongkir, buat resi, lacak pengiriman, retur |
| `akuntansi.html` | Bagan akun, jurnal, buku besar, laba-rugi, neraca, arus kas |
| `koneksi-marketplace.html` | Hubungkan toko via OAuth API resmi partner + status sinkronisasi |
| `langganan.html` | Paket, kuota, tagihan, dan status langganan tenant |

## Cara membaca

Urutan baca yang disarankan: List Fitur → PRD → Workflow → Arsitektur → Database → API → UI/UX → Test Plan → Roadmap.

Setiap kebutuhan Fase 1 dirujuk ke kode FR/NFR dari SRS, jadi saat pengujian atau presentasi bisa ditelusuri: fitur ini menjawab kebutuhan yang mana. Kebutuhan Fase 2 dirujuk ke user stories US-12 s.d. US-17 di PRD dan secara eksplisit berada di luar SRS awal.

## Status dokumen

- Versi: 1.2 (revisi 18 Desember 2026: enam fitur non-goals dipindah menjadi Fase 2 "NiagaKu Pro" di seluruh dokumen 00–08 dan template UI; batasan MVP Fase 1 tidak berubah)
- Hal yang masih berupa **asumsi/usulan** ditandai eksplisit di tiap dokumen, terutama pilihan database/ORM, library grafik, mekanisme auth, dan seluruh provider Fase 2. Itu keputusan yang perlu dikonfirmasi sebelum coding dimulai, bukan fakta dari SRS.
