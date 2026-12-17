# PRD — Project Requirements Document

## 1. Overview

**Nama Produk:** ERP Retail & Distribusi (nama kerja: *RetailOps*)

**Latar Belakang & Masalah**
Saat ini bisnis retail & distribusi masih mengelola satu toko dan mencatat seluruh operasional secara manual di Excel. Kondisi ini menimbulkan beberapa masalah utama:

- Harga beli dari supplier berubah-ubah sehingga sulit dijadikan acuan harga jual.
- Pemilik kesulitan menentukan harga jual dan mengetahui margin keuntungan tiap produk.
- Satu produk memiliki banyak variasi (ketebalan & ukuran), sehingga pencatatan stok per variasi rawan tertukar.
- Stok, utang supplier, invoice penjualan, dan piutang pelanggan dicatat terpisah dan sering tidak sinkron.
- Surat jalan harus dicetak empat rangkap dengan peruntukan berbeda (kepala kantor, kepala gudang, sopir, customer).
- Komisi karyawan 1% dari penjualan dihitung manual dan rawan salah.
- Tidak ada laporan laba rugi sederhana untuk memantau kesehatan bisnis.
- Sistem yang dipakai nanti harus siap dikembangkan ke banyak cabang.

**Tujuan Utama**
1. Menyediakan satu sistem terpusat berbasis web untuk pencatatan pembelian, penjualan, stok, utang, piutang, dan pengiriman.
2. Membantu pemilik menentukan harga jual dan margin dengan data harga beli terbaru.
3. Mengotomatiskan perhitungan stok per varian, komisi karyawan, dan surat jalan rangkap empat.
4. Menyajikan laporan laba rugi sederhana serta laporan operasional yang mudah dibaca.
5. Menyiapkan fondasi multi-cabang sejak struktur data, agar ekspansi ke depan tidak memerlukan pembangunan ulang.

**Pengguna Sasaran**
- **Owner** — akses seluruh modul dan seluruh data keuangan; memantau penjualan, laba kotor, nilai persediaan, piutang, utang supplier, dan komisi.
- **Admin Kantor** — mengelola pembelian, penjualan, invoice, dan surat jalan.
- **Kepala Gudang** — mengelola stok, penerimaan barang, dan pengiriman.
- **Sales** — melihat harga jual & stok tersedia, membuat transaksi penjualan, dan memantau komisi pribadinya.

Sopir dan customer tidak memiliki akun aplikasi; keduanya hanya menerima lembar surat jalan tercetak.

**Ruang Lingkup (In Scope)**
ERP operasional: master data, pembelian, penjualan, inventori, pengiriman, piutang/utang, komisi, pengeluaran, laporan sederhana, dan struktur multi-cabang.

**Di Luar Ruang Lingkup (Out of Scope)**
Manufaktur/produksi, akuntansi kompleks (jurnal umum, neraca konsolidasi, pajak PPN lanjutan), payroll penuh, e-commerce, aplikasi mobile native, dan integrasi marketplace.

---

## 2. Requirements

### 2.1 Kebutuhan Fungsional
- **Autentikasi & Hak Akses:** halaman awal aplikasi langsung berupa form login (tanpa landing page); login dengan email & password; pembatasan menu dan aksi berdasarkan 4 peran (owner, admin kantor, kepala gudang, sales); harga modal, keuntungan, dan informasi keuangan dilindungi di sisi server, bukan sekadar disembunyikan di tampilan.
- **Master Data:** produk dengan banyak varian (ketebalan & ukuran), kategori, satuan, supplier, pelanggan, karyawan, dan cabang.
- **Pembelian:** catat pesanan/penerimaan barang dari supplier beserta harga beli per varian, yang otomatis membentuk data utang supplier.
- **Harga Beli Historis:** sistem menyimpan riwayat harga beli tiap supplier per varian (dengan tanggal berlaku), menampilkan harga terakhir, harga rata-rata bergerak, dan selisih kenaikan/penurunan.
- **Harga Jual & Margin:** setiap varian punya harga jual, target margin, dan kalkulator margin; sistem menandai varian yang marginnya turun akibat kenaikan harga beli.
- **Inventori:** stok per cabang/gudang per varian, kartu stok (riwayat pergerakan), penyesuaian stok, peringatan stok minimum.
- **Penjualan:** invoice penjualan berisi banyak varian, dengan pencatatan HPP saat transaksi (agar laba tidak berubah karena perubahan harga beli di kemudian hari), diskon, dan status pembayaran.
- **Piutang Pelanggan:** invoice bisa dicatat lunas, sebagian, atau belum dibayar; pembayaran dapat dicicil; tersedia laporan umur piutang.
- **Utang Supplier:** utang terbentuk otomatis dari pembelian; pembayaran dapat dicicil; tersedia laporan umur utang.
- **Surat Jalan Rangkap Empat:** cetak surat jalan dari pengiriman/invoice, satu halaman berisi 4 lembar berlabel "Kepala Kantor", "Kepala Gudang", "Sopir", dan "Customer", siap cetak/PDF.
- **Komisi Karyawan:** otomatis 1% dari nilai penjualan (persentase dapat diubah di pengaturan), tercatat per karyawan per periode, dengan status belum dibayar/sudah dibayar.
- **Pengeluaran Usaha:** pencatatan beban operasional (gaji, sewa, listrik, transport, dll.) sebagai bahan laporan laba rugi.
- **Laporan:** laba rugi sederhana (pendapatan − HPP − beban), laporan penjualan per periode/karyawan/produk, laporan stok, utang, piutang, dan komisi; dapat difilter dan diekspor (Excel/PDF).
- **Dashboard Berbasis Peran:** dashboard owner menampilkan penjualan, laba kotor, nilai persediaan, piutang, utang supplier, komisi, stok menipis, pengiriman tertunda, grafik penjualan, dan perubahan harga supplier; peran lain mendapat versi terbatas sesuai haknya. Semua angka dihitung dari data transaksi, tidak ada yang diisi manual.
- **Multi-Cabang:** semua transaksi terikat ke cabang; pengguna hanya melihat data cabangnya (owner/admin pusat melihat semua); transfer stok antar cabang; laporan konsolidasi.
- **Pengaturan:** profil perusahaan (untuk kop surat jalan & invoice), format nomor dokumen, persentase komisi, target margin default, satuan & mata uang.

