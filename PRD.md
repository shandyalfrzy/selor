# SÉLOR — Product Requirements Document

| Atribut | Nilai |
|---|---|
| Product | SÉLOR fashion e-commerce |
| Market | Indonesia |
| Platform | Laravel 12 modular monolith, Blade, Tailwind CSS 4, vanilla JavaScript, MySQL, Vite |
| Checkout model | Account-only; customer harus login |
| Dokumen induk | [MASTER_BLUEPRINT.md](./MASTER_BLUEPRINT.md) |
| Status | Keputusan bisnis Phase 3 MVP disetujui; Phase 3.1 (schema/domain), Phase 3.2 (checkout review), Phase 3.3 (order creation, reservation, idempotency), dan Phase 3.4 MVP (konfirmasi/detail order, expiry 24 jam & release stok) tersedia di repository; migration Phase 3.1 belum diterapkan ke `selor_db`; integrasi payment gateway (Phase 3.5) TBD |

## 1. Ringkasan produk

SÉLOR adalah toko online direct-to-consumer untuk fashion unisex. Pengalaman
public memadukan editorial storytelling dengan katalog dan jalur pembelian yang
praktis. Admin mengelola katalog, varian, ketersediaan, order, pembayaran, serta
pemenuhan pesanan.

**Kondisi saat dokumentasi dibuat:** aplikasi sudah memiliki storefront katalog
dinamis, admin session login, CRUD kategori dan produk, seeder, integrasi gambar
dasar, varian produk dan inventory ledger (Phase 1), serta customer auth,
profile, addresses, dan account-only cart (Phase 2), yang migration-nya telah
diterapkan ke `selor_db`. Keputusan bisnis Phase 3 MVP sudah final. Fondasi
schema/domain Phase 3.1 tersedia di repository, tetapi migration belum
diterapkan ke `selor_db`; halaman checkout review Phase 3.2 kini memvalidasi ulang cart secara
read-only. Order creation, reservation lifecycle, payment, dan shipment belum
diimplementasikan. Payment gateway dan shipping provider belum dipilih.

### Tujuan

- Customer dapat menyelesaikan pembelian melalui alur yang aman dan dapat
  dipahami pada mobile maupun desktop.
- Admin mengoperasikan katalog dan order tanpa mengubah transaksi melalui
  manipulasi langsung client.
- Stok, harga dan status transaksi memiliki jejak serta rekonsiliasi.
- Arsitektur mendukung penggantian provider integrasi dan ekspansi gradual.

### Bukan tujuan MVP

Marketplace multi-vendor, aplikasi native, multi-currency, loyalty points,
personalisasi berbasis ML, live chat, social commerce, dan multi-warehouse
otomatis. Fitur ini tidak boleh menunda alur pembelian inti.

## 2. Roles

| Role | Hak utama |
|---|---|
| Visitor | Melihat katalog/konten publik, mencari dan memfilter produk, mendaftar/login |
| Customer | Mengelola profil dan alamat sendiri, cart sendiri, checkout, melihat order dan tracking |
| Catalog manager | Mengelola kategori, produk, gambar, varian; permission diberikan secara eksplisit |
| Order operator | Melihat dan memproses order, shipment, serta komunikasi status sesuai policy |
| Administrator | Mengelola user/role/konfigurasi yang diizinkan dan semua operasi admin; tidak melewati audit |

Role operasional minimum yang benar-benar diperlukan saat rilis ditentukan
bersama pemilik bisnis. Jangan otomatis memberikan hak administrator kepada semua
user yang login.

## 3. User stories

### Visitor/customer

- Sebagai visitor, saya ingin melihat produk berdasarkan kategori, pencarian,
  harga dan ketersediaan agar dapat menemukan item yang dicari.
- Sebagai customer, saya ingin memilih ukuran/warna dan mengetahui harga serta
  stok varian sebelum menambahkan ke cart.
- Sebagai customer, saya ingin menyimpan alamat, menghitung ongkir dan meninjau
  total final sebelum membuat pembayaran.
- Sebagai customer, saya ingin status order dan tracking yang konsisten dengan
  update payment/shipping.
