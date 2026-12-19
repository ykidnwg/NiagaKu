# 05 — Spesifikasi API NiagaKu

> §1–§9 adalah **Fase 1 (MVP)** sesuai FR-01 s.d. FR-12 dan tetap berlaku. **§10 dst. adalah Fase 2 "NiagaKu Pro"**: payment gateway, pengiriman/resi, multi-tenant SaaS, aplikasi mobile native, akuntansi double-entry, dan sinkronisasi marketplace. Provider yang disebut (Midtrans/Xendit, Biteship/RajaOngkir/KiriminAja, Shopee Open Platform/Tokopedia/TikTok Shop) adalah **usulan/asumsi, belum terhubung**, dan memerlukan akun serta persetujuan pemilik bisnis.

## 1. Pendekatan

NiagaKu adalah satu aplikasi Next.js. Mutasi form (produk, transaksi, login) dikerjakan lewat **Server Actions**, sedangkan operasi yang berbentuk berkas/data terpisah (impor CSV, data grafik) lewat **Route Handlers** di `/api/...`. Dokumen ini menspesifikasikan keduanya dengan kontrak yang sama, supaya perilaku sistem jelas dan bisa diuji, apa pun jalur teknisnya. Di Fase 2, API publik untuk web dan mobile dipisahkan sebagai API berversi `/api/v1/...` (§10.1); endpoint Fase 1 di `/api/...` dipertahankan selama masa transisi lalu diarahkan ke `/api/v1/...`.

Aturan umum:

- Semua endpoint dashboard wajib sesi login (web) atau token akses (mobile, Fase 2). Tanpa keduanya: `401`. Pengecualian hanya webhook publik Fase 2, yang tidak memakai sesi user melainkan verifikasi signature provider (§10.9).
- `storeId` selalu diambil dari sesi server, tidak pernah dari body/query klien. Di Fase 2 aturan yang sama berlaku untuk `tenantId`: konteks tenant diturunkan dari sesi/token dan keanggotaan user, bukan dari klaim klien.
- Uang dalam integer Rupiah. Tanggal format `YYYY-MM-DD`.
- Error validasi dikembalikan per field agar form bisa menampilkan pesan di bawah input yang salah.
- Respons sukses memakai bentuk `{ "data": ... }`, error memakai `{ "error": { "code": "...", "message": "...", "fields": { ... } } }`.

## 2. Kode error standar

| HTTP | code | Arti |
|---|---|---|
| 400 | `VALIDATION_ERROR` | Input tidak valid, lihat `fields` |
| 401 | `UNAUTHORIZED` | Belum login / sesi berakhir |
| 402 | `PAYMENT_REQUIRED` | Fase 2: fitur di luar paket/langganan tenant tidak aktif |
| 403 | `FORBIDDEN` | Login tapi tidak berhak; jarang di Fase 1 satu toko, umum di Fase 2 (peran tenant, paket) |
| 404 | `NOT_FOUND` | Data tidak ada atau bukan milik toko ini |
| 409 | `CONFLICT` | Duplikat, mis. transaksi impor yang sama; Fase 2 juga untuk `Idempotency-Key` yang dipakai ulang dengan body berbeda |
| 422 | `UNPROCESSABLE` | Berkas CSV formatnya tidak dikenali |
| 429 | `RATE_LIMITED` | Fase 2: terlalu banyak request (terutama auth, checkout, sync manual) |
| 500 | `INTERNAL_ERROR` | Kesalahan server, pesan generik ke klien |
| 502 | `PROVIDER_ERROR` | Fase 2: provider eksternal (payment/kirim/marketplace) menolak atau mengembalikan error |
| 503 | `PROVIDER_UNAVAILABLE` | Fase 2: provider eksternal tidak terjangkau/timeout; aman dicoba lagi dengan `Idempotency-Key` yang sama |

Contoh error validasi:

```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Periksa kembali isian form.",
    "fields": {
      "price": "Harga tidak boleh negatif.",
      "stock": "Stok harus berupa angka."
    }
  }
}
```

## 3. Auth (FR-01)

### POST /api/auth/login (atau Server Action login)

Request:

