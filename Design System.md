# SÉLOR — Design System

| Atribut | Standar |
|---|---|
| Brand | SÉLOR — Defined by Simplicity. |
| Arah visual | Modern minimalism × contemporary editorial |
| Pengalaman | Premium, tenang, dan efisien; transaksi jelas di semua viewport |
| Implementasi | Laravel Blade, Tailwind CSS 4, vanilla JavaScript, Vite |
| Acuan produk | [MASTER_BLUEPRINT.md](./MASTER_BLUEPRINT.md) dan [PRD.md](./PRD.md) |
| Revisi | 2026-12 — UI refinement sebelum Phase 3 |

> **Catatan konsistensi.** Revisi ini mempertajam *ekspresi visual* dari
> MASTER_BLUEPRINT §1–2 tanpa mengubah positioning bisnis, arsitektur, atau
> keputusan produk. Istilah “Quiet Luxury” pada blueprint diperlakukan sebagai
> deskripsi positioning internal, bukan copywriting UI. Jika dokumen ini dan
> MASTER_BLUEPRINT berbeda, MASTER_BLUEPRINT tetap menjadi sumber kebenaran dan
> perbedaan tersebut harus diselesaikan sebelum implementasi.

## 1. Tujuan dan prinsip

SÉLOR adalah brand fashion unisex kontemporer dengan pengalaman belanja yang
terkurasi dan mudah dipakai. Foto produk dan tipografi membangun suasana;
harga, varian, stok, ongkir, status, dan langkah berikutnya tidak boleh
disembunyikan oleh estetika.

1. **Intentional simplicity:** setiap elemen punya fungsi; ornamen tanpa fungsi
   dihapus, bukan diganti ornamen lain.
2. **Commerce clarity:** harga, ukuran, warna, stok, total, status, dan CTA
   selalu mudah ditemukan dan dipindai.
3. **Trust through detail:** label jelas, biaya muncul sebelum konfirmasi,
   feedback menjelaskan hasil, tidak ada klaim atau social proof fiktif.
4. **Accessible by default:** semantic HTML, keyboard, kontras, zoom, touch, dan
   reduced motion diperhatikan.
5. **Responsive, not shrunken:** susun ulang prioritas konten untuk mobile.
6. **Modern restraint:** permukaan netral, tipografi sans-serif, dan gerak
   minimal; bukan template editorial dekoratif.

## 2. Identitas brand

- Ejaan yang tampil kepada pengguna: **SÉLOR** (aksen É selalu dijaga).
- Tagline: **Defined by Simplicity.** Dipakai selektif, bukan diulang di setiap
  section.
- Brand voice: tenang, lugas, percaya diri, tidak agresif.
- Gunakan logo resmi dari asset project; jaga rasio, clear space, dan kontras.
  Jangan menggambar ulang atau memodifikasi wordmark.
- Alt text logo: “SÉLOR”. Untuk foto produk, jelaskan item/warna/pose yang
  terlihat; jangan melakukan keyword stuffing.

### 2.1 Aturan copywriting

- Tulis kalimat lengkap dan spesifik. Hindari kalimat dua kata yang dipakai
  sebagai gimmick, misalnya “Less, with intention.” atau “Considered forms.
  Everyday ease.”
- Jangan memakai kata **“quiet”** atau **“real”** pada copy UI.
- Jangan mengarang statistik, rating, jumlah pelanggan, jumlah stok, atau klaim
  material/sustainability.
- Jangan memakai micro-label all-caps di atas headline. Bila konteks memang
  membutuhkan label, gunakan satu label sentence-case 13px, atau hilangkan sama
  sekali.
- Bahasa utama seluruh UI website adalah English, including public, customer,
  authentication, cart, and admin interfaces, validation messages, empty states,
  and notifications. Use natural, concise, professional copy.
- Preserve brand names, product names, and user-generated product content in
  their original language; do not translate them unnecessarily. Set the
  document language to English for English UI.

