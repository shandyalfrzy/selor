# SÉLOR — Database Design

Dokumen ini mendeskripsikan schema yang ada dan **target schema** untuk
e-commerce bertahap. Repository memiliki tabel katalog/varian/inventory Phase 1
serta customer account, `addresses`, `carts`, dan `cart_items` Phase 2. Pemilik
project mengonfirmasi migration Phase 2 telah diterapkan ke database operasional
`selor_db`. Fondasi schema/domain order Phase 3.1 kini tersedia dalam source
repository, tetapi migration-nya belum diterapkan ke database operasional.
Checkout review Phase 3.2, order creation + inventory reservation + idempotency Phase 3.3, serta order expiry/stock release (`orders:expire`) Phase 3.4 MVP telah diimplementasikan menggunakan schema Phase 3.1 tanpa perubahan schema tambahan. Payment gateway (`payments`, `webhook_events`) dan shipment tetap target tahap berikutnya dan belum diimplementasikan.
Jangan menjalankan migration atau mengubah database operasional hanya berdasarkan
dokumen ini.

Ketiga migration Phase 2 telah diuji `up`, `rollback`, dan `migrate` ulang pada
scratch database MySQL 8.0.30, termasuk unique guard `carts.active_user_id` dan
`(cart_id, product_variant_id)`. Rollback Phase 1 setelah Phase 2 harus
didahului rollback Phase 2 karena `cart_items` mereferensikan
`product_variants`.

| Atribut | Standar |
|---|---|
| DBMS | MySQL, InnoDB |
| ORM | Eloquent |
| Charset | `utf8mb4` |
| Currency baseline | IDR; simpan currency code eksplisit pada snapshot transaksi |
| Timestamp | Simpan UTC; tampilkan timezone lokal sesuai konfigurasi |
| Dokumen induk | [MASTER_BLUEPRINT.md](./MASTER_BLUEPRINT.md) |

## 1. Prinsip desain

- Relational data dan foreign key untuk integrity; JSON hanya untuk snapshot
  immutable atau metadata eksternal yang tervalidasi, bukan relasi inti.
- Transaction values tidak berubah karena catalog edits: `order_items` menyimpan
  snapshot lengkap harga, nama, SKU, dan pilihan varian.
- `products.base_price` adalah harga default katalog; jika variant memiliki
  `price_override`, server memakai override. Nilai order tetap disalin ke
  `order_items.unit_price`.
- Ketersediaan varian: `stock_on_hand - stock_reserved`; kedua nilai harus
  non-negative dan perubahan dilakukan di transaksi dengan row lock.
- Order, payment, shipment, dan inventory mempunyai status/riwayat terpisah.
- Jangan hard-delete data yang dibutuhkan untuk audit, fulfillment, keuangan,
  atau histori pelanggan.
- Nama kolom status konsisten dengan enum domain yang didokumentasikan di
  [PRD.md](./PRD.md) dan [BUSINESS_FLOW.md](./BUSINESS_FLOW.md).

## 2. ERD

```mermaid
erDiagram
    USERS ||--o{ ADDRESSES : owns
    USERS ||--o{ CARTS : owns
    USERS ||--o{ ORDERS : places
    USERS ||--o{ ROLE_USER : assigned
    ROLES ||--o{ ROLE_USER : grants
    ROLES ||--o{ PERMISSION_ROLE : contains
    PERMISSIONS ||--o{ PERMISSION_ROLE : assigned
    CATEGORIES ||--o{ PRODUCTS : classifies
    PRODUCTS ||--o{ PRODUCT_VARIANTS : offers
    PRODUCTS ||--o{ PRODUCT_IMAGES : displays
    CARTS ||--o{ CART_ITEMS : contains
    PRODUCT_VARIANTS ||--o{ CART_ITEMS : selected
    ORDERS ||--|{ ORDER_ITEMS : snapshots
    PRODUCT_VARIANTS o|--o{ ORDER_ITEMS : source_variant
    ORDERS ||--o{ PAYMENTS : attempts
    ORDERS ||--o{ SHIPMENTS : fulfills
    PRODUCT_VARIANTS ||--o{ INVENTORY_RESERVATIONS : reserves
    ORDER_ITEMS ||--o| INVENTORY_RESERVATIONS : reserves_item
    PRODUCT_VARIANTS ||--o{ INVENTORY_MOVEMENTS : ledger
    INVENTORY_RESERVATIONS o|--o{ INVENTORY_MOVEMENTS : explains
    ORDERS o|--o{ INVENTORY_MOVEMENTS : relates
    USERS o|--o{ INVENTORY_MOVEMENTS : adjusts
    PAYMENTS ||--o{ WEBHOOK_EVENTS : receives
    USERS ||--o{ IDEMPOTENCY_KEYS : scopes
    COUPONS ||--o{ COUPON_REDEMPTIONS : redeemed
    USERS ||--o{ COUPON_REDEMPTIONS : uses
    ORDERS o|--o{ COUPON_REDEMPTIONS : applies
    USERS o|--o{ AUDIT_LOGS : acts
```