```json
{ "email": "penjual@contoh.id", "password": "kata-sandi" }
```

Respons sukses `200`:

```json
{ "data": { "user": { "id": "uuid", "name": "Nama Penjual", "email": "penjual@contoh.id" }, "store": { "id": "uuid", "name": "Nama Toko" } } }
```

Sesi disimpan sebagai cookie httpOnly. Kata sandi salah → `401` dengan pesan generik "Email atau kata sandi salah."

### POST /api/auth/logout

Menghapus sesi. Respons `200 { "data": { "ok": true } }`.

### GET /api/auth/me

Mengembalikan user dan store dari sesi, atau `401` bila belum login. Dipakai layout dashboard untuk menampilkan nama toko.

## 4. Produk (FR-02, FR-10, FR-11)

### GET /api/products?search=&lowStock=&page=&perPage=

- `search`: kata kunci nama produk (FR-11).
- `lowStock=true`: hanya produk stok menipis (FR-10).
- Hanya produk aktif dan belum terhapus milik toko ini.

Respons:

```json
{
  "data": [
    { "id": "uuid", "name": "Parfum A", "category": "Parfum", "price": 85000, "stock": 3, "minStock": 5, "isLowStock": true, "isActive": true }
  ],
  "meta": { "page": 1, "perPage": 20, "total": 1 }
}
```

### POST /api/products

```json
{ "name": "Parfum A", "category": "Parfum", "price": 85000, "stock": 20, "minStock": 5 }
```

Validasi: name wajib (maks 150), price integer ≥ 0, stock integer ≥ 0, minStock integer ≥ 0. Respons `201` berisi produk tersimpan.

### GET /api/products/:id

Detail satu produk. Bukan milik toko ini → `404`.

### PATCH /api/products/:id

Ubah sebagian field produk. Aturan validasi sama dengan POST.

### DELETE /api/products/:id

Soft delete. Respons `200 { "data": { "ok": true } }`. Riwayat transaksi produk tetap ada.

## 5. Transaksi (FR-03, FR-04, FR-08, FR-11)

### GET /api/transactions?from=&to=&channelId=&search=&page=&perPage=

- `from`, `to`: rentang tanggal inklusif.
- `channelId`: filter kanal (FR-08).
- `search`: nama produk atau keterangan (FR-11).

Respons:

```json
{
  "data": [
    {
      "id": "uuid",
      "transactionDate": "2026-12-18",
      "channel": { "id": "uuid", "code": "shopee", "name": "Shopee" },
      "items": [ { "productId": "uuid", "productName": "Parfum A", "quantity": 2, "unitPrice": 85000, "subtotal": 170000 } ],
      "totalAmount": 170000,
      "note": null,
      "source": "manual"
    }
  ],
  "meta": { "page": 1, "perPage": 20, "total": 1 }
}
```

`source` bernilai `manual` atau `import`, diturunkan dari ada/tidaknya `import_id`.

### POST /api/transactions

Form manual MVP mengirim satu item; kontrak mendukung banyak item:

```json
{
  "transactionDate": "2026-12-18",
  "channelId": "uuid-kanal-shopee",
  "note": "Pesanan via chat",
  "items": [ { "productId": "uuid", "quantity": 2, "unitPrice": 85000 } ]
}
```

Perilaku server:

1. Validasi: tanggal valid dan tidak masa depan (asumsi), channel milik toko ini, tiap produk milik toko ini dan aktif, quantity > 0, unitPrice ≥ 0.
2. Hitung subtotal dan total di server; abaikan total dari klien bila dikirim.
3. Kurangi stok tiap produk dalam transaksi database yang sama. Stok tidak cukup → `400 VALIDATION_ERROR` pada field quantity, tidak ada data tersimpan sebagian.
4. Respons `201` berisi transaksi lengkap.

### PATCH /api/transactions/:id

Mengubah tanggal, kanal, keterangan, dan item. Selisih stok disesuaikan: stok lama dikembalikan, stok baru dikurangi, dalam satu transaksi database.

### DELETE /api/transactions/:id

Menghapus transaksi dan mengembalikan stok item-itemnya. Respons `200`.