## 3. Typography System

### 3.1 Keluarga font

| Peran | Typeface | Catatan |
|---|---|---|
| Seluruh UI | `system-ui`, `-apple-system`, `"Segoe UI"`, `Roboto`, `Arial`, sans-serif | Satu keluarga sans-serif untuk heading, body, navigasi, label, harga, dan tabel |

- **Tidak ada serif editorial** (Cormorant Garamond, Instrument Serif, Playfair,
  Didot, Garamond, dan sejenisnya) di UI.
- **Tidak ada italic dekoratif** pada heading atau kata di dalam headline.
- Audit asset tidak menemukan file font lokal. Layout storefront dan admin saat
  ini memuat Cormorant Garamond dan DM Sans dari Google Fonts; gunakan system
  sans-serif stack agar UI tidak bergantung pada request eksternal. Jika pemilik
  brand menghendaki DM Sans, self-host file font berlisensi setelah persetujuan;
  jangan menambah package font hanya untuk perubahan visual ini.
- Fallback sistem wajib tersedia dan tidak boleh mengubah layout secara drastis.
- Batasi tiga weight per layar: 400 untuk body, 500 untuk kontrol/navigasi, dan
  600 untuk heading serta penekanan penting.

### 3.2 Skala tipe

| Token | Desktop | Mobile | Weight | Line-height | Tracking | Penggunaan |
|---|---:|---:|---:|---:|---:|---|
| `display-hero` | 56–72px | 36–44px | 600 | 1.02 | -0.03em | Hero homepage saja |
| `display-page` | 36–40px | 30–32px | 600 | 1.10 | -0.02em | H1 halaman |
| `heading-section` | 28–32px | 24–26px | 600 | 1.20 | -0.015em | H2 section |
| `heading-sub` | 20–22px | 18–20px | 600 | 1.30 | -0.01em | H3, judul card besar |
| `body` | 16px | 15–16px | 400 | 1.60 | 0 | Paragraf |
| `body-sm` | 14px | 14px | 400 | 1.55 | 0 | Supporting text |
| `label` | 13px | 13px | 500 | 1.40 | 0.01em | Label form, metadata penting |
| `nav` | 12px | 12px | 500 | 1.40 | 0.01em | Navigasi; jangan dikecilkan di bawah batas keterbacaan |
| `price` | 16px | 15px | 600 | 1.30 | 0 | Harga, `font-variant-numeric: tabular-nums` |
| `caption` | 12px | 12px | 400/500 | 1.45 | 0.01em | Metadata minimum, bukan teks kritis |
| `button` | 13px | 13px | 500 | 1.20 | 0.01em | Label tombol, sentence case |

Aturan:

- Hero tidak boleh melebihi 72px desktop dan 44px mobile. H1 halaman 36–40px.
- Navigasi dan label **tidak uppercase** dan tidak memakai tracking lebar.
  Navigasi ditargetkan 12px; prioritaskan jarak dan alignment daripada ukuran
  lebih kecil.
- Harga selalu memakai format Rupiah konsisten: `Rp 1.250.000`.
- Jangan memakai teks di bawah 12px untuk informasi yang dibutuhkan transaksi.
- Panjang baris body dibatasi sekitar 60–72 karakter.
- Angka stok, total, dan quantity memakai `tabular-nums` agar tidak bergeser.

### 3.3 Peta migrasi tipografi lama

| Lama | Baru |
|---|---|
| `--font-display: Cormorant Garamond` | maps to the system sans-serif stack; no remote or serif font is loaded |
| `.display-heading` (legacy serif styling) | retained for compatibility; renders system sans-serif |
| `.eyebrow` (11px, uppercase, 0.2em) | dihapus; ganti `.section-label` 13px sentence-case bila perlu |
| Heading `italic` di hero | dihapus |
| `font-display` in existing templates | uses the same system sans-serif stack |

## 4. Color System

### 4.1 Token warna