### 2.2 Kebutuhan Non-Fungsional
- **Bahasa & Format:** seluruh antarmuka Bahasa Indonesia; mata uang Rupiah (`Rp 1.234.567`); timezone Asia/Jakarta; tanggal format Indonesia.
- **Responsif:** nyaman dipakai di desktop dan mobile (tabel dapat digulir, form besar dapat dilipat, tombol cetak ramah perangkat).
- **Kustom UI Tanpa Generator:** dilarang memakai Filament, Laravel Nova, atau admin panel generator sejenis. Seluruh halaman, sidebar, dashboard, tabel, form, modal, dan komponen UI dibuat manual sebagai komponen Blade/Livewire yang reusable.
- **Design System Konsisten:** seluruh halaman memakai satu design system yang sama — warna primer navy, latar putih & soft gray, font Inter, tabel data kompak, badge status seragam, modal & drawer untuk aksi cepat — dan responsif di desktop, tablet, serta mobile.
- **Arsitektur:** modular monolith — kode dikelompokkan per modul bisnis (Master Data, Pembelian, Penjualan, Inventori, Pengiriman, Komisi, Laporan, Pengaturan).
- **Deploy di Hostinger Cloud Hosting:** tidak memerlukan Node.js server yang berjalan terus-menerus. Aset frontend dibangun sekali (build) lalu hasilnya diunggah sebagai file statis; proses terjadwal memakai cron `schedule:run` dan antrean memakai driver database.
- **Performa:** daftar transaksi dengan ratusan ribu baris tetap responsif (pagination, index database, filter server-side).
- **Keamanan:** validasi input, proteksi CSRF, otorisasi berbasis peran, password ter-hash, audit sederhana pada perubahan stok, pembayaran, dan harga.
- **Keandalan:** nomor dokumen unik dan berurutan per cabang; transaksi database (atomic) untuk stok, pembayaran, dan jurnal stok; backup rutin MySQL.

### 2.3 Batasan Proyek
- Versi dependensi harus kompatibel dengan Laravel 13 dan PHP 8.3+ (dikunci via `composer.lock` & `package-lock.json` saat build aset).
- Fokus pada kesederhanaan proses operasional, bukan ERP manufaktur atau akuntansi kompleks.

---

## 3. Core Features

### Fase 1 — Fondasi & Operasional Harian (MVP, satu toko)
1. **Autentikasi & Manajemen Pengguna** — halaman awal langsung login, kelola pengguna (tambah, ubah, nonaktifkan, reset password), 4 peran dengan hak akses yang ditegakkan di server, jejak audit login & perubahan penting.
2. **Master Data Produk & Varian** — produk induk dengan varian berdasarkan ketebalan dan ukuran (mis. 3mm/4mm × 120×240), SKU, barcode, satuan, kategori.
3. **Master Supplier, Pelanggan, dan Karyawan** — data kontak, termin pembayaran, limit kredit pelanggan, data karyawan beserta status komisi.
4. **Pembelian & Riwayat Harga Beli** — pencatatan pembelian per varian dengan harga beli; sistem menyimpan riwayat harga per supplier, menampilkan harga terakhir, harga rata-rata bergerak, dan tren kenaikan/penurunan.
5. **Manajemen Stok per Varian** — stok bertambah saat penerimaan barang, berkurang saat penjualan, dilengkapi kartu stok dan penyesuaian stok (stok opname).
6. **Utang Supplier** — utang terbentuk otomatis dari pembelian, pembayaran dicicil, laporan umur utang dan jatuh tempo.
7. **Penjualan (Invoice)** — pembuatan invoice multi-varian, penyimpanan HPP saat transaksi, diskon, status pembayaran.
8. **Piutang Pelanggan** — pembayaran sebagian/lunas, riwayat pembayaran, laporan umur piutang.
9. **Pengiriman & Surat Jalan 4 Rangkap** — buat surat jalan dari invoice, cetak 1 halaman berisi 4 lembar berlabel Kepala Kantor, Kepala Gudang, Sopir, dan Customer.
10. **Komisi Karyawan 1%** — terhitung otomatis dari setiap invoice berdasarkan salesperson, tercatat per periode, status pending/disetujui/dibayar.
11. **Dashboard Berbasis Peran** — dashboard owner memuat penjualan, laba kotor, nilai persediaan, piutang, utang supplier, komisi, stok menipis, pengiriman tertunda, grafik penjualan (Chart.js), dan perubahan harga supplier; peran lain melihat versi terbatas sesuai haknya.
12. **Kerangka Antarmuka & Design System** — design token navy/putih/soft gray, font Inter, sidebar yang dapat dilipat dengan navigasi berkelompok, topbar (breadcrumb, notifikasi, profil), tabel data kompak dengan search/filter/sorting/pagination, badge status konsisten, modal & drawer, editor item dinamis pada form transaksi, serta pustaka komponen Blade/Livewire reusable.

### Fase 2 — Harga Jual, Margin & Laporan
13. **Rekomendasi Harga Jual & Margin** — kalkulator margin per varian, target margin, peringatan otomatis saat harga beli naik sehingga margin di bawah target, serta riwayat perubahan harga jual.
14. **Pengeluaran Usaha** — pencatatan beban operasional per kategori (gaji, sewa, listrik, transport, lain-lain).
15. **Laporan Laba Rugi Sederhana** — pendapatan penjualan − HPP − beban = laba bersih, per periode dan per cabang, ditampilkan sebagai ringkasan dan grafik.
16. **Paket Laporan Operasional** — laporan penjualan (per produk, karyawan, pelanggan, periode), laporan stok, laporan utang-piutang, laporan komisi; filter tanggal dan ekspor Excel/PDF.
17. **Pengaturan Dokumen & Perusahaan** — kop, logo, format nomor dokumen, termin default, persentase komisi, target margin.

### Fase 3 — Ekspansi Multi-Cabang
18. **Manajemen Cabang** — data cabang, gudang per cabang, pemetaan pengguna ke cabang, isolasi data antar cabang.
19. **Transfer Stok Antar Cabang** — dokumen transfer antar gudang dengan status kirim/terima dan jurnal stok otomatis.
20. **Laporan Konsolidasi & Perbandingan Cabang** — laba rugi dan penjualan seluruh cabang, ranking performa cabang.
21. **Hak Akses per Cabang** — kepala gudang dan sales dibatasi ke cabangnya sendiri, owner melihat semua, pengaturan khusus cabang (harga jual regional, komisi berbeda).

---

## 4. User Flow

### 4.1 Setup Awal (sekali di awal)
1. Owner login pertama kali → mengisi profil perusahaan (nama, alamat, logo, telepon) sebagai kop surat jalan & invoice.
2. Mengatur komisi default 1%, target margin default, satuan, dan format nomor dokumen.
3. Menambahkan pengguna (kasir, gudang) beserta perannya, lalu menambahkan data supplier, pelanggan, dan karyawan.
4. Menambahkan produk beserta varian (ketebalan & ukuran) dan stok awal melalui penyesuaian stok/stok opname.

