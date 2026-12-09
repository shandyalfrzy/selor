# SÉLOR — Business Flows

Dokumen ini menentukan alur bisnis dan transaksi target. Status adalah status
domain internal yang disimpan di database; label/status provider dipetakan oleh
adapter. Nama provider payment gateway dan shipping aggregator belum dipilih.

| Domain | Status baseline |
|---|---|
| Order | `pending_payment`, `confirmed`, `processing`, `shipped`, `completed`, `cancelled`, `expired`, `payment_review` |
| Payment | `pending`, `paid`, `failed`, `expired`, `cancelled`, `refund_pending`, `refunded`, `partially_refunded` |
| Shipment | `pending`, `ready`, `in_transit`, `delivered`, `failed`, `returned`, `cancelled` |
| Inventory reservation | `active`, `captured`, `released`, `expired` |

Ketiga status transaksi tidak saling menggantikan. Skema authoritative ada di
[DATABASE_DESIGN.md](./DATABASE_DESIGN.md); kebutuhan fitur/security ada di
[PRD.md](./PRD.md).

**Status 2026-12-09:** checkout review Phase 3.2, order creation + inventory reservation + idempotency (`PlaceOrderService`, `POST /checkout`), akses checkout dari Shop & Cart (`Proceed to Checkout`), konfirmasi & detail order customer (`/orders/{order}/confirmation`, `/orders/{order}`, dan ringkasan di `/account`), serta expiry otomatis 24 jam + release stok idempotent (`orders:expire` via Laravel Scheduler setiap 5 menit; memerlukan `schedule:run` cron di server atau `schedule:work` di lokal) telah diimplementasikan. Migration Phase 3.1 belum diterapkan ke `selor_db`, dan integrasi payment gateway (Phase 3.5) tetap menunggu pemilihan provider.

## 1. Registrasi dan login

```mermaid
sequenceDiagram
    actor C as Customer
    participant B as Browser
    participant A as Laravel Auth
    participant DB as MySQL
    participant N as Notification Queue

    C->>B: Isi registrasi
    B->>A: POST registration + CSRF
    A->>A: Rate limit IP + identifier hash
    A->>A: Validate fields/password; normalize email
    A->>DB: Create account + customer role transactionally
    DB-->>A: Account created
    A->>N: Queue verification email (if required)
    A-->>B: Success, regenerate session
    B-->>C: Confirmation / next step
    C->>B: Submit login
    B->>A: POST login + CSRF
    A->>A: Throttle and verify password hash
    A->>DB: Load active user and roles
    A->>A: Regenerate session ID
    A-->>B: Authenticated session
```

### Kondisi dan edge cases

- Email yang telah terpakai menghasilkan pesan aman yang tidak membeberkan data
  lebih dari yang diperlukan oleh UX/security policy.
- Password tidak pernah dicatat atau disimpan plaintext. Email verification,
  reset token, dan session memakai mekanisme framework.
- Login gagal tidak membedakan email tidak ada dan password salah.
- Akun suspended/role tidak sah tidak memperoleh session berhak akses.
- Resend verification dan forgot password memakai limit terpisah.
- Setelah login, hanya redirect ke local/allowlisted path; cegah open redirect.
- Pendaftaran membuat role customer, bukan admin. Pemberian admin membutuhkan
  proses bootstrap/invitation yang aman dan audit.

### Status implementasi Phase 2

- Registrasi membuat user + role `customer` dalam satu transaction, menormalkan
  email, menyimpan password hash, dan tidak menerima field `role`/`status` dari
  request.
- Login memakai guard `web` dengan `status = active`, rotasi session ID, dan
  pesan generic yang sama untuk email tidak ada, password salah, akun suspended,
  atau akun tanpa role customer.
- Logout adalah POST dengan invalidate session dan regenerate CSRF token.
- Password reset memakai broker `customers` yang hanya me-resolve akun role
  customer aktif; broker default `users` tetap terpisah untuk kebutuhan admin di
  masa depan. Respons selalu generic, dan token customer tidak dapat mereset akun
  admin maupun akun customer lain.
  Email verification memakai signed URL Laravel notifications; environment lokal
  memakai mail driver `log`, sehingga tidak ada klaim pengiriman nyata.
- Verifikasi email tersedia, tetapi tidak memblokir cart maupun checkout MVP.
  Customer wajib memiliki akun dan berhasil login; verifikasi dapat
  dikembangkan setelah MVP.
- Rate limit terpusat: login 5/menit per hash email + IP, registrasi 3/menit per
  IP, forgot password 3/menit per IP, resend verification 3/menit per user, cart
  30/menit per user.