| Token | Hex | Penggunaan |
|---|---|---|
| `--color-bg` | `#FFFFFF` | Background utama storefront dan admin |
| `--color-surface` | `#F6F6F5` | Section sekunder, area ringan, hover netral |
| `--color-surface-strong` | `#EFEFED` | Image field, table header, disabled surface |
| `--color-text` | `#1A1B1D` | Teks utama, primary CTA |
| `--color-text-secondary` | `#5C5F63` | Teks sekunder |
| `--color-muted` | `#6F7276` | Metadata; cek kontras pada surface |
| `--color-border` | `#E3E3E1` | Divider dan border struktural |
| `--color-border-strong` | `#C9C9C6` | Border kontrol aktif/kuat |
| `--color-accent` | `#4A4F45` | Aksen brand olive, dipakai terukur |
| `--color-accent-hover` | `#3C4038` | Hover aksen |
| `--color-success` | `#2E6B4F` | Status berhasil |
| `--color-warning` | `#8A5A18` | Status peringatan |
| `--color-danger` | `#B3261E` | Error/destructive |
| `--color-info` | `#355C7D` | Informasi status |
| `--color-focus` | `#1A1B1D` | Focus ring |

### 4.2 Aturan warna

- **Cream/ivory/beige tidak dipakai sebagai background dominan.** Token lama
  `ivory #F5F3EE`, `beige #DED8CD`, dan `stone #AAA69D` dihentikan sebagai
  permukaan UI. Warna hangat hanya boleh muncul di dalam foto.
- Compatibility utilities named `ivory`, `beige`, `stone`, `charcoal`, and
  `olive` remain temporarily in existing templates, but map to the approved
  white, neutral-gray, text, and olive values in `resources/css/app.css`.
  Their names do not render cream or beige surfaces.
- Permukaan netral memakai putih dan abu-abu netral (`surface`, `surface-strong`).
- Aksen olive tetap menjadi identitas, tetapi tidak menjadi warna background
  section besar dan tidak dipakai untuk teks kecil di atas putih tanpa cek
  kontras.
- Status tidak boleh disampaikan lewat warna saja; sertakan teks/ikon.
- Kontras minimum WCAG 2.2 AA: 4.5:1 untuk teks normal, 3:1 untuk teks besar dan
  elemen grafis penting.
- Jangan memakai gradient dekoratif, glassmorphism, neon, glow, atau bayangan
  tebal.

### 4.3 Peta migrasi warna lama

| Lama | Baru |
|---|---|
| `bg-ivory` / body `#F5F3EE` | `bg-bg` / `#FFFFFF` |
| `bg-beige` pada section | `bg-surface` / `#F6F6F5` |
| `bg-beige` pada image field | `bg-surface-strong` / `#EFEFED` |
| `charcoal #292A27` | `text #1A1B1D` |
| `muted #77766F` | `muted #6F7276` |
| `border #D8D4CC` | `border #E3E3E1` |

## 5. Spacing & Layout System

### 5.1 Skala spacing

Berbasis 4px: `1=4`, `2=8`, `3=12`, `4=16`, `5=20`, `6=24`, `8=32`, `10=40`,
`12=48`, `16=64`, `20=80`, `24=96`.

| Area | Mobile | Tablet | Desktop |
|---|---:|---:|---:|
| Container max-width | 100% | 100% | 1280px |
| Gutter | 20px | 32px | 48px |
| Section padding vertikal | 48–56px | 64px | 72–96px |
| Grid gap katalog | 16px | 24px | 24–32px |
| Card padding | 16–20px | 20–24px | 24px |
| Form field gap | 16–20px | 20px | 20px |
| Heading → body | 12px | 12–16px | 12–16px |
| Body → CTA | 20–24px | 24px | 24px |
| Header height | 56px | 60px | 64px |
| Admin content padding | 20px | 24px | 32px |

### 5.2 Aturan layout

