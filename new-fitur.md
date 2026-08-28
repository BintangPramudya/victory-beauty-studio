Saya memiliki aplikasi POS System yang SUDAH BERJALAN dan memiliki fitur POS pada umumnya seperti manajemen produk, kategori, stok, pelanggan, transaksi kasir, keranjang, checkout, pembayaran, dan laporan.

Tugas Anda adalah MENAMBAHKAN fitur baru untuk kebutuhan klinik kecantikan ke dalam aplikasi POS yang sudah ada.

PENTING:

* Jangan membuat project baru.
* Jangan mengubah arsitektur utama aplikasi tanpa alasan yang benar-benar diperlukan.
* Jangan menghapus atau merusak fitur POS yang sudah berjalan.
* Pelajari terlebih dahulu struktur project, database, model, controller/service, route, dan alur transaksi yang sudah ada.
* Gunakan pola coding, struktur folder, komponen UI, dan design system yang sudah digunakan oleh project.
* Lakukan implementasi secara backward-compatible terhadap transaksi dan data lama.
* Sebelum melakukan perubahan besar, identifikasi file dan modul yang terdampak.

FITUR YANG HARUS DITAMBAHKAN:

# 1. MANAJEMEN PROMO

Tambahkan modul Promo untuk mengelola promosi pada sistem POS.

Data promo minimal terdiri dari:

* id
* nama_promo
* kode_promo, nullable
* deskripsi, nullable
* tipe_diskon
* nilai_diskon
* maksimal_diskon, nullable
* minimal_transaksi, nullable
* tanggal_mulai
* tanggal_selesai
* status
* created_at
* updated_at

Tipe diskon:

1. Persentase
2. Nominal tetap

Contoh:

* Promo BEAUTY20
* Tipe: Persentase
* Nilai diskon: 20%
* Maksimal diskon: Rp100.000
* Minimal transaksi: Rp500.000

Atau:

* Promo DISKON50K
* Tipe: Nominal
* Nilai diskon: Rp50.000
* Minimal transaksi: Rp300.000

Promo harus memiliki status:

* Aktif
* Nonaktif

Sistem harus melakukan validasi promo berdasarkan:

* Status promo aktif.
* Tanggal transaksi berada pada periode promo.
* Minimal transaksi terpenuhi.
* Kode promo valid apabila promo menggunakan kode.
* Nilai diskon tidak boleh menyebabkan total transaksi menjadi negatif.
* Maksimal diskon diterapkan untuk promo persentase apabila dikonfigurasi.

Tambahkan halaman manajemen promo:

* Daftar promo
* Tambah promo
* Edit promo
* Detail promo
* Aktif/nonaktif promo

Pada halaman POS/kasir:

* User dapat memilih promo aktif.
* User dapat memasukkan kode promo jika diperlukan.
* Sistem menampilkan subtotal sebelum diskon.
* Sistem menampilkan nama promo yang digunakan.
* Sistem menampilkan nilai diskon.
* Sistem menampilkan grand total setelah diskon.

Simpan snapshot informasi promo pada transaksi agar riwayat transaksi lama tidak berubah ketika data promo diedit atau dihapus.

Minimal simpan:

* promo_id, nullable
* promo_name_snapshot, nullable
* promo_code_snapshot, nullable
* discount_type_snapshot, nullable
* discount_value_snapshot, nullable
* discount_amount
* subtotal_before_discount
* grand_total

Jangan hanya bergantung pada relasi promo untuk menampilkan riwayat transaksi.

# 2. MANAJEMEN PAKET PRODUK

Tambahkan modul Paket Produk.

PENTING:
PAKET PRODUK BUKAN BUNDLING DENGAN HARGA HASIL PENJUMLAHAN PRODUK.

Harga paket ditentukan secara manual oleh user/admin.

Contoh:

Paket A:

* Harga Paket: Rp500.000
* Produk default:

  * Produk 1
  * Produk 2
  * Produk 3

Walaupun total harga normal Produk 1 + Produk 2 + Produk 3 adalah Rp750.000, harga Paket A tetap Rp500.000.

JANGAN menghitung harga paket menggunakan:

harga_paket = SUM(harga_produk)

Harga paket harus disimpan sebagai field tersendiri dan diinput secara manual oleh user.

Data paket minimal:

* id
* kode_paket
* nama_paket
* deskripsi, nullable
* harga_paket
* status
* created_at
* updated_at

