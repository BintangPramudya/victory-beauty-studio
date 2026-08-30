<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\POSController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TherapistController;
use App\Http\Controllers\BirthdayExportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\PurchaseOrderController;

// Welcome Redirect
Route::get('/', function () {
    return redirect()->route('login');
});

// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    // Logout
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // ==========================================
    // PERMISSION: POS (Kasir & Admin)
    // ==========================================
    Route::middleware('permission:pos.session')->group(function () {
        // POS Kasir Sessions
        Route::get('/pos/session/open', [\App\Http\Controllers\CashierSessionController::class, 'create'])->name('pos.session.create');
        Route::post('/pos/session/open', [\App\Http\Controllers\CashierSessionController::class, 'store'])->name('pos.session.store');
        Route::get('/pos/session/close', [\App\Http\Controllers\CashierSessionController::class, 'edit'])->name('pos.session.edit');
        Route::post('/pos/session/close', [\App\Http\Controllers\CashierSessionController::class, 'update'])->name('pos.session.update');
    });

    // POS Kasir - Protected by cashier.session
    Route::middleware('permission:pos.transaction,pos.view')->group(function () {
        Route::middleware('cashier.session')->group(function () {
            Route::get('/pos', [POSController::class, 'index'])->name('pos.index');
            Route::post('/pos/checkout', [POSController::class, 'checkout'])->name('pos.checkout');
        });

        Route::get('/pos/receipt/{id}', [POSController::class, 'receipt'])->name('pos.receipt');
        Route::get('/pos/receipt/{id}/pdf', [POSController::class, 'receiptPdf'])->name('pos.receipt.pdf');
    });

    // Reports
    Route::middleware('permission:reports.view')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/sessions', [ReportController::class, 'sessions'])->name('reports.sessions');
        Route::get('/reports/sessions/{id}/detail', [ReportController::class, 'sessionDetail'])->name('reports.sessions.detail');
    });

    Route::middleware('permission:reports.export')->group(function () {
        Route::get('/reports/export/csv', [ReportController::class, 'exportCsv'])->name('reports.export.csv');
        Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
        Route::get('/reports/commission/print', [ReportController::class, 'exportCommission'])->name('reports.commission.print');
        Route::get('/reports/commission/export', [ReportController::class, 'exportCommissionExcel'])->name('reports.commission.export');

        // Birthday Export
        Route::get('/birthday-export', [BirthdayExportController::class, 'index'])->name('birthday.export.index');
        Route::get('/birthday-export/preview', [BirthdayExportController::class, 'preview'])->name('birthday.export.preview');
        Route::get('/birthday-export/download', [BirthdayExportController::class, 'export'])->name('birthday.export');
    });

    // ==========================================
    // PERMISSION: Master Data (Produk, Kategori, Pelanggan)
    // ==========================================
    Route::middleware('permission:products.view')->group(function () {
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    });
    Route::post('/products', [ProductController::class, 'store'])->name('products.store')->middleware('permission:products.create');
    Route::put('/products/{id}', [ProductController::class, 'update'])->name('products.update')->middleware('permission:products.edit');
    Route::delete('/products/{id}', [ProductController::class, 'destroy'])->name('products.destroy')->middleware('permission:products.delete');

    Route::middleware('permission:categories.view')->group(function () {
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    });
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store')->middleware('permission:categories.create');
    Route::put('/categories/{id}', [CategoryController::class, 'update'])->name('categories.update')->middleware('permission:categories.edit');
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->name('categories.destroy')->middleware('permission:categories.delete');

    Route::middleware('permission:customers.view')->group(function () {
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    });
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store')->middleware('permission:customers.create');
    Route::put('/customers/{id}', [CustomerController::class, 'update'])->name('customers.update')->middleware('permission:customers.edit');
    Route::delete('/customers/{id}', [CustomerController::class, 'destroy'])->name('customers.destroy')->middleware('permission:customers.delete');

    // Inventory Logs
    Route::middleware('permission:inventories.view')->group(function () {
        Route::get('/inventories', [InventoryController::class, 'index'])->name('inventories.index');
    });
    Route::post('/inventories', [InventoryController::class, 'store'])->name('inventories.store')->middleware('permission:inventories.create');

    // Promo CRUD
    Route::middleware('permission:promos.view')->group(function () {
        Route::get('/promos', [PromoController::class, 'index'])->name('promos.index');
    });
    Route::post('/promos', [PromoController::class, 'store'])->name('promos.store')->middleware('permission:promos.create');
    Route::put('/promos/{id}', [PromoController::class, 'update'])->name('promos.update')->middleware('permission:promos.edit');
    Route::delete('/promos/{id}', [PromoController::class, 'destroy'])->name('promos.destroy')->middleware('permission:promos.delete');

    // Package CRUD
    Route::middleware('permission:packages.view')->group(function () {
        Route::get('/packages', [PackageController::class, 'index'])->name('packages.index');
    });
    Route::get('/packages/create', [PackageController::class, 'create'])->name('packages.create')->middleware('permission:packages.create');
    Route::post('/packages', [PackageController::class, 'store'])->name('packages.store')->middleware('permission:packages.create');
    Route::middleware('permission:packages.edit')->group(function () {
        Route::get('/packages/{id}/edit', [PackageController::class, 'edit'])->name('packages.edit');
        Route::put('/packages/{id}', [PackageController::class, 'update'])->name('packages.update');
    });
    Route::delete('/packages/{id}', [PackageController::class, 'destroy'])->name('packages.destroy')->middleware('permission:packages.delete');

    // Therapist CRUD
    Route::middleware('permission:therapists.view')->group(function () {
        Route::get('/therapists', [TherapistController::class, 'index'])->name('therapists.index');
    });
    Route::post('/therapists', [TherapistController::class, 'store'])->name('therapists.store')->middleware('permission:therapists.create');
    Route::put('/therapists/{id}', [TherapistController::class, 'update'])->name('therapists.update')->middleware('permission:therapists.edit');
    Route::delete('/therapists/{id}', [TherapistController::class, 'destroy'])->name('therapists.destroy')->middleware('permission:therapists.delete');

    // Supply Chain - Supplier Management
    Route::middleware('permission:suppliers.view')->group(function () {
        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
    });
    Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store')->middleware('permission:suppliers.create');
    Route::put('/suppliers/{id}', [SupplierController::class, 'update'])->name('suppliers.update')->middleware('permission:suppliers.edit');
    Route::delete('/suppliers/{id}', [SupplierController::class, 'destroy'])->name('suppliers.destroy')->middleware('permission:suppliers.delete');

    // Supply Chain - Purchase Orders
    Route::middleware('permission:purchases.view')->group(function () {
        Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
        Route::get('/purchase-orders/{id}', [PurchaseOrderController::class, 'show'])->name('purchase-orders.show');
        Route::get('/purchase-orders/{id}/pdf', [PurchaseOrderController::class, 'printPdf'])->name('purchase-orders.pdf');
    });
    Route::get('/purchase-orders/create', [PurchaseOrderController::class, 'create'])->name('purchase-orders.create')->middleware('permission:purchases.create');
    Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])->name('purchase-orders.store')->middleware('permission:purchases.create');
    Route::middleware('permission:purchases.edit')->group(function () {
        Route::get('/purchase-orders/{id}/edit', [PurchaseOrderController::class, 'edit'])->name('purchase-orders.edit');
        Route::put('/purchase-orders/{id}', [PurchaseOrderController::class, 'update'])->name('purchase-orders.update');
        Route::post('/purchase-orders/{id}/place-order', [PurchaseOrderController::class, 'placeOrder'])->name('purchase-orders.place-order');
        Route::post('/purchase-orders/{id}/cancel', [PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');
    });
    Route::middleware('permission:purchases.receive')->group(function () {
        Route::get('/purchase-orders/{id}/receive', [PurchaseOrderController::class, 'receiveForm'])->name('purchase-orders.receive');
        Route::post('/purchase-orders/{id}/receive', [PurchaseOrderController::class, 'receiveStore'])->name('purchase-orders.receive.store');
    });
    Route::delete('/purchase-orders/{id}', [PurchaseOrderController::class, 'destroy'])->name('purchase-orders.destroy')->middleware('permission:purchases.delete');

    // ==========================================
    // PERMISSION: Admin Only (Management & Settings)
    // ==========================================
    Route::middleware('permission:inventories.approve')->group(function () {
        // Inventory Approval
        Route::post('/inventories/{id}/approve', [InventoryController::class, 'approve'])->name('inventories.approve');
        Route::post('/inventories/{id}/reject', [InventoryController::class, 'reject'])->name('inventories.reject');
    });

    // Staff Management
    Route::middleware('permission:users.view')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
    });
    Route::post('/users', [UserController::class, 'store'])->name('users.store')->middleware('permission:users.create');
    Route::put('/users/{id}', [UserController::class, 'update'])->name('users.update')->middleware('permission:users.edit');
    Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy')->middleware('permission:users.delete');

    // RBAC - Role & Permission Management
    Route::middleware('permission:roles.view,roles.manage')->group(function () {
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions.index');
    });
    Route::middleware('permission:roles.manage')->group(function () {
        Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::get('/roles/{id}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/roles/{id}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('/roles/{id}', [RoleController::class, 'destroy'])->name('roles.destroy');
    });

    // Settings
    Route::middleware('permission:settings.view,settings.edit')->group(function () {
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::get('/settings/printer', [SettingController::class, 'printer'])->name('settings.printer');
    });
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update')->middleware('permission:settings.edit');
    Route::put('/settings/printer', [SettingController::class, 'updatePrinter'])->name('settings.printer.update')->middleware('permission:settings.edit');
});