- Vertical rhythm harus konsisten; jangan memakai whitespace berlebihan untuk
  meniru layout editorial.
- Section homepage tidak perlu selalu memakai tinggi penuh atau padding >96px.
- Container storefront maksimum 1280px; teks panjang maksimum 65–72ch.
- Gunakan `minmax(0, 1fr)` dan `min-width: 0` untuk mencegah overflow.
- Grid katalog: 2 kolom mobile, 3 kolom `lg`, 4 kolom `xl` hanya bila lebar
  memadai.
- Admin: sidebar 240px desktop, content max-width 1440px, tabel memakai overflow
  lokal yang diberi label.
- Sticky header tidak boleh menutupi anchor atau focus ring.
- Prioritaskan alur transaksi: judul → harga/stok → pilihan → CTA → informasi
  pendukung.

## 6. Button System

### 6.1 Ukuran

| Size | Height | Padding X | Font | Penggunaan |
|---|---:|---:|---|---|
| `sm` | 36px | 12–14px | 12–13px | Aksi tabel/inline |
| `md` | 44px | 16–20px | 13px | Default |
| `lg` | 48px | 20–24px | 13–14px | CTA utama hero/checkout |

Target sentuh minimum 44×44px pada mobile.

### 6.2 Varian

| Varian | Background | Border | Teks | Hover | Active |
|---|---|---|---|---|---|
| Primary | `text #1A1B1D` | sama | putih | `accent-hover` | lebih gelap, tanpa shadow |
| Secondary | transparan/putih | `border-strong` | `text` | `surface` | `surface-strong` |
| Tertiary | transparan | none | `text`/underline | underline/aksen | tetap |
| Destructive | transparan/putih | `danger` | `danger` | `danger/8%` | `danger/12%` |
| Icon | transparan | none | `text` | `surface` | `surface-strong` |

Aturan:

- Label sentence case, 13px, weight 500; **tidak uppercase** dan tanpa tracking
  lebar.
- Satu aksi primary per konteks. Gunakan kata kerja spesifik: “Tambah ke cart”,
  “Lanjut ke checkout”, “Simpan alamat”.
- Tanpa panah dekoratif di dalam tombol. Ikon hanya bila menambah makna.
- Hover halus: perubahan background/warna 160ms; optional `translateY(-1px)`
  hanya untuk primary, dan kembali ke posisi semula saat active.
- `focus-visible`: outline 2px `--color-focus`, offset 2–3px, tidak tertutup
  sticky header.
- `disabled`: opacity 0.45–0.5, `cursor: not-allowed`, tanpa hover/transform.
- `loading`: pertahankan lebar, tampilkan teks status atau spinner kecil; jangan
  mengandalkan animasi saja.
- Mobile: tombol form utama boleh full-width; hindari dua tombol primary
  bersebelahan pada layar sempit.

## 7. Interaction & Motion

- Durasi transisi warna/opacity 160–200ms, easing `ease-out`.
- Transformasi maksimum 1–2px; tidak ada animasi bounce, parallax, atau gerak
  dekoratif.
- **Tidak ada section fade-in on scroll**, scroll-triggered reveal, atau
  IntersectionObserver dekoratif.
- **Tidak ada pulsing dot** atau indikator berdenyut. Loading memakai teks
  status, spinner statis yang berputar fungsional, atau skeleton netral.
- Hover tidak boleh menjadi satu-satunya cara mengakses informasi penting.
- Hormati `prefers-reduced-motion: reduce`; matikan transform/scroll behavior.
- Perubahan state harus punya feedback teks (success/error), bukan warna saja.

## 8. Component Guidelines

### 8.1 Header dan navigasi

- Logo resmi, navigasi utama, entry Cart/Account/Sign in, dan CTA “Belanja”.
- Tinggi header 56–64px; font navigasi 12px sentence case, tracking 0.01em.
- Mobile memakai disclosure menu dengan `aria-expanded` dan `aria-controls`.
- Sticky header opsional; jangan menutupi anchor atau focus ring.
- Jangan memakai micro-label uppercase di header.

