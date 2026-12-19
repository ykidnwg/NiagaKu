# 04 — Perancangan Database NiagaKu

> Status: skema Fase 1 (§1–§6) adalah usulan perancangan yang diturunkan dari FR-01 s.d. FR-12 dan tetap utuh. **Fase 2 "NiagaKu Pro" (§7 dst.)** menambahkan tabel untuk payment gateway, pengiriman/resi, multi-tenant SaaS, aplikasi mobile native, akuntansi double-entry, dan sinkronisasi marketplace. Pilihan ORM/database (Prisma + PostgreSQL, SQLite untuk dev) adalah **asumsi** yang perlu dikonfirmasi, lihat 03-ARSITEKTUR.md; Fase 2 praktis mensyaratkan PostgreSQL (lihat §7.1). Nama tabel/kolom memakai bahasa Inggris mengikuti konvensi umum ORM; istilah di UI tetap bahasa Indonesia. Semua provider eksternal yang disebut adalah usulan/asumsi dan belum terhubung.

## 1. ERD

```mermaid
erDiagram
    USERS ||--|| STORES : "memiliki"
    STORES ||--o{ PRODUCTS : "punya"
    STORES ||--o{ CHANNELS : "punya"
    STORES ||--o{ TRANSACTIONS : "punya"
    STORES ||--o{ IMPORTS : "punya"
    CHANNELS ||--o{ TRANSACTIONS : "asal penjualan"
    TRANSACTIONS ||--|{ TRANSACTION_ITEMS : "terdiri dari"
    PRODUCTS ||--o{ TRANSACTION_ITEMS : "terjual pada"
    IMPORTS ||--o{ TRANSACTIONS : "menghasilkan"

    USERS {
        uuid id PK
        string email UK
        string password_hash
        string name
        timestamp created_at
        timestamp updated_at
    }
    STORES {
        uuid id PK
        uuid owner_id FK
        string name
        string whatsapp_number
        timestamp created_at
        timestamp updated_at
    }
    PRODUCTS {
        uuid id PK
        uuid store_id FK
        string name
        string category
        int price
        int stock
        int min_stock
        boolean is_active
        timestamp deleted_at
        timestamp created_at
        timestamp updated_at
    }
    CHANNELS {
        uuid id PK
        uuid store_id FK
        string code
        string name
        boolean is_active
    }
    TRANSACTIONS {
        uuid id PK
        uuid store_id FK
        uuid channel_id FK
        uuid import_id FK
        date transaction_date
        string external_order_id
        int total_amount
        string note
        timestamp created_at
        timestamp updated_at
    }
    TRANSACTION_ITEMS {
        uuid id PK
        uuid transaction_id FK
        uuid product_id FK
        int quantity
        int unit_price
        int subtotal
    }
    IMPORTS {
        uuid id PK
        uuid store_id FK
        uuid channel_id FK
        string file_name
        int total_rows
        int success_rows
        int duplicate_rows
        int failed_rows
        timestamp created_at
    }
```

Catatan: `stock_alerts` tidak dibuat sebagai tabel terpisah. Peringatan stok menipis (FR-10) cukup dihitung dari `products.stock <= products.min_stock` saat halaman dimuat. Tabel terpisah baru perlu bila nanti ada riwayat notifikasi; untuk MVP itu beban tanpa manfaat.

## 2. Keputusan desain penting

1. **Uang disimpan sebagai integer Rupiah** (`price`, `unit_price`, `subtotal`, `total_amount`), bukan float. Rupiah tidak memakai sen dalam praktik penjualan ini, dan integer menghindari galat pembulatan. Format "Rp1.250.000" hanya urusan tampilan.
2. **Transaksi punya item** (`transaction_items`), walaupun form manual MVP satu produk per transaksi. Alasannya: laporan CSV marketplace pada dasarnya berisi banyak produk per pesanan, dan memecah skema belakangan jauh lebih menyakitkan daripada menyiapkannya sekarang. Form manual cukup membuat satu item.
3. **Harga historis di item.** `unit_price` adalah harga saat transaksi terjadi, terpisah dari `products.price` yang bisa berubah.
4. **Soft delete produk** (`deleted_at`, `is_active`). Produk yang dihapus hilang dari daftar aktif/katalog, tapi item transaksi lama tetap menunjuk produk yang benar (FR-02 tanpa merusak FR-05/FR-07 historis).
5. **Kanal sebagai tabel**, bukan enum kaku di kode. Empat kanal awal (Shopee, Tokopedia, TikTok Shop, WhatsApp) di-seed per toko; menambah kanal baru nanti cukup tambah baris, sesuai kebutuhan teknis SRS.
6. **Satu user = satu store** untuk Fase 1/MVP (relasi 1-1). Semua tabel data membawa `store_id` agar filter privasi (NFR-09) eksplisit di setiap query. Di Fase 2 relasi ini digeneralisasi: store menjadi milik tenant, user terhubung ke tenant lewat `tenant_members` dengan peran, dan tabel existing mendapat `tenant_id` (migrasi di §7.2). Fondasi `store_id` Fase 1 membuat migrasi itu lurus, bukan bongkar ulang.
7. **Dedup impor** memakai `external_order_id` (ID pesanan dari marketplace) bila tersedia di CSV. Kombinasi uniknya `(store_id, channel_id, external_order_id)`. Bila CSV tidak punya ID pesanan, dedup memakai sidik jari baris (hash dari tanggal + produk + jumlah + harga + kanal) yang disimpan di kolom `dedupe_key`.

## 3. Skema tabel lengkap

### 3.1 `users` (FR-01)

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| email | VARCHAR(255) | UNIQUE, NOT NULL | Untuk login |
| password_hash | VARCHAR(255) | NOT NULL | Hash bcrypt/argon2, bukan teks biasa (NFR-03) |
| name | VARCHAR(100) | NOT NULL | Nama penjual |
| created_at | TIMESTAMP | NOT NULL, default now | |
| updated_at | TIMESTAMP | NOT NULL | |