## 2. Browsing, product selection, variant selection

```mermaid
flowchart TD
    Start[Customer membuka katalog] --> Active[Server ambil kategori dan produk aktif]
    Active --> Search{Search/filter?}
    Search -->|Ya| Validate[Validasi query, limit panjang dan rate]
    Search -->|Tidak| List[Paginated product listing]
    Validate --> List
    List --> Detail[Customer membuka product detail]
    Detail --> Variant{Pilih varian aktif}
    Variant -->|Tidak tersedia| Explain[Tampilkan unavailable]
    Variant -->|Valid| Price[Server tampilkan harga dan availability saat ini]
    Price --> Auth{Customer signed in?}
    Auth -->|No| Login[Sign in]
    Auth -->|Yes| Cart[Add variant to account cart]
```

Server hanya mempublikasikan produk `active` yang kategori/varian-nya sesuai
kebijakan. Search tidak mengubah inventory. Ketersediaan pada product page
merupakan snapshot dan dapat berubah sebelum checkout; jangan menganggap cart
sebagai reservasi.

Storefront menampilkan active published products dan variant non-legacy.
Customer yang sudah login dapat menambah, mengubah, dan menghapus item pada cart
miliknya sejak Phase 2, tetapi belum dapat checkout. Produk dengan hanya legacy
stock tetap terlihat sebagai unavailable sampai admin melakukan alokasi
terverifikasi.

### Legacy stock import dan alokasi (Phase 1)

```mermaid
sequenceDiagram
    actor A as Administrator
    participant CLI as Backfill Command
    participant DB as MySQL
    participant UI as Inventory Admin
    participant S as Inventory Service

    A->>CLI: catalog:backfill-legacy (dry-run)
    CLI->>DB: Read products in chunks; calculate mapping report
    CLI-->>A: Variants, stock totals, image checks, ambiguities
    A->>CLI: Re-run with --apply after reviewing report
    CLI->>DB: Per product transaction; create zero-stock sizes
    CLI->>DB: Create inactive legacy bucket + opening movement
    A->>UI: Confirm physical count by size
    UI->>S: Allocate legacy quantity + reason + idempotency key
    S->>DB: Lock product, then all variants in stable ID order
    S->>DB: Validate totals and legacy available stock
    S->>DB: Move stock; append allocation_out/allocation_in ledger
    S->>DB: Assert total unchanged; sync legacy product total
    S-->>UI: Success or validation error; no partial mutation
```

Aggregate legacy stock tidak boleh dibagi rata atau ditebak berdasarkan ukuran.
Varian ukuran dibuat dengan stok nol; seluruh stok lama disimpan pada bucket
`is_legacy_unallocated=true`, `is_active=false`, beserta satu
`opening_balance` movement. Dry-run tidak mengubah database; report menandai
warna yang ambigu dan gambar yang tidak tersedia. Apply bersifat idempotent dan
transaksional per produk. Jika jumlah per ukuran belum diverifikasi, bucket
tidak dapat dijual.

Alokasi hanya dapat dilakukan admin dengan alasan dan reference opsional.
Service mengunci product lalu variants dalam urutan stabil, menolak jumlah
melebihi bucket, menulis movement keluar/masuk dengan idempotency key, serta
memeriksa total `stock_on_hand` sebelum dan sesudah. Penyesuaian stok juga
memerlukan actor, alasan, dan tidak boleh mengurangi stok di bawah reservasi.

## 3. Add to cart

1. Customer login; POST add/update/remove dilindungi CSRF, policy, dan cart
   ownership.
2. Server memvalidasi variant aktif, quantity positif dan batas kuantitas, lalu
   upsert `cart_items` berdasarkan `(cart_id, variant_id)`.
3. UI menerima subtotal indikatif dari server, tetapi harga cart bukan
   komitmen harga dan stok belum direservasi.
4. Jika produk/varian dinonaktifkan, tampilkan bahwa item perlu dihapus atau
   diperbarui; jangan membuat order dari item itu.
5. Repeated add request harus punya perilaku idempotent untuk request yang
   sama; quantity tidak boleh diam-diam bertambah karena retry jaringan.

### Status implementasi Phase 2

- `CartService` membuat tepat satu cart `active` per customer; unique
  `carts.active_user_id` menjadi pengaman database dan service menangani race.
- Add/update memakai **absolute quantity**, bukan increment. Request identik
  berulang menghasilkan quantity yang sama dan unique
  `(cart_id, product_variant_id)` mencegah baris ganda.
