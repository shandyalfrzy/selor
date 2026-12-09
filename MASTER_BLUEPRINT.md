# SÉLOR — Master Blueprint

> **Dokumen acuan tertinggi proyek.** Jika keputusan dokumen turunan berbeda
> dengan dokumen ini, gunakan dokumen ini sebagai sumber kebenaran dan perbarui
> dokumen yang bertentangan sebelum implementasi.

| Atribut | Keputusan |
|---|---|
| Brand | SÉLOR |
| Tagline | Defined by Simplicity. |
| Bisnis | Fashion e-commerce untuk pasar Indonesia |
| Arsitektur | Laravel 12 modular monolith |
| Backend dan ORM | PHP, Laravel 12, Eloquent |
| Database | MySQL |
| UI | Laravel Blade, Tailwind CSS 4, vanilla JavaScript |
| Bahasa UI utama | English (public storefront, auth, account, cart, admin) |
| Asset build | Vite |
| Ikon | Inline SVG fungsional (tanpa paket ikon terpisah) |
| Strategi | Implementasi bertahap, MVP terlebih dahulu |
| Checkout | Akun customer wajib login |
| Pembayaran | Gateway/provider TBD; integrasi dipisahkan dari order MVP sampai provider dan alurnya disetujui |
| Pengiriman | Ongkir MVP flat Rp10.000/order; aggregator/kurir untuk fulfillment TBD |
| Status dokumen | Phase 0–2 selesai dan diterapkan ke `selor_db` (2026-12-01); Phase 3.1 (schema/domain), Phase 3.2 (checkout review), Phase 3.3 (order creation, reservation, idempotency), dan Phase 3.4 MVP (konfirmasi/detail order, expiry 24 jam & release stok) tersedia di repository (2026-12-09), tetapi migration Phase 3.1 belum diterapkan ke `selor_db`; Phase 3.5 (payment integration) belum diimplementasikan |

## 1. Visi dan tujuan

SÉLOR berkembang dari katalog fashion menjadi toko online yang dapat
dioperasikan: customer dapat menemukan produk, memilih varian, membuat akun,
checkout, membayar, dan melacak pengiriman; tim SÉLOR dapat mengelola katalog,
stok, order, dan layanan pelanggan dari area admin.

### Tujuan bisnis

1. Menyediakan pengalaman belanja yang terpercaya dan mudah dipakai di Indonesia.
2. Menjaga positioning internal Quiet Luxury × Korean Minimalism × Modern Editorial
   dengan ekspresi visual yang ditetapkan di [Design System.md](./Design%20System.md)
   (modern minimalism, system sans-serif, permukaan netral, bahasa UI utama English)
   tanpa mengorbankan kejelasan harga, stok, ongkir, dan status pesanan.
3. Membuat katalog, transaksi, pembayaran, dan pengiriman bersumber dari data
   server yang dapat diaudit.
4. Memulai dari jalur pembelian end-to-end yang kecil, lalu menambah kemampuan
   berdasarkan kebutuhan dan bukti operasional.
5. Menghindari ketergantungan pada satu payment gateway atau shipping aggregator.

## 2. Positioning dan audiens

**Positioning:** SÉLOR adalah brand fashion unisex kontemporer yang menyajikan
wardrobe essentials dengan presentasi terkurasi, tenang, dan editorial.

**Audiens utama:** pembeli fashion di Indonesia yang menghargai siluet
minimalis, kemudahan memadukan pakaian, foto yang informatif, dan checkout yang
jelas di perangkat mobile. Segmentasi usia, rentang harga final, persona
terukur, dan klaim material belum ditetapkan; jangan mengarangnya.

**Model bisnis baseline:** direct-to-consumer melalui storefront SÉLOR. Produk
dijual berdasarkan varian dan harga yang disetujui admin. Order MVP memakai
ongkir flat Rp10.000 per order, tanpa pajak otomatis atau diskon/promo. Payment
gateway dan layanan pengiriman belum dipilih; integrasi pembayaran bukan bagian
dari fondasi order MVP dan hanya dapat dimulai setelah provider serta alurnya
disetujui. Kebijakan retur, wilayah layanan, dan SLA operasional tetap TBD.