### 8.2 Section header

- Gunakan H2 sans-serif 28–32px dan satu paragraf pendukung bila perlu.
- Jika butuh label konteks, gunakan `.section-label` 13px sentence case, maksimal
  satu per section; jangan mengulang label di setiap blok.
- Hilangkan eyebrow all-caps, nomor section dekoratif, dan kalimat dua kata.

### 8.3 Product card

- Image-first, rasio 3:4, background image field netral.
- Nama, kategori ringkas, harga, dan availability.
- Maksimal satu badge status fungsional (misalnya “Selected”); jangan menumpuk
  badge dekoratif.
- Seluruh card dapat diklik; hover hanya menambah affordance halus.
- Jangan menampilkan rating, jumlah terjual, atau scarcity palsu.

### 8.4 Product detail

- Galeri, judul, harga/price range, deskripsi, pilihan ukuran/warna, quantity,
  availability, dan CTA Add to cart.
- Varian tidak aktif, legacy/unallocated, atau stok 0 tidak boleh dipilih.
- Tampilkan status stok secara faktual; jangan mengarang angka.
- Informasi ongkir/checkout hanya jika sudah menjadi kebijakan yang disetujui.

### 8.5 Cart dan checkout

- Ringkasan MVP menampilkan subtotal produk, ongkir flat Rp10.000, dan total.
  Ongkir selalu terpisah, tidak bergantung alamat/berat/jumlah item, dan
  bersumber dari konfigurasi server. Total = subtotal + ongkir.
- Jangan menampilkan baris pajak, diskon, voucher, atau promo pada checkout MVP;
  tidak ada perhitungan otomatis untuk fitur tersebut.
- Tandai perubahan harga/stok dan minta review sebelum checkout.
- Summary sticky di desktop; disclosure accessible di mobile.
- CTA checkout hanya untuk customer login dan cart valid. Verifikasi email tidak
  diwajibkan untuk checkout MVP.
- Cart bukan reservasi stok; jelaskan bahwa stok dikonfirmasi saat checkout.
- Setelah order dibuat, tampilkan nomor `SEL-YYYYMMDD-XXXXXX`, status order,
  total snapshot, dan batas reservasi 24 jam. Jangan tampilkan instruksi
  pembayaran sebelum integrasi/provider disetujui.

### 8.6 Form

- Label visible dan terhubung via `for`/id; placeholder bukan label.
- Input/select/textarea tinggi 44–48px, border 1px, radius 2–4px.
- Error dekat field, dirujuk `aria-describedby`; ringkasan error untuk form
  panjang.
- State focus, invalid, disabled, read-only, submitting jelas.
- Password reveal memiliki accessible name; jangan menyimpan data sensitif di
  local storage.
- Alamat/checkout disusun logis dengan total terlihat.

### 8.7 Table dan list admin

- Header kolom jelas, row separator tipis, sort/filter terlihat, pagination, dan
  aksi kontekstual.
- Header tabel 12px weight 500 sentence case; tidak uppercase.
- Mobile memakai overflow lokal berlabel atau layout list; jangan membuat seluruh
  halaman scroll horizontal.
- Bulk action memerlukan permission, konfirmasi, dan ringkasan dampak.

### 8.8 Badge, alert, empty state

- Badge merepresentasikan status domain aktual; label order/payment/shipment
  terpisah.
- Status badge fungsional boleh memakai border/background netral dan teks status;
  bukan pill dekoratif di atas headline.
- Alert memakai border penuh 1px + ikon/teks; tidak memakai colored left border
  dekoratif.
- Empty state menyebut penyebab dan aksi berikutnya.
- Toast bukan satu-satunya cara menyampaikan kegagalan penting.

### 8.9 Ikon

- Use a small inline SVG only when an icon clarifies a functional action; do not
  add an icon package for decoration.