### 4.2 Alur Pembelian & Utang Supplier
1. Admin kantor membuka menu **Pembelian** → memilih supplier → menambahkan varian yang dibeli beserta jumlah dan harga beli saat itu.
2. Sistem menyimpan harga beli ke riwayat harga supplier dan mengitung subtotal, total, serta potensi utang.
3. Barang diterima → kepala gudang menandai pembelian diterima → **stok otomatis bertambah** per varian dan tercatat di kartu stok.
4. Sistem otomatis membuat **utang supplier** dengan tanggal jatuh tempo sesuai termin.
5. Saat pembayaran dilakukan, admin mencatat pembayaran (sebagian/lunas) → sisa utang dan status berubah otomatis.
6. Sistem menampilkan peringatan bila harga beli terbaru naik signifikan dibanding harga terakhir.

### 4.3 Alur Penjualan, Surat Jalan, Piutang & Komisi
1. Sales membuka **Penjualan Baru** → memilih pelanggan → memilih varian (ketebalan & ukuran) → jumlah dan harga jual terisi otomatis dari master.
2. Sales melihat indikator margin tiap item; bila margin di bawah target, sistem memberi peringatan (bila ingin tetap lanjut, dapat dikonfirmasi).
3. Menyimpan invoice → sistem **mengurangi stok**, mengunci **HPP saat transaksi**, menghitung **komisi 1%** untuk karyawan salesperson, dan mencatat **piutang** bila pembayaran belum lunas.
4. Jika barang dikirim, admin kantor atau kepala gudang membuat **Surat Jalan** dari invoice → mengisi nama sopir, kendaraan, alamat, penerima → klik cetak → keluar 4 lembar berlabel Kepala Kantor, Kepala Gudang, Sopir, dan Customer.
5. Pelanggan membayar (lunas/cicil) → admin mencatat pembayaran piutang → status invoice berubah (`Belum Dibayar` → `Sebagian` → `Lunas`).
6. Komisi karyawan terlihat di menu **Komisi** per periode; owner menyetujui lalu menandai sudah dibayar.

### 4.4 Alur Stok Opname & Penyesuaian
1. Kepala gudang membuka **Stok** → memilih varian → memasukkan jumlah hasil hitung fisik.
2. Sistem menampilkan selisih (lebih/kurang) → setelah disimpan, kartu stok mencatat penyesuaian beserta alasan dan nama pengguna.

### 4.5 Alur Laporan
1. Owner membuka **Laporan → Laba Rugi**, memilih rentang tanggal.
2. Sistem menampilkan pendapatan penjualan, HPP, laba kotor, daftar beban, dan laba bersih, dilengkapi grafik tren bulanan.
3. Owner dapat mengekspor laporan ke Excel/PDF, atau membuka laporan piutang/utang jatuh tempo untuk menagih.

### 4.6 Alur Multi-Cabang (Fase 3)
1. Owner menambahkan cabang baru dan menugaskan pengguna ke cabang tersebut.
2. Pengguna cabang hanya melihat transaksi, stok, dan pelanggan cabangnya.
3. Bila stok kurang, kepala cabang membuat **transfer stok** dari cabang lain → cabang pengirim menyetujui dan mengirim → cabang penerima mengonfirmasi terima → stok berpindah dan tercatat di kedua kartu stok.
4. Owner membuka **Laporan Konsolidasi** untuk melihat laba rugi dan penjualan seluruh cabang dalam satu tampilan.

---

## 5. Architecture

**Gaya Arsitektur:** Modular Monolith Laravel. Satu aplikasi, satu database MySQL, tetapi kode dipisah menjadi modul bisnis yang mandiri (Model, Action/Service, Livewire Component, Blade View, Route, dan Policy masing-masing modul). Pendekatan ini menjaga kesederhanaan deploy di Hostinger namun tetap rapi untuk pengembangan bertahap dan siap menuju multi-cabang.

**Modul Utama**
- `MasterData` — produk & varian, kategori, satuan, supplier, pelanggan, karyawan, cabang.
- `Purchasing` — pembelian, penerimaan barang, riwayat harga beli, utang supplier & pembayarannya.
- `Sales` — invoice penjualan, HPP saat transaksi, piutang & pembayarannya.
- `Inventory` — stok per cabang, kartu stok, penyesuaian, transfer antar cabang.
- `Delivery` — surat jalan dan cetak 4 rangkap.
- `Commission` — perhitungan komisi 1%, periode, status pembayaran.
- `Reporting` — laba rugi, laporan operasional, dashboard & grafik.
- `Settings` — profil perusahaan, format dokumen, persentase komisi, target margin.
- `Core` — design system & komponen UI reusable (tabel data, form, modal, drawer, tombol, sidebar, badge status), helper format Rupiah & tanggal, serta policy/Gate otorisasi.

**Diagram Arsitektur**

```mermaid
flowchart TB
  subgraph Client["Browser - Desktop & Mobile"]
    UI["Blade + Livewire + Alpine.js + Tailwind CSS + Chart.js"]
  end

  subgraph App["Aplikasi Laravel 13 - Modular Monolith"]
    MW["Route & Middleware: Auth, Role, Cabang Aktif"]
    subgraph Modules["Modul Bisnis"]
      MD["MasterData"]
      PU["Purchasing"]
      SL["Sales"]
      IV["Inventory"]
      DL["Delivery"]
      CM["Commission"]
      RP["Reporting"]
      ST["Settings"]
    end
    CORE["Core: Komponen UI Reusable, Helper Rupiah, Policy"]
    ACT["Action / Service Layer: hitung HPP, margin, komisi, stok"]
    MDL["Eloquent Model"]
  end

  DB[("MySQL 8 - Database ERP")]
  QUEUE["Queue & Scheduler - driver database + cron Hostinger"]
  STORAGE["Storage: PDF Surat Jalan, Logo, Ekspor Laporan"]

  UI -->|HTTP & Livewire| MW
  MW --> Modules
  Modules --> CORE
  Modules --> ACT --> MDL --> DB
  ACT --> QUEUE --> STORAGE
  DL --> STORAGE
  RP --> STORAGE
```

**Diagram Alur Penjualan sampai Laporan (Sequence)**