- Harga baris dihitung dari server: `variant.price_override` bila ada, jika tidak
  `product.base_price`. `unit_price_snapshot` hanya dipakai untuk menandai harga
  berubah; bukan sumber kebenaran checkout.
- Summary menandai item yang varian/produknya nonaktif, legacy, atau stoknya
  kurang. Cart tidak mengubah `stock_on_hand`, `stock_reserved`, atau
  `inventory_reservations`.
- Varian legacy (`is_legacy_unallocated = true`) dan varian nonaktif selalu
  ditolak, termasuk jika ID dikirim langsung.

### Address management (Phase 2)

- Customer hanya dapat melihat dan mengubah alamat miliknya; route model binding
  tetap melewati policy ownership dan ID tampering menghasilkan 403.
- Alamat pertama otomatis default. Setiap mutasi mengunci user row dalam
  transaction, memastikan tepat satu default selama customer punya alamat, dan
  mempromosikan alamat lain ketika default dihapus.
- Alamat memakai soft delete dan `country_code` default `ID`; validasi mencakup
  telepon, kode pos lima digit, dan batas panjang field.

## 4. Shipping amount (Phase 3 MVP)

Ongkir MVP adalah flat **Rp10.000 per order**. Nilainya sama untuk semua alamat,
berat, dan jumlah produk. Customer melihat ongkir sebagai baris terpisah pada
ringkasan checkout; nilai yang sama disimpan sebagai `orders.shipping_fee`
snapshot.

Tarif dibaca dari konfigurasi server `COMMERCE_SHIPPING_FEE`, bukan hardcoded di business logic.
Konfigurasi yang hilang atau tidak valid menggagalkan checkout dengan error
eksplisit; jangan menggunakan nilai fallback, meminta quote aggregator, atau
mengubah total dari input client. Pengiriman fisik/kurir dan aggregator tetap
belum dipilih dan berada di luar kalkulasi ongkir order MVP.

## 5. Checkout review dan order creation (Phase 3 MVP)

```mermaid
sequenceDiagram
    actor C as Customer
    participant UI as Checkout UI
    participant O as Order/Checkout Service
    participant DB as MySQL
    participant Config as Server configuration

    C->>UI: Review cart, choose owned address
    UI->>O: POST checkout + CSRF
    O->>O: Authenticate, ownership, throttle and validate
    O->>DB: Begin transaction; reserve idempotency key
    O->>DB: Lock variants in stable ID order
    O->>DB: Reload status, price, stock and cart
    O->>DB: Verify address belongs to customer
    O->>Config: Read flat shipping amount
    O->>O: Calculate subtotal + Rp10,000 shipping; tax/discount = 0
    O->>DB: Lock/increment daily order-number counter
    O->>DB: Create order + immutable items/address/amount snapshots
    O->>DB: Reserve stock for 24 hours + reservation rows + ledger
    O->>DB: Mark cart converted; link idempotency result
    O->>DB: Commit
    O-->>UI: Order number + total snapshot + expiry/status
    UI-->>C: Show pending order and 24-hour reservation deadline
```

### Required sequence and guarantees

1. Customer harus login; email verification tidak diwajibkan. Cart harus milik
   customer, tidak kosong, dan alamat yang dipilih harus dimiliki customer.
2. Client hanya mengirim variant IDs, quantity, address ID, dan idempotency key.
   Server memuat ulang seluruh harga/katalog; nilai finansial dari client
   diabaikan.
3. Server memvalidasi status produk/varian, harga saat ini, kepemilikan alamat,
   quantity, stok, dan konfigurasi ongkir. Tidak ada kupon, shipping quote,
   pajak otomatis, atau diskon pada MVP.
4. Total dihitung server: `total = subtotal + shipping_fee`; `shipping_fee`
   berasal dari konfigurasi flat Rp10.000 per order. MVP tidak menambah kolom
   pajak atau diskon.
5. Dalam satu DB transaction: reserve idempotency key, lock variant rows pada
   urutan stabil, alokasikan nomor order dari daily counter, buat order/items/
   address/amount snapshots, buat reservation 24 jam, update reserved counter,
   tulis movements, tandai cart converted, lalu commit.
6. Order dimulai `pending_payment`; reservation `active` dengan
   `expires_at = order creation + 24 hours`. Payment gateway belum terintegrasi
   pada fondasi order MVP; jangan menampilkan payment instruction atau
   menganggap order paid.
7. Jika request checkout terulang dengan key dan payload sama, kembalikan order
   yang sama. Jika key sama dengan request hash berbeda, tolak conflict.