Status paket:

* Aktif
* Nonaktif

Tambahkan relasi paket dengan produk.

Buat struktur database yang sesuai untuk menyimpan produk default paket.

Contoh konsep:

packages

* id
* kode_paket
* nama_paket
* deskripsi
* harga_paket
* status
* timestamps

package_products

* id
* package_id
* product_id
* quantity
* timestamps

Gunakan penamaan tabel dan field yang konsisten dengan convention dan bahasa yang sudah digunakan oleh project saat ini.

# 3. PRODUK DEFAULT DALAM PAKET

Setiap paket memiliki daftar produk default.

Contoh:

Paket A:

* Produk 1 x1
* Produk 2 x1
* Produk 3 x1

Produk default hanya berfungsi sebagai TEMPLATE AWAL ketika paket dimasukkan ke transaksi.

Produk dalam paket TIDAK BOLEH dianggap permanen atau terkunci.

Ketika Paket A ditambahkan ke keranjang POS, sistem mengambil produk default dari paket sebagai isi awal paket.

Contoh:

Paket A
Default:

* Produk 1
* Produk 2
* Produk 3

Kemudian pada transaksi tertentu, user dapat mengubahnya menjadi:

* Produk 1
* Produk 4
* Produk 5

Perubahan isi paket tersebut HANYA berlaku untuk transaksi yang sedang dilakukan.

JANGAN mengubah master Paket A.

Artinya, setelah transaksi selesai atau ketika Paket A digunakan pada transaksi berikutnya, isi default Paket A tetap:

* Produk 1
* Produk 2
* Produk 3

# 4. CUSTOM PRODUK PAKET PADA TRANSAKSI

Pada halaman POS/kasir, ketika user memilih Paket A:

1. Tambahkan Paket A ke keranjang.
2. Load daftar produk default Paket A.
3. Tampilkan isi paket di dalam item Paket A.
4. Sediakan tombol atau aksi "Kustom Paket".
5. Ketika "Kustom Paket" diklik, tampilkan modal/drawer untuk mengatur isi paket.

Dalam modal Kustom Paket, user dapat:

* Melihat produk yang saat ini berada dalam paket.
* Menghapus produk dari paket transaksi.
* Menambahkan produk lain.
* Mengubah quantity produk.
* Mencari produk berdasarkan nama atau kode/SKU.
* Melihat ketersediaan stok produk.

Contoh:

Master Paket A:

* Produk 1
* Produk 2
* Produk 3

Transaksi Pasien A:

* Produk 1
* Produk 4
* Produk 5

Transaksi Pasien B:

* Produk 1
* Produk 2
* Produk 3

Perubahan pada Transaksi Pasien A tidak boleh memengaruhi master Paket A dan transaksi Pasien B.

# 5. HARGA PAKET TIDAK BERUBAH KETIKA PRODUK DIKUSTOM

Ketika produk dalam paket ditambah, dihapus, atau diganti, harga paket TIDAK BOLEH dihitung ulang secara otomatis berdasarkan harga produk.

Contoh:

Paket A:
Harga Paket = Rp500.000

Default:

* Produk 1
* Produk 2
* Produk 3

Dikustom menjadi:

* Produk 1
* Produk 4
* Produk 5

Harga Paket tetap:
Rp500.000

Jangan mengubah harga paket hanya karena komposisi produk berubah.

Harga produk individual di dalam paket digunakan untuk referensi dan kebutuhan stok, bukan untuk menghitung harga jual Paket A.

Jika project memiliki fitur perubahan harga manual oleh user, pertahankan aturan permission/otorisasi yang sudah ada.

# 6. SNAPSHOT PAKET PADA TRANSAKSI

Sistem harus menyimpan snapshot paket dan isi paket pada saat transaksi.

Tujuannya agar histori transaksi tidak berubah ketika:

* Nama paket diedit.
* Harga paket diedit.
* Produk default paket diubah.
* Produk dihapus atau dinonaktifkan.

Buat struktur data transaksi paket yang sesuai.

Contoh konsep:

transaction_packages

* id
* transaction_id
* package_id, nullable
* package_code_snapshot
* package_name_snapshot
* package_price_snapshot
* quantity
* subtotal
* timestamps

transaction_package_products

* id
* transaction_package_id
* product_id, nullable
* product_code_snapshot
* product_name_snapshot
* quantity
* timestamps

Sesuaikan struktur tersebut dengan database transaksi yang sudah ada.