```mermaid
sequenceDiagram
  actor Sales
  participant UI as Livewire UI
  participant Sales as Modul Sales
  participant Inv as Modul Inventory
  participant Comm as Modul Commission
  participant Del as Modul Delivery
  participant Rep as Modul Reporting
  participant DB as MySQL

  Sales->>UI: Pilih pelanggan & varian, isi qty & harga jual
  UI->>Sales: Simpan invoice
  Sales->>Inv: Cek stok & kurangi stok varian
  Inv->>DB: Tulis stock_movements (OUT) + update stocks
  Sales->>DB: Simpan invoice, HPP snapshot, piutang
  Sales->>Comm: Hitung komisi 1% dari nilai penjualan
  Comm->>DB: Simpan commission_records (pending)
  Sales->>Del: Buat surat jalan dari invoice
  Del->>DB: Simpan delivery_notes + items
  Del-->>Sales: Cetak surat jalan 4 rangkap (Kepala Kantor, Kepala Gudang, Sopir, Customer)
  Sales->>UI: Catat pembayaran pelanggan
  UI->>Sales: Update paid_amount & status invoice
  Rep->>DB: Ambil data penjualan, HPP, beban
  Rep-->>Sales: Tampilkan laba rugi & grafik
```

**Catatan Deployment (Hostinger Cloud Hosting)**
- Dokumen root diarahkan ke folder `public/`.
- Aset frontend (Tailwind, Alpine, Chart.js) dikompilasi **sekali** saat build (di komputer developer/CI), hasilnya berupa file statis di `public/build` yang ikut diunggah — tidak ada Node.js server yang berjalan di hosting.
- Cron Hostinger dijalankan setiap menit untuk `php artisan schedule:run` (menangani pengingat jatuh tempo, rekap komisi bulanan, pembersihan file sementara).
- Antrean ringan memakai driver `database` (tugas berat seperti pembuatan PDF/ekspor dijalankan asinkron).
- Cache config/route/view diaktifkan (`optimize`) untuk performa.

---

## 6. Database Schema

Semua tabel memakai `id` bigint auto-increment, `created_at`, dan `updated_at` kecuali disebut lain. Nilai uang memakai `decimal(15,2)` dalam Rupiah.

**1. branches (cabang/gudang)**
| Field | Tipe | Kegunaan |
|---|---|---|
| name | varchar(100) | Nama cabang/toko |
| code | varchar(20) unique | Kode cabang untuk nomor dokumen |
| address, phone | text/varchar | Alamat & telepon cabang |
| is_active | boolean | Status cabang beroperasi |

**2. users (pengguna)**
| Field | Tipe | Kegunaan |
|---|---|---|
| branch_id | bigint nullable | Cabang pengguna (null = pusat/owner) |
| name, email | varchar | Identitas & login (email unik) |
| password | varchar | Hash password (bcrypt/argon2) |
| role | enum(owner, admin_kantor, kepala_gudang, sales) | Hak akses — 4 peran |
| is_active | boolean | Status akun; nonaktif = tidak bisa login, riwayat tetap tersimpan |
| must_change_password | boolean | Wajib ganti password saat login pertama / setelah reset |
| last_login_at, last_login_ip | datetime/varchar | Jejak login terakhir |

**3. employees (karyawan)**
| Field | Tipe | Kegunaan |
|---|---|---|
| branch_id | bigint | Cabang karyawan |
| user_id | bigint nullable | Kaitan ke akun login (bila ada) |
| name, position, phone | varchar | Data karyawan & jabatan |
| commission_rate | decimal(5,2) | Persentase komisi (default 1.00) |
| is_active, joined_at | boolean/date | Status & tanggal bergabung |

**4. customers (pelanggan)**
| Field | Tipe | Kegunaan |
|---|---|---|
| name, code | varchar | Nama & kode pelanggan |
| phone, address | varchar/text | Kontak & alamat pengiriman |
| payment_term_days | int | Termin pembayaran (hari) |
| credit_limit | decimal(15,2) | Batas kredit/piutang |
| branch_id | bigint nullable | Kepemilikan pelanggan per cabang |
| is_active | boolean | Status |

**5. suppliers (supplier)**
| Field | Tipe | Kegunaan |
|---|---|---|
| name, contact_person, phone | varchar | Identitas & kontak |
| address | text | Alamat |
| payment_term_days | int | Termin pembayaran ke supplier |
| is_active | boolean | Status |

**6. categories (kategori produk)** — name, slug, description, is_active.

**7. products (produk induk)**
| Field | Tipe | Kegunaan |
|---|---|---|
| category_id | bigint | Kategori produk |
| name, brand | varchar | Nama & merek |
| base_unit | varchar(20) | Satuan dasar (lembar, pcs, m²) |
| min_stock | decimal(15,2) | Ambang batas stok minimum |
| description | text | Keterangan |
| is_active | boolean | Status |

**8. product_variants (varian produk — ketebalan & ukuran)**
| Field | Tipe | Kegunaan |
|---|---|---|
| product_id | bigint | Produk induk |
| sku | varchar unique | Kode varian |
| barcode | varchar nullable | Barcode opsional |
| thickness | decimal(8,2) nullable | Ketebalan (mis. 3.5 mm) |
| size | varchar(50) nullable | Ukuran (mis. 120x240) |
| unit | varchar(20) | Satuan jual varian |
| last_cost_price | decimal(15,2) | Harga beli terakhir |
| average_cost_price | decimal(15,2) | Harga beli rata-rata (HPP acuan) |
| selling_price | decimal(15,2) | Harga jual aktif |
| target_margin_percent | decimal(5,2) | Target margin varian |
| is_active | boolean | Status |

**9. supplier_prices (riwayat harga beli supplier)**
| Field | Tipe | Kegunaan |
|---|---|---|
| supplier_id, variant_id | bigint | Supplier & varian terkait |
| cost_price | decimal(15,2) | Harga beli yang tercatat |
| effective_date | date | Tanggal berlaku harga |
| source_purchase_id | bigint nullable | Asal dari pembelian tertentu |
| note | varchar | Catatan perubahan harga |

**10. stocks (stok per cabang per varian)**
| Field | Tipe | Kegunaan |
|---|---|---|
| branch_id, variant_id | bigint | Unik per cabang+varian |
| qty_on_hand | decimal(15,2) | Jumlah stok tersedia |
| qty_reserved | decimal(15,2) | Stok terikat pesanan (opsional) |
| last_movement_at | datetime | Waktu pergerakan terakhir |

**11. stock_movements (kartu stok)**
| Field | Tipe | Kegunaan |
|---|---|---|
| branch_id, variant_id | bigint | Lokasi & varian |
| type | enum(in, out, adjustment, transfer_in, transfer_out, return) | Jenis pergerakan |
| qty | decimal(15,2) | Jumlah |
| unit_cost | decimal(15,2) | Nilai HPP per unit saat pergerakan |
| reference_type, reference_id | varchar/bigint | Dokumen sumber (pembelian/invoice/transfer/opname) |
| note, created_by | varchar/bigint | Catatan & pelaku |
| occurred_at | datetime | Waktu pergerakan |