- Sebagai customer, saya hanya ingin dapat melihat dan mengubah data milik akun
  saya sendiri.

### Admin

- Sebagai catalog manager, saya ingin mengelola produk, gambar, kategori,
  varian, harga dan status publikasi.
- Sebagai order operator, saya ingin memfilter dan melihat detail order,
  memastikan pembayaran, dan memperbarui pemenuhan sesuai status yang sah.
- Sebagai administrator, saya ingin mengelola akses berbasis role dan meninjau
  audit untuk perubahan sensitif.

## 4. Functional requirements

### 4.1 Storefront dan katalog

- **FR-CAT-01:** Homepage menampilkan identitas SÉLOR dan konten katalog dari
  database. Tidak ada harga/stok/produk palsu di Blade.
- **FR-CAT-02:** Kategori, produk aktif, varian aktif, dan gambar dapat dibrowse
  dengan pagination; filter kategori dan pencarian menghasilkan state URL yang
  dapat dibagikan bila layak.
- **FR-CAT-03:** Detail produk menampilkan deskripsi, gambar, harga/price range,
  pilihan varian, stok/availability, serta state tidak tersedia.
- **FR-CAT-04:** Hanya produk yang dipublikasikan dan varian yang aktif tersedia
  bagi customer.
- **FR-CAT-05:** Gambar memakai alt text, ukuran responsif, fallback lokal, dan
  tidak menyebabkan broken image.
- **FR-CAT-06:** Search/filter tervalidasi, dibatasi panjang dan rate-nya.

### 4.2 Identitas dan akun customer

- **FR-ID-01:** Customer dapat daftar, login, logout, reset password dan
  memverifikasi email. Verifikasi email tidak wajib untuk checkout MVP;
  customer cukup memiliki akun dan berhasil login.
- **FR-ID-02:** Customer wajib login untuk menambah cart persisten dan checkout;
  tidak ada guest checkout.
- **FR-ID-03:** Customer dapat mengelola profil dan alamat miliknya sendiri.
- **FR-ID-04:** Admin area memerlukan authentication dan role/permission yang
  sesuai. Akses langsung ke route/resource lain harus ditolak.
- **FR-ID-05:** Session dirotasi setelah autentikasi; operasi perubahan sensitif
  meminta re-authentication bila diperlukan.

### 4.3 Cart

- **FR-CART-01:** Customer dapat menambah, mengubah kuantitas, dan menghapus
  varian pada cart miliknya.
- **FR-CART-02:** Setiap mutasi cart memeriksa varian aktif, batas kuantitas,
  dan ketersediaan saat ini.
- **FR-CART-03:** Harga yang tersimpan pada cart bukan sumber kebenaran checkout;
  server menghitung ulang harga. Promosi tidak tersedia pada MVP dan hanya
  dihitung setelah aturan disetujui di fase lanjutan.
- **FR-CART-04:** Jika harga atau stok berubah, customer melihat perubahan dan
  harus meninjau ulang sebelum checkout.

### Status implementasi Phase 2

- FR-ID-01/02/03 dan FR-CART-01..04 diimplementasikan untuk customer role aktif;
  admin tetap memakai login terpisah dan tidak dapat memakai cart customer.
- Registrasi tidak menerima role/status dari request. Login suspended memakai
  pesan generic yang sama dengan kredensial salah.
- Password reset customer memakai broker `customers` yang hanya me-resolve role
  customer aktif. Endpoint customer tidak dapat meminta atau memproses reset
  untuk akun administrator; broker default `users` tetap tersedia terpisah.
- Mutasi cart bersifat absolute-set dan unique per `(cart_id, variant)`, sehingga
  retry identik tidak menggandakan quantity. Harga server saat ini selalu
  dihitung ulang dan perubahan harga/stok ditandai.
- Email verification tersedia melalui signed URL dan Laravel notification; pada
  environment lokal email masuk ke log, bukan dikirim. Verifikasi tidak
  memblokir cart maupun checkout MVP; kebijakan ini dapat ditinjau setelah MVP.
- Pemilik project mengonfirmasi migration Phase 2 telah diterapkan ke database
  operasional `selor_db`; customer authentication, address management, dan cart
  tersedia pada schema operasional. Phase 3 belum diimplementasikan.