### 3.2 `stores`

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| owner_id | UUID | FK → users.id, UNIQUE, NOT NULL | Fase 1: satu akun satu toko; di Fase 2 digantikan `tenant_id` + `tenant_members` (§7.2) |
| name | VARCHAR(100) | NOT NULL | Nama toko |
| whatsapp_number | VARCHAR(20) | NULL | Tujuan checkout katalog (FR-12) |
| created_at | TIMESTAMP | NOT NULL, default now | |
| updated_at | TIMESTAMP | NOT NULL | |

### 3.3 `products` (FR-02, FR-10, FR-11, FR-12)

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| store_id | UUID | FK → stores.id, NOT NULL, INDEX | Pemilik data |
| name | VARCHAR(150) | NOT NULL | Dicari oleh FR-11 |
| category | VARCHAR(80) | NULL | Kategori produk |
| price | INTEGER | NOT NULL, CHECK price >= 0 | Harga jual saat ini, Rupiah |
| stock | INTEGER | NOT NULL, default 0, CHECK stock >= 0 | Stok tercatat terpusat |
| min_stock | INTEGER | NOT NULL, default 5, CHECK min_stock >= 0 | Batas peringatan menipis (FR-10) |
| is_active | BOOLEAN | NOT NULL, default true | Tampil di katalog bila true |
| deleted_at | TIMESTAMP | NULL | Soft delete |
| created_at | TIMESTAMP | NOT NULL, default now | |
| updated_at | TIMESTAMP | NOT NULL | |

Index: `(store_id, deleted_at)`, `(store_id, name)` untuk pencarian.

### 3.4 `channels` (FR-08)

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| store_id | UUID | FK → stores.id, NOT NULL, INDEX | |
| code | VARCHAR(30) | NOT NULL | `shopee`, `tokopedia`, `tiktok_shop`, `whatsapp` |
| name | VARCHAR(50) | NOT NULL | Nama tampil |
| is_active | BOOLEAN | NOT NULL, default true | |

Constraint: UNIQUE `(store_id, code)`.

### 3.5 `transactions` (FR-03, FR-04, FR-05, FR-08, FR-09)

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| store_id | UUID | FK → stores.id, NOT NULL, INDEX | |
| channel_id | UUID | FK → channels.id, NOT NULL, INDEX | Kanal asal penjualan |
| import_id | UUID | FK → imports.id, NULL | Terisi bila dari impor CSV |
| transaction_date | DATE | NOT NULL, INDEX | Tanggal penjualan, boleh lampau |
| external_order_id | VARCHAR(100) | NULL | ID pesanan marketplace untuk dedup |
| dedupe_key | VARCHAR(64) | NULL | Hash sidik jari baris impor |
| total_amount | INTEGER | NOT NULL, CHECK total_amount >= 0 | Jumlah subtotal semua item |
| note | VARCHAR(255) | NULL | Keterangan, dicari FR-11 |
| created_at | TIMESTAMP | NOT NULL, default now | |
| updated_at | TIMESTAMP | NOT NULL | |

Constraint: UNIQUE `(store_id, channel_id, external_order_id)` untuk baris yang external_order_id-nya tidak null; UNIQUE `(store_id, dedupe_key)` untuk baris impor tanpa ID pesanan. Di PostgreSQL ini bisa memakai partial unique index; di SQLite/Prisma perlu penyesuaian, dicatat sebagai detail implementasi.
Index utama untuk dashboard: `(store_id, transaction_date)`, `(store_id, channel_id, transaction_date)`.

### 3.6 `transaction_items` (FR-03, FR-07)

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| transaction_id | UUID | FK → transactions.id, NOT NULL, INDEX, ON DELETE CASCADE | |
| product_id | UUID | FK → products.id, NOT NULL, INDEX | |
| quantity | INTEGER | NOT NULL, CHECK quantity > 0 | Unit terjual |
| unit_price | INTEGER | NOT NULL, CHECK unit_price >= 0 | Harga historis |
| subtotal | INTEGER | NOT NULL | quantity × unit_price, dihitung server |

Produk terlaris (FR-07) adalah agregasi `SUM(quantity)` per product_id pada rentang tanggal dan kanal terpilih.

### 3.7 `imports` (FR-09)

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| store_id | UUID | FK → stores.id, NOT NULL, INDEX | |
| channel_id | UUID | FK → channels.id, NOT NULL | Kanal asal berkas |
| file_name | VARCHAR(255) | NOT NULL | Nama berkas asli |
| total_rows | INTEGER | NOT NULL | Total baris data |
| success_rows | INTEGER | NOT NULL, default 0 | Berhasil disimpan |
| duplicate_rows | INTEGER | NOT NULL, default 0 | Dilewati karena duplikat |
| failed_rows | INTEGER | NOT NULL, default 0 | Gagal validasi |
| created_at | TIMESTAMP | NOT NULL, default now | Waktu impor |

## 4. Contoh skema Prisma (usulan, ringkas)

```prisma
model Product {
  id        String    @id @default(uuid())
  storeId   String    @map("store_id")
  store     Store     @relation(fields: [storeId], references: [id])
  name      String
  category  String?
  price     Int
  stock     Int       @default(0)
  minStock  Int       @default(5) @map("min_stock")
  isActive  Boolean   @default(true) @map("is_active")
  deletedAt DateTime? @map("deleted_at")
  items     TransactionItem[]
  createdAt DateTime  @default(now()) @map("created_at")
  updatedAt DateTime  @updatedAt @map("updated_at")

  @@index([storeId, deletedAt])
  @@map("products")
}

model Transaction {
  id              String   @id @default(uuid())
  storeId         String   @map("store_id")
  channelId       String   @map("channel_id")
  importId        String?  @map("import_id")
  transactionDate DateTime @map("transaction_date") @db.Date
  externalOrderId String?  @map("external_order_id")
  dedupeKey       String?  @map("dedupe_key")
  totalAmount     Int      @map("total_amount")
  note            String?
  items           TransactionItem[]
  createdAt       DateTime @default(now()) @map("created_at")
  updatedAt       DateTime @updatedAt @map("updated_at")

  @@unique([storeId, channelId, externalOrderId])
  @@index([storeId, transactionDate])
  @@map("transactions")
}
```

Model lain mengikuti tabel di bagian 3. Migration harus tercatat di Git (NFR-07), bukan mengubah database manual tanpa jejak.

## 5. Data awal (seed)

Seed untuk pengembangan dan demo:

1. Satu user penjual contoh + satu store.
2. Empat channel: Shopee, Tokopedia, TikTok Shop, WhatsApp.
3. Beberapa produk contoh (boleh memakai produk katalog IMAH WANGI yang sudah ada) dengan stok bervariasi, termasuk satu produk di bawah min_stock agar peringatan FR-10 terlihat.
4. Transaksi contoh tersebar di beberapa kanal dan tanggal dalam 30 hari terakhir, agar grafik tren dan produk terlaris punya isi saat demo.

Kata sandi akun seed hanya untuk lokal/demo dan tidak dipakai di produksi.

## 6. Query dashboard yang harus efisien

- Ringkasan (FR-05): `SUM(total_amount)`, `COUNT(*)` dari transactions dengan filter store, rentang tanggal, dan kanal opsional.
- Tren (FR-06): agregasi per hari (atau per minggu untuk periode bulanan) dari transactions.
- Terlaris (FR-07): JOIN transaction_items + transactions, `SUM(quantity)` dan `SUM(subtotal)` per produk, urut menurun, ambil 5–10 teratas.
- Stok menipis (FR-10): products aktif, belum terhapus, `stock <= min_stock`.

Semua query di atas wajib membawa filter `store_id` dari sesi.

## 7. Fase 2 — NiagaKu Pro

### 7.1 Prinsip tambahan

1. **PostgreSQL menjadi syarat praktis.** Fase 2 memakai partial unique index, `JSONB` untuk raw event/payload, `SELECT ... FOR UPDATE SKIP LOCKED` untuk queue, dan opsional Row Level Security. SQLite tetap boleh untuk dev Fase 1, tetapi skema Fase 2 dirancang dan diuji di PostgreSQL.
2. **`tenant_id` di semua tabel data tenant**, existing maupun baru, selalu `NOT NULL` dan terindeks (biasanya sebagai kolom pertama index komposit). Tabel global yang memang bukan milik tenant hanya `plans` (katalog paket) dan referensi sejenis.
3. **Uang tetap integer Rupiah** di semua tabel baru (`amount`, `price`, `total`, `debit`, `credit`), dengan `CHECK >= 0` kecuali kolom yang memang bertanda (mis. penyesuaian). Tidak ada float untuk uang, termasuk di jurnal dan pembayaran.
4. **Idempotency key unik** untuk mutasi yang menyentuh pihak luar atau uang: `payments.idempotency_key`, `shipments.idempotency_key`, `background_jobs.idempotency_key`, serta kunci unik event webhook. Klien mengirim `Idempotency-Key`; server menyimpan hasilnya dan mengembalikan hasil yang sama untuk pengulangan.
5. **Raw event disimpan apa adanya** (`JSONB`) untuk webhook payment/shipping/marketplace, terpisah dari status ternormalisasi, demi audit dan replay.
6. **Token marketplace terenkripsi** (`*_token_encrypted`), tidak pernah teks biasa, tidak pernah dikembalikan API. Kunci enkripsi berada di secret manager/KMS di luar database.
7. **Jurnal seimbang:** untuk setiap `journal_entries`, `SUM(debit) = SUM(credit)` pada `journal_lines`-nya, ditegakkan di service dalam satu transaksi database dan diverifikasi constraint/trigger atau pemeriksaan terjadwal (constraint antar-baris tidak bisa dinyatakan sebagai `CHECK` biasa; pilihan mekanismenya detail implementasi PostgreSQL).
8. **Soft delete dan larangan hapus keras** untuk data keuangan (payments, invoices, journal_entries): koreksi lewat status/jurnal pembalik, bukan `DELETE`.
9. Waktu memakai `TIMESTAMPTZ` (UTC di database, ditampilkan Asia/Jakarta di UI) untuk tabel Fase 2; tanggal akuntansi memakai `DATE`.

### 7.2 Migrasi dari Fase 1 ke tenant

Fase 1: `users 1—1 stores`, semua data ber-`store_id`. Fase 2: tenant adalah pemilik bisnis; store milik tenant; user masuk tenant lewat keanggotaan berperanan.

Langkah migrasi (satu migration tercatat, dijalankan dengan backup lebih dulu):

1. Buat tabel `tenants`, `tenant_members`, `plans`, `subscriptions`.
2. Untuk tiap `store` Fase 1, buat satu `tenant` (nama dari nama store, slug dari nama store yang di-unik-kan) dan satu `tenant_members` berisi `stores.owner_id` dengan peran `owner`.
3. Tambah `stores.tenant_id` (FK → tenants), isi dari tenant hasil langkah 2, lalu jadikan `NOT NULL` + index. `stores.owner_id` dipertahankan sementara untuk kompatibilitas, lalu dihapus pada migration berikutnya setelah kode tidak memakainya; constraint `UNIQUE(owner_id)` dilepas karena satu user kini boleh punya banyak toko/tenant.
4. Tambah `tenant_id` ke tabel existing: `products`, `channels`, `transactions`, `imports` (diisi lewat `store_id → stores.tenant_id`), lalu `NOT NULL` + index komposit berawalan `tenant_id`. `transaction_items` mewarisi tenant lewat transaksinya; menambahkan `tenant_id` denormalisasi di sana opsional untuk mempercepat laporan — bila ditambahkan, wajib konsisten dengan transaksinya.
5. Perbarui constraint unik Fase 1 agar sadar tenant: mis. dedup transaksi menjadi unik `(tenant_id, store_id, channel_id, external_order_id)`; unik kanal `(tenant_id, store_id, code)`. Secara praktik `store_id` sudah menentukan tenant, tetapi `tenant_id` eksplisit membuat query guard dan RLS sederhana.
6. Buat `subscription` awal tiap tenant pada paket gratis/Fase 1 agar batas paket punya sumber kebenaran sejak hari pertama.
7. Verifikasi pasca-migrasi: jumlah baris sebelum/sesudah sama, tidak ada `tenant_id` kosong, dan uji isolasi antar-tenant (03-ARSITEKTUR.md §10.6) hijau sebelum rilis.

### 7.3 ERD Fase 2

ERD terpisah agar terbaca; tabel Fase 1 yang disinggung (`users`, `stores`, `transactions`) digambarkan ringkas.