Webhook provider events may arrive before a local payment row is resolvable; the
implementation should persist an inbox event first and link `payment_id`
nullable until reconciliation. The `PAYMENTS ||--o{ WEBHOOK_EVENTS` ER edge
therefore indicates the normal relationship when linked, not a requirement that
the foreign key be non-null.

`order_number_sequences` is an independent allocator table and has no foreign
key relationship in this ERD.

## 3. Tables

Types below are logical MySQL types; exact unsigned choices, indexes, casts,
foreign-key names, enum-vs-string implementation, and framework standard columns
must be confirmed in migrations. Prefer bounded `varchar` statuses plus domain
enums/check constraints where database portability and deploy path permit.

### 3.1 `users`

Laravel authenticatable customer/admin identity.

| Column | Type | Constraints / notes |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `name` | VARCHAR(255) | Required; aplikasi memvalidasi maksimum 150 karakter |
| `email` | VARCHAR(255) | Required, unique, normalized lowercase; aplikasi memvalidasi maksimum 190 karakter |
| `phone` | VARCHAR(32) NULL | Optional; divalidasi sebagai nomor telepon, bukan kunci unik |
| `email_verified_at` | TIMESTAMP NULL | Verification state; not a checkout gate for MVP |
| `password` | VARCHAR(255) | Required hashed value |
| `status` | VARCHAR(24) | `active` default, `suspended`; diindex, tidak mass-assignable dari registrasi |
| `remember_token` | VARCHAR(100) NULL | Laravel auth |
| `created_at`, `updated_at` | TIMESTAMP | Laravel |

Implementasi Phase 2 menambahkan `phone` dan `status`. Kolom `name`/`email`
mengikuti schema Laravel yang sudah ada; batas 150/190 ditegakkan di validasi
aplikasi. `status` tidak diisi dari request registrasi; akun baru selalu
`active` dan suspended account ditolak saat login. Customer checkout MVP harus
memiliki akun dan berhasil login; `email_verified_at` tidak wajib terisi.

### 3.2 RBAC: `roles`, `permissions`, `role_user`, `permission_role`

- `roles`: `id`, `name` unique (`customer`, `catalog_manager`, `order_operator`,
  `administrator` are baseline examples), `description` nullable, timestamps.
- `permissions`: `id`, `name` unique (for example `products.update`,
  `orders.fulfill`, `inventory.adjust`), `description`, timestamps.
- `role_user`: `role_id`, `user_id`, `created_at`; composite PK/unique and FKs.
- `permission_role`: `permission_id`, `role_id`; composite PK and FKs.

Seed only approved role/permission combinations. Role names here do not imply
that every operational role must be enabled at initial launch.

### 3.3 `addresses`

| Column | Type | Constraints / notes |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `user_id` | BIGINT UNSIGNED | FK users with `ON DELETE CASCADE` in the current migration; apply account-retention policy before deleting users |
| `label` | VARCHAR(80) | e.g. rumah/kantor, customer-defined |
| `recipient_name` | VARCHAR(150) | Required |
| `phone` | VARCHAR(32) | Required |
| `address_line` | VARCHAR(500) | Required |
| `province`, `city`, `district` | VARCHAR(120) | Region fields from selected source |
| `subdistrict` | VARCHAR(120) NULL | If shipping provider requires |
| `postal_code` | VARCHAR(20) | Validate per supported destinations |
| `country_code` | CHAR(2) | `ID` baseline |
| `notes` | VARCHAR(500) NULL | Delivery note; validate and escape |
| `is_default` | BOOLEAN | Exactly one default per customer while addresses exist; enforced transactionally |
| `created_at`, `updated_at`, `deleted_at` | TIMESTAMP | Soft delete; only owner can manage |