### 4.4 Checkout dan order

- **FR-ORD-01:** Checkout hanya untuk customer login dan cart valid non-kosong.
- **FR-ORD-02:** Customer memilih atau mengonfirmasi alamat miliknya sendiri.
  MVP tidak meminta pemilihan layanan/kurir.
- **FR-ORD-03:** Server menghitung subtotal produk dan menambahkan ongkir flat
  Rp10.000 per order dari konfigurasi server. Tarif tidak bergantung pada
  alamat, berat, atau jumlah produk; ongkir ditampilkan terpisah dan nilainya
  disimpan sebagai snapshot pada order. Client tidak dapat mengoverride nilai.
- **FR-ORD-04:** Tidak ada pajak otomatis, diskon, voucher, atau kode promo pada
  MVP. Total pembayaran MVP tepat subtotal produk + ongkir Rp10.000.
- **FR-ORD-05:** Sebelum membuat order, sistem memvalidasi ulang harga, status
  produk/varian, kepemilikan alamat, dan stok. Perubahan harga/stok meminta
  customer meninjau ulang; tidak ada kupon atau shipping quote pada MVP.
- **FR-ORD-06:** Order menyimpan snapshot nama/varian/SKU/harga/kuantitas,
  alamat, biaya, dan total ketika dibuat. Perubahan katalog tidak mengubah
  riwayat transaksi.
- **FR-ORD-07:** Nomor order mengikuti format `SEL-YYYYMMDD-XXXXXX`, unik dan
  collision-safe. Nomor order hanya identifier/rujukan, bukan bukti otorisasi
  atau pengganti pemeriksaan kepemilikan.
- **FR-ORD-08:** Pembuatan order, order item, reservasi stok, dan idempotency
  record berjalan dalam transaksi database.
- **FR-ORD-09:** Customer dapat melihat daftar dan detail order milik sendiri
  tanpa mengakses order customer lain.
- **FR-ORD-10:** Order yang belum berhasil dibayar kedaluwarsa 24 jam setelah
  dibuat. Expiry mengubah status menjadi `expired` dan melepas reservasi stok
  tepat satu kali secara idempotent.

### 4.5 Pembayaran

- **FR-PAY-01:** Integrasi payment gateway tidak termasuk fondasi order MVP.
  Provider, metode, dan alur pembayaran harus disetujui terpisah; sampai itu
  dilakukan, tidak ada asumsi gateway atau status paid otomatis.
- **FR-PAY-02:** Setelah integrasi disetujui, payment create memakai reference/
  idempotency provider agar retry jaringan tidak membuat payment attempt ganda.
- **FR-PAY-03:** Status pembayaran diperbarui dari response provider yang
  diverifikasi dan webhook, bukan redirect/browser callback saja.
- **FR-PAY-04:** Webhook memverifikasi signature dan identitas transaksi,
  menolak payload tidak valid, serta memproses event idempotently.
- **FR-PAY-05:** Webhook yang sah tidak ditolak oleh limiter login/checkout;
  gunakan signature verification, provider-specific controls, payload limits,
  dedupe, observability, dan limiter khusus hanya bila tidak mengganggu retry.
- **FR-PAY-06:** Payment timeout/failure/late success memiliki aturan eksplisit
  dan dapat direkonsiliasi. Jangan menandai order lunas dari input customer.

### 4.6 Inventory

- **FR-INV-01:** Stok tersedia bersumber dari varian dan tidak boleh kurang dari
  nol.
- **FR-INV-02:** Checkout mengunci baris varian dan membuat reservasi atomik
  selama 24 jam sejak order dibuat.
- **FR-INV-03:** Pembayaran sukses mengubah reservasi menjadi penjualan; order
  unpaid yang expired atau dibatalkan melepaskan reservasi satu kali secara
  idempotent. Capture setelah pembayaran hanya diaktifkan bersama integrasi
  pembayaran yang disetujui.
- **FR-INV-04:** Setiap perubahan stok/reservasi dicatat pada ledger dengan
  actor/reason/reference yang dapat ditelusuri.