```mermaid
erDiagram
    TENANTS ||--o{ TENANT_MEMBERS : "punya anggota"
    USERS ||--o{ TENANT_MEMBERS : "bergabung"
    TENANTS ||--o{ STORES : "memiliki toko"
    PLANS ||--o{ SUBSCRIPTIONS : "dipilih"
    TENANTS ||--o{ SUBSCRIPTIONS : "berlangganan"
    SUBSCRIPTIONS ||--o{ INVOICES : "ditagih"
    TENANTS ||--o{ INVOICES : "punya tagihan"
    INVOICES ||--o{ PAYMENTS : "dibayar lewat"
    ORDERS ||--o{ PAYMENTS : "dibayar lewat"
    TENANTS ||--o{ ORDERS : "menerima pesanan"
    STORES ||--o{ ORDERS : "pesanan toko"
    PAYMENTS ||--o{ PAYMENT_WEBHOOKS : "event status"
    ORDERS ||--o{ SHIPMENTS : "dikirim sebagai"
    SHIPMENTS ||--o{ SHIPMENT_EVENTS : "riwayat status"
    STORES ||--o{ MARKETPLACE_CONNECTIONS : "terhubung ke"
    MARKETPLACE_CONNECTIONS ||--o{ SYNC_LOGS : "riwayat sync"
    TENANTS ||--o{ ACCOUNTS : "bagan akun"
    TENANTS ||--o{ JOURNAL_ENTRIES : "jurnal"
    JOURNAL_ENTRIES ||--|{ JOURNAL_LINES : "terdiri dari"
    ACCOUNTS ||--o{ JOURNAL_LINES : "diposting ke"
    USERS ||--o{ DEVICES : "perangkat"
    TENANTS ||--o{ AUDIT_LOGS : "jejak audit"
    TENANTS ||--o{ BACKGROUND_JOBS : "pekerjaan latar"

    TENANTS {
        uuid id PK
        string name
        string slug UK
        string status
        timestamp created_at
    }
    TENANT_MEMBERS {
        uuid id PK
        uuid tenant_id FK
        uuid user_id FK
        string role
        timestamp joined_at
    }
    PLANS {
        uuid id PK
        string code UK
        string name
        int price_monthly
        jsonb features
        boolean is_active
    }
    SUBSCRIPTIONS {
        uuid id PK
        uuid tenant_id FK
        uuid plan_id FK
        string status
        timestamp current_period_start
        timestamp current_period_end
    }
    INVOICES {
        uuid id PK
        uuid tenant_id FK
        uuid subscription_id FK
        string number UK
        int total_amount
        string status
        timestamp due_at
    }
    ORDERS {
        uuid id PK
        uuid tenant_id FK
        uuid store_id FK
        string order_number UK
        int total_amount
        string status
        timestamp created_at
    }
    PAYMENTS {
        uuid id PK
        uuid tenant_id FK
        uuid invoice_id FK
        uuid order_id FK
        string provider
        string provider_ref
        int amount
        string status
        string idempotency_key UK
    }
    PAYMENT_WEBHOOKS {
        uuid id PK
        uuid payment_id FK
        string provider
        string provider_event_id
        jsonb raw_payload
        boolean signature_valid
        timestamp received_at
    }
    SHIPMENTS {
        uuid id PK
        uuid tenant_id FK
        uuid order_id FK
        string provider
        string courier
        string tracking_number
        int shipping_cost
        string status
        string idempotency_key UK
    }
    SHIPMENT_EVENTS {
        uuid id PK
        uuid shipment_id FK
        string status
        string description
        jsonb raw_payload
        timestamp occurred_at
    }
    MARKETPLACE_CONNECTIONS {
        uuid id PK
        uuid tenant_id FK
        uuid store_id FK
        string platform
        string external_shop_id
        text access_token_encrypted
        text refresh_token_encrypted
        timestamp token_expires_at
        string status
    }
    SYNC_LOGS {
        uuid id PK
        uuid tenant_id FK
        uuid connection_id FK
        string sync_type
        string status
        int records_processed
        timestamp started_at
        timestamp finished_at
    }
    ACCOUNTS {
        uuid id PK
        uuid tenant_id FK
        string code
        string name
        string type
        boolean is_active
    }
    JOURNAL_ENTRIES {
        uuid id PK
        uuid tenant_id FK
        date entry_date
        string source_type
        uuid source_id
        string status
        timestamp posted_at
    }
    JOURNAL_LINES {
        uuid id PK
        uuid journal_entry_id FK
        uuid account_id FK
        int debit
        int credit
    }
    DEVICES {
        uuid id PK
        uuid user_id FK
        string platform
        string push_token
        timestamp last_seen_at
    }
    AUDIT_LOGS {
        uuid id PK
        uuid tenant_id FK
        uuid actor_user_id FK
        string action
        string entity_type
        uuid entity_id
        jsonb metadata
        timestamp created_at
    }
    BACKGROUND_JOBS {
        uuid id PK
        uuid tenant_id FK
        string type
        jsonb payload
        string status
        int attempts
        timestamp run_at
        string idempotency_key UK
    }
```

`orders` ditambahkan karena checkout Fase 2 membutuhkan entitas pesanan yang hidup sebelum pembayaran lunas (keranjang → bayar → kirim), sedangkan `transactions` Fase 1 adalah catatan penjualan yang sudah terjadi. Saat pembayaran pesanan lunas, sistem membuat `transactions` + itemnya (sumber dashboard Fase 1 tetap sama) dan jurnal penjualan; `orders.transaction_id` menautkan keduanya.

### 7.4 Skema tabel Fase 2

#### 7.4.1 `tenants`

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| name | VARCHAR(120) | NOT NULL | Nama bisnis |
| slug | VARCHAR(80) | UNIQUE, NOT NULL | Untuk path/subdomain & katalog publik; huruf kecil, angka, tanda hubung |
| status | VARCHAR(20) | NOT NULL, default `active` | `active`, `suspended`, `closed` |
| timezone | VARCHAR(50) | NOT NULL, default `Asia/Jakarta` | Tampilan tanggal tenant |
| created_at / updated_at | TIMESTAMPTZ | NOT NULL | |