8. Jika stok/validasi berubah sebelum commit, rollback seluruh order/reservasi
   dan minta customer memperbarui checkout. Jika konfigurasi ongkir gagal,
   hentikan transaksi tanpa fallback. Payment create/webhook hanya pada tahap
   integrasi terpisah setelah provider dan alurnya disetujui.
9. Format nomor order `SEL-YYYYMMDD-XXXXXX` menggunakan tanggal pada timezone
   aplikasi dan suffix enam digit dari counter database yang dialokasikan
   atomik. Unique constraint wajib; nomor ini bukan otorisasi atau pengganti
   pengecekan ownership.

### Race dan edge cases

- Dua customer membeli unit terakhir: row lock membuat satu transaksi berhasil;
  yang lain mendapat insufficient stock. Tidak ada negative stock.
- Admin mengubah harga saat customer checkout: server memakai harga saat
  transaksi, menampilkan perbedaan dan meminta review/confirm sesuai kebijakan.
- Ongkir tidak bergantung perubahan alamat/berat/jumlah item; konfigurasi tarif
  yang tidak tersedia menghentikan checkout.
- Database commit berhasil tetapi HTTP response hilang: idempotency key
  mengembalikan hasil order yang telah dibuat.
- Counter dan unique constraint mencegah nomor order ganda saat request
  bersamaan; exhaustion enam digit harus gagal eksplisit, bukan mengubah format.
- Cart diubah sesudah order dibuat: order snapshot tidak berubah.

## 6. Payment integration, webhook dan inventory capture (tahap terpisah)

Seluruh alur pada bagian ini berada di luar order MVP. Implementasi menunggu
persetujuan terpisah atas provider, metode, fee, timeout, refund, dan flow.
Jangan memilih provider atau membuat payment attempt/webhook sebelum approval.

```mermaid
sequenceDiagram
    participant G as Gateway (TBD)
    participant WH as Webhook Endpoint
    participant Inbox as Webhook Inbox/Queue
    participant DB as MySQL
    participant Inv as Inventory Service

    G->>WH: Payment event + provider signature
    WH->>WH: Size limit, verify signature/timestamp/provider
    WH->>Inbox: Store unique provider + event ID (durable)
    WH-->>G: Acknowledge according to provider contract
    Inbox->>DB: Lock event, payment, order, reservation and variants
    Inbox->>Inbox: Validate provider ref, amount, currency and transition
    alt valid first success event and reservation active
        Inbox->>DB: Mark payment paid
        Inbox->>Inv: Capture reservation exactly once
        Inv->>DB: on_hand -= qty, reserved -= qty; append movement
        Inbox->>DB: Mark order confirmed; event processed
    else duplicate already processed
        Inbox->>DB: No-op domain effects; mark duplicate processed
    else mismatch, late success, or released reservation
        Inbox->>DB: Record discrepancy; set payment_review when needed
        Inbox->>DB: Do not fulfill or create negative inventory
    end
```

### Webhook protection and processing

- Terima hanya provider route yang dikonfigurasi; verify signature dengan
  algoritma/secret provider yang resmi sebelum mengubah status.
- Validasi event ID, event type, amount, currency, merchant/account reference,
  payment reference dan relasi order.
- Simpan event secara durable dan unique `(provider, event_id)`. Duplicate sah
  mendapat acknowledgement yang kontraknya minta, tanpa side effect kedua.
- Endpoint webhook tidak memakai login/checkout limiter. Proteksi utamanya
  adalah signature, dedupe, payload limit, provider/network controls bila ada,
  anomaly monitoring dan processing idempotent. Batasi khusus webhook hanya
  setelah retry behavior provider dipastikan.
- Webhook endpoint dapat meng-ack setelah event tervalidasi dan tersimpan,
  kemudian process melalui queue; provider-specific response deadline wajib
  dipenuhi.
- Queue retries memakai backoff dan idempotency. Event gagal tetap tersimpan,
  masuk failed state/alert dan dapat direplay setelah investigasi.
- Status berhasil dari redirect browser tidak pernah dianggap bukti pembayaran.

### Payment edge cases

- Event gagal/expired datang setelah payment `paid`: jangan downgrade.
- Success duplicate: no-op yang aman.
- Amount/currency/reference tidak cocok: jangan confirm order; set
  reconciliation/payment_review dan alert.
- Success datang setelah reservasi expired/released: jangan otomatis mengurangi
  stok/fulfill. Catat payment, tandai order `payment_review`, lalu operator
  menyelesaikan refund atau fulfillment sesuai kebijakan.
- Webhook hilang: scheduled reconciliation query status provider dan menerapkan
  transisi idempotent.