- **FR-INV-05:** Perubahan manual oleh admin divalidasi permission dan alasan.

### 4.7 Pengiriman dan pemenuhan

- **FR-SHIP-01:** Ongkir MVP adalah flat Rp10.000 per order, berasal dari
  konfigurasi server, ditampilkan terpisah, dan tidak bergantung alamat,
  berat, atau jumlah produk.
- **FR-SHIP-02:** Ongkir disimpan sebagai snapshot order. Pemilihan kurir,
  shipping quote, dan shipping aggregator bukan bagian dari checkout MVP.
- **FR-SHIP-03:** Shipment dibuat setelah order berstatus pembayaran sah dan
  operator/otomasi memulai fulfillment; provider fulfillment belum dipilih.
- **FR-SHIP-04:** Tracking disimpan sebagai snapshot/reference provider dan
  status internal dinormalisasi. Provider tidak dipilih pada dokumen ini.
- **FR-SHIP-05:** Admin dapat meninjau order, konfirmasi proses/pick-pack,
  membuat shipment, dan menangani kegagalan/cancel sesuai aturan.

### 4.8 Admin, konten dan laporan

- **FR-ADM-01:** CRUD kategori, produk, gambar dan varian hanya oleh role yang
  diizinkan.
- **FR-ADM-02:** Penghapusan produk yang punya histori transaksi tidak merusak
  order-item snapshot; gunakan archive/soft delete sesuai relasi.
- **FR-ADM-03:** Dashboard menghitung data dari database. Grafik hanya dibuat
  bila keputusan operasional dan data memadai.
- **FR-ADM-04:** Order, payment, shipment, inventory adjustment, role change,
  dan aksi sensitif memiliki audit trail.
- **FR-ADM-05:** Tampilkan feedback berhasil/gagal dan error field-level tanpa
  membocorkan stack trace atau provider secret.

## 5. Status transaksi dan aturan bisnis

Status authoritative dan transisi normatif didokumentasikan di
[BUSINESS_FLOW.md](./BUSINESS_FLOW.md); storage dan relasi di
[DATABASE_DESIGN.md](./DATABASE_DESIGN.md).

| Entitas | Status baseline |
|---|---|
| Order | `pending_payment`, `confirmed`, `processing`, `shipped`, `completed`, `cancelled`, `expired`, `payment_review` |
| Payment | `pending`, `paid`, `failed`, `expired`, `cancelled`, `refund_pending`, `refunded`, `partially_refunded` |
| Shipment | `pending`, `ready`, `in_transit`, `delivered`, `failed`, `returned`, `cancelled` |

Status order, payment dan shipment adalah state terpisah; jangan menyimpulkan
shipment delivered hanya dari order completed atau payment paid.

### Aturan inti

1. Semua uang disimpan sebagai decimal dengan currency eksplisit (`IDR` untuk
   baseline). Perhitungan menggunakan aturan pembulatan yang tunggal dan diuji.
2. Harga authoritative dari server. Perubahan harga setelah cart dibuat
   ditampilkan kembali sebelum order dibuat.
3. Satu order mengandung satu snapshot alamat dan item pada saat transaksi.
4. Stok divalidasi dan direservasi pada pembuatan order menggunakan row lock
   selama 24 jam. Order unpaid menjadi `expired`; release stok idempotent.
   Stok fisik dikurangi saat pembayaran terverifikasi melalui integrasi yang
   disetujui.
5. Callback browser tidak membuktikan pembayaran. Webhook/rekonsiliasi server
   yang terverifikasi menentukan status.
6. Order yang sudah paid tidak expired otomatis. Pembatalan paid memerlukan
   aturan refund dan audit; aturan final TBD.
7. Peristiwa provider dapat duplikat, tidak berurutan, atau terlambat. Transition
   harus memvalidasi state saat ini dan menjaga data finansial konsisten.
8. Hard delete dilarang untuk user/order/payment/inventory yang dibutuhkan
   historis atau audit; gunakan soft-delete/archive dan snapshot.
9. MVP tidak menerapkan pajak otomatis atau sistem diskon, voucher, maupun
   kode promo. Fitur tersebut memerlukan persetujuan dan scope lanjutan.
