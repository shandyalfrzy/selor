# SÉLOR — Implementation Roadmap

Roadmap ini menyusun target bertahap dari katalog Laravel yang sudah ada hingga
e-commerce yang dapat dioperasikan. Implementasi tidak dilakukan sekaligus.
Jangan menganggap sebuah fase selesai hanya karena view atau tabel dibuat;
acceptance criteria dan tesnya harus lulus.

| Phase | Fokus | Gerbang utama |
|---|---|---|
| 0 | Audit & foundation | Scope, schema mapping, security baseline dan keputusan TBD siap |
| 1 | Product catalog & inventory | Catalog variant dan stok dapat dipercaya |
| 2 | Customer auth & cart | Account-only cart, ownership, throttle |
| 3 | Checkout & payment | Order/payment sandbox end-to-end dan webhook idempotent |
| 4 | Shipping & fulfillment | Quote, shipment, tracking atau fallback manual disetujui |
| 5 | Admin management & reporting | Operasi order/catalog aman dan auditable |
| 6 | Hardening & production launch | Reliability, privacy, security dan release gate |
| 7 | Advanced features & growth | Promo/returns/analytics sesuai bukti bisnis |

**Catatan kondisi saat dokumentasi:** repository sudah memiliki Laravel 12,
storefront katalog, admin login berbasis session dan CRUD categories/products,
serta MySQL/Laragon local setup. Sumber yang diperiksa memiliki Tailwind CSS 4
dan Vite; Alpine.js dan Lucide Icons belum tampak pada dependency manifest saat
audit. Database saat ini belum memiliki target tables orders, variants, carts,
payments atau shipments. Status file dan dependency dapat berubah; lakukan
re-audit sebelum tiap fase.

## Phase 0 — Project Audit & Foundation

### Objectives

- Menetapkan baseline source/schema/deployment dan memecah pekerjaan menjadi
  vertical slices yang bisa diverifikasi.
- Menutup keputusan komersial/operasional yang menghalangi transaksi.
- Menyiapkan konvensi modular, testing, migrations, observability dan security.

### Features / implementation tasks

1. Audit route, controllers, models, tests, Vite/Tailwind manifests, auth,
   storage, `.env.example`, migration dan data MySQL Laragon.
2. Bandingkan behavior sekarang terhadap enam dokumen ini; catat delta tanpa
   menghapus fitur existing.
3. Tetapkan MySQL production version, PHP deployment version, queue/cache
   driver, hosting, storage, backup, timezone, mail dan logging target.
4. Konfirmasi policies bisnis minimum: SKU/variant, stock count, reservation
   expiry, payment/shipping providers, refund/cancel, shipping origin, weight,
   privacy/terms, contacts/legal content.
5. Review threat model ringan; konfigurasi session, CSRF, environment secrets,
   authorization strategy, rate-limit key, log redaction dan audit vocabulary.
6. Rancang migration mapping current products `price/stock/size/color/image`
   ke catalog variants/images; rancang staged rollout dan data backup/restore.
7. Tetapkan domain status enums dan provider contracts versioning; jangan
   menginstal provider/package sebelum keputusan dan alasan teknis.
8. Pastikan CI/test command, lint/Pint, build Vite dan environment setup
   repeatable; siapkan staging dan test data tanpa credential produksi.

### Dependencies

Repository yang dapat dibaca; akses ke pemilik bisnis untuk keputusan yang
berpengaruh pada transaksi. Tidak memerlukan provider production credentials.

### Expected output

Audit baseline, daftar keputusan TBD/owner, architecture boundary, migration
plan yang aman, test/deploy environment, dan acceptance criteria fase 1.

### Acceptance criteria

- Local database dan schema dapat dibackup/restore pada lingkungan terkontrol.
- Semua secrets berada di environment/secret manager dan tidak tercatat.
- Data legacy penting terpetakan; tidak ada migration destructif yang belum
  disetujui.
- Keputusan provider tidak diinvent; unknown ditandai dan diblokir pada fase
  yang memerlukannya.
- Dokumen ini, PRD, DB design, business flow, UI tokens konsisten.