Jika project saat ini memiliki transaction_items atau detail_transactions, analisis terlebih dahulu apakah paket dapat diintegrasikan ke struktur tersebut tanpa merusak transaksi produk biasa.

Pilih desain database yang paling aman dan maintainable.

# 7. PENGURANGAN STOK PRODUK DALAM PAKET

Walaupun yang dijual adalah Paket A, stok yang dikurangi adalah stok produk aktual yang berada di dalam paket pada transaksi tersebut.

Contoh:

Paket A dikustom menjadi:

* Produk 1 x1
* Produk 4 x2
* Produk 5 x1

Ketika transaksi berhasil/final:

* Stok Produk 1 dikurangi 1.
* Stok Produk 4 dikurangi 2.
* Stok Produk 5 dikurangi 1.

Harga Produk 1, 4, dan 5 TIDAK ditambahkan ke total transaksi.

Total penjualan tetap menggunakan harga Paket A.

Pastikan pengurangan stok mengikuti alur transaksi yang sudah ada.

Jika project saat ini mengurangi stok ketika pembayaran berhasil, maka paket juga harus mengikuti mekanisme tersebut.

Jika transaksi dibatalkan atau direfund dan sistem saat ini mengembalikan stok, produk di dalam paket juga harus dikembalikan sesuai quantity snapshot transaksi.

Gunakan database transaction untuk proses checkout/finalisasi transaksi agar kegagalan penyimpanan tidak menyebabkan stok dan transaksi tidak sinkron.

# 8. TAMPILAN PAKET DI KERANJANG POS

Tampilkan paket sebagai satu item utama pada keranjang.

Contoh:

Paket Glowing A
Rp500.000 x1

Isi Paket:

* Facial Wash x1
* Serum Brightening x1
* Sunscreen x1

[Aksi: Kustom Paket]

Harga yang ditampilkan dan dihitung pada total keranjang adalah harga paket.

Jangan menambahkan harga produk isi paket ke subtotal keranjang.

Jika quantity Paket A = 2, pastikan perhitungan harga:

Rp500.000 x 2 = Rp1.000.000

Untuk stok produk paket, quantity produk harus mempertimbangkan quantity paket.

Contoh:

Paket A x2

Isi paket:

* Produk 1 x1
* Produk 4 x2

Maka pengurangan stok:

* Produk 1 = 2
* Produk 4 = 4

# 9. PROMO DAN PAKET

Promo harus dapat diterapkan pada transaksi yang memiliki:

* Produk biasa.
* Paket.
* Produk biasa + paket.

Secara default, promo dihitung dari subtotal transaksi setelah seluruh produk biasa dan paket dihitung.

Contoh:

Produk A = Rp100.000
Paket A = Rp500.000

Subtotal = Rp600.000

Promo 10%:
Diskon = Rp60.000

Grand Total = Rp540.000

Pastikan harga produk yang berada DI DALAM paket tidak ikut dihitung kembali.

Hindari double counting.

# 10. LAPORAN DAN DETAIL TRANSAKSI

Pada detail transaksi tampilkan:

* Produk biasa yang dibeli.
* Paket yang dibeli.
* Harga paket pada saat transaksi.
* Isi aktual paket pada saat transaksi.
* Promo yang digunakan.
* Subtotal sebelum diskon.
* Nilai diskon.
* Grand total.

Contoh:

TRANSAKSI INV-001

Produk:

* Produk X — Rp100.000

Paket:
Paket A — Rp500.000
Isi aktual:

* Produk 1 x1
* Produk 4 x1
* Produk 5 x1

Promo:
BEAUTY10

Subtotal:
Rp600.000

Diskon:
Rp60.000

Grand Total:
Rp540.000

Laporan penjualan harus menghitung Paket A sebagai penjualan senilai harga paket.

Produk di dalam paket jangan dihitung sebagai pendapatan tambahan.

Namun, produk dalam paket tetap harus tercatat sebagai pergerakan/pengurangan stok.

# 11. UI/UX

Gunakan tampilan dan design system yang sudah ada pada aplikasi.

Jangan membuat desain yang berbeda dari halaman POS saat ini.

Tambahkan menu:

* Promo
* Paket Produk

Sesuaikan posisi menu dengan struktur sidebar/navigation yang sudah ada.

Halaman Paket Produk minimal memiliki:

* Daftar paket
* Tambah paket
* Edit paket
* Detail paket
* Aktif/nonaktif paket