Implementasi Phase 2 memakai `country_code` default `ID`, index
`(user_id, is_default)`, dan service transaksional yang mengunci user row.
Alamat pertama otomatis default; menghapus default mempromosikan alamat lain;
tidak ada dua default aktif untuk satu customer. Hanya pemilik alamat yang
lolos policy.

### 3.4 `categories`

| Column | Type | Constraints / notes |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `name` | VARCHAR(100) | Required |
| `slug` | VARCHAR(120) | Unique |
| `description` | TEXT NULL | Plain text unless sanitized rich-text feature approved |
| `is_active` | BOOLEAN | Controls public visibility |
| `sort_order` | SMALLINT UNSIGNED | Stable ordering |
| timestamps | TIMESTAMP | Laravel |
| `deleted_at` | TIMESTAMP NULL | Soft delete/archive; only when product relation permits |

### 3.5 `products`

| Column | Type | Constraints / notes |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `category_id` | BIGINT UNSIGNED | FK categories, RESTRICT on delete |
| `name` | VARCHAR(150) | Required |
| `slug` | VARCHAR(170) | Unique |
| `description` | TEXT | Required |
| `base_price` | DECIMAL(12,2) | Non-negative catalog base price, IDR baseline |
| `status` | VARCHAR(24) | `draft`, `active`, `archived` |
| `is_featured` | BOOLEAN | Editorial selection only |
| `published_at` | TIMESTAMP NULL | Public publication timestamp |
| `seo_title` | VARCHAR(180) NULL | Optional |
| `seo_description` | VARCHAR(320) NULL | Optional |
| timestamps, `deleted_at` | TIMESTAMP | Soft delete; preserve transaction references |

Migration from current `price` to `base_price` must be data-preserving and
backward-compatible for deployments as applicable; no destructive rename by
assumption. Current product table also has `stock`, `size`, `color`, and `image`;
`price` is retained as a compatibility field and kept in sync with
`base_price`. The legacy `stock` value remains the aggregate physical quantity;
`size`, `color`, and `image` are retained until a later, reviewed cleanup
migration. These old fields are not authoritative for availability after
variants are populated.

### 3.6 `product_variants`

| Column | Type | Constraints / notes |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `product_id` | BIGINT UNSIGNED | FK products, RESTRICT |
| `sku` | VARCHAR(80) | Required unique, normalized |
| `size` | VARCHAR(50) NULL | Structured variant value |
| `color` | VARCHAR(80) NULL | Structured variant value |
| `option_values` | JSON NULL | Additional validated options if required |
| `price_override` | DECIMAL(12,2) NULL | Non-negative; NULL uses product base price |
| `stock_on_hand` | INT UNSIGNED | Physical units not yet sold |
| `stock_reserved` | INT UNSIGNED | Reserved units; must be ≤ stock_on_hand |
| `weight_grams` | INT UNSIGNED NULL | For future fulfillment/quote needs; not used in MVP shipping calculation |
| `is_active` | BOOLEAN | Available for sale |
| `is_legacy_unallocated` | BOOLEAN | Non-sellable bucket preserving unallocated legacy stock |
| timestamps, `deleted_at` | TIMESTAMP | Soft-delete; preserve historical FK/snapshot |

`available = stock_on_hand - stock_reserved`. Apply DB CHECK constraints when
supported by selected MySQL version and always enforce in locked transactions.
For legacy products, create one inactive `is_legacy_unallocated` variant with
the exact old aggregate stock; create each mapped size variant with zero stock.
Record a single `opening_balance` movement for a legacy bucket with a positive
imported balance; an empty zero-balance marker for a new product needs no
opening movement. Never divide
aggregate stock among sizes without verified quantities. Admin allocation moves
confirmed quantities from that bucket to sellable size variants in one
transaction and must conserve total physical stock.
Do not treat `option_values` as a replacement for required searchable columns.

### 3.7 `product_images`

| Column | Type | Constraints / notes |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `product_id` | BIGINT UNSIGNED | FK products |
| `product_variant_id` | BIGINT UNSIGNED NULL | Optional variant-specific image |
| `disk` | VARCHAR(40) | Laravel disk name, not secret |
| `path` | VARCHAR(500) | Randomized storage key |
| `alt_text` | VARCHAR(250) | Required for informative image |
| `sort_order` | SMALLINT UNSIGNED | Stable gallery order |
| `is_primary` | BOOLEAN | Enforce one primary per product in application/transaction |
| `created_at`, `updated_at`, `deleted_at` | TIMESTAMP | File deletion coordinated with reference checks |