## 6. Dashboard (FR-05, FR-06, FR-07, FR-08, FR-10)

### GET /api/dashboard/summary?period=today|week|month&channelId=

Atau `from`/`to` eksplisit. Respons:

```json
{
  "data": {
    "period": { "from": "2026-12-01", "to": "2026-12-18" },
    "totalRevenue": 4250000,
    "totalTransactions": 57,
    "totalItemsSold": 83,
    "lowStockCount": 2
  }
}
```

### GET /api/dashboard/trend?period=month&channelId=

```json
{
  "data": [
    { "date": "2026-12-01", "revenue": 170000, "transactions": 3 },
    { "date": "2026-12-02", "revenue": 0, "transactions": 0 }
  ]
}
```

Tanggal tanpa transaksi tetap muncul dengan nilai 0 agar grafik tidak melompat.

### GET /api/dashboard/top-products?period=month&channelId=&limit=5

```json
{
  "data": [
    { "productId": "uuid", "productName": "Parfum A", "quantitySold": 25, "revenue": 2125000 }
  ]
}
```

### GET /api/channels

Daftar kanal toko untuk filter dan form: `[{ "id": "uuid", "code": "shopee", "name": "Shopee" }, ...]`.

## 7. Impor CSV (FR-09)

### POST /api/imports/preview (multipart/form-data)

Field: `file` (CSV), `channelId`.

Server membaca header, memetakan kolom sesuai kanal, memvalidasi tiap baris, dan menandai duplikat. **Belum menyimpan apa pun.**

Respons `200`:

```json
{
  "data": {
    "fileName": "laporan-shopee-desember.csv",
    "channelId": "uuid",
    "totalRows": 40,
    "validRows": 35,
    "duplicateRows": 3,
    "invalidRows": [
      { "row": 7, "reason": "Tanggal tidak valid: 32/13/2026" },
      { "row": 12, "reason": "Jumlah harus lebih dari 0" }
    ],
    "previewToken": "token-sementara"
  }
}
```

Format kolom tidak dikenali sama sekali → `422 UNPROCESSABLE` dengan penjelasan kolom wajib.

Kolom wajib format standar NiagaKu (template disediakan): `tanggal, nama_produk, jumlah, harga_satuan, id_pesanan (opsional), keterangan (opsional)`. Pemetaan header laporan Shopee/Tokopedia/TikTok Shop ke kolom standar ini adalah pekerjaan implementasi per kanal; nama header persisnya harus dicek dari berkas laporan asli, jangan ditebak.

### POST /api/imports (multipart/form-data atau JSON dengan previewToken)

Menjalankan impor yang sudah dipratinjau. Respons `201`:

```json
{
  "data": {
    "importId": "uuid",
    "totalRows": 40,
    "successRows": 35,
    "duplicateRows": 3,
    "failedRows": 2
  }
}
```

### GET /api/imports

Riwayat impor toko ini, terbaru dulu: waktu, kanal, nama berkas, jumlah berhasil/duplikat/gagal.

## 8. Katalog publik (FR-12)

Katalog adalah halaman publik dari fondasi IMAH WANGI, bukan API dashboard. Kontrak datanya sederhana: daftar produk aktif toko (nama, harga, kategori, stok tersedia/tidak) dan nomor WhatsApp toko untuk tautan pesan. Tidak ada endpoint tulis publik. Produk stok 0 ditampilkan sebagai habis atau disembunyikan (keputusan UI, lihat 06-UI-UX.md).

## 9. Pemetaan endpoint ke FR

| Endpoint / aksi | FR |
|---|---|
| POST login, POST logout, GET me | FR-01 |
| GET/POST/PATCH/DELETE products | FR-02 |
| POST transactions | FR-03 |
| PATCH/DELETE transactions | FR-04 |
| GET dashboard/summary | FR-05 |
| GET dashboard/trend | FR-06 |
| GET dashboard/top-products | FR-07 |
| Parameter channelId di transaksi & dashboard | FR-08 |
| POST imports/preview, POST imports, GET imports | FR-09 |
| GET products?lowStock=true, lowStockCount | FR-10 |
| Parameter search di products & transactions | FR-11 |
| Halaman katalog publik | FR-12 |

