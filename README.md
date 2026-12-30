# SimplePOS

SimplePOS adalah aplikasi Point of Sale berbasis Laravel untuk mengelola katalog produk, stok, promo, diskon transaksi, penjualan kasir, dan ringkasan penjualan. Antarmuka menggunakan Blade dan Tailwind CSS. Tabel data memakai Yajra Laravel DataTables untuk request AJAX/server-side dan DataTables di browser.

## Fitur

- Login/logout dan pembatasan akses berdasarkan role.
- Dashboard: metrik hari ini, filter tanggal/produk, grafik penjualan, rekap harian, aktivitas transaksi terbaru, produk terlaris, dan ekspor Excel.
- Pengelolaan kategori dan produk, termasuk gambar, stok, serta promo terjadwal.
- Halaman kasir untuk mencari/filter produk, mengelola keranjang, menerapkan kode diskon, menghitung pembayaran/kembalian, dan checkout.
- Riwayat transaksi dengan filter, ringkasan, detail, cetak struk, dan ekspor Excel.
- Kode diskon persentase atau nominal tetap dengan kuota dan status aktif/nonaktif.
- Pengelolaan akun oleh Super Admin.

## Teknologi

- PHP `^8.3`, Laravel `^13.17`
- MySQL/MariaDB atau SQLite melalui konfigurasi database Laravel
- Yajra Laravel DataTables 13
- Vite, Tailwind CSS 4, DataTables, Chart.js
- Laravel Excel (Maatwebsite Excel) untuk file `.xlsx`

## Menjalankan secara lokal

Pastikan PHP, Composer, Node.js, npm, serta database yang dipilih tersedia. Pada Windows, aplikasi dapat dijalankan melalui Laragon.

```powershell
Copy-Item .env.example .env
composer install
php artisan key:generate
```

Sesuaikan `.env` untuk database. Template `.env.example` memakai SQLite. Untuk MySQL/MariaDB, atur `DB_CONNECTION=mysql`, host, port, nama database, username, dan password; buat databasenya terlebih dahulu.

Jika memakai SQLite, pastikan file database ada sebelum migrasi:

```powershell
if (!(Test-Path database/database.sqlite)) { New-Item database/database.sqlite -ItemType File | Out-Null }
```

Kemudian jalankan migration, seeder, dan build aset:

```powershell
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
```

`storage:link` diperlukan agar gambar produk pada disk `public` dapat ditampilkan.

Jika tidak menggunakan virtual host Laragon:

```powershell
php artisan serve
```

Buka URL yang dicetak Artisan (biasanya `http://127.0.0.1:8000`) atau URL virtual host Laragon yang telah dikonfigurasi.

### Akun seed lokal

`DatabaseSeeder` menjalankan seeder user, kategori, dan produk. `UserSeeder` membuat akun berikut jika username/email belum ada:

| Role | Email | Password |
| --- | --- | --- |
| Super Admin | `admin@simplepos.test` | `admin123` |
| Manager | `manager@simplepos.test` | `password123` |
| Kasir | `kasir@simplepos.test` | `kasir123` |

Kredensial ini hanya untuk pengembangan lokal. Ganti password sebelum memakai aplikasi di lingkungan lain. Seeder tidak memperbarui akun yang sudah ada.

## Role dan akses

| Fitur | Super Admin (`admin`) | Manager (`manager`) | Kasir (`cashier`) |
| --- | :---: | :---: | :---: |
| Dashboard, ekspor dashboard, struk | Ya | Ya | Ya |
| Kasir dan checkout | Ya | Tidak | Ya |
| Kategori, produk, diskon | Ya | Ya | Tidak |
| Riwayat/detail/ekspor transaksi | Ya | Ya | Tidak |
| Manajemen user | Ya | Tidak | Tidak |

> Catatan implementasi: route `/reports` dan `/reports/sales` terdaftar untuk admin/manager, tetapi view `reports.index` belum ada. Route resource `create/edit` beberapa modul juga masih terdaftar, sementara alur CRUD utama di halaman yang tersedia menggunakan modal pada halaman indeks.

## Alur aplikasi