### Keputusan bisnis Phase 3 MVP (final)

| Area | Keputusan |
|---|---|
| Checkout | Customer harus memiliki akun dan login; verifikasi email tidak wajib untuk checkout MVP |
| Ongkir | Rp10.000 flat per order, tidak bergantung alamat, berat, atau jumlah produk; ditampilkan terpisah dan disimpan sebagai snapshot |
| Tarif ongkir | Nilai berasal dari konfigurasi server, bukan konstanta di business logic |
| Total | Subtotal produk + ongkir; tidak ada pajak otomatis, diskon, voucher, atau kode promo pada MVP |
| Reservasi stok | Berlaku 24 jam sejak order dibuat; unpaid order menjadi `expired` saat deadline dan stok dilepas tepat satu kali secara idempotent |
| Nomor order | `SEL-YYYYMMDD-XXXXXX` dengan suffix enam digit; unik dan collision-safe, hanya identifier tampilan/rujukan, bukan otorisasi |
| Integrasi | Gateway pembayaran serta shipping aggregator/kurir belum dipilih; payment integration berada di tahap terpisah setelah approval |

## 3. Prinsip produk

- **Trust first:** harga, stok, ongkir, identitas merchant, syarat transaksi,
  dan status order transparan sebelum customer membayar.
- **Server is authoritative:** client hanya mengirim pilihan/kuantitas; server
  memuat ulang harga, ongkir dari konfigurasi, hak akses, dan ketersediaan stok.
  Total Phase 3 MVP adalah subtotal produk + ongkir flat; pajak dan diskon bernilai nol.
- **No silent financial state:** pembayaran yang terlambat, konflik stok,
  kegagalan provider, atau refund perlu status dan jalur rekonsiliasi eksplisit.
- **Small vertical slices:** bangun, uji, dan rilis alur nyata per fase.
- **No invented claims/data:** jangan menampilkan rating, stok, penjualan,
  kebijakan, material, atau kontak yang tidak bersumber dari data terverifikasi.
- **Maintainable by default:** validasi, policy, service, provider adapter,
  logging, dan tes ditempatkan pada tanggung jawab yang tepat.

## 4. Technology stack

| Area | Keputusan dan batasan |
|---|---|
| Runtime | PHP yang didukung Laravel 12; kompatibilitas diuji pada versi PHP deployment yang dipilih |
| Application | Laravel 12, modular monolith, MVC dengan domain modules |
| Persistence | MySQL dan Eloquent; skema berkembang melalui migration |
| Web UI | Blade server-rendered, Tailwind CSS 4, vanilla JavaScript |
| Build | Vite |
| Icons | Small functional inline SVG icons; tidak ada paket ikon eksternal terpasang |
| Charts | Chart.js hanya jika kebutuhan laporan memerlukannya; bukan dependency default |
| Queue/cache | Laravel queue/cache abstraction; production driver dan infrastructure TBD |
| Payment/shipping | Provider-agnostic contracts/adapters; tidak ada provider yang dipilih |
| Testing | PHPUnit mengikuti baseline repository; feature, unit, authorization, concurrency, provider sandbox |

**Baseline repository aktual (2026-12-01):** aplikasi berjalan di atas
Laravel 12 (`^12.0`), PHP `^8.2`, MySQL/Laragon lokal (`selor_db`), Tailwind CSS 4
(`@tailwindcss/vite`), dan Vite 6 (`vite`). `package.json` dan `composer.json`
tidak memasang Alpine.js, Chart.js, maupun Lucide Icons. Bahasa utama seluruh
antarmuka website adalah English sesuai [Design System.md](./Design%20System.md).

- **Phase 1 (selesai dan diterapkan ke `selor_db`):** kategori, produk,
  `product_variants`, `product_images`, `inventory_reservations`, dan ledger
  `inventory_movements` beserta storefront katalog dan manajemen inventori admin.
- **Phase 2 (selesai dan diterapkan ke `selor_db`):** autentikasi customer
  (registrasi, login, logout, verifikasi email, password reset broker `customers`),
  profil, `addresses` milik customer, serta `carts` dan `cart_items` account-only.