## 10. Fase 2 — NiagaKu Pro

### 10.1 Aturan umum Fase 2

- Semua endpoint Fase 2 berada di `/api/v1/...` dan dipakai bersama oleh web dan aplikasi mobile native (usulan React Native/Expo). Endpoint Fase 1 (§3–§8) tetap berjalan selama transisi; padanannya di `/api/v1` mengikuti kontrak yang sama.
- **Autentikasi:** web memakai sesi cookie httpOnly seperti Fase 1; mobile memakai header `Authorization: Bearer <access-token>` (§10.2). Keduanya menghasilkan konteks yang sama di server: user + tenant aktif + peran.
- **Konteks tenant** tidak pernah diambil dari body. Klien mobile/web yang tergabung di beberapa tenant mengirim header `X-Tenant-Id` untuk *memilih* workspace; server memverifikasi keanggotaan dan peran pada setiap request. Bukan anggota → `403`. Data tenant lain yang diakses lewat ID langsung → `404`.
- **Peran:** `owner` (semua, termasuk billing dan hapus tenant), `admin` (operasional + refund + koneksi marketplace), `staff` (operasional harian), `viewer` (baca saja). Endpoint di bawah menyebut peran minimumnya; melanggar → `403 FORBIDDEN`. Fitur di luar paket tenant → `402 PAYMENT_REQUIRED`.
- **Idempotency:** mutasi yang menyentuh uang/pihak luar (buat pembayaran, refund, buat resi, sync manual) wajib header `Idempotency-Key: <uuid-unik-dari-klien>`. Pengulangan dengan key dan body yang sama mengembalikan respons semula tanpa efek ganda; key sama dengan body berbeda → `409 CONFLICT`.
- Uang integer Rupiah, waktu ISO 8601 dengan zona (`2027-01-15T10:30:00+07:00`), tanggal `YYYY-MM-DD`. Bentuk respons dan error sama seperti §1–§2, ditambah kode Fase 2 di tabel §2.
- Provider payment (usulan Midtrans/Xendit), agregator kirim (usulan Biteship/RajaOngkir/KiriminAja), dan marketplace (API resmi partner Shopee Open Platform/Tokopedia/TikTok Shop) **belum terhubung**; endpoint yang bergantung padanya hanya berfungsi setelah akun, verifikasi, dan approval pemilik bisnis selesai. Selama belum, endpoint mengembalikan `503 PROVIDER_UNAVAILABLE` dengan pesan jujur, bukan data pura-pura.

### 10.2 Auth mobile & perangkat

#### POST /api/v1/auth/login

Request sama seperti §3. Respons mobile:

```json
{
  "data": {
    "accessToken": "token-akses-berumur-pendek",
    "refreshToken": "token-refresh-untuk-rotasi",
    "expiresIn": 900,
    "user": { "id": "uuid", "name": "Nama Penjual", "email": "penjual@contoh.id" },
    "tenants": [ { "id": "uuid", "name": "Toko Saya", "slug": "toko-saya", "role": "owner" } ]
  }
}
```

Web tetap menerima cookie sesi; token hanya untuk klien mobile/non-browser.

#### POST /api/v1/auth/refresh

```json
{ "refreshToken": "token-refresh-lama" }
```

Mengembalikan pasangan access + refresh token baru; refresh token lama langsung dicabut (rotasi). Token kedaluwarsa/dicabut → `401`.

#### POST /api/v1/auth/logout

Mencabut refresh token perangkat ini (body berisi `refreshToken`) dan/atau menghapus sesi cookie web.

#### POST /api/v1/devices — daftar/perbarui push token (login)

```json
{ "platform": "android", "pushToken": "token-fcm-atau-expo", "appVersion": "1.0.0" }
```

Respons `201`/`200` berisi perangkat tersimpan. Push token yang sama diperbarui, bukan digandakan.

#### DELETE /api/v1/devices/:id

Menghapus perangkat/push token milik user ini (mis. saat logout dari ponsel).

### 10.3 Onboarding tenant & anggota