**12. purchase_orders (pembelian)**
| Field | Tipe | Kegunaan |
|---|---|---|
| branch_id, supplier_id | bigint | Cabang & supplier |
| po_number | varchar unique | Nomor dokumen pembelian |
| order_date, received_date | date nullable | Tanggal pesan & terima |
| status | enum(draft, dikirim, diterima_sebagian, diterima, dibatalkan) | Status pembelian |
| subtotal, discount, tax, total | decimal(15,2) | Nilai pembelian |
| note, created_by | text/bigint | Catatan & pembuat |

**13. purchase_order_items** — purchase_order_id, variant_id, qty, cost_price, discount, subtotal.

**14. supplier_payables (utang supplier)**
| Field | Tipe | Kegunaan |
|---|---|---|
| branch_id, supplier_id, purchase_order_id | bigint | Asal utang |
| payable_number | varchar unique | Nomor utang |
| total_amount, paid_amount | decimal(15,2) | Nilai utang & yang sudah dibayar |
| due_date | date | Tanggal jatuh tempo |
| status | enum(unpaid, partial, paid) | Status pembayaran |

**15. payable_payments** — supplier_payable_id, payment_date, amount, method(cash/transfer), reference_number, note, created_by.

**16. sales_invoices (penjualan)**
| Field | Tipe | Kegunaan |
|---|---|---|
| branch_id, customer_id | bigint | Cabang & pelanggan |
| invoice_number | varchar unique | Nomor invoice |
| invoice_date, due_date | date | Tanggal & jatuh tempo |
| salesperson_employee_id | bigint nullable | Karyawan penerima komisi |
| subtotal, discount, tax, total | decimal(15,2) | Nilai penjualan |
| total_cost | decimal(15,2) | Total HPP saat transaksi |
| paid_amount | decimal(15,2) | Jumlah yang sudah dibayar |
| status | enum(draft, terkirim, sebagian_dibayar, lunas, batal) | Status invoice |
| note, created_by | text/bigint | Catatan & pembuat |

**17. sales_invoice_items** — sales_invoice_id, variant_id, qty, unit_price, cost_price_snapshot (HPP dikunci di transaksi), discount, subtotal.

**18. delivery_notes (surat jalan)**
| Field | Tipe | Kegunaan |
|---|---|---|
| branch_id, sales_invoice_id | bigint | Cabang & invoice sumber |
| delivery_number | varchar unique | Nomor surat jalan |
| delivery_date | date | Tanggal kirim |
| recipient_name, address | varchar/text | Nama & alamat penerima |
| driver_name, vehicle_number | varchar | Sopir & kendaraan |
| status | enum(draft, dikirim, diterima) | Status pengiriman |
| printed_count | int | Berapa kali dicetak (jejak cetak 4 rangkap) |
| note, created_by | text/bigint | Catatan & pembuat |

**19. delivery_note_items** — delivery_note_id, variant_id, qty, note.

**20. receivable_payments (pembayaran piutang)** — sales_invoice_id, payment_date, amount, method, reference_number, note, created_by.

**21. commission_records (komisi karyawan)**
| Field | Tipe | Kegunaan |
|---|---|---|
| employee_id, branch_id, sales_invoice_id | bigint | Karyawan, cabang, invoice sumber |
| sale_amount | decimal(15,2) | Dasar perhitungan (nilai penjualan) |
| commission_rate | decimal(5,2) | Persentase saat transaksi (default 1.00) |
| commission_amount | decimal(15,2) | Nilai komisi |
| period | varchar(7) | Periode (format YYYY-MM) |
| status | enum(pending, approved, paid) | Status pencairan |
| approved_at, paid_at | datetime nullable | Waktu persetujuan & pembayaran |

**22. expenses (pengeluaran usaha)** — branch_id, category, description, amount, expense_date, created_by.

**23. stock_transfers (transfer antar cabang)** — from_branch_id, to_branch_id, transfer_number, transfer_date, status(draft, dikirim, diterima), note, created_by. *(Rincian barang tercatat di `stock_movements` dengan reference ke transfer ini.)*

**24. settings (pengaturan)** — key, value, group, branch_id nullable (untuk pengaturan khusus cabang).

**25. audit_logs (jejak audit)** — user_id, action (login, gagal_login, ubah_harga_beli, ubah_harga_jual, pembayaran, nonaktifkan_pengguna, tolak_akses), subject_type, subject_id, old_values (json), new_values (json), ip_address, created_at.

**Diagram ER**

```mermaid
erDiagram
    branches ||--o{ users : "memiliki"
    branches ||--o{ employees : "memiliki"
    branches ||--o{ stocks : "menyimpan"
    branches ||--o{ purchase_orders : "melakukan"
    branches ||--o{ sales_invoices : "menerbitkan"
    branches ||--o{ expenses : "mencatat"
    branches ||--o{ stock_transfers : "asal_tujuan"

    categories ||--o{ products : "mengelompokkan"
    products ||--o{ product_variants : "memiliki"
    product_variants ||--o{ stocks : "berada_di"
    product_variants ||--o{ stock_movements : "mengalami"
    product_variants ||--o{ supplier_prices : "memiliki_harga"
    product_variants ||--o{ purchase_order_items : "dibeli"
    product_variants ||--o{ sales_invoice_items : "dijual"
    product_variants ||--o{ delivery_note_items : "dikirim"

    suppliers ||--o{ supplier_prices : "menawarkan"
    suppliers ||--o{ purchase_orders : "menerima"
    suppliers ||--o{ supplier_payables : "ditagih"

    purchase_orders ||--|{ purchase_order_items : "berisi"
    purchase_orders ||--o| supplier_payables : "menimbulkan"
    supplier_payables ||--o{ payable_payments : "dibayar"

    customers ||--o{ sales_invoices : "menerima"
    sales_invoices ||--|{ sales_invoice_items : "berisi"
    sales_invoices ||--o{ receivable_payments : "dibayar"
    sales_invoices ||--o| delivery_notes : "dikirim"
    sales_invoices ||--o{ commission_records : "menghasilkan"

    delivery_notes ||--|{ delivery_note_items : "berisi"
    employees ||--o{ commission_records : "menerima"
    users ||--o{ stock_movements : "mencatat"
```

---

## 7. Tech Stack