1. `AuthController` memvalidasi email/password, menjalankan autentikasi Laravel, meregenerasi session, lalu mengarahkan user ke dashboard. Middleware `auth`, `cek.login`, dan `role` melindungi route internal.
2. Kategori dan produk dikelola di halaman indeks. Tabel meminta data AJAX dari controller; operasi modal mengirim request ke route resource. Gambar produk disimpan pada disk `public`.
3. Promo produk memiliki nama, tipe persentase/nominal, nilai, waktu mulai, dan waktu akhir. Model `Product` menentukan status `scheduled`, `active`, `expired`, atau `none`, lalu menghitung potongan dan harga efektif. Harga/promo saat checkout disimpan sebagai snapshot di detail transaksi.
4. Keranjang kasir disimpan di session. Saat dibaca atau checkout, harga dan stok disinkronkan kembali dari database; kuantitas tidak boleh melebihi stok.
5. Checkout menghitung ulang item, promo produk, dan diskon transaksi di server. Penyimpanan transaksi/detail, pengurangan stok, dan pengurangan kuota diskon berada dalam transaksi database. Produk dan diskon dikunci saat validasi checkout untuk mengurangi konflik stok/kuota.
6. Dashboard dan riwayat menyajikan data dari transaksi. Ekspor dashboard dan riwayat menggunakan Laravel Excel; struk mengambil transaksi beserta detailnya.

## Route utama

Definisi lengkap ada di [`routes/web.php`](routes/web.php).

| URL | Fungsi |
| --- | --- |
| `/login`, `/logout` | Autentikasi |
| `/dashboard`, `/dashboard/export` | Dashboard dan ekspor workbook |
| `/cashier` | Antarmuka kasir |
| `/cashier/products`, `/cashier/cart` | Data produk dan keranjang kasir (JSON) |
| `/cashier/checkout/calculate`, `/cashier/checkout` | Kalkulasi pembayaran dan checkout |
| `/cashier/discount/check` | Validasi/preview diskon transaksi |
| `/categories`, `/products`, `/discounts`, `/users` | Pengelolaan master data |
| `/transactions`, `/transactions/export` | Riwayat dan ekspor transaksi |
| `/transactions/{transaction}` | JSON untuk request AJAX; jalur HTML merujuk view yang belum tersedia |
| `/transactions/{transaction}/receipt` | Struk transaksi |
| `/reports`, `/reports/sales` | Route laporan legacy; halaman view belum tersedia |

Endpoint kasir memakai prefix nama route `cashier.*`. Endpoint tabel Yajra umumnya menggunakan URL indeks modul dan mengembalikan JSON saat request AJAX.

## Model dan data

- `User`: role admin/manager/cashier dan relasi transaksi.
- `Category`: kategori yang memiliki banyak produk.
- `Product`: kode produk, harga, stok, gambar, promo, kategori, dan detail transaksi.
- `Discount`: kode diskon transaksi (percentage/fixed), kuota, status, dan relasi transaksi.
- `Transaction`: kode transaksi, kasir, waktu, subtotal, diskon, total, pembayaran, dan kembalian.
- `TransactionDetail`: item transaksi dengan kuantitas, harga awal, snapshot promo, harga jual, dan subtotal.

Schema dibangun oleh migration di [`database/migrations`](database/migrations). `ProductSeeder` memasukkan kategori dan contoh produk; seeder memakai `firstOrCreate` sehingga dapat dijalankan ulang tanpa menggandakan kode produk yang sama.

## Struktur kode

```text
app/
  Exports/                 Workbook dan sheet ekspor Excel
  Http/Controllers/        Login, dashboard, kasir, master data, transaksi, laporan
  Http/Middleware/         Pemeriksaan login dan role
  Models/                  Model Eloquent, relasi, kalkulasi domain
bootstrap/                 Bootstrap Laravel dan alias middleware
config/                    Konfigurasi Laravel
database/                  Migration, factory, seeder
resources/
  css/ js/                 Aset Vite, Tailwind, DataTables, Chart.js
  views/                   Halaman Blade, layout, partial, struk, error
routes/web.php             Route HTTP aplikasi
tests/                     PHPUnit feature/unit tests
```

## Pengujian dan aset

```powershell
php artisan test
npm run build
```

PHPUnit dikonfigurasi memakai SQLite in-memory pada `phpunit.xml`. Saat ini ada feature test khusus dashboard; file `ExampleTest` adalah test skeleton.

## Catatan konfigurasi

- Jangan commit `.env`; gunakan `.env.example` sebagai template dan buat `APP_KEY` melalui Artisan.
- Template memakai driver database untuk session, cache, dan queue; migration pendukung tersedia. Atur driver/worker sesuai kebutuhan deployment.
- Sumber aset berada di `resources/`; `npm run build` menghasilkan bundle Vite aplikasi.
- Belum ada layer service khusus: aturan bisnis kasir berada di `CashierController`, kalkulasi promo di `Product`, dan kalkulasi diskon transaksi di `Discount`.

![Alt Text](image.png)