10. Tidak menampilkan alamat/kontak kebijakan fiktif.

## 6. Feature prioritization

### MVP — fondasi checkout dan order

Order MVP mencakup alur browse → login → varian → cart → pilih alamat → review
checkout → order dengan snapshot dan reservasi stok 24 jam → order history,
cancellation, dan expiry. Ongkir flat Rp10.000 per order; total hanya subtotal
produk + ongkir. Payment gateway dan shipping provider tidak diasumsikan dan
tetap menjadi persetujuan/integrasi terpisah sebelum transaksi berbayar dapat
diaktifkan.

- Catalog product/variant/image/category, pagination, search/filter.
- Customer registration, login, reset password; verifikasi email tersedia
  tetapi tidak wajib untuk checkout MVP.
- Alamat customer ownership-scoped.
- Cart persisten account-only.
- Checkout dengan server calculation, ongkir flat dari konfigurasi, inventory
  reservation/expiry, order snapshots dan idempotency.
- Order history, ownership, cancellation unpaid, dan expiry idempotent.
- Payment gateway dan webhook hanya setelah provider/alur disetujui pada tahap
  terpisah; fulfillment provider juga belum dipilih.
- Admin catalog + order operations dan audit minimal.
- Logging, queue, backup, monitoring operasional dasar, security dan testing.

### Pengembangan lanjutan

- Kupon/promo yang terdefinisi, pembatalan/refund workflow, return/exchange,
  shipment label/tracking otomatis, email transactional, laporan penjualan,
  admin role terpisah, bulk import/export, SEO produk lanjutan, cache/CDN.
- Multi-provider failover hanya setelah adapter pertama dan reconciliation stabil.

### Opsional

- Wishlist, review/rating terverifikasi, loyalty points, rekomendasi,
  multi-warehouse, gift card, multi-currency, aplikasi mobile, marketplace.
- Chart.js dashboard bila pertanyaan bisnis dan volume data membenarkan.

## 7. Non-functional requirements

### 7.1 Security

- **Authentication/authorization:** Laravel authentication; policy/gate per
  resource dan operasi; deny-by-default pada admin; customer ownership check
  pada setiap endpoint/query.
- **Password/session:** Laravel hashing (Argon2id/bcrypt sesuai deployment),
  reset token aman, session ID regenerate setelah login/perubahan privilege,
  logout invalidates session dan token; production cookie Secure, HttpOnly,
  SameSite sesuai flow, TLS wajib.
- **CSRF/XSS/SQLi:** CSRF pada form state-changing; Blade escaping default,
  sanitasi hanya jika rich text diperkenalkan; Eloquent parameter binding;
  raw expression harus direview.
- **Mass assignment:** `$fillable`/DTO allowlist dan validated input saja;
  jangan `request()->all()` untuk persistensi.
- **File upload:** allowlist format/ukuran, verifikasi MIME/content, random
  storage key, jangan menerima executable, public/private disk sesuai kebutuhan,
  otorisasi download private, hapus/retensi tanpa menghapus file yang direferensikan.
- **Business integrity:** server hitung harga dan ongkir dari konfigurasi; total
  MVP = subtotal + ongkir flat Rp10.000, tanpa pajak atau diskon otomatis.
  Validasi currency/provider amount/reference saat payment integration diaktifkan;
  lock stok; jangan percaya field status maupun total client.
- **Webhook:** signature verification mengikuti provider, timestamp/replay
  control bila tersedia, event unique key, idempotent handler, minimal data,
  log redaction dan manual reconciliation.
- **Secrets/transport:** `.env`/secret manager, rotasi credentials, HTTPS,
  security headers (CSP disesuaikan Vite/assets, HSTS di HTTPS, frame/content
  type/referrer protections), least-privilege DB credentials.
- **Audit/privacy:** audit aksi admin sensitif, akses data customer terbatas,
  retention dan hak penghapusan mengikuti kebijakan/privacy law yang berlaku;
  aturan legal final perlu konfirmasi.

### 7.2 Rate limiting