### Testing requirements

Baseline feature suite, static analysis/lint yang tersedia, production asset
build, migration fresh/upgrade di database disposable, backup restore drill
awal, serta validasi rate limiter/security configuration. Jangan menjalankan
migration pada database pengguna tanpa otorisasi.

## Phase 1 — Product Catalog & Inventory

### Objectives

Ubah katalog produk lama menjadi model produk/varian/gambar yang dapat
di-checkout nanti, tanpa merusak storefront dan data existing.

### Features / implementation tasks

1. Implement category/product status, base price, product variants, SKU,
   product images, inventory reservations/movements schema bertahap.
2. Backfill size/color/stock/image legacy dengan mapping eksplisit; laporkan
   record ambigu atau gambar tidak cocok.
3. Buat migration reversible dan backfill idempotent, chunked, verifiable;
   dry-run dan review report harus mendahului apply.
4. Petakan stok lama secara konservatif: simpan aggregate pada bucket
   non-sellable, buat size variants dengan stok nol, dan catat opening balance.
5. Admin CRUD product/category/variant/image, secure upload, image lifecycle,
   archive/publish, adjustment dan alokasi terverifikasi dengan audit.
6. Public listing/detail dengan variant availability, pagination, search/filter
   dan status active-only; cart tetap di Phase 2.
7. Add domain service untuk inventory adjustment/allocation; product + row locks,
   non-negative checks, idempotency dan append-only ledger.
8. Optimasi query, eager load, storage lifecycle dan fallback image.

### Dependencies

Phase 0 mapping dan product/variant/SKU policy. Belum perlu payment/shipping.

### Expected output

Katalog produk dapat dipublikasikan per variant, admin mengelola media/stock,
dan stock availability konsisten pada seluruh storefront/admin.

### Acceptance criteria

- Produk legacy ter-map dan diverifikasi sebelum field lama didepresiasi.
- Aggregate legacy stock tidak dibagi rata: bucket tetap non-sellable sampai
  alokasi nyata dicatat, dan total stok sebelum/sesudah alokasi sama.
- SKU unik, inactive/draft tidak terbeli, gambar tervalidasi, soft delete/archive
  menjaga histori.
- Stok tidak negatif; tiap adjustment mempunyai actor/reason/ledger.
- Customer dapat melihat varian valid; empty/missing-image/out-of-stock states
  informatif. Add-to-cart bukan acceptance Phase 1.
- Listing paginated dan tidak memiliki N+1 query yang diketahui.

### Testing requirements

Migration fresh/upgrade; unit variant pricing/availability; feature katalog
public/admin; invalid upload, unauthorized image/admin operation; inventory
adjustment concurrency di MySQL; responsive/accessibility/image fallback.

## Phase 2 — Customer Authentication & Shopping Cart

### Objectives

Menyediakan customer identity, addresses dan cart account-only dengan
ownership/security teruji.

### Features / implementation tasks

1. Customer registration/login/logout/password reset dan email verification
   sesuai keputusan rilis; roles dan policies.
2. Enforce session regeneration, secure cookie flags production, login/logout
   behavior, account suspension dan anti-enumeration response.
3. Customer-owned addresses dengan validation, default-address consistency,
   update/delete dan PII handling.
4. Cart + cart items, idempotent quantity mutation, variant active check,
   ownership scope; cart bukan inventory reservation.
5. Cart summary menghitung harga terbaru dari server; UX menandai perubahan
   harga/availability.
6. Terapkan rate limits baseline untuk registration/login/forgot password/
   verification/cart; key IP, user dan kombinasi sesuai risk.

### Dependencies

Phase 0 security/RBAC; Phase 1 variants and current prices.

### Expected output

Customer dapat mendaftar, memiliki address/cart privat, dan menyiapkan cart
untuk checkout tanpa guest checkout.

### Acceptance criteria

- User A tidak dapat membaca/mengubah alamat atau cart user B dengan ID tampering.
- Hanya user aktif dengan role customer dapat menggunakan customer flow.
- Repeated identical cart request tidak membuat quantity terduplikasi.
- Cart invalid/stale ditandai dan tidak langsung checkout.
- Password/session/CSRF/rate-limit behaviors sesuai kebijakan.