- Ikon dekoratif `aria-hidden="true"`; ikon tanpa teks memiliki accessible name.
- Jangan memakai emoji atau mencampur icon set.
- Ikon navigasi (chevron menu, breadcrumb, pagination, carousel) tetap boleh
  karena fungsional.

### 8.10 Gambar

- Rasio produk 3:4; object-fit cover; `width`/`height` eksplisit.
- Placeholder lokal netral, bukan beige/cream.
- `loading="lazy"` untuk gambar non-hero; `fetchpriority="high"` untuk hero.
- Alt text informatif; gambar dekoratif alt kosong.

### 8.11 Status order Phase 3

Gunakan badge terpisah untuk order, payment, dan shipment. Jangan menyimpulkan
satu status dari status lain. Order unpaid menampilkan waktu expiry 24 jam dari
pembuatan; sampaikan bahwa stok dilepas setelah batas itu. UI tidak boleh
menganggap nomor order sebagai bukti identitas atau otorisasi.

| Domain | Nilai tampilan |
|---|---|
| Order | `Menunggu pembayaran`, `Dikonfirmasi`, `Diproses`, `Dikirim`, `Selesai`, `Dibatalkan`, `Kedaluwarsa`, `Perlu peninjauan` |
| Payment | `Menunggu`, `Dibayar`, `Gagal`, `Kedaluwarsa`, `Dibatalkan`, `Menunggu refund`, `Refund selesai`, `Refund sebagian` |
| Shipment | `Menunggu`, `Siap`, `Dalam perjalanan`, `Terkirim`, `Gagal`, `Dikembalikan`, `Dibatalkan` |

## 9. Forbidden UI Patterns

Daftar ini mengikat seluruh Blade, CSS, dan komponen frontend. Pengecualian hanya
untuk elemen fungsional yang memang membutuhkan bentuk serupa.

1. **Panah dekoratif pada setiap tombol.** Jangan menambahkan arrow SVG ke CTA,
   category card, atau tombol. Boleh: chevron menu, breadcrumb separator,
   pagination, dan kontrol carousel/gallery.
2. **Titik kecil di antara kata sebagai dekorasi.** Jangan memakai `·` sebagai
   ornamen. Untuk metadata, gunakan koma, spasi, atau baris terpisah. Boleh:
   pemisah breadcrumb `/` yang fungsional.
3. **Eyebrow all-caps berukuran sangat kecil.** Hapus `.eyebrow`. Boleh: label
   status fungsional dan header tabel sentence case.
4. **Background cream.** Jangan memakai `#F5F3EE`, `#DED8CD`, atau permukaan
   hangat sebagai background dominan. Boleh: warna hangat di dalam foto.
5. **Kata “quiet” pada copywriting UI.** Hapus dari headline, paragraf, caption,
   dan meta description.
6. **Section bernomor dekoratif.** Jangan menampilkan `01`, `02`, `03` sebagai
   ornamen kategori/section. Boleh: pagination, step indicator checkout, nomor
   order, dan nomor baris tabel.
7. **Pulsing dot.** Jangan memakai indikator berdenyut. Boleh: spinner loading
   fungsional dan status teks.
8. **Instrument Serif atau serif editorial dekoratif.** Tidak ada serif di UI.
   Boleh: tidak ada pengecualian untuk heading.
9. **Colored left border dekoratif.** Jangan memakai border kiri berwarna sebagai
   aksen. Boleh: border penuh 1px pada alert/status dan border struktural netral.
10. **Pill di atas headline.** Jangan memakai badge berbentuk pill di atas judul.
    Boleh: status badge fungsional di card/tabel.
11. **Kata “real” pada copywriting UI.** Hapus dari seluruh copy.
12. **Statistik atau angka fiktif.** Semua angka harus berasal dari database atau
    kebijakan yang disetujui.