Pada form Tambah/Edit Paket:

* Kode paket
* Nama paket
* Deskripsi
* Harga paket manual
* Status
* Pilih produk default
* Quantity setiap produk

Gunakan searchable product selector apabila project memiliki banyak produk.

# 12. PERMISSION DAN VALIDASI

Ikuti sistem role dan permission yang sudah ada pada project.

Tambahkan permission baru jika project menggunakan permission-based authorization.

Contoh permission:

* view_promo
* create_promo
* edit_promo
* delete_promo
* manage_promo
* view_package
* create_package
* edit_package
* delete_package
* manage_package
* customize_transaction_package

Sesuaikan format nama permission dengan convention project saat ini.

Validasi:

* Harga paket tidak boleh negatif.
* Quantity produk paket minimal 1.
* Produk yang ditambahkan ke paket harus valid.
* Paket nonaktif tidak dapat ditambahkan ke transaksi baru.
* Promo nonaktif tidak dapat digunakan.
* Promo kedaluwarsa tidak dapat digunakan.
* Stok produk paket harus cukup sebelum transaksi difinalisasi.
* Produk yang sama dalam satu paket tidak boleh menyebabkan duplikasi data yang tidak terkontrol.
* Cegah double counting harga produk paket.

# 13. IMPLEMENTATION PLAN

Sebelum coding, lakukan analisis project terlebih dahulu.

Tampilkan kepada saya:

1. Struktur dan alur POS saat ini yang relevan.
2. Model dan tabel database yang terdampak.
3. Controller, service, action, atau class yang menangani cart dan checkout.
4. Mekanisme pengurangan stok saat ini.
5. Mekanisme perhitungan subtotal, diskon, dan grand total saat ini.
6. Sistem role dan permission yang digunakan.
7. Daftar file yang perlu dibuat.
8. Daftar file yang perlu dimodifikasi.
9. Risiko perubahan terhadap fitur POS lama.
10. Rencana implementasi bertahap.

Setelah analisis, implementasikan fitur secara bertahap dengan urutan:

TAHAP 1:
Database dan model Promo.

TAHAP 2:
CRUD dan manajemen Promo.

TAHAP 3:
Database dan model Paket Produk.

TAHAP 4:
CRUD Paket dan pengelolaan produk default.

TAHAP 5:
Integrasi Paket ke keranjang POS.

TAHAP 6:
Fitur Kustom Paket pada transaksi.

TAHAP 7:
Integrasi stok produk paket.

TAHAP 8:
Integrasi Promo ke checkout.

TAHAP 9:
Snapshot Promo dan Paket pada transaksi.

TAHAP 10:
Detail transaksi dan laporan.

TAHAP 11:
Testing dan regression check fitur POS lama.

Jangan melakukan refactor besar yang tidak berhubungan dengan fitur ini.

Setelah setiap tahap:

* Periksa error syntax.
* Periksa route.
* Periksa migration.
* Periksa relasi model.
* Periksa query database.
* Periksa perhitungan harga.
* Periksa pengurangan stok.
* Pastikan fitur lama tetap berjalan.
* Jelaskan file yang dibuat dan diubah.

Terakhir, buat test case untuk skenario berikut:

1. Transaksi produk biasa tanpa promo.
2. Transaksi produk biasa dengan promo persentase.
3. Transaksi produk biasa dengan promo nominal.
4. Transaksi Paket A menggunakan produk default.
5. Transaksi Paket A dengan isi produk yang dikustom.
6. Paket dikustom tetapi harga paket tetap.
7. Paket x2 dan pengurangan stok isi paket dikalikan quantity paket.
8. Produk biasa + paket dalam satu transaksi.
9. Produk biasa + paket + promo.
10. Promo kedaluwarsa.
11. Promo tidak memenuhi minimal transaksi.
12. Stok salah satu produk paket tidak cukup.
13. Master Paket A diubah setelah transaksi lama selesai dan histori transaksi lama tetap sama.
14. Paket dinonaktifkan dan tidak dapat dipilih pada transaksi baru.
15. Transaksi gagal saat checkout dan stok tidak berkurang sebagian.
16. Jika sistem mendukung pembatalan/refund, stok produk isi paket dikembalikan dengan benar.

Mulai dengan MENGANALISIS PROJECT YANG SUDAH ADA. Jangan langsung membuat implementasi berdasarkan asumsi.