### Testing requirements

Auth success/failure/reset/verifikasi; session fixation/regeneration test;
authorization/ownership tests; cart add/update/remove/duplicate/invalid variant;
rate-limit boundary tests dan mobile keyboard/accessibility checks.

### Status implementasi

- Customer auth, profile, addresses, cart, dan policy ownership sudah
  diimplementasikan di repository.
- Migration `users.phone/status`, `addresses`, `carts`, dan `cart_items` tersedia
  dan telah diverifikasi pada scratch database MySQL. Penerapan ke `selor_db`
  menunggu persetujuan eksplisit.
- Verification email terkirim melalui Laravel notification; environment lokal
  memakai mail driver `log`. Verifikasi belum menjadi syarat cart; keputusan
  rilis menetapkannya sebagai syarat checkout pada Phase 3.
- Checkout, order, payment, shipping, reservation, dan guest cart tetap di luar
  scope Phase 2.

## Phase 3 — Checkout & Payment Gateway

### Objectives

Membuat order snapshot dan payment state yang dapat dipercaya; memulai dari
sandbox sampai provider dipilih dan disetujui.

### Features / implementation tasks

1. Konfirmasi payment gateway, metode, fee, expiry, refund behavior, webhook
   contract, sandbox dan production onboarding. Provider belum dipilih.
2. Implement address snapshot, totals, quote interface/placeholder contract,
   tax/discount rules yang telah disetujui.
3. Checkout idempotency record, payload hash dan duplicate response.
4. Order/order_items snapshot; inventory reservation transaction + `lockForUpdate`
   varian; expired reservation scheduler.
5. Payment adapter contract, sandbox adapter, payment attempts, normalized
   statuses, timeout/retry behavior; jangan menahan row lock selama network call.
6. Webhook inbox unique provider/event, signature validation, payload limits,
   queued idempotent processor, amount/currency/reference checks.
7. Reconciliation job dan `payment_review` exception handling; never auto-fulfill
   late/conflicting payment.
8. UI receipt, payment instructions/status, timeout/error dan retry path.

### Dependencies

Phase 1 inventory, Phase 2 customer/addresses/cart, Phase 0 business decisions
dan sandbox access. Shipping quote service harus nyata atau proses manual
sementara yang disetujui; jangan pura-pura hitung ongkir.

### Expected output

Sandbox checkout end-to-end dengan order/payment/inventory konsisten, webhook
aman dan jalur operasional untuk mismatch.

### Acceptance criteria

- Retry checkout dengan key/payload sama mengembalikan order sama; payload beda
  memakai key sama ditolak.
- Client tidak dapat mengubah harga, discount, shipping amount, currency atau
  total.
- Parallel last-unit purchases tidak oversell.
- Signature invalid tidak mengubah transaksi; duplicate valid webhook tidak
  menggandakan capture; retry/out-of-order/late/mismatch masuk state benar.
- Payment success hanya terkonfirmasi dari server-verifiable event/reconciliation.
- Reservation release/capture tepat satu kali dan ledger cocok dengan counters.
- Sandbox payment failure/expiry dan provider outage dapat dipulihkan.

### Testing requirements

Unit money/status/provider mapping; checkout feature/security tests; MySQL
concurrency test; webhook signature/duplicate/replay/out-of-order/amount mismatch;
queue retries/failed jobs; sandbox scenarios dan reconciliation.

## Phase 4 — Shipping Integration & Order Fulfillment

### Objectives

Menyediakan quote dan fulfillment/tracking yang konsisten dengan provider
terpilih serta proses operasi nyata.

### Features / implementation tasks

1. Konfirmasi aggregator, service/kurir, asal kirim, alamat region master,
   weight/dimensions, quote validity, booking/cancel/tracking API.
2. Implement `ShippingProvider` contract dan adapter; normalize error/status.
3. Shipping rate request validation, 20/minute baseline, timeout, retry dan
   circuit/error presentation.
