# SÉLOR — Design System

| Atribut | Standar |
|---|---|
| Brand | SÉLOR — Defined by Simplicity. |
| Arah visual | Quiet Luxury × Korean Minimalism × Modern Editorial |
| Pengalaman | Premium editorial dengan shopping experience praktis dan jelas |
| Implementasi | Laravel Blade, Tailwind CSS, Alpine.js, Vite, Lucide Icons |
| Acuan produk | [MASTER_BLUEPRINT.md](./MASTER_BLUEPRINT.md) dan [PRD.md](./PRD.md) |

## 1. Tujuan dan prinsip

SÉLOR harus terasa seperti brand fashion independen: terkurasi, tenang, dan
editorial; bukan marketplace ramai atau admin template generik. Foto dan
tipografi membangun suasana, sedangkan harga, varian, stok, ongkir, feedback,
dan CTA harus selalu mudah ditemukan.

1. **Intentional simplicity:** setiap elemen punya fungsi.
2. **Editorial hierarchy:** komposisi asimetris terukur, whitespace, dan foto
   memimpin; jangan membungkus semua konten dalam card.
3. **Commerce clarity:** harga, ukuran, warna, stok, total, status, dan langkah
   berikutnya tidak disembunyikan oleh estetika.
4. **Trust through detail:** label jelas, biaya ditampilkan sebelum konfirmasi,
   feedback menjelaskan hasil, tidak ada klaim atau social proof fiktif.
5. **Accessible by default:** semantic HTML, keyboard, kontras, zoom, touch,
   dan reduced motion diperhatikan.
6. **Responsive, not shrunken:** susun ulang prioritas konten untuk mobile.

### Larangan visual

- Hindari excessive rounded corners, card berbayang tebal, gradient dekoratif,
  glassmorphism, neon, glow, dan animasi yang tidak memiliki fungsi.
- Jangan gunakan emoji sebagai ikon.
- Jangan gunakan rating, jumlah terjual, scarcity copy, badge “sale”, atau
  klaim sustainability/material tanpa data terverifikasi.
- Jangan mengorbankan keterbacaan/kontras demi tipografi tipis atau warna pucat.

## 2. Identitas brand

- Ejaan yang tampil kepada pengguna: **SÉLOR** (aksen É selalu dijaga).
- Tagline: **Defined by Simplicity.** Dipakai secara selektif, bukan diulang di
  setiap section.
- Brand voice: tenang, lugas, percaya diri, tidak agresif.
- Gunakan logo resmi dari asset project bila tersedia; jaga rasio, clear space,
  dan kontras. Jangan menggambar ulang logo atau memodifikasi wordmark.
- Alt text logo singkat: “SÉLOR”. Untuk foto produk, jelaskan item/warna/pose
  yang terlihat; jangan memasukkan keyword stuffing.

## 3. Design tokens

### 3.1 Warna

| Token | Hex | Penggunaan |
|---|---|---|
| `ivory` | `#F5F3EE` | Background storefront utama |
| `white` | `#FFFFFF` | Surface form/area baca |
| `beige` | `#DED8CD` | Section sekunder, image field |
| `stone` | `#AAA69D` | Metadata/dekorasi tipis; bukan body text kecil tanpa cek kontras |
| `charcoal` | `#292A27` | Teks utama, primary CTA |
| `olive` | `#55594B` | Accent brand terukur |
| `border` | `#D8D4CC` | Divider/border |
| `muted` | `#77766F` | Teks sekunder; cek kontras pada ivory |
| `success` | `#536B55` | Status berhasil |
| `warning` | `#8A642D` | Status/peringatan |
| `danger` | `#A4493F` | Error/destructive state |
| `info` | `#4E6673` | Informasi status |

Gunakan warna status bersama teks/ikon, bukan warna saja. Pastikan contrast
ratio minimal WCAG AA: 4.5:1 untuk teks normal, 3:1 untuk teks besar dan elemen
grafis penting. Bila muted token tidak lolos pada kombinasi aktual, gelapkan
warna teks; jangan menurunkan keterbacaan.

### 3.2 Typography