Store image bytes outside database. Validate content, size, allowed formats,
ownership and storage visibility. Never derive storage paths from untrusted
filenames.

### 3.8 `carts`, `cart_items`

**`carts`:** `id`, `user_id` FK, `active_user_id` nullable unique, `status`
(`active`, `converted`, `abandoned`), `currency` CHAR(3) default `IDR`,
timestamps, `abandoned_at` nullable. `active_user_id` diisi hanya saat cart
berstatus `active`; unique index ini menjamin satu cart aktif per user tanpa
memblokir cart converted/abandoned di masa depan. At most one active cart per
user juga ditegakkan transaksional di service.

**`cart_items`:** `id`, `cart_id` FK, `product_variant_id` FK, `quantity`
positive integer, `unit_price_snapshot` DECIMAL(12,2) nullable, timestamps.
Unique `(cart_id, product_variant_id)`. `unit_price_snapshot` menyimpan harga
saat item pertama ditambahkan **hanya** untuk menandai perubahan harga; harga
server saat ini tetap authoritative. Cart tidak reserve inventory dan tidak
menjamin price. Mutasi quantity bersifat absolute-set agar retry request yang
sama idempotent. Checkout (Phase 3) harus reload server catalog dan stock.

### 3.9 `orders`

| Column | Type | Constraints / notes |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `user_id` | BIGINT UNSIGNED | FK users; preserve history by restrictive/deactivation policy |
| `status` | VARCHAR(32) | Order state from section 4 |
| `order_number` | VARCHAR(19) | Unique; exact format `SEL-YYYYMMDD-XXXXXX` |
| `currency` | CHAR(3) | `IDR` baseline |
| `subtotal` | DECIMAL(12,2) | Server-derived snapshot |
| `shipping_fee` | DECIMAL(12,2) | Snapshot of the `COMMERCE_SHIPPING_FEE` server setting; Rp10,000/order |
| `total` | DECIMAL(12,2) | MVP invariant: `subtotal + shipping_fee` |
| `shipping_address_id` | BIGINT UNSIGNED NULL | FK addresses SET NULL; optional reference only |
| `shipping_address_snapshot` | JSON | Immutable delivery snapshot |
| `expires_at` | TIMESTAMP | Created at order creation + 24 hours; unpaid order expiry |
| timestamps | TIMESTAMP | Laravel |

Phase 3.1 intentionally does not add tax, discount, billing-address,
customer-note, or payment columns. Idempotency records are stored in the
separate `idempotency_keys` table.

Order state values: `pending_payment`, `confirmed`, `processing`, `shipped`,
`completed`, `cancelled`, `expired`, `payment_review`. Never infer payment state
from this column alone.

Order number allocation uses an `order_number_sequences` counter keyed by
business date (date from the configured application timezone) and a six-digit,
zero-padded daily sequence. In a database transaction, insert the daily row if
absent, lock it with `FOR UPDATE`, and increment it; do not derive the next value
from `MAX(order_number)`. `orders.order_number` unique constraint remains the
final collision guard. Fail closed if a daily sequence exceeds six digits; do
not silently change the approved format. The order number is a
display/reference identifier only and never authorizes access or replaces
`user_id` ownership checks.

**`order_number_sequences`:** `business_date` DATE primary key,
`last_value` INT UNSIGNED, timestamps. Create/lock and increment the daily row
transactionally so concurrent order creation cannot allocate the same number.
The business date comes from the configured application timezone.

### 3.10 `order_items`

| Column | Type | Constraints / notes |
|---|---|---|
| `id` | BIGINT UNSIGNED | PK |
| `order_id` | BIGINT UNSIGNED | FK orders RESTRICT; retain transaction history |
| `product_id` | BIGINT UNSIGNED NULL | FK products SET NULL; optional historical reference |
| `product_variant_id` | BIGINT UNSIGNED NULL | FK variants SET NULL |
| `product_name` | VARCHAR(150) | Immutable snapshot |
| `sku` | VARCHAR(80) | Immutable snapshot |
| `variant_label` | VARCHAR(180) | Immutable size/color/options text |
| `unit_price` | DECIMAL(12,2) | Price at purchase |
| `quantity` | INT UNSIGNED | Positive |
| `subtotal` | DECIMAL(12,2) | Unit price × quantity |
| `created_at`, `updated_at` | TIMESTAMP | Snapshot rows are not edited for catalog changes |