4. Persist quote/service/fee/expiry; revalidate saat checkout.
5. Shipment creation setelah order paid/confirmed; manual fallback documented
   jika integrasi belum dipilih/disetujui.
6. Tracking webhook/polling, job idempotency, failure/return/delivery exception.
7. Notification untuk order paid, processing, shipped, delivered jika mail
   channel tersedia.
8. Partial shipment hanya setelah shipment-item allocation dirancang.

### Dependencies

Phase 3 order/payment; provider choice, credentials sandbox, shipping origin,
stock package weight/dimension dan operational fulfillment procedure.

### Expected output

Admin dapat fulfill order paid dan customer melihat status/tracking aktual.

### Acceptance criteria

- Tarif yang ditampilkan tidak berasal dari input biaya client.
- Quote expired/alamat/cart berubah menyebabkan re-quote dan review customer.
- Payment gagal/pending tidak bisa menjadi shipment shipped.
- Provider failure tidak membuat order seolah terkirim; retry aman.
- Tracking duplicate/out-of-order tidak menurunkan status; failure terlihat di admin.
- Jika manual, tiap tindakan manual memiliki actor, reason, timestamp dan no
  misleading automated tracking claim.

### Testing requirements

Provider contract tests, sandbox quote/book/cancel/tracking, invalid addresses,
timeout/retry/duplicate webhooks, authorization admin fulfillment, notification
failure/retry, customer ownership.

## Phase 5 — Admin Management & Reporting

### Objectives

Menuntaskan alat operasional catalog/order/payment/shipping dan membuat laporan
yang akurat serta role-scoped.

### Features / implementation tasks

1. RBAC role/permission screens atau bootstrap workflow; pisahkan catalog
   manager, order operator dan administrator bila disetujui.
2. Admin order queue/detail dengan filter, status per domain, snapshot dan
   timeline event.
3. Processing/fulfillment/cancel/refund actions melalui services + policies,
   reasons, audit records, confirmation and idempotency.
4. Reconciliation/discrepancy queue untuk payment, inventory, shipping.
5. Catalog bulk tools/import/export hanya dengan permission, validation, audit
   dan dry-run.
6. Dashboard ringkasan penjualan/order/low stock dengan definisi query dan
   period/timezone; tidak ada grafik tanpa data relevan.
7. Reports paginate/export dengan PII minimization dan rate/access control.

### Dependencies

Phases 1–4 menghasilkan domain data dan status stabil. Refund policy dan role
matrix perlu keputusan bisnis.

### Expected output

Admin workflow end-to-end, audit trail, queue exception dan laporan yang dapat
ditindaklanjuti.

### Acceptance criteria

- Admin role yang kurang privilege menerima deny untuk tiap action forbidden.
- Status payment/order/shipment tidak dapat diset bebas dari UI.
- Semua sensitive actions memiliki audit actor/reason/reference.
- Dashboard total cocok dengan query sumber dan timezone/range terdefinisi.
- Export tidak membocorkan credential/data yang tidak dibutuhkan.

### Testing requirements

Policy matrix tests, order lifecycle/illegal transition tests, refund/admin
audit tests, report aggregate correctness, pagination/export access tests,
reconciliation replay and responsive admin usability.

## Phase 6 — Security Hardening & Production Launch

### Objectives

Membuktikan sistem siap menyimpan data customer dan menerima pembayaran
production, bukan hanya berhasil di local development.

### Features / implementation tasks

1. Security review: auth/RBAC, ownership, input/output, upload, secrets,
   session/cookie, CSRF/XSS/SQLi, headers, TLS, rate limits, webhook.
2. Review dependency/security advisories dan minimal dependency surface.
3. Load test representative catalog/search/admin; profile SQL/indexes/cache,
   queue throughput dan image delivery.
4. MySQL concurrency/stress tests, deadlock/retry review, payment/shipping
   reconciliation drill.
5. Encrypted database/media backup, restore test, retention, RPO/RTO sign-off.
6. Monitoring/logging/alerting untuk 5xx, queue age/failed jobs, webhook failures,
   payment mismatch, reservation expiry, stock anomaly, storage/DB saturation.