| Peran | Typeface | Penggunaan |
|---|---|---|
| Editorial display | Cormorant Garamond, Georgia, serif | Hero, brand story, heading editorial |
| UI/body | DM Sans, Arial, sans-serif | Body, navigasi, form, harga, tabel, status |

Gunakan font lokal/berlisensi atau fallback system. Sumber font dan lisensi
final TBD; hindari ketergantungan render-blocking pada third-party font.

| Token | Desktop | Mobile | Kegunaan |
|---|---:|---:|---|
| Display XL | 72px | clamp(42px, 12vw, 56px) | Hero |
| Display L | 56px | 38px | Editorial statement |
| H1 | 40px | 32px | Page title |
| H2 | 30px | 26px | Section |
| H3 | 22px | 20px | Subsection |
| Lead | 18px | 17px | Intro |
| Body | 16px | 15px | Default |
| Small | 14px | 14px | Supporting |
| Caption | 12px | 12px | Metadata, minimum non-critical |

Body line-height 1.5–1.7. Hindari uppercase pada paragraf. Batasi lebar teks
panjang agar mudah dibaca. Harga dan jumlah menggunakan angka yang mudah
dipindai; gunakan format Rupiah konsisten.

### 3.3 Spacing, radius, border, motion

Skala spacing berbasis 4px: `1=4`, `2=8`, `3=12`, `4=16`, `5=20`, `6=24`,
`8=32`, `10=40`, `12=48`, `16=64`, `20=80`, `24=96`.

- Container: `width: min(100% - 2 * gutter, 1440px)`, centered.
- Gutter: mobile 18–22px, tablet 28–32px, desktop 32–64px.
- Section padding: desktop 88–112px; mobile 56–72px.
- Radius: default 2–4px; image dan layout umumnya square corner.
- Border: 1px neutral untuk struktur; jangan memberi border pada semua elemen.
- Shadow: none by default; hanya overlay/modal dengan elevation halus.
- Motion: transisi warna/opacity pendek 160–240ms. Hormati
  `prefers-reduced-motion`; jangan menghalangi interaksi.

### 3.4 Grid dan breakpoint

Mobile-first; Tailwind breakpoints default yang digunakan konsisten:

| Breakpoint | Lebar | Panduan |
|---|---:|---|
| default | <640px | Satu kolom form, menu mobile, katalog 2 kolom bila foto terbaca |
| `sm` | ≥640px | Mobile landscape/small tablet, katalog 2 kolom |
| `md` | ≥768px | Tablet, layout editorial mulai berpasangan |
| `lg` | ≥1024px | Desktop navigation, katalog 3 kolom, admin sidebar |
| `xl` | ≥1280px | 3–4 kolom katalog, max-width tetap |
| `2xl` | ≥1536px | Tambah whitespace, jangan lebarkan baris teks |

Jangan membuat grid kaku yang menyebabkan horizontal overflow. Gunakan
`minmax(0, 1fr)`, `min-width: 0`, `aspect-ratio`, dan responsive image sizing.

## 4. Komponen

### 4.1 Buttons dan links

- **Primary:** charcoal dengan teks ivory/white; tinggi target 44–48px.
- **Secondary:** transparan/white dengan border charcoal; hover beige.
- **Tertiary/text:** link teks dengan underline/arrow atau perubahan warna.
- **Destructive:** danger hanya untuk aksi hapus/cancel yang destruktif.
- Disabled state harus jelas dan tidak sekadar terlihat seperti loading.
- Satu aksi primary per konteks; label memakai kata kerja spesifik.
- Focus ring keyboard terlihat, tidak tertutup sticky header/overlay.
- Icon-only button memerlukan accessible name dan target interaksi yang cukup.

### 4.2 Input dan form

- Label visible dan terhubung via `for`/id; placeholder bukan label.
- Input/select/textarea tinggi target 44–48px; border 1px, radius kecil.
- Required, helper text, character limit, format file dan mata uang dinyatakan
  sebelum pengguna mengirim.
- Error dekat field, dirujuk dengan `aria-describedby`, dan dirangkum untuk
  screen reader jika form panjang.
- Focus, invalid, disabled, read-only, submitting states jelas.
- Password reveal memiliki label accessible; jangan menyimpan nilai sensitif di
  local storage.