#### 7.4.2 `tenant_members`

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| tenant_id | UUID | FK → tenants.id, NOT NULL, INDEX | |
| user_id | UUID | FK → users.id, NOT NULL, INDEX | |
| role | VARCHAR(20) | NOT NULL | `owner`, `admin`, `staff`, `viewer` |
| invited_by | UUID | FK → users.id, NULL | Pengundang (kosong untuk owner pertama) |
| joined_at | TIMESTAMPTZ | NULL | Kosong = undangan belum diterima |
| created_at / updated_at | TIMESTAMPTZ | NOT NULL | |

Constraint: UNIQUE `(tenant_id, user_id)`. Aturan aplikasi: tiap tenant wajib punya minimal satu `owner`; owner terakhir tidak boleh diturunkan/dihapus.

#### 7.4.3 `plans` (global, bukan milik tenant)

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| code | VARCHAR(40) | UNIQUE, NOT NULL | mis. `free`, `pro`, `business` (nama final keputusan bisnis) |
| name | VARCHAR(80) | NOT NULL | Nama tampil |
| price_monthly | INTEGER | NOT NULL, CHECK >= 0 | Rupiah/bulan; 0 untuk gratis |
| price_yearly | INTEGER | NULL, CHECK >= 0 | Bila ada paket tahunan |
| features | JSONB | NOT NULL, default `{}` | Batas & fitur: mis. `{"maxStores":1,"maxMembers":3,"accounting":true,"marketplaceSync":false}` |
| is_active | BOOLEAN | NOT NULL, default true | Paket lama dinonaktifkan, tidak dihapus |
| created_at / updated_at | TIMESTAMPTZ | NOT NULL | |

#### 7.4.4 `subscriptions`

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| tenant_id | UUID | FK → tenants.id, NOT NULL, INDEX | |
| plan_id | UUID | FK → plans.id, NOT NULL | |
| status | VARCHAR(20) | NOT NULL | `trialing`, `active`, `past_due`, `cancelled`, `expired` |
| billing_cycle | VARCHAR(10) | NOT NULL, default `monthly` | `monthly` / `yearly` |
| current_period_start / current_period_end | TIMESTAMPTZ | NOT NULL | Periode berjalan |
| cancel_at_period_end | BOOLEAN | NOT NULL, default false | Berhenti di akhir periode |
| created_at / updated_at | TIMESTAMPTZ | NOT NULL | |

Index: `(tenant_id, status)`. Aturan aplikasi: satu langganan aktif per tenant pada satu waktu (partial unique index `(tenant_id) WHERE status IN ('trialing','active','past_due')` di PostgreSQL).

#### 7.4.5 `invoices` (tagihan SaaS ke tenant)

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| tenant_id | UUID | FK → tenants.id, NOT NULL, INDEX | |
| subscription_id | UUID | FK → subscriptions.id, NULL | Kosong untuk tagihan non-langganan |
| number | VARCHAR(40) | UNIQUE, NOT NULL | Nomor invoice tampil, mis. `INV-2027-0001` |
| description | VARCHAR(255) | NOT NULL | mis. "NiagaKu Pro — Januari 2027" |
| subtotal / tax_amount / total_amount | INTEGER | NOT NULL, CHECK >= 0 | Rupiah; pajak mengikuti ketentuan yang berlaku saat go-live |
| status | VARCHAR(20) | NOT NULL, default `unpaid` | `unpaid`, `paid`, `overdue`, `void` |
| issued_at / due_at / paid_at | TIMESTAMPTZ | due_at NOT NULL; paid_at NULL | |
| created_at / updated_at | TIMESTAMPTZ | NOT NULL | |

Index: `(tenant_id, status)`, `(status, due_at)` untuk penagihan/pengingat.

#### 7.4.6 `orders` (pesanan checkout katalog)

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| tenant_id | UUID | FK → tenants.id, NOT NULL, INDEX | |
| store_id | UUID | FK → stores.id, NOT NULL, INDEX | |
| transaction_id | UUID | FK → transactions.id, NULL, UNIQUE | Terisi saat lunas & tercatat sebagai penjualan |
| order_number | VARCHAR(40) | UNIQUE, NOT NULL | Nomor tampil untuk pembeli |
| customer_name | VARCHAR(120) | NOT NULL | |
| customer_phone | VARCHAR(20) | NULL | Untuk kontak/kirim |
| customer_address | TEXT | NULL | Alamat kirim |
| subtotal / shipping_cost / discount_amount / total_amount | INTEGER | NOT NULL, default 0, CHECK >= 0 | Dihitung server |
| status | VARCHAR(20) | NOT NULL, default `pending_payment` | `pending_payment`, `paid`, `processing`, `shipped`, `completed`, `cancelled`, `refunded` |
| created_at / updated_at | TIMESTAMPTZ | NOT NULL | |

Item pesanan mengikuti pola `transaction_items` pada tabel `order_items` (`order_id`, `product_id`, `quantity`, `unit_price`, `subtotal`, index `order_id`). Index orders: `(tenant_id, status, created_at)`.

#### 7.4.7 `payments`

Satu tabel untuk dua keperluan yang dibedakan `purpose`: pembayaran invoice SaaS dan pembayaran pesanan pembeli.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| tenant_id | UUID | FK → tenants.id, NOT NULL, INDEX | Tenant pemilik pembayaran |
| purpose | VARCHAR(20) | NOT NULL | `subscription` / `checkout` |
| invoice_id | UUID | FK → invoices.id, NULL, INDEX | Terisi bila purpose `subscription` |
| order_id | UUID | FK → orders.id, NULL, INDEX | Terisi bila purpose `checkout` |
| provider | VARCHAR(30) | NOT NULL | mis. `midtrans` / `xendit` (usulan, belum terhubung) |
| provider_ref | VARCHAR(120) | NULL, INDEX | ID transaksi di provider |
| method | VARCHAR(30) | NULL | mis. `qris`, `bank_transfer`, `ewallet`, `card` (tergantung provider) |
| amount | INTEGER | NOT NULL, CHECK amount > 0 | Rupiah, dari server |
| fee_amount | INTEGER | NOT NULL, default 0, CHECK >= 0 | Biaya provider bila dilaporkan |
| status | VARCHAR(20) | NOT NULL, default `pending` | `pending`, `paid`, `expired`, `failed`, `refunded`, `partially_refunded` |
| checkout_url | TEXT | NULL | URL pembayaran provider bila ada |
| idempotency_key | VARCHAR(120) | UNIQUE, NOT NULL | Dari header klien / dibuat server untuk job |
| expires_at / paid_at | TIMESTAMPTZ | NULL | |
| created_at / updated_at | TIMESTAMPTZ | NOT NULL | |