| Lapisan | Teknologi | Keterangan |
|---|---|---|
| **Backend Framework** | Laravel 13 (PHP 8.3+) | Modular monolith, versi dikunci di `composer.lock` |
| **Database** | MySQL 8.x | Tersedia di Hostinger Cloud Hosting; engine InnoDB, utf8mb4 |
| **Templating & UI** | Blade + Livewire 3 + Alpine.js 3 | Semua halaman, sidebar, dashboard, tabel, form, modal, dan komponen dibuat custom & reusable (tanpa Filament/Nova/admin generator) |
| **Styling** | Tailwind CSS | Build sekali via Vite, hasil statis di `public/build` |
| **Ikon** | Lucide Icons | Disediakan sebagai komponen Blade reusable (inline SVG) |
| **Tipografi** | Inter (self-hosted, dibundel via Vite) | Tanpa request ke CDN; angka uang memakai tabular numerals |
| **Grafik** | Chart.js | Untuk dashboard & laporan laba rugi/penjualan |
| **Cetak Surat Jalan** | Blade print view + CSS `@page` (opsional DomPDF untuk arsip PDF) | Satu halaman berisi 4 lembar berlabel Kepala Kantor, Kepala Gudang, Sopir, Customer |
| **Ekspor Laporan** | Laravel Excel (maatwebsite/excel) & DomPDF | Ekspor laporan ke Excel dan PDF |
| **Autentikasi & Otorisasi** | Bawaan Laravel (session guard) + Policy/Gate berbasis peran, ditegakkan di sisi server | 4 peran: owner, admin kantor, kepala gudang, sales; harga modal, margin, dan laporan keuangan dijaga Gate tersendiri |
| **Antrean & Penjadwalan** | Queue driver `database` + Laravel Scheduler (cron Hostinger) | Tanpa worker Node/PHP permanen; dipicu cron setiap menit |
| **Build Aset** | Vite | Dijalankan **saat build** di lokal/CI, hasil diunggah ke hosting — tanpa Node.js server yang terus berjalan |
| **Pengujian** | Pest / PHPUnit | Uji alur stok, HPP, komisi, piutang, surat jalan |
| **Deployment** | Hostinger Cloud Hosting, document root ke `public/`, OPcache aktif | `php artisan optimize`, backup MySQL rutin |

**Standar Lokal & Format**
- Bahasa: **Indonesia** (label, pesan validasi, laporan).
- Mata uang: **Rupiah** — format tampilan `Rp 1.234.567`, disimpan sebagai `decimal(15,2)`.
- Waktu: **Asia/Jakarta** (WIB), format tanggal `dd/mm/yyyy` dan tanggal-waktu `dd/mm/yyyy HH:mm`.
- Nomor dokumen berurutan per cabang: contoh `INV-001/2025`, `PO-001/2025`, `SJ-001/2025`.

**Prinsip Pengembangan**
1. Semua komponen UI berada di folder `resources/views/components` dan `app/Modules/Core` agar konsisten dipakai ulang di seluruh halaman.
2. Setiap modul hanya mengakses database lewat model/service miliknya, sehingga saat jumlah cabang bertambah, modul tidak perlu ditulis ulang.

---

## 8. Design System & Antarmuka

**Arah Visual.** Antarmuka ERP enterprise yang tenang dan padat data: kerapian tipografi dan spacing ala Linear, kepadatan informasi serta navigasi modul ala Odoo, dan kejelasan angka ala dashboard akuntansi modern — sebagai referensi arah, bukan hasil salinan. Semua keputusan visual diambil dari design token di bawah, bukan improvisasi per halaman.

**Design Token — Warna**

| Peran | Nilai | Pemakaian |
|---|---|---|
| Primary (navy) | `#1B3A6B` | tombol utama, menu aktif, link, header tabel |
| Primary hover | `#142C52` | hover/active tombol utama |
| Primary soft | `#EAF0F9` | baris terpilih, latar badge navy, highlight ringan |
| Background | `#FFFFFF` | area konten, panel, modal |
| Background soft | `#F6F7F9` | latar halaman, sidebar, header tabel, footer form |
| Border | `#E4E7EC` | garis tabel, pemisah, outline input |
| Text primary | `#101828` | judul, angka utama |
| Text secondary | `#475467` | label, keterangan |
| Text muted | `#98A2B3` | placeholder, teks bantu |
| Success | `#12805C` | badge Lunas/Diterima, alert sukses |
| Warning | `#B54708` | badge Sebagian/Menunggu, peringatan margin |
| Danger | `#B42318` | badge Belum Dibayar, aksi hapus, selisih minus |
| Info | `#175CD3` | badge Dikirim, catatan informasi |

Warna status selalu dipakai berpasangan: teks pekat + latar lembut (10–12% opacity), tanpa garis tepi tebal.

**Tipografi.** Font **Inter**, di-host sendiri dan dibundel bersama aset statis (tanpa CDN). Skala: 12px (caption, header tabel), 13px (isi tabel), 14px (body & input), 16px (subjudul), 20–24px (judul halaman & angka KPI). Bobot hanya 400/500/600. Semua angka uang memakai `tabular-nums` agar kolom Rupiah sejajar rapi.

**Ikon.** Lucide Icons sebagai komponen Blade reusable `<x-icon name="package" />` (inline SVG, stroke 1.5), ukuran 16px di dalam tombol/tabel dan 20px di navigasi. Ikon hanya dipakai bila memperjelas aksi, bukan hiasan.

**Spacing, Radius, Elevasi.** Skala kelipatan 4px. Radius 6px untuk input/tombol, 8px untuk panel dan modal. Elevasi maksimal dua tingkat: garis border untuk pemisah, shadow tipis hanya untuk modal, drawer, dan popover.

**Kerangka Halaman**
- **Sidebar kiri** (240px) dapat dilipat menjadi rail ikon 64px; status lipat tersimpan per pengguna. Navigasi berkelompok: Dashboard, Penjualan, Pembelian, Inventori, Pengiriman, Keuangan (Piutang, Utang, Komisi, Pengeluaran), Master Data, Laporan, Pengaturan. Menu yang bukan hak peran tidak dirender — dan tetap ditolak di server bila diakses langsung.
- **Topbar**: tombol lipat sidebar, breadcrumb (mis. Dashboard / Penjualan / INV-001/2025), lonceng notifikasi (stok menipis, utang/piutang jatuh tempo, surat jalan tertunda), serta menu profil (Profil Saya, Ubah Password, Keluar).
- **Area konten**: header halaman (judul + keterangan singkat + tombol aksi utama di kanan), lalu filter bar, lalu tabel/konten utama.
- **Mobile & tablet**: sidebar berubah menjadi drawer dengan overlay; aksi utama form menempel di bawah layar. Setiap halaman diuji pada lebar 360px, 768px, dan 1280px.