- Order dapat memiliki payment attempts berulang hanya jika aturan provider dan
  state mengizinkan. Maksimal satu payment sukses diaktifkan secara
  transaksional.

## 7. Expiry dan cancellation

```mermaid
flowchart TD
    Pending[Order pending_payment; reservation active for 24 hours] --> Paid{Verified payment success before expiry?}
    Paid -->|Ya| Confirm[Capture reservation; order confirmed]
    Paid -->|Tidak / deadline reached| Expire[Lock order and reservation]
    Expire --> Check{Payment already paid?}
    Check -->|Tidak| Release[Release reservation once; order expired/cancelled]
    Check -->|Ya| Review[Set payment_review; do not auto-release sold stock]
    Pending --> Cancel[Customer/admin requests cancellation]
    Cancel --> Decision{Payment status}
    Decision -->|Pending unpaid| Release
    Decision -->|Paid| RefundPolicy[Require approved refund/cancel policy and authorization]
```

- Expiry job memilih pending orders yang `expires_at <= now` (24 jam sejak order
  dibuat), lock order lalu
  mengecek ulang payment/reservation. Release idempotent; movement unik mencegah
  double release.
- Jika belum ada payment success yang telah diverifikasi sampai deadline 24 jam,
  order menjadi `expired`; reservation dilepas dan stok dikembalikan tepat satu
  kali. Job aman dijalankan berulang.
- Customer/admin dapat membatalkan order `pending_payment` sebelum expiry;
  reservation dilepas tepat satu kali dan order menjadi `cancelled`.
- Paid order tidak otomatis dibatalkan atau refund. Cancellation setelah payment
  tunduk kebijakan bisnis/consumer law TBD; require permission, audit, payment
  refund adapter, dan status `refund_pending` sampai konfirmasi provider.
- Jika refund gagal/partial, order/payment status tetap mencerminkan fakta dan
  masuk reconciliation; jangan menghapus transaksi.
- Late payment success setelah expiry memerlukan human/automated policy yang
  disetujui; baseline adalah `payment_review`.

## 8. Fulfillment, tracking, completion

1. Operator melihat order `confirmed`, mengecek item, alamat, fraud/exception
   flags dan status stok.
2. Operator memulai `processing`; perubahan status diaudit.
3. Sistem/operator membuat shipment melalui adapter setelah provider dikonfirmasi.
   Shipment dibuat `pending`/`ready` sesuai hasil; booking gagal tidak mengubah
   order menjadi shipped.
4. Saat barang diserahkan ke carrier dan tracking tersedia, shipment menjadi
   `in_transit`, order `shipped`, dan customer mendapat notifikasi.
5. Tracking webhook/polling dinormalisasi. Duplicate/out-of-order updates tidak
   menurunkan status.
6. Shipment `delivered` menjadi order `completed` hanya menurut aturan
   completion/return window yang dikonfirmasi; aturan saat ini TBD.
7. Partial shipments memerlukan alokasi item per shipment (`shipment_items`)
   sebelum diaktifkan. Jangan menampilkan semua item terkirim jika baru sebagian.

Edge cases: carrier tidak menerima pickup, tracking tidak berubah, return to
sender, delivery exception, alamat tidak valid, order yang sudah refund, dan
provider outage harus masuk antrean operasional dengan pesan jujur, retry dan
audit.

## 9. Admin order management

```mermaid
flowchart LR
    Admin[Authenticated admin] --> Policy[Check role, permission and policy]
    Policy -->|Denied| Deny[403 / safe audit]
    Policy -->|Allowed| Queue[Paginated order queue and filters]
    Queue --> Detail[Order detail: snapshots, payment, shipment, events]
    Detail --> Action{Allowed transition?}
    Action -->|Processing| Process[Validate paid + inventory captured; audit]
    Action -->|Create shipment| Ship[Call adapter; persist normalized shipment]
    Action -->|Cancel/refund| Refund[Check policy, permission, payment and reason]
    Action -->|Manual stock correction| Stock[Lock variant; reason; ledger movement]
    Action -->|Invalid/conflicting| Reject[Reject with actionable message; no partial update]
```

Admin cannot directly edit order total, mark payment paid, or arbitrarily set
shipment delivered. Manual provider reconciliation must record evidence,
operator, reason and timestamp. High-risk permission split/dual approval is a
future control if transaction volume/risk warrants it.

---

**Referensi:** [PRD.md](./PRD.md), [DATABASE_DESIGN.md](./DATABASE_DESIGN.md),
[IMPLEMENTATION_ROADMAP.md](./IMPLEMENTATION_ROADMAP.md).