Baseline awal; sesuaikan setelah ada data trafik, risiko fraud, dan karakter
provider. Gunakan middleware bernama/konfigurasi terpusat, bukan limiter global
yang tanpa sengaja memblokir integrasi. Batas untuk shipping quote dan coupon
validation hanya berlaku jika fitur/provider tersebut disetujui dan diaktifkan;
keduanya bukan endpoint checkout MVP.

| Endpoint/aktivitas | Baseline |
|---|---:|
| Login | 5 attempts/minute |
| Registration | 3 requests/minute |
| Forgot password | 3 requests/minute |
| Email verification resend | 3 requests/minute |
| Product search | 60 requests/minute |
| Cart operations | 30 requests/minute |
| Checkout | 5 requests/minute |
| Shipping quote (future integration) | 20 requests/minute |
| Coupon validation (future feature) | 10 requests/minute |
| Sensitive admin actions | 30 requests/minute |

Gunakan key berdasarkan **IP** untuk visitor/login/pre-auth; **user ID** untuk
aksi account setelah login; pada operasi berisiko gunakan kombinasi `user ID +
IP` atau `IP + normalized identifier` (misalnya email hash) untuk membatasi
rotasi salah satu dimensi. Jangan menyimpan email mentah sebagai rate-limit key.
Pertimbangkan shared cache di multi-instance deployment agar limit konsisten.
Login harus memberi error generik dan mencegah enumeration. Hindari limiter
berbasis user saja yang memungkinkan penyerang mengunci akun korban.

**Payment webhook bukan endpoint customer:** signature verification, event
dedupe/idempotency, payload size limit, network/provider controls jika tersedia,
monitoring, dan retry yang aman adalah kontrol utama. Jangan menerapkan limiter
login/checkout. Provider retry sah harus diterima; bila perlu limiter khusus,
nilainya dan burst handling disepakati per provider dan tidak membuang event.

### 7.3 Performance

- Index foreign keys, unique identifiers, status/date query patterns dan
  lookup provider; verifikasi dengan `EXPLAIN` terhadap query aktual.
- Eager load kategori/varian/gambar yang dipakai; cegah N+1.
- Paginate katalog dan admin; batasi parameter sort/filter.
- Optimasi gambar (format/resolusi/compression/thumbnail) dan lazy-load media
  di bawah fold; jangan memuat gambar full-resolution untuk thumbnail.
- Cache kategori dan product listing terpublikasi dengan invalidation saat admin
  mengubah data. Jangan cache final cart/stock/payment sebagai kebenaran.
- Queue email, webhook follow-up, image processing, tracking polling dan laporan
  berat. Proses checkout/stock transaction tetap sinkron seperlunya dan singkat.
- Vite production build, minifikasi, cache headers untuk fingerprinted assets.
- Test responsive performance pada mobile; target Core Web Vitals final diukur
  setelah deployment nyata. Jangan mengarang SLO sebelum baseline.

### 7.4 Reliability

- Gunakan DB transaction dan lock baris variant saat reserve/finalize/release.
- Cegah overselling dengan availability check dan conditional state transitions.
- Payment/order/event/idempotency keys disimpan dengan unique constraint.
- Webhook retry aman, job attempts/backoff/timeout terkonfigurasi, failed jobs
  dipantau dan dapat di-replay setelah diagnosis.
- Scheduler menutup order/reservation yang expired secara idempotent.
- Rekonsiliasi berkala mencocokkan status gateway, order lokal, shipment dan
  ledger; discrepancy membuat alert/ticket, tidak diubah diam-diam.
- Backup terenkripsi dan restore drill; RPO/RTO final TBD.

### 7.5 Maintainability

- Form Request untuk validasi input; Policy/Middleware untuk otorisasi.
- Service/use-case layer untuk transaksi lintas model dan business rules.
- Provider contracts dan adapter; mapping status eksternal terisolasi.
- Modular boundaries, naming dan status transitions konsisten dengan dokumen.
- Hindari controller gemuk dan query di Blade; gunakan Eloquent.
- Schema perubahan incremental dan backward-compatible bila deployment rolling.

### 7.6 Testing & operations