Order item snapshots are authoritative for customer receipt/history. FK links
are convenience only; historical records remain comprehensible after product
archive or deletion. MVP has no per-line discount or separate line-total
columns.

### 3.11 `payments`

Tabel dan lifecycle ini baru digunakan pada tahap integrasi payment setelah
provider/alur disetujui; bukan bagian dari order MVP 3.1–3.4.

Satu order dapat memiliki beberapa payment attempt. `order_id` FK; `provider`
code/name; `provider_reference` nullable; `idempotency_key` unique; `amount`
DECIMAL(12,2); `currency` CHAR(3); `status`; `payment_method` nullable;
`paid_at`, `expires_at` nullable; `failure_code` normalized/non-sensitive;
`created_at`, `updated_at`. Unique `(provider, provider_reference)` bila
provider_reference terisi. Lock order dan enforce paling banyak satu settled
payment sesuai aturan provider. Jangan menyimpan PAN/CVV atau credential.

Payment status: `pending`, `paid`, `failed`, `expired`, `cancelled`,
`refund_pending`, `refunded`, `partially_refunded`.

### 3.12 `shipments`

`id`, `order_id` FK, `provider`, `provider_shipment_id` nullable,
`service_code` nullable, `tracking_number` nullable, `tracking_url` nullable,
`status`, `shipping_cost` DECIMAL(12,2), `currency`, `shipped_at`,
`delivered_at`, `last_synced_at`, `failure_code` nullable, timestamps.
Gunakan unique `(provider, provider_shipment_id)` bila ada. Partial shipment
dapat direpresentasikan beberapa shipments, tetapi alokasi order item per
shipment memerlukan tabel `shipment_items` jika fitur tersebut diaktifkan.

Shipment status: `pending`, `ready`, `in_transit`, `delivered`, `failed`,
`returned`, `cancelled`.

### 3.13 `inventory_reservations`, `inventory_movements`

**`inventory_reservations`:** `id`, `product_variant_id` FK,
nullable `order_item_id` unique and nullable `order_id` (FKs are added in the
Phase 3 order migration), `quantity` positive, `status` (`active`, `captured`,
`released`, `expired`), `idempotency_key` nullable unique, `expires_at`,
`captured_at`, `released_at`, timestamps. Expiry adalah 24 jam sejak order
dibuat. Satu order item hanya memiliki satu reservation record; lifecycle
idempotent.

**`inventory_movements`:** `id`, `product_variant_id` FK, nullable
`reservation_id`, `order_id`, `actor_user_id` FK nullable, `movement_type`
(`opening_balance`, `allocation_in`, `allocation_out`, `reserved`, `sale`,
`release`, `restock`, `adjustment`, `return`),
`quantity` positive, `stock_on_hand_delta` signed INT, `stock_reserved_delta`
signed INT, `idempotency_key` unique VARCHAR(140), `reason` required text,
`reference` nullable, `created_at`.

Ledger append-only secara operasional. Reserve: on_hand delta 0, reserved +qty;
capture/sale: on_hand -qty, reserved -qty; release: on_hand 0, reserved -qty.
Restock/adjustment harus mencatat actor dan alasan; opening balance hasil import
tidak memiliki actor. Lock product dan variant row sebelum mutasi counters;
setiap event hanya boleh mengubah counter satu kali. Allocation mencatat satu
movement keluar dan satu movement masuk per target variant dengan key turunan
dari idempotency key operasi.

### 3.14 `webhook_events`

`id`, `provider`, `event_id`, `event_type`, nullable `payment_id` FK,
`status` (`received`, `processing`, `processed`, `failed`, `ignored`),
`payload` JSON yang sudah direduksi/minimasi (hindari data sensitif),
`received_at`, `processed_at`, `last_error_code` nullable, timestamps.
Unique `(provider, event_id)`. Persist event sebelum kerja asynchronous;
signature divalidasi sebelum event domain diproses. Payload retention/encryption
TBD per provider/privacy policy.

### 3.15 `idempotency_keys`

`id`, `user_id` FK, `operation` VARCHAR(80), `key` VARCHAR(100),
`request_hash` CHAR(64), `resource_type` VARCHAR(80) nullable,
`resource_id` BIGINT nullable, `status` (`processing`, `completed`, `failed`),
`expires_at`, timestamps. Unique `(user_id, operation, key)`. Request hash
mencegah key sama dipakai untuk payload berbeda. Jangan menyimpan seluruh
payment/card data di request snapshot.