**Tabel Data (kompak & reusable)**
- Tinggi baris 40px, header sticky, padding rapat, hanya garis horizontal tipis (tanpa garis vertikal), angka rata kanan.
- Pencarian, filter (dropdown, rentang tanggal, status), sorting per kolom, dan pagination dijalankan di server lewat Livewire dan tercermin di URL sehingga bisa di-refresh/di-bookmark.
- Default 25 baris per halaman, pilihan 25/50/100, dengan keterangan "Menampilkan 1–25 dari 1.234 data".
- Di layar kecil kolom sekunder disembunyikan dan tiap baris menjadi kartu ringkas (nama + angka utama + badge status).
- Tersedia empty state (pesan + satu aksi), skeleton loading, dan menu aksi baris (titik tiga) untuk aksi cepat.

**Badge Status (seragam di seluruh aplikasi)**

| Status data | Label tampil | Varian |
|---|---|---|
| draft | Draft | Netral abu |
| dikirim / terkirim | Dikirim | Info |
| diterima | Diterima | Sukses |
| diterima_sebagian | Diterima Sebagian | Peringatan |
| unpaid | Belum Dibayar | Bahaya |
| partial / sebagian_dibayar | Dibayar Sebagian | Peringatan |
| paid / lunas | Lunas | Sukses |
| batal | Dibatalkan | Netral abu, teks dicoret |
| pending (komisi) | Menunggu | Peringatan |
| approved | Disetujui | Info |
| paid (komisi) | Dibayar | Sukses |

Satu komponen `<x-badge :variant="..." :label="..." />` dipakai untuk semuanya; label selalu Bahasa Indonesia dan memakai istilah yang sama seperti di filter dan laporan.

**Modal & Drawer**
- **Modal** (maks 640px, 900px bila berisi tabel): konfirmasi hapus/batal, catat pembayaran, tambah cepat data referensi (pelanggan, kategori, satuan). Fokus terkunci di dalam modal, Esc menutup, tombol utama di kanan bawah.
- **Drawer** (slide-over dari kanan, 480–640px): detail cepat tanpa meninggalkan halaman tabel — ringkasan invoice, kartu stok varian, riwayat harga supplier — dengan aksi cepat di footer.
- Entitas utama (form pembelian, invoice, surat jalan, produk) memakai halaman penuh, bukan modal.

**Form Transaksi dengan Dynamic Line Items**
- Susunan: header (pelanggan/supplier, tanggal, termin, salesperson) → editor baris item → ringkasan total yang menempel (subtotal, diskon, total, dibayar, sisa) → catatan → tombol Simpan / Simpan & Cetak.
- Baris item: pilih varian via combobox pencarian (nama, SKU, ketebalan, ukuran), qty, satuan, harga terisi otomatis dari master dan dapat diubah sesuai izin, diskon baris, subtotal baris terhitung langsung.
- Tambah baris dengan tombol atau Enter, bisa duplikat dan hapus; baris tidak valid disorot dengan pesan di bawah field. Di mobile tiap baris menjadi kartu ringkas.
- Seluruh total dihitung ulang di server saat menyimpan (angka di layar hanya pratinjau); validasi stok, harga minimum, dan margin dijalankan di server.
- Peringatan margin di bawah target muncul sebagai alert kuning di baris dan di ringkasan, dan hanya terlihat oleh peran yang berhak melihat margin.

**Pustaka Komponen Reusable**

| Kelompok | Komponen |
|---|---|
| Kerangka | `x-app-layout`, `x-sidebar` (collapsible + grouped), `x-topbar`, `x-page-header`, `x-card`, `x-tabs` |
| Data | `x-data-table` (trait Livewire `WithTable`: search, sort, filter, pagination), `x-filter-bar`, `x-pagination`, `x-empty-state`, `x-stat-card` |
| Status & umpan balik | `x-badge`, `x-alert`, `x-toast`, `x-confirm-dialog`, `x-skeleton` |
| Form | `x-input`, `x-select`, `x-combobox`, `x-date-range`, `x-form-section`, `x-line-item-editor`, `x-currency` (format Rupiah) |
| Overlay | `x-modal`, `x-drawer`, `x-dropdown`, `x-icon-button`, `x-button` |
| Visualisasi & cetak | `x-chart-card` (pembungkus Chart.js dengan palet navy), `x-print-surat-jalan` |

Aturan: setiap komponen punya properti terdokumentasi, tanpa style inline ad-hoc, dan dipakai lintas modul — tidak ada tabel atau form yang ditulis ulang per halaman.

**Aksesibilitas & Cetak.** Kontras minimal AA, focus ring navy selalu terlihat, label terhubung ke input, modal/drawer/dropdown dapat dioperasikan dengan keyboard. Gaya cetak khusus: surat jalan A4 portrait berisi 4 lembar (satu blok per lembar dengan pemisah halaman) berlabel Kepala Kantor, Kepala Gudang, Sopir, dan Customer, memakai kop & logo dari profil perusahaan, dengan latar putih polos agar hemat tinta.

**Larangan Eksplisit.** Tanpa gradient, glassmorphism/blur, card di dalam card, ilustrasi dekoratif, animasi berlebih (durasi >200ms), ikon penuh warna, maupun Filament/Nova/admin panel generator.

---

## 9. User Management & Hak Akses

**Alur Masuk**
- Halaman awal aplikasi adalah form login (email + password). Tidak ada landing page atau halaman marketing. Pengunjung yang belum login selalu diarahkan ke halaman login; setelah berhasil login diarahkan ke dashboard sesuai perannya.
- Sesi berakhir otomatis setelah 120 menit tanpa aktivitas; tombol Keluar tersedia di menu profil.
- Batas percobaan login 5 kali per menit per kombinasi email + IP untuk mencegah tebakan password.
- Login pertama atau setelah password direset: pengguna wajib mengganti password sebelum bisa memakai aplikasi.
- Lupa password memakai tautan reset via email; bila email hosting belum aktif, owner dapat mereset password dari menu Pengguna.
- Setiap login berhasil dan gagal tercatat di jejak audit.

**Kelola Pengguna (hanya Owner)**
- Daftar pengguna memakai tabel standar: cari nama/email, filter peran, filter status aktif, sorting, pagination.
- Tambah pengguna: nama, email, peran, cabang (otomatis cabang utama di fase 1), tautan ke data karyawan (wajib untuk peran Sales agar komisi tercatat atas namanya), password awal.
- Ubah pengguna: nama, email, peran, cabang, tautan karyawan, reset password.
- Nonaktifkan/aktifkan akun: akun nonaktif tidak bisa login, tetapi seluruh transaksi dan jejak audit yang pernah dibuat tetap tersimpan — tidak ada penghapusan permanen pengguna.
- Owner tidak dapat menonaktifkan akunnya sendiri dan sistem selalu menyisakan minimal satu owner aktif.
- Semua peran memiliki halaman "Profil Saya": ubah nama, email, dan password (wajib memasukkan password lama).
- Pemetaan menu ↔ peran ditetapkan sistem (tidak ada pembuat peran kustom di fase 1) agar hak akses tidak melenceng saat operasional berjalan.