Constraint: CHECK tepat satu dari `invoice_id`/`order_id` terisi sesuai `purpose`. Index: `(tenant_id, status, created_at)`, `(provider, provider_ref)`.

#### 7.4.8 `payment_webhooks` (event mentah provider)

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| payment_id | UUID | FK → payments.id, NULL, INDEX | Kosong bila event tak terpetakan (tetap disimpan) |
| provider | VARCHAR(30) | NOT NULL | |
| provider_event_id | VARCHAR(160) | NULL | ID event dari provider bila ada |
| event_type / provider_status | VARCHAR(60) | NULL | Status mentah provider |
| signature_valid | BOOLEAN | NOT NULL | Hasil verifikasi signature |
| raw_payload | JSONB | NOT NULL | Body persis seperti diterima |
| processed_at | TIMESTAMPTZ | NULL | Terisi setelah worker memproses |
| processing_error | TEXT | NULL | Alasan gagal proses untuk peninjauan |
| received_at | TIMESTAMPTZ | NOT NULL, default now | |

Constraint: UNIQUE `(provider, provider_event_id)` untuk baris yang ID event-nya tidak null (partial unique index); bila provider tanpa ID event, keunikan memakai `(provider, provider_ref, provider_status)` yang disimpan di kolom tambahan/`raw_payload` — detail per provider. Event dengan `signature_valid = false` disimpan untuk audit tetapi tidak pernah diproses.

#### 7.4.9 `shipments`

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| tenant_id | UUID | FK → tenants.id, NOT NULL, INDEX | |
| store_id | UUID | FK → stores.id, NOT NULL | |
| order_id | UUID | FK → orders.id, NULL, INDEX | Kosong untuk kiriman manual di luar checkout |
| provider | VARCHAR(30) | NOT NULL | mis. `biteship` / `rajaongkir` / `kiriminaja` (usulan, belum terhubung) |
| provider_ref | VARCHAR(120) | NULL, INDEX | ID booking/order di agregator |
| courier / service | VARCHAR(60) | NOT NULL | mis. kurir & layanan (reguler/express) |
| tracking_number | VARCHAR(80) | NULL, INDEX | Nomor resi |
| origin / destination | JSONB | NOT NULL | Nama, telepon, alamat, kode pos, kode area provider |
| weight_grams | INTEGER | NOT NULL, CHECK > 0 | |
| shipping_cost | INTEGER | NOT NULL, CHECK >= 0 | Rupiah |
| status | VARCHAR(20) | NOT NULL, default `created` | `created`, `picked_up`, `in_transit`, `delivered`, `returned`, `cancelled`, `failed` |
| idempotency_key | VARCHAR(120) | UNIQUE, NOT NULL | Mencegah resi ganda |
| label_url | TEXT | NULL | URL label kirim dari provider bila ada |
| created_at / updated_at | TIMESTAMPTZ | NOT NULL | |

Index: `(tenant_id, status, created_at)`, `(provider, provider_ref)`, `tracking_number`.

#### 7.4.10 `shipment_events`

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| shipment_id | UUID | FK → shipments.id, NOT NULL, INDEX, ON DELETE CASCADE | |
| status | VARCHAR(20) | NOT NULL | Status ternormalisasi |
| provider_status | VARCHAR(80) | NULL | Status mentah provider |
| description | VARCHAR(255) | NULL | Keterangan tampil ke pembeli |
| location | VARCHAR(120) | NULL | Lokasi terakhir bila ada |
| raw_payload | JSONB | NULL | Event mentah webhook/polling |
| occurred_at | TIMESTAMPTZ | NOT NULL | Waktu kejadian menurut provider |
| created_at | TIMESTAMPTZ | NOT NULL, default now | Waktu kita menerima |

Constraint: UNIQUE `(shipment_id, provider_status, occurred_at)` untuk meredam event ganda dari webhook + polling.

#### 7.4.11 `marketplace_connections`

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| tenant_id | UUID | FK → tenants.id, NOT NULL, INDEX | |
| store_id | UUID | FK → stores.id, NOT NULL, INDEX | Toko NiagaKu yang terhubung |
| platform | VARCHAR(30) | NOT NULL | `shopee` / `tokopedia` / `tiktok_shop` (API resmi partner saja) |
| external_shop_id | VARCHAR(120) | NOT NULL | ID toko di platform |
| external_shop_name | VARCHAR(150) | NULL | |
| access_token_encrypted | TEXT | NOT NULL | Terenkripsi AES-256-GCM; tidak pernah keluar API |
| refresh_token_encrypted | TEXT | NULL | Terenkripsi; kosong bila platform tidak memberi |
| token_expires_at | TIMESTAMPTZ | NULL, INDEX | Untuk job refresh proaktif |
| scopes | TEXT | NULL | Izin yang disetujui penjual |
| status | VARCHAR(20) | NOT NULL, default `active` | `active`, `needs_reauth`, `disconnected`, `error` |
| last_synced_at | TIMESTAMPTZ | NULL | Sync sukses terakhir |
| sync_cursor | JSONB | NULL | Watermark inkremental per jenis data |
| created_at / updated_at | TIMESTAMPTZ | NOT NULL | |

Constraint: UNIQUE `(platform, external_shop_id)` — satu toko marketplace hanya terhubung ke satu tenant pada satu waktu; UNIQUE `(store_id, platform)` untuk koneksi aktif (partial unique index bila riwayat koneksi lama dipertahankan).

#### 7.4.12 `sync_logs`

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| tenant_id | UUID | FK → tenants.id, NOT NULL, INDEX | |
| connection_id | UUID | FK → marketplace_connections.id, NOT NULL, INDEX | |
| sync_type | VARCHAR(30) | NOT NULL | `orders`, `products`, `stock` |
| trigger | VARCHAR(20) | NOT NULL | `schedule`, `manual`, `webhook` |
| status | VARCHAR(20) | NOT NULL | `running`, `success`, `partial`, `failed` |
| records_processed / records_created / records_updated / records_failed | INTEGER | NOT NULL, default 0 | Ringkasan hasil |
| error_message | TEXT | NULL | Pesan aman untuk ditampilkan ke tenant |
| started_at / finished_at | TIMESTAMPTZ | started_at NOT NULL; finished_at NULL | |