- Alamat/checkout disusun dalam langkah yang logis, dengan total order terlihat.

### 4.3 Product card dan product detail

**Card:** image-first, rasio default 3:4, nama, kategori/varian ringkas, harga,
dan availability bila perlu. Jangan menampilkan terlalu banyak badge. Gambar
harus relevan dan konsisten; jika tidak ada gunakan placeholder lokal yang
disetujui. Seluruh card/link memiliki affordance nyata.

**Detail:** galeri dengan navigasi keyboard, judul, harga/price range, deskripsi,
pilihan ukuran/warna yang dilabeli, size guide hanya bila tersedia, kuantitas,
stok/availability dan tombol Add to cart. Variasi unavailable tidak boleh dapat
dipilih; jangan menyampaikan stok numerik palsu.

### 4.4 Cart dan checkout summary

- Item, varian, kuantitas, harga unit, subtotal, ongkir, discount, tax (jika
  berlaku), dan total ditampilkan sebagai baris terpisah.
- Total final dan action utama mudah ditemukan; pada mobile summary dapat
  menggunakan disclosure yang accessible.
- Tampilkan state perubahan harga/stok dan minta konfirmasi ulang.
- Loading/disabled state mencegah double-submit tetapi tidak menggantikan
  idempotency di server.
- Jangan menyembunyikan biaya sampai sesudah customer membayar.

### 4.5 Tables dan lists

- Tabel admin memakai header kolom yang jelas, row separator tipis, sort/filter
  yang terlihat, pagination, dan aksi kontekstual.
- Pada mobile gunakan overflow lokal yang diberi label atau list layout; jangan
  membuat seluruh halaman scroll horizontal.
- Bulk action memerlukan permission, konfirmasi, dan ringkasan dampak.

### 4.6 Modal, drawer, dropdown

Gunakan hanya bila tepat. Modal memiliki title, close/action button, fokus
terperangkap dengan benar, ESC bila aman, dan fokus kembali ke pemicu. Drawer
mobile tidak boleh menjebak scroll atau menghalangi konten tanpa alasan.
Konfirmasi destructive menjelaskan apa yang akan dihapus/dibatalkan.

### 4.7 Badge, alert, toast, empty/loading states

- Badge merepresentasikan status domain aktual; label order/payment/shipment
  tidak disatukan.
- Feedback menyediakan teks; success, warning, error, info dibedakan oleh
  ikon/label dan warna.
- Toast tidak menjadi satu-satunya cara menyampaikan kegagalan penting.
- Empty states menyebut penyebab/aksi berikutnya; skeleton hanya saat benar-benar
  menunggu data dan tidak menyerupai konten palsu.

### 4.8 Ikon

Gunakan Lucide Icons untuk ikon UI dengan ukuran/stroke konsisten. Ikon
dekoratif `aria-hidden="true"`; ikon tanpa teks memiliki nama accessible.
Jangan memakai emoji atau mencampur berbagai icon set.

## 5. Storefront

1. **Header:** logo, Home/Collections/About/Contact, search/cart/account entry
   sesuai fase fitur. Sticky header bersifat opsional dan tidak menutupi anchor.
2. **Hero:** editorial photo, tagline, deskripsi singkat, satu CTA utama. Hindari
   overlay berat dan copy panjang.
3. **Collections:** kategori dari database; jangan menampilkan kategori kosong/
   tidak aktif tanpa aturan konten yang disetujui.
4. **Catalog:** filter/search, jumlah hasil, sort yang jelas, product grid,
   pagination/load more yang accessible, out-of-stock/empty state.
5. **Product detail:** pilihan variant, price, size/color, stock clarity, add to
   cart, shipping hint yang tidak mengarang.
6. **Cart/checkout:** flow praktis, login/account jelas, alamat dan ongkir
   diverifikasi sebelum membuat order; ringkasan total persisten.
7. **About/contact/footer:** brand story singkat, data bisnis hanya yang telah
   dikonfirmasi; legal/help link ditampilkan saat tersedia.

Storefront boleh memakai komposisi editorial, tetapi CTA pembelian tidak boleh
disembunyikan atau memerlukan hover-only interaction.

## 6. Admin dashboard

