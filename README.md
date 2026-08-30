# Vicroty Beauty Studio - Sistem POS dan Supply Chain Klinik Kecantikan

Sistem Point-of-Sale berbasis web yang dirancang khusus untuk operasional klinik kecantikan. Mengelola transaksi kasir, inventori produk, supply chain, hingga pelaporan keuangan dalam satu platform terintegrasi.

## Anggota Tim


| Nama                          | Peran               |
| ----------------------------- | ------------------- |
| Bintang Pramudya Panjie Purna | Fullstack Developer |
| Alifa Nurfatwa Tsabita        | Penulis Proposal    |


## Tech Stack


| Komponen      | Teknologi                            |
| ------------- | ------------------------------------ |
| Backend       | Laravel 12, PHP 8.2                  |
| Database      | MySQL                                |
| Frontend      | Tailwind CSS 4, DaisyUI 5, Alpine.js |
| Chart         | Chart.js                             |
| Build Tool    | Vite 7                               |
| PDF Generator | DomPDF                               |
| Excel Export  | PhpSpreadsheet                       |
| Font          | Google Fonts — Outfit                |


## Fitur Utama

### 1. Point of Sale (POS)

- **Session Kasir** — Sistem buka/tutup kasir dengan pencatatan modal awal dan perhitungan otomatis closing amount
- **Produk &amp; Paket** — Pilih produk fisik, treatment/jasa, atau paket bundling dengan kustomisasi item per transaksi
- **Item Manual** — Tambahkan item di luar katalog dengan nama dan harga bebas
- **Assign Terapis** — Hubungkan satu atau lebih terapis per item transaksi
- **Multi Pembayaran** — Cash, QRIS, Kartu Debit, E-Wallet
- **Down Payment (DP)** — Pembayaran parsial dengan pelacakan sisa tagihan
- **Promo &amp; Diskon** — Tiga tipe promo: minimal pembelian, per produk, per pakon. Diskon persentase (dengan cap maksimal) atau nominal tetap
- **Poin Loyalitas** — Otomatis 1 poin setiap Rp10.000 untuk pelanggan terdaftar
- **Cetak Struk Bluetooth** — Cetak langsung ke printer thermal 58mm/80mm via Web Bluetooth API, tanpa plugin
- **Struk PDF** — Generasi struk PDF untuk pencetakan atau pengiriman digital

### 2. Manajemen Produk &amp; Inventori

- **Dua Tipe Produk** — Produk fisik (dengan stok) dan treatment/jasa (tanpa stok)
- **Kategori** — Pengelompokan produk dengan pengaturan persen komisi per kategori
- **Log Inventori** — Setiap perubahan stok tercatat (in/out) beserta catatan dan status
- **Approval Workflow** — Perubahan stok oleh non-admin bersifat pending dan membutuhukan persetujuan admin

### 3. Supply Chain

- **Data Pemasok** — CRUD pemasok dengan kontak dan status aktif/nonaktif
- **Purchase Order** — Alur lengkap: Draft → Ordered → Partial/Received → Dibatalkan
- **Auto Update Stok** — Stok otomatis bertambah saat barang diterima
- **Export PO** — Cetak purchase order dalam format PDF
- **Alert Stok Menipis** — Tautan otomatis dari produk stok rendah ke form PO baru

### 4. Pelaporan &amp; Analitik

- **Dashboard** — KPI harian (total penjualan, jumlah transaksi, produk, stok menipis), grafik penjualan 7 hari, grafik kategori, produk terlaris
- **Laporan Transaksi** — Filter berdasarkan rentang tanggal, metode bayar, kategori, dan terapis
- **Export** — Excel (.xlsx) dengan formatting profesional dan PDF untuk cetak
- **Laporan Komisi Terapis** — Perhitungan komisi per item berdasarkan persen kategori, dibagi rata jika ada beberapa terapis
- **Laporan Sesi Kasir** — Detail setiap sesi kasir beserta transaksi yang tercatat
- **Export Ulang Tahun** — Data ulang tahun pelanggan per bulan untuk keperluan promosi

### 5. Manajemen Pengguna &amp; Akses

- **RBAC Custom** — Sistem Role-Based Access Control yang dibangun dari nol
- **4 Role** — Admin (akses penuh), Kasir (POS &amp; laporan), Stok (inventori &amp; master data), Manager (lihat laporan)
- **46 Permission** — Terkelompok dalam 12 grup: pos, produk, kategori, pelanggan, inventori, promo, paket, terapis, laporan, pengguna, rbac, pengaturan, supply chain

## Instalasi &amp; Menjalankan Aplikasi

### Prasyarat

- PHP &gt;= 8.2
- Composer
- Node.js &amp; npm
- MySQL

### Langkah Instalasi

```bash
# Clone repository
git clone https://github.com/BintangPramudya/victory-beauty-studio.git
cd victory-beauty-studio

# Install dependencies PHP & Node
composer install
npm install

# Setup environment
cp .env.example .env
php artisan key:generate

# Konfigurasi database di file .env, lalu jalankan migrasi & seed
php artisan migrate:fresh --seed

# Build aset frontend
npm run build
```

### Menjalankan Aplikasi

```bash
php artisan serve
```

Aplikasi dapat diakses di `http://localhost:8000`

### Menjalankan Mode Development (semua layanan sekaligus)

```bash
composer dev
```

Perintah ini menjalankan artisan serve, queue worker, logs, dan Vite dev server secara bersamaan.

## Akun Default


| Email                                           | Password | Role    |
| ----------------------------------------------- | -------- | ------- |
| [admin@klinik.com](mailto:admin@klinik.com)     | password | Admin   |
| [kasir@klinik.com](mailto:kasir@klinik.com)     | password | Kasir   |
| [manager@klinik.com](mailto:manager@klinik.com) | password | Manager |
| [stok@klinik.com](mailto:stok@klinik.com)       | password | Stok    |


## Struktur Database

Aplikasi ini menggunakan 20+ tabel relasional mencakup:

- **users, roles, permissions, role_permission** — Sistem autentikasi &amp; otorisasi
- **products, categories** — Master data produk
- **customers** — Data pelanggan dengan poin loyalitas
- **therapists** — Data terapis
- **packages, package_products** — Paket bundling produk
- **promos** — Konfigurasi promo &amp; diskon
- **transactions, transaction_items, transaction_packages** — Transaksi penjualan
- **transaction_item_therapist** — Relasi many-to-many terapis &amp; item transaksi
- **cashier_sessions** — Sesi kasir
- **inventories** — Log perubahan stok
- **suppliers, purchase_orders, purchase_order_items** — Supply chain
- **settings** — Pengaturan sistem (nama klinik, logo, pajak, lebar printer)