Index: `(connection_id, started_at DESC)`, `(tenant_id, status)`.

#### 7.4.13 `accounts` (bagan akun per tenant)

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| tenant_id | UUID | FK → tenants.id, NOT NULL, INDEX | |
| code | VARCHAR(20) | NOT NULL | Kode akun, mis. `1101` Kas, `4101` Penjualan |
| name | VARCHAR(120) | NOT NULL | |
| type | VARCHAR(20) | NOT NULL | `asset`, `liability`, `equity`, `revenue`, `expense` |
| normal_balance | VARCHAR(10) | NOT NULL | `debit` / `credit`, diturunkan dari type |
| parent_id | UUID | FK → accounts.id, NULL | Hierarki bagan akun |
| is_system | BOOLEAN | NOT NULL, default false | Akun bawaan pemetaan otomatis; tidak boleh dihapus |
| is_active | BOOLEAN | NOT NULL, default true | |
| created_at / updated_at | TIMESTAMPTZ | NOT NULL | |

Constraint: UNIQUE `(tenant_id, code)`. Seed bagan akun bawaan per tenant saat onboarding (kas/bank, piutang, persediaan, utang, modal, penjualan, HPP, biaya kirim, biaya payment, beban operasional, dst. — daftar final mengikuti kebutuhan laporan).

#### 7.4.14 `journal_entries`

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| tenant_id | UUID | FK → tenants.id, NOT NULL, INDEX | |
| entry_number | VARCHAR(40) | NOT NULL | Nomor jurnal tampil per tenant |
| entry_date | DATE | NOT NULL, INDEX | Tanggal akuntansi |
| description | VARCHAR(255) | NOT NULL | |
| source_type | VARCHAR(30) | NOT NULL | `sale`, `refund`, `shipping`, `subscription`, `manual`, `adjustment`, `reversal` |
| source_id | UUID | NULL, INDEX | ID entitas sumber (transaksi/payment/dll.) |
| status | VARCHAR(20) | NOT NULL, default `posted` | `draft`, `posted`, `reversed` |
| reversed_entry_id | UUID | FK → journal_entries.id, NULL | Jurnal asal bila ini jurnal pembalik |
| created_by | UUID | FK → users.id, NULL | Kosong untuk jurnal otomatis sistem |
| posted_at | TIMESTAMPTZ | NULL | |
| created_at / updated_at | TIMESTAMPTZ | NOT NULL | |

Constraint: UNIQUE `(tenant_id, entry_number)`; unik parsial `(tenant_id, source_type, source_id)` untuk jurnal otomatis agar peristiwa yang sama tidak terposting dua kali (idempotency akuntansi). Jurnal `posted` tidak dapat diubah/dihapus; koreksi = jurnal pembalik baru.

#### 7.4.15 `journal_lines`

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| tenant_id | UUID | FK → tenants.id, NOT NULL, INDEX | Denormalisasi untuk query laporan & RLS |
| journal_entry_id | UUID | FK → journal_entries.id, NOT NULL, INDEX, ON DELETE CASCADE | Cascade hanya untuk draft; posted tidak dihapus |
| account_id | UUID | FK → accounts.id, NOT NULL, INDEX | |
| debit | INTEGER | NOT NULL, default 0, CHECK debit >= 0 | Rupiah |
| credit | INTEGER | NOT NULL, default 0, CHECK credit >= 0 | Rupiah |
| memo | VARCHAR(255) | NULL | Keterangan baris |

Constraint: CHECK tepat satu sisi terisi — `(debit > 0 AND credit = 0) OR (credit > 0 AND debit = 0)`. Keseimbangan per jurnal `SUM(debit) = SUM(credit)` dan minimal dua baris ditegakkan service dalam transaksi yang sama, plus trigger/pemeriksaan terjadwal di PostgreSQL sebagai pengaman. Index laporan: `(tenant_id, account_id)`, `(journal_entry_id)`.

Contoh pemetaan otomatis (ilustrasi, akun final mengikuti bagan akun tenant): penjualan lunas Rp170.000 dengan biaya payment Rp2.000 → Debit Kas/Bank 168.000, Debit Biaya Payment 2.000, Kredit Penjualan 170.000; dan bila HPP dicatat: Debit HPP, Kredit Persediaan.

#### 7.4.16 `devices` (perangkat & push token mobile)

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| user_id | UUID | FK → users.id, NOT NULL, INDEX | |
| tenant_id | UUID | FK → tenants.id, NULL | Tenant aktif terakhir perangkat (untuk target push) |
| platform | VARCHAR(10) | NOT NULL | `android` / `ios` |
| push_token | VARCHAR(255) | UNIQUE, NOT NULL | Token FCM/APNs/Expo; diperbarui aplikasi saat berubah |
| app_version | VARCHAR(20) | NULL | Untuk dukungan & pemaksaan upgrade |
| last_seen_at | TIMESTAMPTZ | NOT NULL, default now | |
| created_at / updated_at | TIMESTAMPTZ | NOT NULL | |

Token yang ditolak provider push (perangkat tidak valid) dihapus/dinonaktifkan oleh worker notifikasi.

#### 7.4.17 `refresh_tokens` (auth mobile)

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| user_id | UUID | FK → users.id, NOT NULL, INDEX | |
| token_hash | VARCHAR(128) | UNIQUE, NOT NULL | Hash token, bukan token mentah |
| device_id | UUID | FK → devices.id, NULL | |
| expires_at | TIMESTAMPTZ | NOT NULL | |
| revoked_at | TIMESTAMPTZ | NULL | Logout / rotasi / pencabutan keamanan |
| created_at | TIMESTAMPTZ | NOT NULL | |