**Matriks Hak Akses**

| Modul / Aksi | Owner | Admin Kantor | Kepala Gudang | Sales |
|---|---|---|---|---|
| Dashboard | Semua metrik | Operasional (penjualan, piutang, pengiriman tertunda) | Stok menipis, penerimaan, pengiriman | Penjualan & komisi pribadi |
| Master produk & varian | Kelola | Lihat + kelola | Lihat | Lihat |
| Harga beli / modal & riwayat harga supplier | Kelola | Kelola (hanya di dokumen pembelian) | Tidak | Tidak |
| Harga jual | Kelola | Kelola | Lihat (untuk referensi) | Lihat |
| Margin & laba per item | Kelola | Tidak | Tidak | Tidak |
| Master supplier & pelanggan | Kelola | Kelola | Lihat data kirim pelanggan | Lihat pelanggan |
| Master karyawan | Kelola | Lihat | Tidak | Tidak |
| Pembelian | Kelola | Kelola | Kelola (penerimaan barang) | Tidak |
| Utang supplier & pembayarannya | Kelola | Kelola | Tidak | Tidak |
| Stok & kartu stok | Kelola | Lihat | Kelola | Lihat stok tersedia |
| Stok opname / penyesuaian | Setujui & lihat | Tidak | Kelola | Tidak |
| Penjualan / invoice | Kelola | Kelola | Lihat | Buat transaksi atas namanya sendiri |
| Piutang & pembayaran pelanggan | Kelola | Kelola | Tidak | Lihat invoice miliknya |
| Surat jalan & cetak 4 rangkap | Kelola | Kelola | Kelola (siapkan & kirim) | Lihat |
| Komisi karyawan | Kelola, setujui, tandai dibayar | Lihat | Tidak | Lihat komisi pribadi |
| Pengeluaran usaha | Kelola | Tidak | Tidak | Tidak |
| Laporan laba rugi & laporan keuangan | Semua | Tidak | Tidak | Tidak |
| Laporan operasional (penjualan, stok, utang-piutang) | Semua | Operasional (tanpa laba/margin) | Laporan stok & pengiriman | Tidak |
| Pengguna & pengaturan sistem | Kelola | Tidak | Tidak | Tidak |
| Manajemen cabang (fase 3) | Kelola | Tidak | Tidak | Tidak |

**Otorisasi di Sisi Server**
- Setiap rute modul dilindungi middleware peran; setiap aksi Livewire (simpan, ubah, hapus, kirim, cetak, ekspor) memeriksa izin di server sebelum menyentuh database. Menyembunyikan menu atau tombol hanya kosmetik dan tidak dihitung sebagai pengamanan.
- Policy per model (invoice penjualan, pembelian, harga varian, komisi, laporan, pengguna) ditambah Gate khusus untuk tiga hal sensitif: `view-cost-price` (harga modal/HPP), `view-margin` (margin & laba), dan `view-financial-report` (laporan keuangan).
- Data sensitif tidak boleh sampai ke browser pengguna yang tidak berhak: kolom harga modal, HPP, margin, laba, dan total utang tidak diambil/dikirim ke tampilan (bukan sekadar disembunyikan CSS atau dihapus di sisi klien). Endpoint ekspor Excel/PDF dan halaman cetak memeriksa izin yang sama.
- Sales hanya melihat invoice, piutang, dan komisi miliknya sendiri — kueri dibatasi pada data karyawan yang tertaut ke akunnya.
- Setiap penolakan akses atas data sensitif dicatat; perubahan harga beli, harga jual, pembayaran, dan penonaktifan pengguna masuk jejak audit (siapa, kapan, nilai sebelum–sesudah).
- Pengujian otomatis wajib memuat uji negatif: setiap peran tidak bisa membuka rute atau menjalankan aksi di luar haknya, dan respons tidak memuat field sensitif.

---

## 10. Dashboard Owner

Seluruh angka dashboard dihitung dari data transaksi (tidak ada input manual) dan mengikuti filter periode (hari ini, 7 hari terakhir, bulan ini, bulan lalu, rentang kustom). Setiap kartu dapat diklik untuk membuka daftar detail yang sudah terfilter.

| Metrik | Sumber data | Aturan perhitungan |
|---|---|---|
| Penjualan | `sales_invoices` | Total invoice berstatus selain draft & batal; ditampilkan hari ini, bulan ini, dan tren dibanding periode sebelumnya |
| Laba kotor | `sales_invoice_items` | (harga jual − diskon) − (qty × `cost_price_snapshot`) — memakai HPP yang dikunci saat transaksi |
| Nilai persediaan | `stocks` + `product_variants` | Σ (qty tersedia × harga beli rata-rata per varian) |
| Piutang | `sales_invoices` | Σ (total − sudah dibayar) untuk invoice belum lunas, dipisah mana yang sudah jatuh tempo |
| Utang supplier | `supplier_payables` | Σ (total − sudah dibayar), ditandai yang jatuh tempo ≤ 7 hari |
| Komisi | `commission_records` | Σ komisi periode berjalan yang belum dibayar (menunggu + disetujui) |
| Stok menipis | `stocks` + `products.min_stock` | Varian dengan qty tersedia ≤ stok minimum, diurutkan dari selisih terkecil |
| Pengiriman tertunda | `delivery_notes` | Surat jalan berstatus dikirim dengan tanggal kirim sebelum hari ini dan belum diterima |
| Grafik penjualan | `sales_invoices` | Grafik 12 bulan terakhir (Chart.js): batang penjualan + garis laba kotor bulanan |
| Perubahan harga supplier | `supplier_prices` | Varian yang harga beli terakhirnya berbeda dari harga sebelumnya dalam 30 hari, ditandai naik/turun beserta persentase |

**Aturan Tambahan**
- Angka agregat di-cache 5 menit dan otomatis dihapus saat ada transaksi baru (invoice, pembelian, pembayaran, surat jalan) agar dashboard tetap ringan.
- Dashboard utuh (laba kotor, nilai persediaan, utang, komisi, laporan keuangan) hanya untuk Owner; peran lain menerima dashboard versi terbatas tanpa metrik keuangan, sesuai matriks hak akses di bagian 9.
- Rumus perhitungan ditulis di satu tempat (service modul Reporting) dan dipakai ulang oleh laporan, agar angka dashboard dan laporan laba rugi tidak pernah berbeda.
3. Perhitungan kritis (stok, HPP, komisi, pembayaran) dibungkus transaksi database dan pengujian otomatis agar angka laporan selalu akurat.