Prioritas admin adalah keterbacaan dan efisiensi; tetap satu keluarga brand.

- Desktop: sidebar neutral dan content area yang lapang; mobile: navigation
  drawer/top navigation.
- Dashboard berisi angka dari database yang memiliki definisi jelas; charts
  Chart.js hanya jika diperlukan, accessible summary wajib tetap tersedia.
- Produk: thumbnail konsisten, nama/SKU/kategori/status/harga/stok, search/filter
  dan pagination.
- Orders: nomor order, customer identifier yang diperlukan, waktu, total, dan
  status terpisah per domain.
- Forms terbagi berdasarkan informasi produk, varian, gambar, inventory, dan
  publishing; preview gambar dan validasi tersedia.
- Tindakan cancel/refund/adjust stock tidak memakai warna/link ambigu; permission
  dan konfirmasi ditampilkan.
- Jangan membuat metrik penjualan, conversion, rating, atau status palsu.

## 7. Interaction, accessibility, responsive QA

- Gunakan semantic landmarks/headings, native button/link, tab order logis,
  focus-visible dan skip link.
- Semua controls dapat dioperasikan keyboard; focus tidak hilang saat state
  Alpine berubah.
- Input error diumumkan; status asynchronous penting menggunakan live region
  yang tidak berisik.
- Kontras mengikuti WCAG 2.2 AA sebagai baseline; teks tidak boleh hanya
  disampaikan melalui warna.
- Touch target minimal sekitar 44×44 CSS px untuk aksi utama.
- Zoom 200% tidak menghilangkan fungsi; reflow pada viewport sempit tanpa
  scroll dua arah kecuali data tabular memang memerlukan area lokal.
- Gambar informatif memiliki alt; gambar dekoratif alt kosong.
- Test browser reduced motion, keyboard-only, screen-reader basic, focus,
  empty/error/loading, long product title, missing image dan out-of-stock.
- Validasi pada mobile kecil, mobile besar, tablet, laptop dan desktop lebar.

## 8. Tailwind CSS dan Alpine.js

- Gunakan Tailwind utility untuk layout/spacing/state tanpa mengorbankan token
  brand. Ekstrak komponen Blade untuk pola berulang; jangan membuat class string
  dinamis yang tidak dapat terdeteksi build.
- Centralize warna/font/token dalam CSS theme/config sesuai versi Tailwind yang
  benar-benar terpasang (repository audit saat ini memakai Tailwind CSS 4 dan
  Vite). Jangan mencampur sintaks v3/v4 tanpa verifikasi.
- Hindari arbitrary values berulang; bila token dibutuhkan lintas komponen,
  namai token semantic.
- Alpine.js dipakai untuk interaksi kecil (menu, disclosure, gallery, modal),
  bukan untuk menggandakan state bisnis server atau membuat SPA tanpa alasan.
- Server Blade tetap sumber data; escape output default. Hindari memasukkan
  HTML mentah dari database ke `x-html`.
- Lucide hanya melalui integrasi yang dipilih dan lisensi aset sesuai; jangan
  memasukkan seluruh icon library jika hanya beberapa ikon yang digunakan.
- Chart.js opsional, lazy-load pada halaman laporan, sertakan tabel/ringkasan
  teks alternatif.
- Perubahan package dependency harus memiliki alasan teknis, pin/version review,
  dan production build test.

## 9. Checklist UI release

- [ ] Logo/aksen SÉLOR, palette, font dan copy konsisten.
- [ ] Tidak ada visual forbidden atau informasi bisnis fiktif.
- [ ] Harga, biaya, status dan aksi utama jelas di semua viewport.
- [ ] Focus, keyboard, labels, contrast, error announcements dan reduced motion.
- [ ] Layout mobile tidak overflow; tabel memakai strategi mobile.
- [ ] Empty/loading/error/success/out-of-stock/missing-image state ditangani.
- [ ] Dynamic content panjang dan multi-byte tidak merusak komposisi.
- [ ] Asset optimized, responsive, alt text dan fallback tersedia.
- [ ] Semua interaksi nyata, bukan dekorasi atau placeholder-only.

---

**Prinsip akhir:** SÉLOR harus terasa intentional, bukan decorated.
