# ERP Baja · RetailOps

Prototype ERP retail dan distribusi baja, dibangun dari [PRD.MD](PRD.MD) dengan Laravel, Blade, Alpine.js, Tailwind CSS 4, dan SQLite.

Semua transaksi tersimpan di `database/database.sqlite`: penjualan mengurangi stok dan mencatat komisi, surat jalan dibuat dari invoice, pembayaran mengurangi piutang, dan penerimaan barang menambah stok serta utang supplier.

## Menjalankan

Butuh PHP 8.2+, Composer, dan Node.js 20+.

Salin `.env.example` ke `.env` jika belum ada, lalu isi `DEMO_ACCOUNT_PASSWORD` dengan password unik 12–72 karakter ASCII. Jalankan perintah berikut pada database baru.

```sh
composer setup
composer demo
```

`composer demo` menyalakan OPcache khusus untuk server ini, sehingga halaman terbuka sekitar tiga kali lebih cepat daripada `php artisan serve`. Saat mengubah tampilan, jalankan `npm run dev` di terminal kedua. Tes: `composer test`.

## Sebelum presentasi

```
php artisan demo:reset
```

Perintah ini **menghapus semua isi database** lalu mengisi 12 bulan data contoh yang dihitung sampai hari ini. Tombol yang sama ada di menu Pengaturan, Perusahaan & dokumen. Keduanya tidak tersedia bila `APP_ENV=production`.

## Akun contoh

Seeder menggunakan `DEMO_ACCOUNT_PASSWORD` sebagai password awal akun contoh. Aplikasi tidak menampilkan nilainya di halaman masuk.

Untuk membuka keempat dashboard contoh langsung dari layar login, atur `DEMO_QUICK_LOGIN=true` pada `.env` demo. Tombol masuk memakai akun contoh yang aktif dan memiliki peran sesuai pilihan.

| Email | Peran |
|---|---|
| owner@retailops.test | Owner |
| admin@retailops.test | Admin kantor |
| gudang@retailops.test | Kepala gudang |
| sales@retailops.test | Sales |

## Cabang

Aplikasi berjalan sebagai **satu toko**. Menu cabang, transfer stok, dan laporan konsolidasi disembunyikan, tetapi struktur datanya sudah siap. Saat toko membuka cabang kedua, ubah `MULTI_BRANCH=true` di `.env`. Untuk melihat contohnya dengan tiga cabang, jalankan juga `php artisan demo:reset` (data lama terhapus).

## Letak kode

| Lokasi | Isi |
|---|---|
| `app/Modules/*/Http` | Controller per modul |
| `app/Modules/*/Services` | Aturan transaksi: penjualan, pembelian, stok, pengiriman, produk |
| `app/Modules/Core/Data` | `Store` untuk membaca (sudah dibatasi cabang dan peran), `Ledger` untuk mencatat stok, nomor dokumen, dan jejak audit |
| `app/Modules/Core/Support/Access.php` | Hak akses per peran |
| `app/Modules/Core/Demo` | Pembuat data contoh |
| `app/Modules/Reporting/Services/Metrics.php` | Rumus penjualan, laba, piutang, dan utang |
| `resources/css/app.css` | Token desain dan komponen Tailwind |
| `resources/views/components` | Komponen Blade yang dipakai ulang |

## Deploy Hostinger

Cron Hostinger memeriksa `main` di GitHub setiap menit dan membangun versi baru di direktori privat. Launcher memverifikasi commit yang aktif melalui `/up` dan menulis log ke `~/apps/erp-baja-deploy/deploy.log`. Push yang berdekatan dapat digantikan oleh commit terbaru. Jika pemeriksaan setelah aktivasi gagal, launcher mengaktifkan kembali versi sebelumnya.

`.env`, database SQLite, serta direktori `storage` tetap berada di `~/apps/erp-baja`. Setiap deploy membuat dan memeriksa backup SQLite di `~/apps/erp-baja-deploy/backups` sebelum mengaktifkan versi baru. Deploy berhenti jika ada migrasi database yang tertunda. Untuk perubahan skema, lakukan migrasi terpisah dengan backup yang sudah diperiksa. Cron akan mencoba kembali sesudah jeda percobaan lima menit. Jangan menjalankan seeder pada database situs yang sudah terisi.

File `deploy/hostinger/deploy.sh` dipasang sebagai launcher privat di `~/apps/erp-baja-deploy/deploy.sh`. File `deploy/hostinger/index.php` dipasang sebagai pengarah rilis di `public_html/index.php`. Perubahan pada kedua file infrastruktur tersebut diterapkan lewat SSH secara terpisah. Kode aplikasi dan aset Vite mengikuti branch `main`.

## Sebelum dipakai sungguhan

`Store` memuat seluruh transaksi ke memori di setiap halaman. Ini cukup untuk ribuan dokumen di prototype, tetapi daftar dan laporan perlu diganti dengan query berhalaman sebelum dipakai dengan data toko sebenarnya. Pindahkan juga database ke MySQL atau PostgreSQL, dan ganti semua akun contoh.