7. Deploy production HTTPS, secret rotation, least-privilege DB, queue scheduler,
   storage/CDN, health check, rollback plan, release smoke test.
8. Final legal/privacy content, support/contact, merchant/provider terms dan
   cancellation/refund/return policy approval.
9. Staff runbook: order exception, refund, provider outage, failed shipment,
   incident escalation dan backup restore.

### Dependencies

Phases 0–5, production provider approval and credentials, business/legal sign-off,
hosting/operations ownership.

### Expected output

Release candidate, runbooks, backup/restore proof, monitoring, sign-offs, rollback
plan dan production go/no-go.

### Acceptance criteria

- No unresolved critical/high security issue; exceptions documented and accepted
  by owner.
- Restore drill meets approved RPO/RTO; backup encrypted and access-restricted.
- Payment sandbox and controlled production verification succeed; webhook
  signature/retry/dedupe/reconciliation verified.
- Load/concurrency results meet agreed SLO; no negative inventory/duplicate order.
- TLS, security headers, session cookie, secrets, queue and scheduler verified.
- Support policies, legal pages and operational owner are ready.
- Production checklist signed; rollback/circuit procedure tested.

### Testing requirements

Security/authorization regression, dependency scan, load and DB lock tests,
backup/restore, payment/shipping sandbox and production smoke, webhook replay,
failed job recovery, deployment rollback and manual incident/tabletop exercise.

## Phase 7 — Advanced Features & Business Growth

### Objectives

Menambah fitur berdasarkan kebutuhan dan data penggunaan, bukan asumsi atau
sekadar menambah kompleksitas.

### Candidate features / implementation tasks

- Coupon/promotion, redemption limits, stacking, expiration dan refund reversal.
- Cancellation/return/exchange workflow, refund provider integration dan
  customer-facing policy.
- Wishlist, verified reviews, loyalty, email lifecycle, analytics.
- Chart.js reporting, scheduled exports, product performance bila data cukup.
- Multi-warehouse/partial shipment, advanced inventory forecasting.
- CDN/image variants, cache strategy, search enhancement, provider failover.
- Accessibility/localization improvements dan UX experiments dengan privacy
  controls.

Prioritaskan tiap kandidat melalui impact, cost, risk, data readiness dan
operational ownership. Buat ADR/business decision bila fitur memengaruhi
money/status/schema/provider.

### Dependencies

Phase 6 production stability, event/analytics privacy approval, business owner,
data quality dan explicit scope.

### Expected output

Fitur lanjutan yang terukur, reversible, dan tidak mengorbankan checkout,
security, reliability atau brand.

### Acceptance criteria

Setiap fitur mempunyai hypothesis, metric yang tidak misleading, approved
business rule, data/privacy review, rollback strategy, tests, user documentation
dan evidence bahwa core commerce metrics/operasi tidak memburuk.

### Testing requirements

Feature, policy, abuse/rate-limit, data consistency, migration/backfill, privacy,
performance, accessibility, analytics correctness dan regression test untuk
checkout/payment/inventory.

## Definition of MVP and release sequencing

- **MVP engineering slice:** catalog variants/inventory + customer account/cart
  + order/payment sandbox + webhook + fulfillment manual/selected adapter.
- **MVP production:** seluruh Phase 0–6 acceptance dan provider/legal/operations
  approval. Sandbox success saja bukan persetujuan production.
- Fase dapat mengulang refinement, namun dependency domain tidak dilewati:
  payment tidak boleh mendahului inventory/idempotency; fulfillment tidak boleh
  mendahului paid-order state; launch tidak boleh mendahului restore/reconciliation.
- Provider yang belum dipilih adalah blocker untuk automated integration, bukan
  alasan mengarang endpoint atau mengikat schema pada provider.

---

**Dokumen terkait:** [MASTER_BLUEPRINT.md](./MASTER_BLUEPRINT.md),
[PRD.md](./PRD.md), [Design System.md](./Design%20System.md),
[DATABASE_DESIGN.md](./DATABASE_DESIGN.md), [BUSINESS_FLOW.md](./BUSINESS_FLOW.md).