13. **Kalimat dua kata sebagai gimmick.** Hindari pola “Kata. Kata.” yang sengaja
    dipakai sebagai copy dekoratif. Tagline brand tetap pengecualian.
14. **Scroll reveal.** Reveal section dan staggered card entrance boleh dipakai
    secara terbatas untuk storytelling homepage. Konten harus tetap terlihat
    tanpa JavaScript; gunakan IntersectionObserver, gerakan halus, dan hormati
    `prefers-reduced-motion`. Jangan menganimasikan setiap elemen atau menahan
    interaksi.

Pelanggaran harus diperbaiki pada perubahan UI berikutnya, bukan ditambal dengan
ornamen pengganti.

## 10. Storefront

1. **Header:** logo di kiri, Home/Shop/About/Contact di tengah, Cart/Account
   sebagai ikon berlabel aksesibel di kanan. About dan Contact adalah halaman
   tersendiri. Tidak ada navigasi anchor section atau CTA Shop Now duplikatif.
2. **Homepage hero:** gunakan cutout tiga model yang sudah disetujui dengan
   wordmark SÉLOR berukuran besar di belakangnya, headline campaign dan CTA
   menuju katalog. Pertahankan keterbacaan pada latar gelap dan mobile.
3. **Homepage content:** pernyataan brand, produk dan kategori dinamis dari
   database, editorial campaign memakai aset lokal, dan closing CTA yang
   memiliki tujuan nyata. Variasikan komposisi terang/gelap; jangan menambah
   statistik atau produk statis.
4. **Catalog:** search/filter/sort, jumlah hasil, grid, pagination accessible,
   empty/out-of-stock state.
5. **Product detail:** varian, harga, stok, CTA, informasi pendukung faktual.
6. **Cart/checkout:** alur praktis, login/account jelas, alamat dan ongkir
   diverifikasi sebelum order; ringkasan total persisten.
7. **About/contact/footer:** identitas dan filosofi brand memakai informasi
   terkonfirmasi; Contact hanya menampilkan data kontak yang tersedia. Footer
   gelap memakai navigasi, kategori database, akun, cart, dan Contact.

Storefront boleh memakai komposisi editorial, tetapi CTA pembelian tidak boleh
disembunyikan atau memerlukan hover-only interaction.

## 11. Admin dashboard

Prioritas admin adalah keterbacaan dan efisiensi; tetap satu keluarga brand.

- Desktop: sidebar netral 240px dan content area lapang; mobile: drawer/top
  navigation.
- Dashboard menampilkan angka dari database dengan definisi jelas; grafik hanya
  jika diperlukan, dengan ringkasan teks alternatif.
- Produk: thumbnail konsisten, nama/SKU/kategori/status/harga/stok,
  search/filter/pagination.
- Orders: nomor order, customer identifier yang diperlukan, waktu, total, dan
  status terpisah per domain.
- Form terbagi berdasarkan informasi produk, varian, gambar, inventory, dan
  publishing; preview gambar dan validasi tersedia.
- Aksi cancel/refund/adjust stock tidak memakai warna/link ambigu; permission dan
  konfirmasi ditampilkan.
- Jangan membuat metrik penjualan, conversion, rating, atau status palsu.
- Heading admin memakai sans-serif 32–40px; label tabel 12px sentence case.

## 12. Interaction, accessibility, responsive QA

- Gunakan semantic landmarks/headings, native button/link, tab order logis,
  `focus-visible`, dan skip link.
- Semua kontrol dapat dioperasikan keyboard; focus tidak hilang saat state
  berubah.
- Input error diumumkan; status asynchronous penting memakai live region yang
  tidak berisik.
- Kontras mengikuti WCAG 2.2 AA.
- Touch target minimal 44×44 CSS px untuk aksi utama.
- Zoom 200% tidak menghilangkan fungsi; reflow tanpa scroll dua arah kecuali data
  tabular memang memerlukan area lokal.