#### 7.4.18 `audit_logs`

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| tenant_id | UUID | FK → tenants.id, NULL, INDEX | Kosong untuk kejadian global (mis. login gagal) |
| actor_user_id | UUID | FK → users.id, NULL | Kosong untuk aksi sistem/webhook |
| action | VARCHAR(60) | NOT NULL | mis. `member.role_changed`, `payment.refunded`, `marketplace.connected`, `journal.reversed` |
| entity_type / entity_id | VARCHAR(40) / UUID | NULL, INDEX gabungan | Entitas yang dikenai aksi |
| metadata | JSONB | NOT NULL, default `{}` | Ringkasan sebelum/sesudah; **tanpa** kata sandi/token/signature |
| ip_address | VARCHAR(45) | NULL | IPv4/IPv6 |
| created_at | TIMESTAMPTZ | NOT NULL, default now | Append-only: tidak ada UPDATE/DELETE dari aplikasi |

Index: `(tenant_id, created_at DESC)`, `(entity_type, entity_id)`.

#### 7.4.19 `background_jobs`

Diperlukan bila queue memakai tabel database (usulan tahap awal, 03-ARSITEKTUR.md §10.5). Bila kelak memakai BullMQ + Redis, tabel ini menjadi catatan riwayat job penting atau digantikan antrean Redis; handler job tidak berubah.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | UUID | PK | |
| tenant_id | UUID | FK → tenants.id, NULL, INDEX | Kosong untuk job global |
| type | VARCHAR(60) | NOT NULL, INDEX | mis. `marketplace.sync_orders`, `webhook.process_payment`, `journal.post_sale`, `push.send`, `marketplace.refresh_token` |
| payload | JSONB | NOT NULL, default `{}` | Berisi ID rujukan, bukan salinan data besar/rahasia |
| status | VARCHAR(20) | NOT NULL, default `pending` | `pending`, `running`, `succeeded`, `failed`, `dead` |
| attempts / max_attempts | INTEGER | NOT NULL, default 0 / 5 | Retry dengan backoff |
| run_at | TIMESTAMPTZ | NOT NULL, default now | Waktu boleh dijalankan (jadwal/backoff) |
| locked_at / locked_by | TIMESTAMPTZ / VARCHAR(80) | NULL | Penanda worker yang mengambil job |
| last_error | TEXT | NULL | Error terakhir (tanpa rahasia) |
| idempotency_key | VARCHAR(160) | UNIQUE, NOT NULL | Job yang sama tidak terdaftar dua kali |
| created_at / updated_at | TIMESTAMPTZ | NOT NULL | |

Index pengambilan job: `(status, run_at)`; worker mengambil dengan `FOR UPDATE SKIP LOCKED`.

### 7.5 Contoh skema Prisma tambahan (usulan, ringkas)

```prisma
model Tenant {
  id        String         @id @default(uuid())
  name      String
  slug      String         @unique
  status    String         @default("active")
  members   TenantMember[]
  stores    Store[]
  createdAt DateTime       @default(now()) @map("created_at")
  updatedAt DateTime       @updatedAt @map("updated_at")

  @@map("tenants")
}

model TenantMember {
  id       String   @id @default(uuid())
  tenantId String   @map("tenant_id")
  tenant   Tenant   @relation(fields: [tenantId], references: [id])
  userId   String   @map("user_id")
  role     String   // owner | admin | staff | viewer
  joinedAt DateTime? @map("joined_at")

  @@unique([tenantId, userId])
  @@index([userId])
  @@map("tenant_members")
}

model Payment {
  id             String    @id @default(uuid())
  tenantId       String    @map("tenant_id")
  purpose        String    // subscription | checkout
  invoiceId      String?   @map("invoice_id")
  orderId        String?   @map("order_id")
  provider       String
  providerRef    String?   @map("provider_ref")
  amount         Int
  status         String    @default("pending")
  idempotencyKey String    @unique @map("idempotency_key")
  paidAt         DateTime? @map("paid_at")
  createdAt      DateTime  @default(now()) @map("created_at")
  updatedAt      DateTime  @updatedAt @map("updated_at")

  @@index([tenantId, status, createdAt])
  @@index([provider, providerRef])
  @@map("payments")
}

model JournalEntry {
  id          String        @id @default(uuid())
  tenantId    String        @map("tenant_id")
  entryDate   DateTime      @map("entry_date") @db.Date
  description String
  sourceType  String        @map("source_type")
  sourceId    String?       @map("source_id")
  status      String        @default("posted")
  lines       JournalLine[]
  createdAt   DateTime      @default(now()) @map("created_at")

  @@index([tenantId, entryDate])
  @@map("journal_entries")
}

model JournalLine {
  id             String       @id @default(uuid())
  tenantId       String       @map("tenant_id")
  journalEntryId String       @map("journal_entry_id")
  entry          JournalEntry @relation(fields: [journalEntryId], references: [id])
  accountId      String       @map("account_id")
  debit          Int          @default(0)
  credit         Int          @default(0)

  @@index([tenantId, accountId])
  @@index([journalEntryId])
  @@map("journal_lines")
}
```

Model lain mengikuti tabel §7.4. Enum di contoh ini ditulis `String` agar ringkas; memakai enum Prisma juga sah selama nilainya sama dengan spesifikasi. Constraint yang tidak terwakili Prisma (partial unique index, CHECK tepat-satu-sisi, keseimbangan jurnal, RLS) ditulis sebagai SQL dalam migration yang sama dan tercatat di Git (NFR-07).

### 7.6 Query Fase 2 yang harus efisien

- Laporan laba-rugi: agregasi `journal_lines` join `journal_entries` (status `posted`, rentang `entry_date`) join `accounts` (type revenue/expense), filter `tenant_id`. Neraca: saldo kumulatif akun asset/liability/equity sampai tanggal. Arus kas: mutasi akun kas/bank dikelompokkan menurut `source_type`. Buku besar: baris per akun urut tanggal dengan saldo berjalan.
- Penagihan: `invoices` status `unpaid` dan `due_at` lewat → tandai `overdue`, turunkan `subscriptions` ke `past_due` sesuai masa tenggang.
- Refresh token marketplace: `marketplace_connections` status `active` dan `token_expires_at` dalam jendela dekat.
- Antrean job: `background_jobs` status `pending` dan `run_at <= now()` urut `run_at`.

Semua query di atas wajib membawa filter `tenant_id` dari konteks server, kecuali job global yang memang lintas tenant dan berjalan sebagai sistem.