### 3.16 Optional promotion tables

Fase kupon memerlukan `coupons` (code unique normalized, type/amount,
minimum/maximum, start/end, usage limits, active status) dan
`coupon_redemptions` (coupon, user, order unique/nullable saat reservation,
discount snapshot, status, timestamps). Counter/limit redemption dilakukan
transaksional. Tabel ini belum wajib pada MVP; aturan stacking, tax base,
refund reversal, dan expiry perlu keputusan bisnis.

### 3.17 `audit_logs`

`id`, nullable `actor_user_id` FK, `action`, `subject_type`, `subject_id`,
`request_id`, `ip_hash`/redacted IP sesuai policy, `properties` JSON allowlist
tanpa secret/payment payload sensitif, `created_at`. Append-only untuk aplikasi;
akses dibatasi. Retention TBD.

## 4. Status domain dan relasi

| Domain | Nilai |
|---|---|
| Product | `draft`, `active`, `archived` |
| Cart | `active`, `converted`, `abandoned` |
| Order | `pending_payment`, `confirmed`, `processing`, `shipped`, `completed`, `cancelled`, `expired`, `payment_review` |
| Payment | `pending`, `paid`, `failed`, `expired`, `cancelled`, `refund_pending`, `refunded`, `partially_refunded` |
| Shipment | `pending`, `ready`, `in_transit`, `delivered`, `failed`, `returned`, `cancelled` |
| Reservation | `active`, `captured`, `released`, `expired` |
| Webhook event | `received`, `processing`, `processed`, `failed`, `ignored` |

Transisi hanya melalui domain service dalam DB transaction; jangan mengubah
status dari mass-assigned request. Mapping provider → status internal
didokumentasikan di adapter dan dites.

## 5. Indexes dan constraints

Indexes utama:

- Unique: `users.email`, `categories.slug`, `products.slug`, `variants.sku`,
  `carts.active_user_id` (nullable), `(cart_id, product_variant_id)`,
  `orders.order_number`,
  `(provider, event_id)`, reservation `order_item_id`, idempotency scope,
  movement idempotency.
- Foreign-key indexes pada seluruh FK.
- Katalog: `products(category_id, status, published_at)`,
  `products(status, is_featured, published_at)`, `variants(product_id, is_active)`,
  `images(product_id, sort_order)`.
- Account: `users.status`, `addresses(user_id, is_default)`, `carts(user_id, status)`.
- Account/order: `orders(user_id, created_at)`, `orders(status, expires_at)`,
  `order_items(order_id, id)`,
  `payments(order_id, status)`, `shipments(order_id, status)`.
- Admin search: gunakan prefix/normalized columns atau full-text hanya setelah
  requirement dan query plan diketahui.
- `order_number_sequences.business_date` (primary key),
  `idempotency_keys(expires_at)`, `inventory_reservations(status, expires_at)`,
  `inventory_movements(variant_id, created_at)`,
  `webhook_events(status, received_at)`,
  `audit_logs(subject_type, subject_id, created_at)`.

Constraint:

- Amount >= 0; quantity > 0; `stock_reserved <= stock_on_hand`; valid status
  allowlist; currency code; composite uniqueness. Order checks enforce
  `total = subtotal + shipping_fee`; the domain service loads `shipping_fee`
  from configuration. MVP has no tax or discount columns.
- FK deletion behavior dipilih per histori: RESTRICT untuk katalog yang masih
  direferensikan; SET NULL untuk optional pointer historis; cascade hanya untuk
  dependent ephemeral rows (misalnya cart items/cart yang memang dihapus sesuai
  lifecycle).
- Unique aktif/default cart/address dapat memerlukan application transaction
  atau generated-column strategy; dokumentasikan jika database index tidak
  mendukung partial unique index langsung.

Jangan menambah index tanpa mempertimbangkan cardinality, write cost, dan query
yang benar-benar dijalankan. Gunakan `EXPLAIN` di staging/representative data.

## 6. Transaksi dan data integrity

### Pembuatan order (satu transaction)