#### POST /api/v1/tenants — buat tenant (login)

```json
{ "name": "Toko Saya", "slug": "toko-saya", "storeName": "Toko Saya Official" }
```

Server membuat tenant, anggota `owner` = user ini, toko pertama, bagan akun bawaan, dan langganan paket gratis. Slug terpakai → `409`. Respons `201`:

```json
{ "data": { "id": "uuid", "name": "Toko Saya", "slug": "toko-saya", "role": "owner", "plan": { "code": "free", "name": "Gratis" } } }
```

#### GET /api/v1/tenants — tenant milik user ini

Daftar tenant beserta peran user di masing-masing.

#### GET /api/v1/tenants/current — tenant aktif + paket + pemakaian batas

```json
{
  "data": {
    "id": "uuid", "name": "Toko Saya", "slug": "toko-saya", "role": "owner",
    "subscription": { "planCode": "pro", "status": "active", "currentPeriodEnd": "2027-02-01T00:00:00+07:00" },
    "usage": { "stores": 1, "members": 3, "products": 120 }
  }
}
```

#### PATCH /api/v1/tenants/current — ubah nama/slug (owner/admin)

#### GET /api/v1/tenant-members — daftar anggota (semua peran)

#### POST /api/v1/tenant-members/invite — undang anggota (owner/admin)

```json
{ "email": "staf@contoh.id", "role": "staff" }
```

#### PATCH /api/v1/tenant-members/:id — ubah peran (owner; admin tidak bisa mengubah owner)

#### DELETE /api/v1/tenant-members/:id — keluarkan anggota (owner/admin)

Owner terakhir tidak boleh dikeluarkan/diturunkan → `409`.

### 10.4 Paket, langganan, dan billing SaaS

#### GET /api/v1/plans — katalog paket aktif (publik/login)

```json
{
  "data": [
    { "code": "free", "name": "Gratis", "priceMonthly": 0, "features": { "maxStores": 1, "maxMembers": 1, "accounting": false, "marketplaceSync": false } },
    { "code": "pro", "name": "NiagaKu Pro", "priceMonthly": 99000, "features": { "maxStores": 3, "maxMembers": 5, "accounting": true, "marketplaceSync": true } }
  ]
}
```

Harga dan isi paket di contoh ini ilustrasi; keputusan bisnis final belum ditetapkan.

#### POST /api/v1/subscriptions — pilih/naik paket (owner)

```json
{ "planCode": "pro", "billingCycle": "monthly" }
```

Server membuat/memperbarui langganan dan menerbitkan `invoice`. Respons `201` berisi langganan + invoice yang harus dibayar; fitur Pro aktif setelah invoice lunas (webhook payment), kecuali masa trial yang memang diberikan.

#### POST /api/v1/subscriptions/cancel — berhenti di akhir periode (owner)

#### GET /api/v1/invoices — daftar invoice tenant (owner/admin)

#### GET /api/v1/invoices/:id — detail invoice

#### POST /api/v1/invoices/:id/pay — bayar invoice (owner/admin, Idempotency-Key wajib)

Membuat pembayaran purpose `subscription` lewat adapter payment; respons sama seperti pembayaran checkout di §10.5.

### 10.5 Checkout, pembayaran, status, refund

Alur: pembeli checkout di katalog tenant → server membuat `order` + `payment` → pembeli membayar di halaman provider → webhook terverifikasi menandai lunas → pesanan tercatat sebagai transaksi penjualan + jurnal. Status tidak pernah ditentukan dari redirect browser pembeli.

#### POST /api/v1/checkout — buat pesanan + pembayaran (publik katalog tenant)

Tenant ditentukan dari slug katalog di URL/host, bukan body. Header `Idempotency-Key` wajib.

```json
{
  "customer": { "name": "Pembeli", "phone": "081200000000", "address": "Jl. Contoh No. 1, Bogor" },
  "items": [ { "productId": "uuid", "quantity": 2 } ],
  "shipping": { "courier": "jne", "service": "reguler", "destinationAreaId": "kode-area-provider" },
  "paymentMethod": "qris"
}
```

Harga, ongkir, dan total dihitung server; total dari klien diabaikan. Respons `201`:

```json
{
  "data": {
    "order": { "id": "uuid", "orderNumber": "ORD-2027-0001", "totalAmount": 185000, "status": "pending_payment" },
    "payment": {
      "id": "uuid", "provider": "midtrans", "method": "qris", "amount": 185000,
      "status": "pending", "checkoutUrl": "https://contoh-provider.invalid/bayar/xyz",
      "expiresAt": "2027-01-15T11:30:00+07:00"
    }
  }
}
```

`provider`/`checkoutUrl` di contoh adalah ilustrasi usulan, bukan koneksi nyata.

#### GET /api/v1/orders — daftar pesanan tenant (staff ke atas)

Filter `status`, `from`, `to`, pencarian nomor/nama pembeli; pagination seperti Fase 1.

#### GET /api/v1/orders/:id — detail pesanan + pembayaran + pengiriman

Untuk pembeli, status pesanan dapat dicek lewat tautan bertoken dari katalog (token acak per pesanan), tanpa membuka data tenant lain.

#### GET /api/v1/payments — daftar pembayaran tenant (admin ke atas)

Filter `purpose`, `status`, rentang tanggal.

#### GET /api/v1/payments/:id — detail + status terakhir

Bila status masih `pending` dan sudah lama, server boleh mengecek ulang ke provider (server-to-server) sebelum menjawab; jawaban tetap status ternormalisasi kita.

#### POST /api/v1/payments/:id/refund — refund (owner/admin, Idempotency-Key wajib)

```json
{ "amount": 185000, "reason": "Pesanan dibatalkan pembeli" }
```

Refund sebagian diperbolehkan bila provider mendukung; nominal tidak boleh melebihi pembayaran. Respons `202` bila provider memproses async, status akhir mengikuti webhook/pengecekan provider. Refund memicu jurnal pembalik dan penyesuaian stok sesuai kebijakan pesanan.

### 10.6 Ongkir, resi, pelacakan

#### POST /api/v1/shipping/rates — cek ongkir (login; untuk checkout publik lewat endpoint checkout)

```json
{
  "originAreaId": "kode-area-toko",
  "destinationAreaId": "kode-area-pembeli",
  "weightGrams": 1000,
  "couriers": ["jne", "sicepat", "anteraja"]
}
```

Respons:

```json
{
  "data": [
    { "courier": "jne", "service": "reguler", "description": "Reguler 2-3 hari", "cost": 15000, "estimatedDays": "2-3" }
  ]
}
```

Kode area mengikuti agregator yang dipilih (usulan Biteship/RajaOngkir/KiriminAja); format persisnya mengikuti dokumentasi provider saat implementasi.

#### POST /api/v1/shipments — buat resi/booking (staff ke atas, Idempotency-Key wajib)

```json
{
  "orderId": "uuid",
  "courier": "jne",
  "service": "reguler",
  "weightGrams": 1000,
  "destination": { "name": "Pembeli", "phone": "081200000000", "address": "Jl. Contoh No. 1, Bogor", "postalCode": "16100", "areaId": "kode-area-provider" }
}
```

Respons `201`:

```json
{
  "data": {
    "id": "uuid", "provider": "biteship", "courier": "jne", "service": "reguler",
    "trackingNumber": "CONTOHRESI123", "shippingCost": 15000, "status": "created",
    "labelUrl": "https://contoh-provider.invalid/label/xyz"
  }
}
```

Nomor resi dan URL contoh adalah ilustrasi. Pembuatan resi dapat memotong saldo agregator; kegagalan saldo/provider → `502 PROVIDER_ERROR` dengan pesan yang bisa ditindaklanjuti tenant.

#### GET /api/v1/shipments — daftar pengiriman tenant

#### GET /api/v1/shipments/:id — detail + riwayat event

#### GET /api/v1/shipments/:id/track — lacak (status terakhir + event urut waktu)

Server mengembalikan event tersimpan; penyegaran dari provider dilakukan lewat webhook/polling terjadwal, bukan memanggil provider di setiap request lacak, agar tidak kena rate limit.

### 10.7 Koneksi marketplace & sinkronisasi