- Unit tests untuk money calculation, state transition, inventory availability
  dan provider mapping.
- Feature tests untuk account, cart, checkout, order ownership dan admin role.
- Authorization tests: role salah, user lain, ID tampering dan inactive record.
- Setelah integrasi disetujui, sandbox tests payment/shipping mencakup signature
  valid/tidak valid, duplicate, out-of-order, retry dan amount mismatch.
- Inventory concurrency tests menggunakan MySQL/config setara production;
  SQLite test saja tidak cukup membuktikan row-lock behavior.
- Queue failed-job/retry, scheduled expiry dan order reconciliation tests.
- Production log/monitoring, alert webhook failure, queue backlog, payment
  mismatch, oversell attempt dan disk/storage failure.
- Backup, restore drill dan deployment checklist wajib sebelum launch.

## 8. Error handling

| Kondisi | Perilaku |
|---|---|
| Validasi gagal | Tampilkan error dekat field, pertahankan input aman, jangan simpan sebagian |
| Stok tidak cukup | Tolak pembuatan order/quantity, beri opsi refresh; jangan buat payment |
| Harga/quote berubah | Tampilkan total terbaru dan minta customer mengonfirmasi ulang |
| Payment provider timeout | Pertahankan status pending dengan reference/idempotency; cek status provider sebelum retry/create baru |
| Webhook signature invalid | Tolak, log metadata yang tidak sensitif, alert jika berulang; tidak mengubah transaksi |
| Webhook duplicate | Return acknowledgement sesuai kontrak provider tanpa menggandakan efek |
| Provider event late/conflict | Catat, masuk rekonsiliasi/payment_review; jangan fulfill otomatis |
| Ongkir tidak dapat dimuat dari konfigurasi | Gagalkan checkout secara jelas; jangan gunakan tarif fallback yang tidak sah |
| Shipping booking gagal (integrasi lanjutan) | Jangan klaim order terkirim; beri status operasional dan jalur retry/manual |
| Unauthorized/ownership mismatch | Deny, respons aman tanpa membocorkan keberadaan record bila perlu |
| Unexpected exception | Log correlation ID, tampilkan pesan generik, jangan expose stack trace/secrets |

## 9. Acceptance criteria

### Order MVP release gate (Phase 3.1–3.4)

- Catalog, category, product, variant, dan image hanya menampilkan data aktif
  yang tervalidasi; pagination/search/filter berfungsi.
- Registration/login/reset, account-only checkout tanpa syarat verifikasi email,
  session security, role protection dan resource ownership diuji.
- Customer tidak bisa mengubah harga, stok, total, payment status, atau order milik orang lain melalui request client.
- Checkout membuat tepat satu order per idempotency key; ongkir selalu Rp10.000
  dari konfigurasi dan tersimpan sebagai snapshot; total tepat subtotal + ongkir,
  tanpa pajak/diskon otomatis.
- Nomor order sesuai format dan unik; reservation 24 jam, expiry/cancellation
  release stok idempotent; concurrency tidak membuat stok negatif/oversold.
- Tidak ada payment gateway atau shipping quote yang dianggap tersedia pada
  order MVP.
- Admin dapat melakukan operasi sesuai permission dan semua aksi sensitif
  diaudit.
- Backup/restore diuji, queue failure dimonitor, deployment checklist selesai.
- Design responsive/accessibility mengikuti [Design System.md](./Design%20System.md).

Integrasi pembayaran, webhook, sandbox, dan persetujuan produksi menjadi release
gate terpisah setelah provider serta alur bisnis disetujui.

### Acceptance tiap perubahan

Setiap fitur harus memiliki Form Request/policy bila relevan, test happy path dan
failure path, migration rollback/forward check, log/error yang jelas, dan
komponen responsive/accessibility yang sesuai.

---

**Referensi:** [MASTER_BLUEPRINT.md](./MASTER_BLUEPRINT.md),
[DATABASE_DESIGN.md](./DATABASE_DESIGN.md),
[BUSINESS_FLOW.md](./BUSINESS_FLOW.md),
[IMPLEMENTATION_ROADMAP.md](./IMPLEMENTATION_ROADMAP.md).
