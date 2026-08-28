
# PRODUCT REQUIREMENTS DOCUMENT (PRD)
# POS KLINIK KECANTIKAN
Versi: 3.0 (Revisi Lengkap)

## 1. Executive Summary
Dokumen ini menjadi acuan pengembangan POS Klinik Kecantikan berbasis sistem POS yang sudah ada. Pengembangan dilakukan tanpa menghilangkan fitur POS lama. Fokus utama adalah penambahan fitur bisnis klinik seperti paket, promo bertingkat, produk manual, terapis, DP, dan laporan pemasaran.

## 2. Scope
### In Scope
- POS Produk
- POS Paket
- Produk Manual
- Promo
- Checkout
- DP
- Terapis
- Export ulang tahun

### Out of Scope
- Rekam medis
- Reservasi online
- Membership
- WhatsApp Blast otomatis
- Komisi terapis otomatis (future)

## 3. User Role
- Owner
- Admin
- Kasir
- Terapis (view riwayat sendiri)

## 4. Modul Sistem
1. Master Produk
2. Master Paket
3. Master Promo
4. POS
5. Checkout
6. Pembayaran
7. Laporan
8. Export Data

## 5. Functional Requirement

### FR-01 Produk Manual
Kasir dapat menambah item manual.

Field:
- Nama
- Biaya
- Qty

Business Rules:
- Tidak berasal dari master produk.
- Tidak mengurangi stok.
- Tidak masuk laporan pendapatan produk.
- Tetap masuk invoice.
- Boleh quantity >1.
- Boleh diberi promo hanya jika promo mengizinkan manual item.

### FR-02 Paket
- Harga paket ditentukan manual.
- Isi paket berupa template.
- Isi paket dapat dikustom saat transaksi.
- Perubahan transaksi tidak mengubah master paket.
- Pengurangan stok mengikuti isi aktual paket.
- Pendapatan menggunakan harga paket.

### FR-03 Terapis
Setiap item wajib memiliki terapis.
Satu transaksi dapat memiliki banyak terapis.
Terapis disimpan pada setiap item transaksi.

### FR-04 Promo

#### Jenis
1. Minimal Pembelian
2. Promo Produk
3. Promo Paket/Bundling

#### Rule
- Aktif/nonaktif
- Periode
- Stackable
- Prioritas
- Batas penggunaan (opsional)

### Prioritas Engine Promo

1. Promo Produk
2. Promo Paket
3. Promo Minimal Pembelian

Promo dihitung berurutan.

### Promo Stacking
Satu transaksi boleh memiliki lebih dari satu promo selama rule terpenuhi.

### Perhitungan
Diskon dihitung PER ITEM.

Contoh:

Produk A 100.000
Promo Produk 20%
Harga akhir 80.000

Produk B tetap.

Promo minimal pembelian dihitung setelah seluruh promo item selesai.

### FR-05 Checkout

Saat tombol Checkout ditekan sistem melakukan:

1. Validasi stok
2. Validasi paket
3. Validasi promo
4. Hitung promo produk
5. Hitung promo paket
6. Hitung promo minimal
7. Hitung subtotal
8. Hitung grand total
9. Input pembayaran

Promo TIDAK dihitung selama item masih di keranjang.

### FR-06 DP

Field:
- Total
- DP
- Metode DP
- Sisa
- Status

Status:
- Belum Lunas
- Lunas

Rule:
DP tidak boleh melebihi Grand Total.

### FR-07 Pelunasan
Jika status Belum Lunas maka tersedia menu Pelunasan.

Field:
- Nominal
- Metode Bayar
- Tanggal

Jika sisa menjadi nol maka status menjadi Lunas.

### FR-08 Export Ulang Tahun

Filter:
- Bulan

Kolom:
- Nama
- Nomor HP
- Email
- Tanggal Lahir

Export:
- Excel
- CSV

## 6. Database (Konseptual)

transactions
- dp_amount
- dp_method
- remaining_balance
- payment_status

transaction_items
- therapist_id
- original_price
- discount_amount
- final_price
- item_type(normal,package,manual)

transaction_promotions
- transaction_id
- promotion_id
- promotion_type
- discount_amount

packages
package_products
promotions

## 7. Business Rules

### Produk Manual
- Tidak memiliki stok.
- Tidak masuk inventory.
- Tidak dihitung sebagai penjualan produk.

### Paket
- Harga paket independen dari harga produk.
- Produk hanya memengaruhi stok.

### Promo
- Bisa ditumpuk.
- Berlaku sesuai prioritas.
- Tidak menyebabkan nilai item negatif.
- Promo item tidak memengaruhi item lain.

### Terapis
- Wajib dipilih saat item dimasukkan ke keranjang.
- Boleh berbeda antar item.

## 8. Checkout Flow

Tambah Item
↓
Pilih Terapis
↓
Tambah Item Lain
↓
Checkout
↓
Hitung Promo
↓
Input DP
↓
Pilih Metode Bayar
↓
Simpan
↓
Kurangi Stok
↓
Cetak Invoice

## 9. Acceptance Criteria

- Produk manual tidak memengaruhi stok.
- Paket dapat dikustom.
- Harga paket tetap.
- Promo dihitung saat checkout.
- Promo stackable.
- Diskon per item.
- Terapis tersimpan per item.
- DP berjalan.
- Pelunasan berjalan.
- Export ulang tahun tersedia.

## 10. Test Scenario

1. Produk biasa.
2. Produk manual.
3. Paket default.
4. Paket kustom.
5. Promo produk.
6. Promo paket.
7. Promo minimal.
8. Promo bertumpuk.
9. Produk + paket.
10. Produk + manual.
11. Produk + paket + manual.
12. Checkout DP.
13. Pelunasan.
14. Export ulang tahun.
15. Stok tidak cukup.
16. Promo expired.
17. Promo belum aktif.
18. Terapis berbeda pada setiap item.
19. Refund (jika tersedia).
20. Histori transaksi tetap konsisten setelah master paket/promo berubah.

## 11. Future Enhancement
- Membership
- Loyalty Point
- Komisi Terapis
- WhatsApp Reminder
- Booking Online
