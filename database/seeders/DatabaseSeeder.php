<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\Product;
use App\Models\Customer;
use App\Models\Therapist;
use App\Models\Package;
use App\Models\PackageProduct;
use App\Models\Promo;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\TransactionPackage;
use App\Models\TransactionPromotion;
use App\Models\Inventory;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 0. Seed Roles & Permissions first
        $this->call(RolePermissionSeeder::class);

        // Get role IDs
        $adminRole = Role::where('slug', 'admin')->first();
        $cashierRole = Role::where('slug', 'cashier')->first();
        $managerRole = Role::where('slug', 'manager')->first();
        $stokRole = Role::where('slug', 'stok')->first();

        // 1. Users
        $admin = User::firstOrCreate(
            ['email' => 'admin@klinik.com'],
            [
                'name' => 'Admin Klinik',
                'password' => Hash::make('password'),
                'role' => 'Admin',
                'role_id' => $adminRole?->id,
                'phone' => '081111111111',
            ]
        );

        $kasir = User::firstOrCreate(
            ['email' => 'kasir@klinik.com'],
            [
                'name' => 'Kasir Utama',
                'password' => Hash::make('password'),
                'role' => 'Cashier',
                'role_id' => $cashierRole?->id,
                'phone' => '082222222222',
            ]
        );

        $manager = User::firstOrCreate(
            ['email' => 'manager@klinik.com'],
            [
                'name' => 'Manager Klinik',
                'password' => Hash::make('password'),
                'role' => 'Manager',
                'role_id' => $managerRole?->id,
                'phone' => '083333333333',
            ]
        );

        $stok = User::firstOrCreate(
            ['email' => 'stok@klinik.com'],
            [
                'name' => 'Petugas Stok',
                'password' => Hash::make('password'),
                'role' => 'Stok',
                'role_id' => $stokRole?->id,
                'phone' => '084444444444',
            ]
        );

        // 2. Categories
        $catSkincare = Category::create(['name' => 'Skincare', 'slug' => 'skincare']);
        $catBodyCare = Category::create(['name' => 'Body Care', 'slug' => 'body-care']);
        $catHairCare = Category::create(['name' => 'Hair Care', 'slug' => 'hair-care']);
        $catSuplemen = Category::create(['name' => 'Suplemen & Vitamin', 'slug' => 'suplemen-vitamin']);
        $catAksesoris = Category::create(['name' => 'Aksesoris Kecantikan', 'slug' => 'aksesoris-kecantikan']);
        $catTreatment = Category::create(['name' => 'Treatment / Perawatan', 'slug' => 'treatment-perawatan']);

        // 3. Products
        $products = [];

        // Skincare
        $skincareData = [
            ['name' => 'Serum Vitamin C Brightening', 'sku' => 'SKC001', 'price' => 185000, 'purchase_price' => 85000, 'stock' => 45, 'description' => 'Serum Vitamin C untuk mencerahkan wajah dan mengurangi flek hitam.'],
            ['name' => 'Sunscreen SPF 50 PA+++', 'sku' => 'SKC002', 'price' => 125000, 'purchase_price' => 55000, 'stock' => 60, 'description' => 'Sunscreen UV protection SPF 50, tidak lengket dan cocok untuk kulit berminyak.'],
            ['name' => 'Moisturizer Gel Hyaluronic Acid', 'sku' => 'SKC003', 'price' => 145000, 'purchase_price' => 65000, 'stock' => 38, 'description' => 'Moisturizer gel dengan Hyaluronic Acid untuk hidrasi kulit optimal.'],
            ['name' => 'Facial Wash Acne Care', 'sku' => 'SKC004', 'price' => 89000, 'purchase_price' => 38000, 'stock' => 55, 'description' => 'Sabun wajah khusus kulit berjerawat dengan Salicylic Acid.'],
            ['name' => 'Toner AHA BHA Exfoliating', 'sku' => 'SKC005', 'price' => 115000, 'purchase_price' => 50000, 'stock' => 42, 'description' => 'Toner eksfoliasi dengan AHA BHA untuk mengangkat sel kulit mati.'],
            ['name' => 'Retinol Night Cream', 'sku' => 'SKC006', 'price' => 195000, 'purchase_price' => 90000, 'stock' => 30, 'description' => 'Krim malam dengan Retinol untuk anti-aging dan regenerasi kulit.'],
            ['name' => 'Eye Cream Dark Circle', 'sku' => 'SKC007', 'price' => 165000, 'purchase_price' => 75000, 'stock' => 25, 'description' => 'Krim mata untuk mengurangi lingkaran gelap dan kerutan halus.'],
            ['name' => 'Face Mist Rose Water', 'sku' => 'SKC008', 'price' => 75000, 'purchase_price' => 32000, 'stock' => 50, 'description' => 'Face mist dengan murni rose water untuk menyegarkan kulit.'],
        ];

        foreach ($skincareData as $data) {
            $products[] = Product::create(array_merge($data, ['category_id' => $catSkincare->id]));
        }

        // Body Care
        $bodyCareData = [
            ['name' => 'Body Lotion Whitening', 'sku' => 'BDC001', 'price' => 95000, 'purchase_price' => 42000, 'stock' => 40, 'description' => 'Lotion tubuh pemutih dengan UV protection.'],
            ['name' => 'Body Scrub Green Tea', 'sku' => 'BDC002', 'price' => 110000, 'purchase_price' => 48000, 'stock' => 35, 'description' => 'Scrub tubuh green tea untuk mengangkat sel kulit mati.'],
            ['name' => 'Hand & Body Lotion Aloe Vera', 'sku' => 'BDC003', 'price' => 65000, 'purchase_price' => 28000, 'stock' => 55, 'description' => 'Lotion tangan dan tubuh dengan Aloe Vera, melembabkan seharian.'],
            ['name' => 'Massage Oil Lavender', 'sku' => 'BDC004', 'price' => 135000, 'purchase_price' => 60000, 'stock' => 28, 'description' => 'Minyak pijat aromaterapi Lavender untuk relaksasi.'],
        ];

        foreach ($bodyCareData as $data) {
            $products[] = Product::create(array_merge($data, ['category_id' => $catBodyCare->id]));
        }

        // Hair Care
        $hairCareData = [
            ['name' => 'Hair Tonic Anti Hair Loss', 'sku' => 'HRC001', 'price' => 145000, 'purchase_price' => 65000, 'stock' => 30, 'description' => 'Tonic rambut untuk mengurangi rontok dan merangsang pertumbuhan.'],
            ['name' => 'Hair Mask Keratin Repair', 'sku' => 'HRC002', 'price' => 125000, 'purchase_price' => 55000, 'stock' => 25, 'description' => 'Masker rambut dengan Keratin untuk perbaikan rambut rusak.'],
            ['name' => 'Shampoo Anti Dandruff', 'sku' => 'HRC003', 'price' => 78000, 'purchase_price' => 35000, 'stock' => 45, 'description' => 'Sampo anti ketombe dengan Zinc PCA.'],
        ];

        foreach ($hairCareData as $data) {
            $products[] = Product::create(array_merge($data, ['category_id' => $catHairCare->id]));
        }

        // Suplemen
        $suplemenData = [
            ['name' => 'Collagen Drink Powder', 'sku' => 'SPL001', 'price' => 225000, 'purchase_price' => 110000, 'stock' => 35, 'description' => 'Minuman kolagen untuk kecantikan kulit dari dalam.'],
            ['name' => 'Glutathione 500mg', 'sku' => 'SPL002', 'price' => 185000, 'purchase_price' => 85000, 'stock' => 40, 'description' => 'Suplemen Glutathione untuk mencerahkan kulit.'],
            ['name' => 'Vitamin E 400IU', 'sku' => 'SPL003', 'price' => 95000, 'purchase_price' => 42000, 'stock' => 50, 'description' => 'Vitamin E untuk kesehatan kulit dan antioksidan.'],
            ['name' => 'Fish Oil Omega-3', 'sku' => 'SPL004', 'price' => 135000, 'purchase_price' => 60000, 'stock' => 30, 'description' => 'Omega-3 untuk kesehatan kulit, rambut, dan kuku.'],
        ];

        foreach ($suplemenData as $data) {
            $products[] = Product::create(array_merge($data, ['category_id' => $catSuplemen->id]));
        }

        // Aksesoris
        $aksesorisData = [
            ['name' => 'Beauty Blender Sponge', 'sku' => 'AKS001', 'price' => 85000, 'purchase_price' => 35000, 'stock' => 60, 'description' => 'Spon makeup blender untuk aplikasi foundation sempurna.'],
            ['name' => 'Facial Brush Cleanser', 'sku' => 'AKS002', 'price' => 125000, 'purchase_price' => 55000, 'stock' => 25, 'description' => 'Brush silikon untuk membersihkan wajah secara mendalam.'],
            ['name' => 'Headband Washable', 'sku' => 'AKS003', 'price' => 35000, 'purchase_price' => 12000, 'stock' => 80, 'description' => 'Headband kain untuk perawatan wajah, bisa dicuci.'],
            ['name' => 'Cotton Pad Organic', 'sku' => 'AKS004', 'price' => 28000, 'purchase_price' => 10000, 'stock' => 100, 'description' => 'Kapas organik 100 lembar untuk toner dan pembersih.'],
        ];

        foreach ($aksesorisData as $data) {
            $products[] = Product::create(array_merge($data, ['category_id' => $catAksesoris->id]));
        }

        // Treatments (tidak ada stok)
        $treatments = [];
        $treatmentData = [
            ['name' => 'Facial Treatment Basic', 'sku' => 'TRT001', 'price' => 250000, 'purchase_price' => 0, 'description' => 'Perawatan wajah dasar: pembersihan, ekstraksi, masker, dan toner.'],
            ['name' => 'Facial Treatment Brightening', 'sku' => 'TRT002', 'price' => 380000, 'purchase_price' => 0, 'description' => 'Perawatan wajah pencerahan dengan serum Vitamin C dan masker brightening.'],
            ['name' => 'Body Massage Aromatherapy', 'sku' => 'TRT003', 'price' => 200000, 'purchase_price' => 0, 'description' => 'Pijat aromaterapi seluruh tubuh dengan minyak lavender.'],
            ['name' => 'Body Scrub & Lotion', 'sku' => 'TRT004', 'price' => 180000, 'purchase_price' => 0, 'description' => 'Scrub tubuh green tea diikuti body lotion pelembab.'],
            ['name' => 'Hair Treatment Masker', 'sku' => 'TRT005', 'price' => 150000, 'purchase_price' => 0, 'description' => 'Perawatan rambut dengan masker Keratin untuk rambut rusak.'],
            ['name' => 'Hair Scalp Treatment', 'sku' => 'TRT006', 'price' => 175000, 'purchase_price' => 0, 'description' => 'Perawatan kulit kepala dengan tonik anti rontok dan pijat stimulasi.'],
            ['name' => 'Diamond Peel Microdermabrasion', 'sku' => 'TRT007', 'price' => 450000, 'purchase_price' => 0, 'description' => 'Perawatan eksfoliasi lanjutan untuk mengangkat sel kulit mati.'],
            ['name' => 'Chemical Peel AHA BHA', 'sku' => 'TRT008', 'price' => 350000, 'purchase_price' => 0, 'description' => 'Perawatan chemical peel untuk eksfoliasi dan regenerasi kulit.'],
            ['name' => 'LED Light Therapy', 'sku' => 'TRT009', 'price' => 300000, 'purchase_price' => 0, 'description' => 'Terapi cahaya LED untuk anti-aging, jerawat, dan pencerahan kulit.'],
            ['name' => 'Ear Candle Therapy', 'sku' => 'TRT010', 'price' => 120000, 'purchase_price' => 0, 'description' => 'Terapi lilin telinga untuk relaksasi dan membersihkan telinga.'],
        ];

        foreach ($treatmentData as $data) {
            $treatments[] = Product::create(array_merge($data, [
                'category_id' => $catTreatment->id,
                'type' => 'treatment',
                'stock' => 0,
            ]));
        }

        // Seed inventories (hanya untuk produk fisik, bukan treatment)
        foreach ($products as $prod) {
            Inventory::create([
                'product_id' => $prod->id,
                'type' => 'in',
                'quantity' => $prod->stock + 50,
                'note' => 'Stok awal produk klinik',
                'status' => 'approved',
                'approved_by' => $admin->id,
                'created_at' => Carbon::now()->subDays(30),
                'updated_at' => Carbon::now()->subDays(30),
            ]);
        }

        // 4. Customers
        $customersData = [
            ['name' => 'Rina Sari', 'phone' => '081234567890', 'email' => 'rina.sari@gmail.com', 'tanggal_lahir' => '1992-05-15', 'address' => 'Jl. Sudirman No. 45, Jakarta Selatan', 'points' => 350],
            ['name' => 'Maya Anggraeni', 'phone' => '082198765432', 'email' => 'maya.anggraeni@yahoo.com', 'tanggal_lahir' => '1988-11-20', 'address' => 'Jl. Gatot Subroto No. 12, Jakarta Pusat', 'points' => 520],
            ['name' => 'Dewi Lestari', 'phone' => '085612345678', 'email' => 'dewi.lestari@outlook.com', 'tanggal_lahir' => '1995-03-08', 'address' => 'Jl. Kemang Selatan No. 8, Jakarta Selatan', 'points' => 180],
            ['name' => 'Putri Wulandari', 'phone' => '087855554444', 'email' => 'putri.w@gmail.com', 'tanggal_lahir' => '1990-07-22', 'address' => 'Jl. Senopati No. 33, Jakarta Selatan', 'points' => 410],
            ['name' => 'Anisa Permata', 'phone' => '081399998888', 'email' => 'anisa.permata@gmail.com', 'tanggal_lahir' => '1993-01-10', 'address' => 'Jl. Bangka Raya No. 19, Jakarta Selatan', 'points' => 275],
            ['name' => 'Sari Dewi', 'phone' => '085711112222', 'email' => 'sari.dewi@gmail.com', 'tanggal_lahir' => '1987-09-05', 'address' => 'Jl. Dharmawangsa No. 7, Jakarta Selatan', 'points' => 600],
            ['name' => 'Ratna Sari', 'phone' => '081288887777', 'email' => 'ratna.sari@gmail.com', 'tanggal_lahir' => '1996-12-28', 'address' => 'Jl. Wijaya No. 21, Jakarta Selatan', 'points' => 145],
            ['name' => 'Lina Marlina', 'phone' => '082177776666', 'email' => 'lina.marlina@yahoo.com', 'tanggal_lahir' => '1991-06-17', 'address' => 'Jl. Ampera Raya No. 5, Jakarta Selatan', 'points' => 320],
        ];

        $customers = [];
        foreach ($customersData as $cust) {
            $customers[] = Customer::create($cust);
        }

        // 5. Therapists
        $therapistsData = [
            ['name' => 'Sinta Dewi', 'phone' => '081211112222', 'address' => 'Jl. Fatmawati No. 10, Jakarta Selatan', 'status' => 'aktif'],
            ['name' => 'Rina Wati', 'phone' => '081222223333', 'address' => 'Jl. TB Simatupang No. 5, Jakarta Selatan', 'status' => 'aktif'],
            ['name' => 'Bunga Citra', 'phone' => '081233334444', 'address' => 'Jl. Kemang Timur No. 15, Jakarta Selatan', 'status' => 'aktif'],
            ['name' => 'Dian Sari', 'phone' => '081244445555', 'address' => 'Jl. Antapani No. 8, Bandung', 'status' => 'aktif'],
            ['name' => 'Eka Putri', 'phone' => '081255556666', 'address' => 'Jl. Buah Batu No. 22, Bandung', 'status' => 'nonaktif'],
        ];

        $therapists = [];
        foreach ($therapistsData as $ther) {
            $therapists[] = Therapist::create($ther);
        }

        $activeTherapists = array_filter($therapists, fn($t) => $t->status === 'aktif');

        // 6. Packages
        $paketFacial = Package::create([
            'kode_paket' => 'PKT-001',
            'nama_paket' => 'Facial Treatment Basic',
            'deskripsi' => 'Paket perawatan wajah dasar: pembersihan, ekstraksi, masker, dan toner.',
            'harga_paket' => 250000,
            'status' => 'aktif',
        ]);

        $paketFacial->packageProducts()->create(['product_id' => $products[3]->id, 'quantity' => 1]); // Facial Wash
        $paketFacial->packageProducts()->create(['product_id' => $products[4]->id, 'quantity' => 1]); // Toner
        $paketFacial->packageProducts()->create(['product_id' => $products[7]->id, 'quantity' => 1]); // Face Mist

        $paketBrightening = Package::create([
            'kode_paket' => 'PKT-002',
            'nama_paket' => 'Paket Brightening Series',
            'deskripsi' => 'Paket lengkap pencerahan wajah: serum, sunscreen, dan moisturizer.',
            'harga_paket' => 380000,
            'status' => 'aktif',
        ]);

        $paketBrightening->packageProducts()->create(['product_id' => $products[0]->id, 'quantity' => 1]); // Serum Vit C
        $paketBrightening->packageProducts()->create(['product_id' => $products[1]->id, 'quantity' => 1]); // Sunscreen
        $paketBrightening->packageProducts()->create(['product_id' => $products[2]->id, 'quantity' => 1]); // Moisturizer

        $paketAntiAging = Package::create([
            'kode_paket' => 'PKT-003',
            'nama_paket' => 'Paket Anti-Aging Premium',
            'deskripsi' => 'Paket perawatan anti-aging: Retinol night cream, eye cream, dan collagen drink.',
            'harga_paket' => 495000,
            'status' => 'aktif',
        ]);

        $paketAntiAging->packageProducts()->create(['product_id' => $products[5]->id, 'quantity' => 1]); // Retinol
        $paketAntiAging->packageProducts()->create(['product_id' => $products[6]->id, 'quantity' => 1]); // Eye Cream
        $paketAntiAging->packageProducts()->create(['product_id' => $products[16]->id, 'quantity' => 1]); // Collagen

        $paketBody = Package::create([
            'kode_paket' => 'PKT-004',
            'nama_paket' => 'Paket Body Treatment',
            'deskripsi' => 'Paket perawatan tubuh: body scrub, body lotion, dan massage oil.',
            'harga_paket' => 290000,
            'status' => 'aktif',
        ]);

        $paketBody->packageProducts()->create(['product_id' => $products[9]->id, 'quantity' => 1]); // Body Scrub
        $paketBody->packageProducts()->create(['product_id' => $products[8]->id, 'quantity' => 1]); // Body Lotion
        $paketBody->packageProducts()->create(['product_id' => $products[11]->id, 'quantity' => 1]); // Massage Oil

        // 7. Promos
        Promo::create([
            'nama_promo' => 'Diskon Wajah Baru 15%',
            'kode_promo' => 'NEWFACIAL15',
            'deskripsi' => 'Diskon 15% untuk semua produk skincare minimal pembelian Rp 200.000',
            'tipe_diskon' => 'persentase',
            'tipe_promo' => 'minimal_pembelian',
            'nilai_diskon' => 15,
            'maksimal_diskon' => 50000,
            'minimal_transaksi' => 200000,
            'tanggal_mulai' => Carbon::now()->subDays(10),
            'tanggal_selesai' => Carbon::now()->addDays(20),
            'status' => 'aktif',
            'stackable' => false,
            'prioritas' => 1,
        ]);

        Promo::create([
            'nama_promo' => 'Buy 1 Get 1 Serum',
            'kode_promo' => 'SERUMBOGO',
            'deskripsi' => 'Beli Serum Vitamin C dapatkan diskon Rp 25.000',
            'tipe_diskon' => 'nominal',
            'tipe_promo' => 'promo_produk',
            'nilai_diskon' => 25000,
            'tanggal_mulai' => Carbon::now()->subDays(5),
            'tanggal_selesai' => Carbon::now()->addDays(25),
            'status' => 'aktif',
            'stackable' => false,
            'prioritas' => 2,
            'target_product_id' => $products[0]->id,
        ]);

        Promo::create([
            'nama_promo' => 'Paket Hemat 10%',
            'kode_promo' => 'PAKETHEMAT10',
            'deskripsi' => 'Diskon 10% untuk semua paket perawatan',
            'tipe_diskon' => 'persentase',
            'tipe_promo' => 'promo_paket',
            'nilai_diskon' => 10,
            'tanggal_mulai' => Carbon::now()->subDays(3),
            'tanggal_selesai' => Carbon::now()->addDays(27),
            'status' => 'aktif',
            'stackable' => true,
            'prioritas' => 3,
            'target_package_id' => $paketFacial->id,
        ]);

        // 8. Historical Transactions (30 hari terakhir)
        $paymentMethods = ['Cash', 'QRIS', 'Debit Card', 'E-Wallet'];
        $therapistArr = array_values($activeTherapists);
        $invSeq = 1;

        for ($i = 30; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->setHour(rand(9, 20))->setMinute(rand(0, 59));
            $transCount = rand(2, 6);

            for ($t = 0; $t < $transCount; $t++) {
                $hasCustomer = (rand(1, 10) > 3);
                $customer = $hasCustomer ? $customers[array_rand($customers)] : null;
                $therapist = $therapistArr[array_rand($therapistArr)];

                $transactionType = rand(1, 10); // 1-5: produk, 6-8: paket, 9-10: campuran

                $items = [];
                $packages = [];
                $subtotal = 0;

                if ($transactionType <= 5) {
                    // Produk only
                    $itemCount = rand(1, 4);
                    $selected = array_rand($products, $itemCount);
                    if (!is_array($selected)) $selected = [$selected];

                    foreach ($selected as $idx) {
                        $prod = $products[$idx];
                        $qty = rand(1, 2);
                        $itemSubtotal = $prod->price * $qty;
                        $subtotal += $itemSubtotal;

                        $items[] = [
                            'product_id' => $prod->id,
                            'therapist_id' => $therapist->id,
                            'item_type' => 'normal',
                            'quantity' => $qty,
                            'price' => $prod->price,
                            'purchase_price' => $prod->purchase_price,
                            'subtotal' => $itemSubtotal,
                        ];
                    }
                } elseif ($transactionType <= 8) {
                    // Paket only
                    $allPackages = [$paketFacial, $paketBrightening, $paketAntiAging, $paketBody];
                    $pkg = $allPackages[array_rand($allPackages)];
                    $qty = 1;
                    $itemSubtotal = $pkg->harga_paket;
                    $subtotal += $itemSubtotal;

                    $packages[] = [
                        'package_id' => $pkg->id,
                        'quantity' => $qty,
                        'subtotal' => $itemSubtotal,
                    ];
                } else {
                    // Campuran produk + paket
                    $prodIdx = array_rand($products);
                    $prod = $products[$prodIdx];
                    $qty = 1;
                    $itemSubtotal = $prod->price * $qty;
                    $subtotal += $itemSubtotal;

                    $items[] = [
                        'product_id' => $prod->id,
                        'therapist_id' => $therapist->id,
                        'item_type' => 'normal',
                        'quantity' => $qty,
                        'price' => $prod->price,
                        'purchase_price' => $prod->purchase_price,
                        'subtotal' => $itemSubtotal,
                    ];

                    $allPackages = [$paketFacial, $paketBrightening, $paketBody];
                    $pkg = $allPackages[array_rand($allPackages)];
                    $pkgSubtotal = $pkg->harga_paket;
                    $subtotal += $pkgSubtotal;

                    $packages[] = [
                        'package_id' => $pkg->id,
                        'quantity' => 1,
                        'subtotal' => $pkgSubtotal,
                    ];
                }

                $tax = round($subtotal * 0.11, 2);
                $discount = 0.00;
                if (rand(1, 10) > 8) {
                    $discount = [10000, 15000, 20000, 25000, 30000][array_rand([10000, 15000, 20000, 25000, 30000])];
                    if ($discount > $subtotal) $discount = 0;
                }

                $total = $subtotal + $tax - $discount;
                $paymentMethod = $paymentMethods[array_rand($paymentMethods)];

                if ($paymentMethod === 'Cash') {
                    $paidAmount = ceil($total / 10000) * 10000;
                    if ($paidAmount < $total) $paidAmount = $total;
                } else {
                    $paidAmount = $total;
                }
                $changeAmount = max(0, $paidAmount - $total);

                $pointsEarned = $customer ? floor($total / 10000) : 0;
                $invoiceNum = 'INV-' . $date->format('Ymd') . '-' . str_pad($invSeq++, 4, '0', STR_PAD_LEFT);

                $dpAmount = 0;
                $dpMethod = null;
                $remainingBalance = 0;
                $paymentStatus = 'lunas';

                if ($total > 300000 && rand(1, 10) > 7) {
                    $dpAmount = round($total * 0.5, -3);
                    $dpMethod = 'Cash';
                    $remainingBalance = $total - $dpAmount;
                    $paymentStatus = 'belum_lunas';
                }

                $transaction = Transaction::create([
                    'user_id' => $kasir->id,
                    'customer_id' => $customer?->id,
                    'invoice_number' => $invoiceNum,
                    'total' => $total,
                    'payment_method' => $paymentMethod,
                    'paid_amount' => $paymentMethod === 'Cash' ? ($paymentStatus === 'lunas' ? $paidAmount : $dpAmount) : $total,
                    'change_amount' => $paymentStatus === 'lunas' ? $changeAmount : 0,
                    'discount' => $discount,
                    'tax' => $tax,
                    'points_earned' => $pointsEarned,
                    'dp_amount' => $dpAmount,
                    'dp_method' => $dpMethod,
                    'remaining_balance' => $remainingBalance,
                    'payment_status' => $paymentStatus,
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);

                foreach ($items as $item) {
                    TransactionItem::create(array_merge($item, ['transaction_id' => $transaction->id]));

                    Inventory::create([
                        'product_id' => $item['product_id'],
                        'type' => 'out',
                        'quantity' => $item['quantity'],
                        'note' => 'Penjualan ' . $invoiceNum,
                        'status' => 'approved',
                        'approved_by' => $admin->id,
                        'created_at' => $date,
                        'updated_at' => $date,
                    ]);
                }

                foreach ($packages as $pkg) {
                    $packageModel = \App\Models\Package::find($pkg['package_id']);
                    TransactionPackage::create([
                        'transaction_id' => $transaction->id,
                        'package_id' => $pkg['package_id'],
                        'package_code_snapshot' => $packageModel->kode_paket,
                        'package_name_snapshot' => $packageModel->nama_paket,
                        'package_price_snapshot' => $packageModel->harga_paket,
                        'quantity' => $pkg['quantity'],
                        'subtotal' => $pkg['subtotal'],
                    ]);
                }

                if ($customer && $pointsEarned > 0) {
                    $customer->increment('points', $pointsEarned);
                }
            }
        }
    }
}