1. Reserve idempotency key dan periksa request hash.
2. Lock varian terpilih dengan urutan ID stabil agar mengurangi deadlock.
3. Reload produk/varian/harga dan validasi status, quantity, available stock.
4. Muat ongkir flat Rp10.000 dari konfigurasi server `COMMERCE_SHIPPING_FEE`; jika konfigurasi tidak
   tersedia/valid, gagalkan checkout tanpa fallback. Tidak ada shipping quote,
   pajak otomatis, atau diskon pada MVP.
5. Hitung `subtotal`, `shipping_fee`, dan `total = subtotal + shipping_fee`.
   MVP tidak menyimpan komponen pajak atau diskon.
6. Lock/increment `order_number_sequences` untuk tanggal bisnis terkonfigurasi
   dan alokasikan nomor `SEL-YYYYMMDD-XXXXXX`.
7. Buat order dan immutable `order_items` + address snapshot dengan
   `expires_at = created_at + 24 hours`.
8. Tambah `stock_reserved`, buat reservation dengan deadline yang sama, dan
   tulis ledger movement.
9. Simpan cart conversion/idempotency mapping; commit seluruh perubahan.

Order MVP tidak memanggil payment provider. Integrasi create-payment hanya
dikerjakan setelah provider dan flow disetujui terpisah; jika diaktifkan,
panggilan eksternal dilakukan setelah commit dan tidak menahan row lock.

### Konfirmasi pembayaran

Setelah payment integration disetujui, webhook signature/event identity
diperiksa. Dalam transaction, lock payment,
order, reservations, dan variants; cek amount/currency/reference; jika event
belum diterapkan, set payment paid dan ubah reservations menjadi captured,
kurangi `stock_on_hand` serta `stock_reserved`, tulis ledger, set order
`confirmed`. Jika tidak cocok/late setelah reservation dilepas, tandai
`payment_review`/reconciliation sesuai policy; jangan membuat stok negatif atau
fulfillment otomatis.

### Retur/penghapusan

Gunakan soft delete/archive untuk product/category/variant sesuai kebutuhan.
Image file baru dihapus setelah referensi database dan proses queue diverifikasi.
Order snapshots tidak diubah. User dideaktivasi/anonymized hanya melalui aturan
retensi/privacy yang disetujui.

## 7. Migration strategy

1. Audit schema/data aktual sebelum migration; backup dan definisikan mapping
   dari `products.price/stock/size/color/image` ke base price, variants,
   inventory, dan product_images.
2. Tambah tabel/kolom dalam langkah backward-compatible; deploy kode yang dapat
   membaca format lama dan baru bila deployment bertahap diperlukan.
3. Jalankan `catalog:backfill-legacy` tanpa `--apply` terlebih dahulu. Review
   report: ukuran duplikat dinormalisasi, warna yang mengandung koma ditandai
   ambigu, file gambar hilang diberi warning, stok agregat dipertahankan pada
   bucket non-sellable, dan varian ukuran berawal dari stok nol.
4. Setelah report disetujui, jalankan command dengan `--apply`. Command
   chunked, transactional per produk, idempotent, dan menulis report; manual
   allocation berikutnya wajib memakai inventory service dan ledger.
5. Verifikasi count, FK, total stok, image paths, uniqueness dan transaksi
   sampel sebelum cutover.
6. Ubah read/write path, monitor, lalu hapus kolom lama dalam release terpisah
   setelah rollback window lewat.
7. Migration `down` tidak boleh memberi kesan dapat mengembalikan data yang telah
   hilang; migration destructive membutuhkan backup/approval. Phase 1 `down`
   menolak rollback bila sudah ada variant/image/inventory data atau metadata
   katalog non-default.
8. Uji fresh install, upgrade dari database Laragon yang ada, rollback di test,
   serta MySQL version yang ditargetkan.

Versi MySQL production dan apakah CHECK constraints ditegakkan harus dikonfirmasi.
Jangan mengandalkan SQLite test untuk membuktikan constraint/row-lock MySQL.

## 8. Privacy dan retention

Simpan data seperlunya untuk order, layanan, legal dan keamanan. Batasi akses
alamat, nomor telepon, webhook payload dan audit properties. Jangan log password,
token, payment secrets atau payload card. Kebijakan retensi, penghapusan akun,
anonymization, encrypted backup, serta kewajiban legal/retur memerlukan review
pemilik bisnis sebelum launch.

---

**Referensi:** [PRD.md](./PRD.md), [BUSINESS_FLOW.md](./BUSINESS_FLOW.md),
[IMPLEMENTATION_ROADMAP.md](./IMPLEMENTATION_ROADMAP.md).