- Gambar informatif memiliki alt; gambar dekoratif alt kosong.
- Uji reduced motion, keyboard-only, screen reader dasar, focus, empty/error/
  loading, judul produk panjang, gambar hilang, dan out-of-stock.
- Uji mobile kecil, mobile besar, tablet, laptop, dan desktop lebar.

## 13. Tailwind CSS dan JavaScript

- Tailwind CSS 4 dengan token di `@theme`; jangan mencampur sintaks v3/v4.
- Gunakan utility untuk layout/spacing/state; ekstrak komponen Blade untuk pola
  berulang.
- Hindari arbitrary values berulang; bila token dibutuhkan lintas komponen,
  namai token semantic.

Contoh token yang dituju:

```css
@theme {
    --color-bg: #FFFFFF;
    --color-surface: #F6F6F5;
    --color-surface-strong: #EFEFED;
    --color-text: #1A1B1D;
    --color-text-secondary: #5C5F63;
    --color-muted: #6F7276;
    --color-border: #E3E3E1;
    --color-border-strong: #C9C9C6;
    --color-accent: #4A4F45;
    --color-accent-hover: #3C4038;
    --color-success: #2E6B4F;
    --color-warning: #8A5A18;
    --color-danger: #B3261E;
    --color-info: #355C7D;

    --font-sans: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
}
```

- Legacy utility aliases currently map to the approved semantic colors; replace
  or remove their names only as existing template markup is migrated. The
  `--font-display` alias uses the system sans-serif stack for compatibility.
- Use the existing vanilla JavaScript for small interactions such as menus and
  image previews; do not duplicate server-owned business state in the browser.
- Server Blade tetap sumber data; escape output default. Hindari `x-html` dari
  database.
- Perubahan dependency harus memiliki alasan teknis, review versi, dan production
  build test.

## 14. UI refinement implementation record

The approved refinement was delivered in stages:

1. **Global foundation:** shared color/type tokens, layouts, navigation,
   components, form controls, feedback, focus states, and reduced motion.
2. **Public storefront:** homepage, catalog, product details, filters, empty
   states, dynamic product/category data, and responsive presentation.
3. **Customer area:** authentication, profile, addresses, cart, validation, and
   empty states; existing ownership and cart rules remain unchanged.
4. **Admin area:** sign-in, dashboard, navigation, product/category management,
   inventory, tables, feedback, and responsive presentation.
5. **Documentation alignment:** approved English-language policy and current
   Phase 2 deployment status.

6. **Phase 3.2 checkout review:** an English, read-only review page uses the
   existing visual tokens, accessible form controls, and responsive layout.

Order creation, payment, schema changes, migrations, and operational data
changes remain outside this UI refinement.

## 15. Checklist UI release

- [ ] Tidak ada serif, italic dekoratif, atau micro-eyebrow all-caps.
- [ ] Tidak ada background cream; permukaan memakai putih/netral.
- [ ] Tidak ada panah dekoratif, titik ornamen, nomor section, pulsing dot, pill
      di atas headline, colored left border, atau fade on scroll.
- [ ] Tidak ada kata “quiet”/“real”, statistik fiktif, atau kalimat dua kata
      sebagai gimmick.
- [ ] Harga, biaya, status, dan aksi utama jelas di semua viewport.
- [ ] Focus, keyboard, label, kontras, error announcement, reduced motion.
- [ ] English primary UI copy; preserve brand names and user-generated content.
- [ ] Layout mobile tidak overflow; tabel memakai strategi mobile.
- [ ] Empty/loading/error/success/out-of-stock/missing-image state ditangani.
- [ ] Konten dinamis panjang dan multi-byte tidak merusak komposisi.
- [ ] Asset optimized, responsive, alt text, dan fallback tersedia.
- [ ] Semua interaksi nyata, bukan dekorasi atau placeholder-only.
- [ ] `npm run build` dan test relevan lulus.

---

**Prinsip akhir:** SÉLOR harus terasa intentional, bukan decorated.