Hanya API resmi partner (Shopee Open Platform, Tokopedia Open API partner, TikTok Shop Open Platform). Tidak ada endpoint untuk login memakai kata sandi marketplace, dan tidak ada scraping. Endpoint ini berfungsi setelah aplikasi developer/partner disetujui platform dan penjual memberi izin OAuth untuk tokonya.

#### GET /api/v1/marketplace/connections — daftar koneksi tenant (admin ke atas)

Token tidak pernah ikut dalam respons:

```json
{
  "data": [
    {
      "id": "uuid", "platform": "shopee", "storeId": "uuid",
      "externalShopName": "Toko Saya Official", "status": "active",
      "lastSyncedAt": "2027-01-15T10:00:00+07:00", "tokenExpiresAt": "2027-01-16T10:00:00+07:00"
    }
  ]
}
```

#### POST /api/v1/marketplace/connections/:platform/authorize — mulai OAuth (owner/admin)

```json
{ "storeId": "uuid" }
```

Respons berisi `authorizationUrl` resmi platform; browser diarahkan ke sana. Parameter `state` acak sekali pakai mengikat alur ini ke tenant/sesi yang memulai (anti-CSRF).

#### GET /api/v1/marketplace/oauth/callback?platform=&code=&state= — callback OAuth

Dipanggil browser penjual setelah menyetujui izin di platform. Server memvalidasi `state`, menukar `code` menjadi token (server-to-server), menyimpan token terenkripsi, lalu mengarahkan kembali ke halaman marketplace dengan status berhasil/gagal. `code` dan token tidak pernah ditampilkan ke klien.

#### POST /api/v1/marketplace/connections/:id/sync — sync manual (admin ke atas, Idempotency-Key wajib)

```json
{ "syncType": "orders" }
```

Respons `202 Accepted` berisi `syncLogId`; pekerjaan berjalan di queue. Sync manual dibatasi rate limit per koneksi agar tidak menabrak batas API platform.

#### GET /api/v1/marketplace/connections/:id/sync-logs — riwayat & status sync

```json
{
  "data": [
    {
      "id": "uuid", "syncType": "orders", "trigger": "schedule", "status": "success",
      "recordsProcessed": 42, "recordsCreated": 5, "recordsUpdated": 0, "recordsFailed": 0,
      "startedAt": "2027-01-15T10:00:00+07:00", "finishedAt": "2027-01-15T10:00:20+07:00"
    }
  ]
}
```

#### DELETE /api/v1/marketplace/connections/:id — putus koneksi (owner/admin)

Menghapus token tersimpan dan menghentikan sync terjadwal; data transaksi yang sudah masuk tetap ada. Pencabutan izin di sisi platform mengikuti mekanisme platform bila tersedia.

### 10.8 Akuntansi

Semua endpoint akuntansi mensyaratkan paket yang mencakup fitur akuntansi; di luar itu `402`.

#### GET /api/v1/accounting/accounts — bagan akun tenant

#### POST /api/v1/accounting/accounts — tambah akun (admin ke atas)

```json
{ "code": "6101", "name": "Beban Iklan", "type": "expense" }
```

#### GET /api/v1/accounting/journal-entries?from=&to=&sourceType= — daftar jurnal

#### POST /api/v1/accounting/journal-entries — jurnal manual (admin ke atas)

```json
{
  "entryDate": "2027-01-15",
  "description": "Bayar iklan Januari",
  "lines": [
    { "accountCode": "6101", "debit": 300000, "credit": 0 },
    { "accountCode": "1101", "debit": 0, "credit": 300000 }
  ]
}
```

Validasi server: minimal dua baris, tiap baris tepat satu sisi terisi, total debit = total kredit; tidak seimbang → `400 VALIDATION_ERROR` dengan rincian selisih. Jurnal otomatis dari penjualan/refund/langganan dibuat sistem, bukan lewat endpoint ini.

#### POST /api/v1/accounting/journal-entries/:id/reverse — jurnal pembalik (admin ke atas)

```json
{ "entryDate": "2027-01-16", "reason": "Koreksi nominal iklan" }
```

