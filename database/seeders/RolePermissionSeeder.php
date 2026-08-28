<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Permission;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Define permissions
        $permissions = [
            // POS
            ['name' => 'Lihat POS', 'slug' => 'pos.view', 'group' => 'pos', 'description' => 'Mengakses halaman POS'],
            ['name' => 'Transaksi POS', 'slug' => 'pos.transaction', 'group' => 'pos', 'description' => 'Melakukan transaksi penjualan'],
            ['name' => 'Kelola Sesi Kasir', 'slug' => 'pos.session', 'group' => 'pos', 'description' => 'Buka/tutup sesi kasir'],

            // Produk
            ['name' => 'Lihat Produk', 'slug' => 'products.view', 'group' => 'produk', 'description' => 'Melihat daftar produk'],
            ['name' => 'Tambah Produk', 'slug' => 'products.create', 'group' => 'produk', 'description' => 'Menambah produk baru'],
            ['name' => 'Edit Produk', 'slug' => 'products.edit', 'group' => 'produk', 'description' => 'Mengubah data produk'],
            ['name' => 'Hapus Produk', 'slug' => 'products.delete', 'group' => 'produk', 'description' => 'Menghapus produk'],

            // Kategori
            ['name' => 'Lihat Kategori', 'slug' => 'categories.view', 'group' => 'kategori', 'description' => 'Melihat daftar kategori'],
            ['name' => 'Tambah Kategori', 'slug' => 'categories.create', 'group' => 'kategori', 'description' => 'Menambah kategori baru'],
            ['name' => 'Edit Kategori', 'slug' => 'categories.edit', 'group' => 'kategori', 'description' => 'Mengubah data kategori'],
            ['name' => 'Hapus Kategori', 'slug' => 'categories.delete', 'group' => 'kategori', 'description' => 'Menghapus kategori'],

            // Pelanggan
            ['name' => 'Lihat Pelanggan', 'slug' => 'customers.view', 'group' => 'pelanggan', 'description' => 'Melihat daftar pelanggan'],
            ['name' => 'Tambah Pelanggan', 'slug' => 'customers.create', 'group' => 'pelanggan', 'description' => 'Menambah pelanggan baru'],
            ['name' => 'Edit Pelanggan', 'slug' => 'customers.edit', 'group' => 'pelanggan', 'description' => 'Mengubah data pelanggan'],
            ['name' => 'Hapus Pelanggan', 'slug' => 'customers.delete', 'group' => 'pelanggan', 'description' => 'Menghapus pelanggan'],

            // Inventori
            ['name' => 'Lihat Inventori', 'slug' => 'inventories.view', 'group' => 'inventori', 'description' => 'Melihat log inventori'],
            ['name' => 'Tambah Inventori', 'slug' => 'inventories.create', 'group' => 'inventori', 'description' => 'Menambah catatan inventori'],
            ['name' => 'Approve Inventori', 'slug' => 'inventories.approve', 'group' => 'inventori', 'description' => 'Menyetujui/menolak permintaan stok'],

            // Promo
            ['name' => 'Lihat Promo', 'slug' => 'promos.view', 'group' => 'promo', 'description' => 'Melihat daftar promo'],
            ['name' => 'Tambah Promo', 'slug' => 'promos.create', 'group' => 'promo', 'description' => 'Menambah promo baru'],
            ['name' => 'Edit Promo', 'slug' => 'promos.edit', 'group' => 'promo', 'description' => 'Mengubah data promo'],
            ['name' => 'Hapus Promo', 'slug' => 'promos.delete', 'group' => 'promo', 'description' => 'Menghapus promo'],

            // Paket
            ['name' => 'Lihat Paket', 'slug' => 'packages.view', 'group' => 'paket', 'description' => 'Melihat daftar paket'],
            ['name' => 'Tambah Paket', 'slug' => 'packages.create', 'group' => 'paket', 'description' => 'Menambah paket baru'],
            ['name' => 'Edit Paket', 'slug' => 'packages.edit', 'group' => 'paket', 'description' => 'Mengubah data paket'],
            ['name' => 'Hapus Paket', 'slug' => 'packages.delete', 'group' => 'paket', 'description' => 'Menghapus paket'],

            // Terapis
            ['name' => 'Lihat Terapis', 'slug' => 'therapists.view', 'group' => 'terapis', 'description' => 'Melihat daftar terapis'],
            ['name' => 'Tambah Terapis', 'slug' => 'therapists.create', 'group' => 'terapis', 'description' => 'Menambah terapis baru'],
            ['name' => 'Edit Terapis', 'slug' => 'therapists.edit', 'group' => 'terapis', 'description' => 'Mengubah data terapis'],
            ['name' => 'Hapus Terapis', 'slug' => 'therapists.delete', 'group' => 'terapis', 'description' => 'Menghapus terapis'],

            // Laporan
            ['name' => 'Lihat Laporan', 'slug' => 'reports.view', 'group' => 'laporan', 'description' => 'Melihat laporan keuangan'],
            ['name' => 'Export Laporan', 'slug' => 'reports.export', 'group' => 'laporan', 'description' => 'Export laporan ke CSV/PDF'],

            // User Management
            ['name' => 'Lihat Staf', 'slug' => 'users.view', 'group' => 'pengguna', 'description' => 'Melihat daftar staf'],
            ['name' => 'Tambah Staf', 'slug' => 'users.create', 'group' => 'pengguna', 'description' => 'Menambah staf baru'],
            ['name' => 'Edit Staf', 'slug' => 'users.edit', 'group' => 'pengguna', 'description' => 'Mengubah data staf'],
            ['name' => 'Hapus Staf', 'slug' => 'users.delete', 'group' => 'pengguna', 'description' => 'Menghapus staf'],

            // Role Management
            ['name' => 'Lihat Role', 'slug' => 'roles.view', 'group' => 'rbac', 'description' => 'Melihat daftar role'],
            ['name' => 'Kelola Role', 'slug' => 'roles.manage', 'group' => 'rbac', 'description' => 'CRUD role dan permissions'],

            // Pengaturan
            ['name' => 'Lihat Pengaturan', 'slug' => 'settings.view', 'group' => 'pengaturan', 'description' => 'Melihat pengaturan sistem'],
            ['name' => 'Edit Pengaturan', 'slug' => 'settings.edit', 'group' => 'pengaturan', 'description' => 'Mengubah pengaturan sistem'],

            // Supply Chain
            ['name' => 'Lihat Supplier', 'slug' => 'suppliers.view', 'group' => 'supply_chain', 'description' => 'Melihat daftar supplier'],
            ['name' => 'Tambah Supplier', 'slug' => 'suppliers.create', 'group' => 'supply_chain', 'description' => 'Menambah supplier baru'],
            ['name' => 'Edit Supplier', 'slug' => 'suppliers.edit', 'group' => 'supply_chain', 'description' => 'Mengubah data supplier'],
            ['name' => 'Hapus Supplier', 'slug' => 'suppliers.delete', 'group' => 'supply_chain', 'description' => 'Menghapus supplier'],
            ['name' => 'Lihat PO', 'slug' => 'purchases.view', 'group' => 'supply_chain', 'description' => 'Melihat daftar purchase order'],
            ['name' => 'Tambah PO', 'slug' => 'purchases.create', 'group' => 'supply_chain', 'description' => 'Membuat purchase order baru'],
            ['name' => 'Edit PO', 'slug' => 'purchases.edit', 'group' => 'supply_chain', 'description' => 'Mengubah purchase order'],
            ['name' => 'Hapus PO', 'slug' => 'purchases.delete', 'group' => 'supply_chain', 'description' => 'Menghapus purchase order'],
            ['name' => 'Terima Barang', 'slug' => 'purchases.receive', 'group' => 'supply_chain', 'description' => 'Menerima barang dari PO'],
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(
                ['slug' => $perm['slug']],
                $perm
            );
        }

        // Define roles
        $adminRole = Role::firstOrCreate(
            ['slug' => 'admin'],
            ['name' => 'Admin', 'description' => 'Administrator dengan akses penuh ke semua fitur sistem']
        );

        $kasirRole = Role::firstOrCreate(
            ['slug' => 'cashier'],
            ['name' => 'Cashier', 'description' => 'Kasir untuk mengelola transaksi penjualan']
        );

        $stokRole = Role::firstOrCreate(
            ['slug' => 'stok'],
            ['name' => 'Stok', 'description' => 'Petugas gudang untuk mengelola produk dan inventori']
        );

        $managerRole = Role::firstOrCreate(
            ['slug' => 'manager'],
            ['name' => 'Manager', 'description' => 'Manager untuk mengawasi operasional']
        );

        // Assign all permissions to Admin
        $adminRole->permissions()->sync(Permission::all());

        // Assign permissions to Cashier
        $kasirPermissions = [
            'pos.view', 'pos.transaction', 'pos.session',
            'products.view', 'categories.view', 'customers.view',
            'packages.view', 'promos.view', 'therapists.view',
            'reports.view', 'reports.export',
        ];
        $kasirRole->permissions()->sync(
            Permission::whereIn('slug', $kasirPermissions)->pluck('id')
        );

        // Assign permissions to Stok
        $stokPermissions = [
            'products.view', 'products.create', 'products.edit', 'products.delete',
            'categories.view', 'categories.create', 'categories.edit', 'categories.delete',
            'customers.view', 'customers.create', 'customers.edit', 'customers.delete',
            'inventories.view', 'inventories.create',
            'promos.view', 'promos.create', 'promos.edit', 'promos.delete',
            'packages.view', 'packages.create', 'packages.edit', 'packages.delete',
            'therapists.view', 'therapists.create', 'therapists.edit', 'therapists.delete',
            'suppliers.view', 'suppliers.create', 'suppliers.edit', 'suppliers.delete',
            'purchases.view', 'purchases.create', 'purchases.edit', 'purchases.delete', 'purchases.receive',
        ];
        $stokRole->permissions()->sync(
            Permission::whereIn('slug', $stokPermissions)->pluck('id')
        );

        // Manager gets basic view permissions
        $managerPermissions = [
            'reports.view', 'reports.export',
            'products.view', 'categories.view', 'customers.view',
            'inventories.view',
        ];
        $managerRole->permissions()->sync(
            Permission::whereIn('slug', $managerPermissions)->pluck('id')
        );
    }
}