- **Phase 3.1–3.4 MVP (tersedia di repository, 2026-12-09):** schema/domain
  foundation, checkout review, order creation (`POST /checkout`, `PlaceOrderService`),
  atomic inventory reservation & idempotency (`idempotency_keys`), konfirmasi &
  detail order customer (`/orders/{order}/confirmation`, `/orders/{order}`),
  serta 24-hour expiry & idempotent stock release (`orders:expire`). Migration
  Phase 3.1 belum diterapkan ke `selor_db`. Halaman Contact juga telah
  diperbarui dengan email resmi (`admin_selor@gmail.com`) dan WhatsApp
  (`+62 852 1234 5678`).
- **Belum diimplementasikan (Phase 3.5+):** `payments`, `shipments`,
  `webhook_events`, `audit_logs`, dan payment gateway integration setelah approval.
  Keputusan bisnis dasar Phase 3 sudah final; urutan implementasinya adalah
  3.1 schema/domain foundation → 3.2 checkout review → 3.3
  order creation/reservation/idempotency → 3.4 order
  history/cancellation/expiry → 3.5 payment integration terpisah setelah approval.
  Flat shipping MVP tidak memerlukan shipping aggregator.
  Detail tahap mengacu pada [IMPLEMENTATION_ROADMAP.md](./IMPLEMENTATION_ROADMAP.md).
  Checkout review menggunakan design tokens dan aturan aksesibilitas pada
  [Design System.md](./Design%20System.md).

## 5. Arsitektur sistem

```mermaid
flowchart LR
    Browser[Customer / Admin Browser]
    Web[Laravel Web Layer<br/>Routes, Middleware, Form Requests]
    Modules[Domain Modules<br/>Catalog, Identity, Cart, Checkout,<br/>Payments, Fulfillment, Admin]
    DB[(MySQL)]
    Queue[Queue / Scheduled Jobs]
    Payment[Payment Gateway<br/>provider TBD]
    Shipping[Shipping Aggregator<br/>provider TBD]
    Mail[Email / Notification Provider<br/>TBD]
    Storage[Private / Public Object Storage<br/>driver TBD]

    Browser --> Web
    Web --> Modules
    Modules --> DB
    Modules --> Queue
    Modules --> Payment
    Modules --> Shipping
    Queue --> Payment
    Queue --> Shipping
    Queue --> Mail
    Modules --> Storage
    Payment -->|signed webhook| Web
```

Laravel tetap satu deployable application dan satu domain transaksi database.
Modul adalah batas tanggung jawab kode, bukan microservice. Modul berkomunikasi
melalui service/contract yang jelas; jangan membuat HTTP call internal antar
modul.

### Organisasi modul

Lokasi final mengikuti konvensi repository dan dapat berupa subnamespace
`app/Domain` atau struktur modular setara:

| Modul | Tanggung jawab |
|---|---|
| Identity & Access | Akun, autentikasi, verifikasi, role/permission, alamat, policy |
| Catalog | Kategori, produk, varian, gambar, pencarian, status publikasi |
| Inventory | Stok fisik, reservasi, ledger pergerakan, penguncian dan rekonsiliasi |
| Cart | Keranjang milik customer, item varian, validasi ketersediaan |
| Checkout & Orders | Kalkulasi server, alamat snapshot, order dan order-item snapshot |
| Payments | Payment lifecycle, gateway contracts/adapters, webhook inbox/idempotency |
| Fulfillment | Quote, shipment, label jika tersedia, tracking, status pengiriman |
| Promotions | Kupon dan redemption; fase lanjutan setelah aturan disetujui |
| Admin & Reporting | UI operasional, policy, audit, ringkasan berdasarkan data nyata |
| Shared | Money/currency helpers, clocks, IDs, logging conventions; hindari dumping ground |

### Lapisan aplikasi

1. **HTTP:** routes tipis, middleware, authentication, rate limiting, Form
   Requests, authorization sebelum perubahan.
2. **Application/domain services:** use case transaksi seperti `CreateOrder`,
   `ConfirmPayment`, `ExpireOrder`, `ReserveInventory`, dan orchestration provider.
