# Revisi Sistem POS (Kasir Toko Roti)

Lakukan revisi pada sistem POS yang sudah ada dengan mengubah alur transaksi menjadi lebih menyerupai aplikasi kasir modern.

## Tujuan Revisi

Saat ini proses checkout masih terlalu sederhana. Ubah flow transaksi menjadi:

Pilih Produk → Keranjang Ringkas → Detail Pesanan → Pembayaran → Cetak Struk

---

## 1. Halaman Kasir (Product Selection)

Pada halaman kasir:

- Kasir dapat memilih produk seperti biasa.
- Produk yang dipilih langsung masuk ke keranjang.
- Tidak perlu langsung membuka halaman checkout.

Tambahkan floating cart atau sticky summary di bagian bawah layar yang selalu terlihat.

Contoh:

5 Item | Total Rp100.000

Tampilkan:

- Total jumlah item
- Total harga seluruh item

Summary tersebut harus dapat diklik.

---

## 2. Halaman Detail Pesanan

Saat summary keranjang diklik, arahkan ke halaman detail pesanan.

Tampilkan rincian seluruh produk yang dipilih.

Kolom yang ditampilkan:

- Nama Produk
- Qty
- Harga Satuan
- Subtotal

Contoh:

Roti A | 2 | Rp10.000 | Rp20.000
Roti B | 1 | Rp15.000 | Rp15.000
Roti C | 3 | Rp5.000 | Rp15.000

Di bagian bawah tampilkan:

Total Item : 6
Total Bayar : Rp50.000

Tambahkan tombol:

- Kembali ke Kasir
- Bayar

---

## 3. Halaman Pembayaran

Saat tombol Bayar ditekan, buka halaman pembayaran.

Tampilkan:

Total Tagihan : Rp100.000

Tambahkan input:

Uang Diterima

Kasir dapat:

- Memasukkan nominal secara manual
- Memilih nominal rekomendasi

Buat tombol nominal cepat seperti:

Rp50.000
Rp100.000
Rp150.000
Rp200.000
Rp500.000

Ketika nominal dipilih:

- Input otomatis terisi
- Kembalian langsung dihitung realtime

Contoh:

Total : Rp100.000
Bayar : Rp150.000
Kembalian : Rp50.000

Jika nominal kurang dari total tagihan:

- Tombol proses pembayaran harus disabled
- Tampilkan pesan bahwa uang tidak mencukupi

---

## 4. Konfirmasi Pembayaran

Setelah pembayaran berhasil:

Tampilkan halaman sukses pembayaran berisi:

- Nomor transaksi
- Tanggal transaksi
- Total pembayaran
- Uang diterima
- Kembalian

Tambahkan tombol:

- Cetak Struk
- Transaksi Baru

---

## 5. Cetak Struk

Format struk harus menampilkan:

Nama Toko

Daftar Produk:
Nama Produk
Qty x Harga
Subtotal

Ringkasan:

Total Item
Total Belanja
Uang Diterima
Kembalian

Nomor Transaksi
Tanggal dan Jam

Footer:

Terima Kasih Telah Berbelanja

Struk harus siap untuk:

- Thermal Printer 58mm
- Thermal Printer 80mm
- Print Browser biasa

---

## 6. UI/UX yang Diinginkan

Gunakan desain modern dan sederhana seperti aplikasi POS profesional.

Ketentuan:

- Sticky cart summary di bawah
- Tampilan mobile friendly
- Perhitungan total realtime
- Perhitungan kembalian realtime
- Checkout bertahap (multi-step flow)
- Tidak langsung bayar dari halaman produk

Flow akhir:

Pilih Produk
↓
Summary Keranjang
↓
Detail Pesanan
↓
Pembayaran
↓
Konfirmasi
↓
Cetak Struk

Pastikan seluruh perubahan tidak merusak fitur transaksi yang sudah ada dan tetap menggunakan struktur database yang sekarang jika memungkinkan.

## 7. Revisi Keranjang Menjadi Bottom Popup Cart

Ubah keranjang menjadi model bottom popup / bottom sheet seperti aplikasi kasir modern.

### Perilaku Keranjang

Saat kasir memilih produk:

- Keranjang tidak langsung memenuhi layar.
- Keranjang tampil sebagai panel fixed di bagian bawah layar.

Contoh:

3 Item | Total Rp75.000

Panel ini selalu terlihat (sticky/fixed bottom).

Ketika panel tersebut diklik:

- Muncul popup/bottom sheet yang menampilkan isi keranjang.
- Popup dapat diperbesar atau ditutup kembali.
- Kasir dapat melihat daftar item tanpa meninggalkan halaman kasir.

Isi popup:

- Nama Produk
- Qty
- Harga
- Subtotal
- Total Item
- Total Belanja

Tombol:

- Simpan Sesi
- Lanjut Checkout

---

## 8. Fitur Simpan Sesi (Hold Order / Pending Order)

Tambahkan fitur untuk menyimpan transaksi sementara.

### Studi Kasus

Contoh:

Pelanggan A sedang berbelanja.

Kasir sudah memasukkan beberapa produk ke keranjang.

Tiba-tiba pelanggan A ingin mengambil barang tambahan dan meninggalkan kasir.

Kasir tidak perlu:

- Menghapus keranjang
- Menunggu pelanggan kembali

Kasir dapat menekan tombol:

Simpan Sesi

Lalu melayani pelanggan berikutnya.

---

### Cara Kerja

Saat tombol Simpan Sesi ditekan:

Sistem menyimpan:

- Seluruh item keranjang
- Qty
- Catatan (jika ada)
- Total transaksi
- Waktu penyimpanan

Status:

Pending

Contoh:

Sesi #001
5 Item
Rp120.000
Status: Pending

Sesi #002
3 Item
Rp75.000
Status: Pending

---

### Daftar Sesi Pending

Tambahkan tombol:

Transaksi Tertunda

Saat diklik tampil daftar sesi yang belum selesai.

Tampilkan:

- Nomor sesi
- Jumlah item
- Total transaksi
- Waktu penyimpanan

Aksi:

- Lanjutkan Transaksi
- Batalkan Sesi

---

### Lanjutkan Transaksi

Ketika pelanggan kembali:

Kasir membuka daftar sesi pending.

Klik:

Lanjutkan Transaksi

Maka:

- Seluruh isi keranjang dipulihkan
- Qty kembali seperti semula
- Total kembali seperti semula

Kasir dapat langsung melanjutkan checkout.

---

### Batasan

- Satu kasir dapat memiliki banyak sesi pending.
- Tidak ada batas jumlah sesi pending.
- Sesi pending tidak memengaruhi stok sampai transaksi dibayar.
- Data sesi pending tetap tersimpan walaupun halaman direfresh.
- Data tersimpan di database, bukan hanya local storage.

---

### Struktur Status Transaksi

Tambahkan status transaksi:

pending
completed
cancelled

Keterangan:

pending = disimpan sementara
completed = sudah dibayar
cancelled = dibatalkan

---

### Flow Baru POS

Pilih Produk
↓
Bottom Cart (Fixed Bottom)
↓
[ Pilih ]

- Simpan Sesi
- Checkout

Jika Simpan Sesi:
↓
Daftar Pending Order

Jika Checkout:
↓
Detail Pesanan
↓
Pembayaran
↓
Cetak Struk