Jurnal terposting tidak bisa diubah/dihapus; pembalikan membuat jurnal baru berlawanan dan menandai asalnya `reversed`.

#### GET /api/v1/accounting/ledger?accountCode=&from=&to= — buku besar satu akun

Baris jurnal akun tersebut urut tanggal beserta saldo berjalan.

#### GET /api/v1/accounting/reports/profit-loss?from=&to= — laba-rugi

```json
{
  "data": {
    "period": { "from": "2027-01-01", "to": "2027-01-31" },
    "revenue": [ { "accountCode": "4101", "name": "Penjualan", "amount": 12500000 } ],
    "expenses": [ { "accountCode": "5101", "name": "HPP", "amount": 7000000 }, { "accountCode": "6101", "name": "Beban Iklan", "amount": 300000 } ],
    "netProfit": 5200000
  }
}
```

#### GET /api/v1/accounting/reports/balance-sheet?asOf= — neraca

Saldo aset, kewajiban, dan ekuitas per tanggal; total aset harus sama dengan kewajiban + ekuitas (termasuk laba berjalan).

#### GET /api/v1/accounting/reports/cash-flow?from=&to= — arus kas

Mutasi akun kas/bank dikelompokkan operasional/investasi/pendanaan menurut jenis peristiwa sumbernya.

### 10.9 Webhook publik (tanpa sesi user)

Endpoint webhook **tidak memakai sesi user maupun token mobile**. Keamanannya adalah verifikasi signature provider atas raw body, sesuai 03-ARSITEKTUR.md §10.4. Respons sukses `200 { "data": { "received": true } }` dikirim segera setelah event tersimpan dan job antre; pemrosesan bisnis berjalan async di worker. Signature tidak valid → `401` dan event tidak diproses. Pengiriman ulang event yang sama → tetap `200` tanpa efek ganda (idempotency event).

| Endpoint | Pengirim | Verifikasi (mengikuti dokumentasi resmi provider) |
|---|---|---|
| `POST /api/v1/webhooks/payment` | Midtrans/Xendit (usulan) | Signature/token callback provider atas raw body |
| `POST /api/v1/webhooks/shipping` | Biteship/RajaOngkir/KiriminAja (usulan) | Signature/secret header agregator |
| `POST /api/v1/webhooks/marketplace/:platform` | Shopee/Tokopedia/TikTok Shop (bila platform menyediakan webhook) | Signature platform per dokumentasi partner |

Catatan: URL webhook harus HTTPS publik dan didaftarkan di dashboard provider masing-masing; untuk pengembangan lokal dipakai tunnel/webhook forwarder resmi atau mode sandbox provider, bukan membuka data produksi.

### 10.10 Pemetaan fitur Fase 2 ke endpoint

| Fitur Fase 2 | Endpoint utama |
|---|---|
| Multi-tenant SaaS | POST/GET `/api/v1/tenants`, `/tenants/current`, `/tenant-members/*`, header `X-Tenant-Id` |
| Paket & billing SaaS | GET `/api/v1/plans`, POST `/api/v1/subscriptions`, GET `/api/v1/invoices`, POST `/invoices/:id/pay` |
| Payment gateway | POST `/api/v1/checkout`, GET `/api/v1/payments`, POST `/payments/:id/refund`, POST `/webhooks/payment` |
| Pengiriman/resi | POST `/api/v1/shipping/rates`, POST/GET `/api/v1/shipments`, GET `/shipments/:id/track`, POST `/webhooks/shipping` |
| Sync marketplace (API resmi) | `/api/v1/marketplace/connections/*`, OAuth callback, POST `.../sync`, GET `.../sync-logs`; fallback impor CSV §7 |
| Akuntansi double-entry | `/api/v1/accounting/accounts`, `/journal-entries`, `/ledger`, `/reports/profit-loss`, `/reports/balance-sheet`, `/reports/cash-flow` |
| Mobile native | `/api/v1/*` yang sama dengan web, POST `/auth/login` (token), `/auth/refresh`, `/devices` (push token) |

Endpoint Fase 1 dan pemetaannya ke FR-01 s.d. FR-12 tetap seperti tabel §9.