3. **Models/repositories:** Eloquent untuk relasi dan persistence; query kompleks
   memiliki pemilik yang jelas dan diuji.
4. **Adapters:** gateway, aggregator, email dan storage di belakang contract agar
   provider dapat diganti tanpa mengubah business rules.
5. **Jobs/events:** operasi asynchronous yang dapat diulang dengan aman,
   idempotency key, backoff, timeout, dan failed-job handling.

Tidak perlu menambah repository abstraction untuk setiap model secara otomatis.
Gunakan abstraction ketika ada batas integrasi, variasi provider, atau kebutuhan
test yang nyata.

## 6. External integrations

| Integrasi | Pola | Belum diputuskan |
|---|---|---|
| Payment gateway | `PaymentGateway` contract; create/expire/refund bila provider mendukung; webhook verification dan normalisasi event | Provider, metode pembayaran, biaya, settlement, refund SLA, sandbox credentials |
| Shipping/fulfillment provider | `ShippingProvider` contract untuk booking/cancel/tracking setelah dipilih; tidak menghitung ongkir Phase 3 MVP | Provider, kurir, cakupan, SLA, dan biaya fulfillment |
| Email | Laravel Notifications/Mail di belakang konfigurasi environment | SMTP/provider, template, domain pengirim |
| Media storage | Laravel Filesystem disk; optimasi gambar dan private/public access sesuai use case | Local vs object storage/CDN dan retensi |

Midtrans, Xendit, Biteship, atau provider lain hanya kandidat, bukan pilihan
arsitektur yang telah dikonfirmasi. Adapter harus memetakan respons eksternal
menjadi status domain internal; jangan menyebarkan nama/status provider ke
seluruh aplikasi.

## 7. Security architecture

- Customer wajib terautentikasi sebelum cart tersimpan di akun dan checkout.
- Role-based access control untuk customer, admin, dan role operasional tambahan
  yang kelak disetujui. Terapkan Laravel policies/gates dan middleware, bukan
  sekadar menyembunyikan tombol.
- Password menggunakan Laravel hashing; login, reset, verifikasi, session cookie,
  CSRF, output escaping Blade, dan Form Request mengikuti mekanisme framework.
- Database query menggunakan Eloquent/query builder bindings; hindari raw SQL
  terinterpolasi. Gunakan `$fillable`/`$guarded` secara eksplisit.
- Semua resource customer divalidasi ownership-nya di server.
- File upload dibatasi format, ukuran, MIME/content, nama path acak, disk dan
  akses yang sesuai; jangan percaya ekstensi atau nama dari client.
- HTTPS wajib di production; secrets hanya environment/secret manager, bukan
  repository atau log. Tambahkan security headers dan cookie flags.
- Payment callback memverifikasi signature sesuai provider, membatasi ukuran
  payload, mencatat event unik, dan memproses event idempotently. Jangan memakai
  login/checkout throttle sebagai proteksi webhook.
- Harga, shipping dari konfigurasi server, total, status pembayaran, dan stok
  dihitung atau dikonfirmasi server-side. Pada MVP, tax dan discount tidak
  diterapkan otomatis.
- Audit perubahan admin yang sensitif; redaksi credential, payment secrets,
  token, dan data personal dari log.

Detail yang mengikat implementasi tercantum di [PRD.md](./PRD.md),
[DATABASE_DESIGN.md](./DATABASE_DESIGN.md), dan [BUSINESS_FLOW.md](./BUSINESS_FLOW.md).

## 8. Scalability, reliability, operations

Mulai dengan satu aplikasi dan MySQL yang terkelola baik. Scale vertically dan
optimalkan query sebelum memecah layanan. Tambahkan cache untuk data katalog
yang aman di-cache, queue untuk webhook/notifications/rekonsiliasi, object
storage/CDN untuk media jika volume memerlukannya, serta read replicas hanya
setelah pengukuran membenarkan. Cache tidak boleh menjadi sumber kebenaran stok
atau status transaksi.

Reliability baseline:

- transaksi database untuk order, reservasi, pembayaran, stok, kupon, dan
  shipment transitions;
- `SELECT ... FOR UPDATE`/mekanisme locking untuk varian yang diperebutkan;
- expiry order/reservasi setelah 24 jam dengan release stok yang idempotent;
- unique idempotency constraints untuk request dan event eksternal;
- retry terbatas dengan exponential backoff; job gagal masuk failed jobs dan
  dapat dipantau;
- scheduler untuk kedaluwarsa reservasi/payment dan reconciliation;
- backup database rutin terenkripsi, retensi dan uji restore berkala;
- log terstruktur, alert untuk webhook/job gagal, order tak sinkron, dan
  inventory anomaly. Target RPO/RTO, observability vendor, serta retensi final TBD.

## 9. Development principles

1. Baca blueprint dan dokumen terkait sebelum mengubah domain yang bersangkutan.
2. Periksa source, migration, manifest, dan tes aktual; jangan menganggap roadmap
   sebagai bukti fitur telah tersedia.
3. Buat perubahan terkecil yang memenuhi acceptance criteria satu fase.
4. Validasi request dengan Form Request, business rule di service, otorisasi
   dengan policy, dan relasi/data dengan constraint DB.
5. Tambahkan tes untuk sukses, gagal, boundary, ownership, replay, dan konkurensi
   yang relevan.
6. Jangan memperkenalkan package/provider, klaim brand, atau kebijakan bisnis
   tanpa alasan dan persetujuan.
7. Dokumentasikan perubahan status, schema, provider dan deployment bersama
   implementasinya.
8. Tidak ada pembayaran produksi sebelum sandbox, webhook, rekonsiliasi,
   legal/commercial terms, dan prosedur operasional diverifikasi.

## 10. Peta dokumen

| Dokumen | Fungsi |
|---|---|
| [MASTER_BLUEPRINT.md](./MASTER_BLUEPRINT.md) | Prinsip tertinggi, visi, stack, arsitektur, batas keputusan |
| [PRD.md](./PRD.md) | Kebutuhan pengguna, fitur, aturan bisnis, NFR dan acceptance criteria |
| [Design System.md](./Design%20System.md) | Identitas visual, komponen, responsive/accessibility, Tailwind guidance |
| [DATABASE_DESIGN.md](./DATABASE_DESIGN.md) | ERD, tabel, constraint, indexing dan konsistensi transaksi |
| [BUSINESS_FLOW.md](./BUSINESS_FLOW.md) | Alur end-to-end, status, failure dan edge case |
| [IMPLEMENTATION_ROADMAP.md](./IMPLEMENTATION_ROADMAP.md) | Dependency, urutan fase, output dan gerbang pengujian |

**Aturan konsistensi:** keputusan tetap pada blueprint; kebutuhan produk di PRD;
model status/schema dalam database design; alur transisi pada business flow;
urutan pengerjaan pada roadmap. Jika implementasi memerlukan perubahan, perbarui
semua dokumen terdampak dalam perubahan yang sama.

## 11. TBD yang memerlukan keputusan pemilik

- Payment gateway, metode pembayaran, mata uang selain IDR (jika ada), fee,
  refund/chargeback dan batas waktu pembayaran.
- Shipping/fulfillment provider, layanan/kurir, asal kirim, berat/dimensi, area
  layanan dan SLA. Ongkir order MVP sudah ditetapkan flat Rp10.000.
- Kebijakan pembatalan, retur, penukaran, refund, privasi dan syarat transaksi.
- Definisi stok rendah, batas kuantitas, dan prosedur stock count. Masa
  reservasi Phase 3 MVP sudah ditetapkan 24 jam.
- Kebijakan pajak di luar MVP, kupon/diskon, free shipping, dan aturan
  pembulatan lanjutan. MVP tidak menambahkan pajak otomatis atau promosi.
- Provider email, media storage/CDN, monitoring, retention, RPO/RTO dan hosting.
- Persona/segmen, product claims/material, kanal customer support, dan konten legal.

Jangan menjadikan contoh nilai di dokumen turunan sebagai kebijakan bisnis final.

---

**SÉLOR — Defined by Simplicity.**
