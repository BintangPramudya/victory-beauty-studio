<!DOCTYPE html>
<html lang="id" data-theme="emerald">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $appClinicName = \App\Models\Setting::get('clinic_name', 'KLINIK KECANTIKAN');
        $appClinicLogo = \App\Models\Setting::get('clinic_logo', '');
        $appClinicLogoPath = $appClinicLogo ? public_path($appClinicLogo) : '';
        $appClinicLogoVersion = $appClinicLogoPath && file_exists($appClinicLogoPath) ? filemtime($appClinicLogoPath) : time();
    @endphp
    <title>@yield('title') - {{ $appClinicName }}</title>
    @if ($appClinicLogo)
        <link rel="icon" href="{{ asset($appClinicLogo) }}?v={{ $appClinicLogoVersion }}">
    @else
        @php
            $appClinicInitial = strtoupper(mb_substr(trim($appClinicName), 0, 1));
            $fallbackFavicon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="#10b981"/><text x="32" y="43" text-anchor="middle" font-family="Arial, sans-serif" font-size="34" font-weight="700" fill="#ffffff">' . e($appClinicInitial) . '</text></svg>';
        @endphp
        <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,{{ rawurlencode($fallbackFavicon) }}">
    @endif

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">

    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Tailwind CSS v4 & Alpine.js -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <!-- Alpine.js Collapse Plugin (Must be loaded before Alpine core) -->
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/collapse@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- simple-datatables -->
    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" type="text/css">
    <script src="https://cdn.jsdelivr.net/npm/simple-datatables@latest" type="text/javascript"></script>

    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background-color: #f8fafc;
            /* Slate 50 */
        }

        /* Custom scrollbar for premium feel */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }

        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        /* Ensure modals are always on top of the sidebar (z-40) and navbar (z-30) */
        .modal {
            z-index: 9999 !important;
        }

        /* Prevent background scrolling when a modal is open */
        html:has(.modal-open),
        body:has(.modal-open) {
            overflow: hidden !important;
            height: 100vh !important;
        }

        .sidebar-panel {
            transition: width 200ms ease-in-out;
        }

        /* Keep the notification panel centered on narrow screens. */
        @media (max-width: 1023px) {
            .notification-dropdown > .notification-panel {
                position: fixed !important;
                top: 4rem !important;
                left: 50% !important;
                right: auto !important;
                width: min(20rem, calc(100vw - 1rem)) !important;
                margin-top: 0.75rem !important;
                transform: translateX(-50%) !important;
            }
        }

        @media (min-width: 1024px) {
            .drawer.sidebar-is-collapsed .sidebar-panel {
                width: 5rem;
            }

            .drawer.sidebar-is-collapsed .sidebar-brand {
                justify-content: center;
                padding-inline: 0.75rem;
            }

            .drawer.sidebar-is-collapsed .sidebar-brand-logo {
                margin-right: 0;
            }

            .drawer.sidebar-is-collapsed .sidebar-brand-name,
            .drawer.sidebar-is-collapsed #sidebar-menu .menu-title,
            .drawer.sidebar-is-collapsed .sidebar-logout-label {
                display: none;
            }

            .drawer.sidebar-is-collapsed #sidebar-menu {
                padding-inline: 0.5rem;
                gap: 0.5rem;
            }

            .drawer.sidebar-is-collapsed #sidebar-menu > li:not(.menu-title) > a {
                justify-content: center;
                padding-inline: 0.75rem;
                min-height: 2.5rem;
                font-size: 0;
            }

            .drawer.sidebar-is-collapsed #sidebar-menu > li:not(.menu-title) > a i {
                margin-inline: 0;
                font-size: 1rem;
            }

            .drawer.sidebar-is-collapsed .logout-form .btn {
                justify-content: center;
                padding-inline: 0.5rem;
                font-size: 0;
            }

            .drawer.sidebar-is-collapsed .logout-form .btn i {
                margin-inline: 0;
                font-size: 1rem;
            }
        }
    </style>
    @yield('styles')
</head>

<body class="antialiased overflow-x-hidden">

    <div class="drawer lg:drawer-open" x-data="{ sidebarCollapsed: false }"
        x-init="sidebarCollapsed = localStorage.getItem('pos_sidebar_collapsed') === '1'"
        :class="sidebarCollapsed ? 'sidebar-is-collapsed' : ''">
        <input id="sidebar-drawer" type="checkbox" class="drawer-toggle" />

        <!-- Drawer Content (Navbar + Main Content) -->
        <div class="drawer-content flex flex-col bg-base-200 min-h-screen">

            <!-- Navbar -->
            <div class="navbar bg-base-100 shadow-sm sticky top-0 z-30">
                <div class="flex-none lg:hidden">
                    <label for="sidebar-drawer" aria-label="open sidebar" class="btn btn-square btn-ghost">
                        <i class="fa-solid fa-bars text-lg"></i>
                    </label>
                </div>
                <div class="hidden lg:flex flex-none">
                    <button type="button" class="btn btn-square btn-ghost" @click="sidebarCollapsed = !sidebarCollapsed; localStorage.setItem('pos_sidebar_collapsed', sidebarCollapsed ? '1' : '0')"
                        :aria-label="sidebarCollapsed ? 'Buka sidebar' : 'Kecilkan sidebar'"
                        :title="sidebarCollapsed ? 'Buka sidebar' : 'Kecilkan sidebar'">
                        <i class="fa-solid text-lg" :class="sidebarCollapsed ? 'fa-chevron-right' : 'fa-chevron-left'"></i>
                    </button>
                </div>
                <div class="flex-1 px-2 mx-2">
                    <h1 class="text-lg font-bold text-base-content">@yield('page_title', 'POS Klinik Kecantikan')</h1>
                </div>

                <div class="flex-none flex items-center space-x-4">
                    <!-- Date Time Quick View -->
                    <div class="hidden sm:flex flex-col items-end text-base-content/70">
                        <span class="text-xs font-semibold" x-data="{ date: '' }" x-init="setInterval(() => {
                            const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                            const now = new Date();
                            date = days[now.getDay()] + ', ' + now.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
                        }, 1000)"
                            x-text="date"></span>
                        <span class="text-sm font-bold text-base-content" x-data="{ time: '' }"
                            x-init="setInterval(() => {
                                const now = new Date();
                                time = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                            }, 1000)" x-text="time"></span>
                    </div>

                    <div class="divider divider-horizontal hidden sm:flex m-0 w-1"></div>

                    <!-- Notification Bell -->
                    @php
                        $lowStockProducts = \App\Models\Product::where('stock', '<=', 5)->where('type', 'product')->get();
                        $lowStockCount = $lowStockProducts->count();
                    @endphp
                    <div class="dropdown dropdown-end notification-dropdown">
                        <div tabindex="0" role="button" class="btn btn-ghost btn-circle">
                            <div class="indicator">
                                <i class="fa-solid fa-bell text-xl"></i>
                                @if($lowStockCount > 0)
                                    <span class="badge badge-error badge-sm indicator-item animate-pulse">{{ $lowStockCount }}</span>
                                @endif
                            </div>
                        </div>
                        <div tabindex="0" class="notification-panel mt-3 z-[1] card card-compact dropdown-content w-80 bg-base-100 shadow border border-base-200">
                            <div class="card-body p-4">
                                <h3 class="font-extrabold text-base border-b border-base-200 pb-2">Notifikasi</h3>
                                @if($lowStockCount > 0)
                                    <span class="text-error font-semibold text-sm flex items-center gap-1 mt-1">
                                        <i class="fa-solid fa-triangle-exclamation"></i> {{ $lowStockCount }} Produk butuh restock!
                                    </span>
                                    <ul class="menu p-0 mt-2 max-h-60 overflow-y-auto block">
                                        @foreach($lowStockProducts as $product)
                                        <li class="border-b border-base-200 last:border-0 hover:bg-base-200 rounded-lg transition-colors">
                                            <a href="{{ route('purchase-orders.create', ['auto_fill' => 'single', 'product_id' => $product->id]) }}" class="flex justify-between items-center py-2 px-2" title="Buat PO khusus untuk produk ini">
                                                <div class="flex flex-col overflow-hidden">
                                                    <span class="font-bold text-sm truncate">{{ $product->name }}</span>
                                                    <span class="text-[10px] opacity-70 font-mono">SKU: {{ $product->sku }}</span>
                                                </div>
                                                <div class="badge badge-error badge-sm font-bold min-w-[30px]">{{ $product->stock }}</div>
                                            </a>
                                        </li>
                                        @endforeach
                                    </ul>
                                    @if (Auth::user()->hasPermission('purchases.create'))
                                        <div class="card-actions mt-3">
                                            <a href="{{ route('purchase-orders.create', ['auto_fill' => 'low_stock']) }}" class="btn btn-error btn-sm btn-block text-error-content shadow-sm">
                                                <i class="fa-solid fa-cart-plus"></i> Buat PO Restock
                                            </a>
                                        </div>
                                    @endif
                                @else
                                    <div class="flex flex-col items-center justify-center py-6 text-base-content/50">
                                        <i class="fa-regular fa-circle-check text-4xl mb-2 text-success"></i>
                                        <span class="text-sm font-medium">Stok produk aman.</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- User Dropdown -->
                    <div class="dropdown dropdown-end">
                        <div tabindex="0" role="button" class="btn btn-ghost rounded-full">
                            <div class="flex items-center space-x-2 text-right">
                                <span
                                    class="text-sm font-semibold hidden md:block">{{ Auth::user()->name ?? 'User POS' }}</span>
                                <div
                                    class="badge badge-primary badge-outline text-xs hidden md:inline-flex uppercase font-bold">
                                    {{ Auth::user()->displayRole() }}</div>
                                <div class="avatar placeholder">
                                    <div
                                        class="bg-primary text-primary-content rounded-full w-8 h-8 flex items-center justify-center">
                                        <span class="text-sm font-bold leading-none">
                                            {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <ul tabindex="0"
                            class="menu dropdown-content z-[1] p-2 shadow bg-base-100 rounded-box w-52 mt-4">
                            <li class="menu-title">
                                <span>{{ Auth::user()->name ?? 'User POS' }}</span>
                            </li>
                            <li>
                                <a href="{{ route('profile.index') }}" class="flex items-center gap-2">
                                    <i class="fa-solid fa-user-pen"></i> Profil Saya
                                </a>
                            </li>
                            <li>
                                <form action="{{ route('logout') }}" method="POST" class="w-full">
                                    @csrf
                                    <button type="submit"
                                        class="flex w-full items-center gap-2 px-3 py-2 text-left text-error">
                                        <i class="fa-solid fa-arrow-right-from-bracket"></i>
                                        <span>Keluar</span>
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Page Content -->
            <main class="flex-1 p-6">
                <!-- Notifications alert -->
                @if (session('success'))
                    <script>
                        Swal.fire({
                            title: 'Berhasil!',
                            text: "{{ session('success') }}",
                            icon: 'success',
                            confirmButtonColor: '#10b981',
                            timer: 3000,
                            timerProgressBar: true
                        });
                    </script>
                @endif
                @if (session('error'))
                    <script>
                        Swal.fire({
                            title: 'Gagal!',
                            text: "{{ session('error') }}",
                            icon: 'error',
                            confirmButtonColor: '#ef4444',
                            timer: 3000,
                            timerProgressBar: true
                        });
                    </script>
                @endif
                @if ($errors->any())
                    <script>
                        Swal.fire({
                            title: 'Validasi Gagal!',
                            html: '{!! implode('<br>', $errors->all()) !!}',
                            icon: 'error',
                            confirmButtonColor: '#ef4444'
                        });
                    </script>
                @endif

                @yield('content')
            </main>
        </div>

        @php
            $activeClass = 'bg-primary/10 text-primary border-l-4 border-primary font-semibold';
            $inactiveClass =
                'border-l-4 border-transparent hover:bg-base-200 hover:text-primary transition-all duration-200';
        @endphp

        <!-- Sidebar Drawer Side -->
        <div class="drawer-side z-40">
            <label for="sidebar-drawer" aria-label="close sidebar" class="drawer-overlay"></label>

            <div class="sidebar-panel w-72 h-dvh max-h-dvh bg-base-100 text-base-content border-r border-base-200 flex flex-col">

                <!-- Brand Header -->
                @php
                    $sidebarLogo = \App\Models\Setting::get('clinic_logo', '');
                    $sidebarClinicName = \App\Models\Setting::get('clinic_name', 'KLINIK KECANTIKAN');
                @endphp
                <div class="sidebar-brand flex-none flex items-center h-16 px-6 bg-primary/10 border-b border-base-200">
                    @if($sidebarLogo)
                        <img src="{{ asset($sidebarLogo) }}" alt="Logo"
                            class="sidebar-brand-logo w-8 h-8 rounded-lg object-cover shadow-lg shadow-primary/30 mr-3">
                    @else
                        <span
                            class="sidebar-brand-logo flex items-center justify-center w-8 h-8 rounded-lg bg-primary text-primary-content font-bold shadow-lg shadow-primary/30 mr-3">
                            <i class="fa-solid fa-spa text-sm"></i>
                        </span>
                    @endif
                    <span class="sidebar-brand-name text-sm font-bold leading-tight text-base-content truncate">
                        {{ $sidebarClinicName }}
                    </span>
                </div>

                <!-- Menu Items -->
                <ul id="sidebar-menu" class="menu min-h-0 overflow-y-auto p-4 w-full flex-1 gap-1">

                    <li class="menu-title mt-0">
                        <span>Menu Utama</span>
                    </li>

                    <li>
                        <a href="{{ route('dashboard') }}"
                            class="rounded-r-xl {{ Request::is('dashboard*') ? $activeClass : $inactiveClass }}">
                            <i class="fa-solid fa-chart-pie w-5"></i>
                            Dashboard
                        </a>
                    </li>

                    @if (Auth::user()->hasAnyPermission(['pos.view', 'pos.transaction']))
                        <li>
                            <a href="{{ route('pos.index') }}"
                                class="rounded-r-xl {{ Request::is('pos*') ? $activeClass : $inactiveClass }}">
                                <i class="fa-solid fa-cart-shopping w-5"></i>
                                POS Kasir
                            </a>
                        </li>
                    @endif

                    @if (Auth::user()->hasAnyPermission(['products.view', 'categories.view', 'customers.view', 'packages.view', 'promos.view', 'therapists.view']))
                        <li class="menu-title mt-4">
                            <span>Master Data</span>
                        </li>

                        @if (Auth::user()->hasPermission('products.view'))
                        <li>
                            <a href="{{ route('products.index') }}"
                                class="rounded-r-xl {{ Request::is('products*') ? $activeClass : $inactiveClass }}">
                                <i class="fa-solid fa-box-archive w-5"></i>
                                Produk Barang
                            </a>
                        </li>
                        @endif

                        @if (Auth::user()->hasPermission('categories.view'))
                        <li>
                            <a href="{{ route('categories.index') }}"
                                class="rounded-r-xl {{ Request::is('categories*') ? $activeClass : $inactiveClass }}">
                                <i class="fa-solid fa-tags w-5"></i>
                                Kategori
                            </a>
                        </li>
                        @endif

                        @if (Auth::user()->hasPermission('packages.view'))
                            <li>
                                <a href="{{ route('packages.index') }}"
                                    class="rounded-r-xl {{ Request::is('packages*') ? $activeClass : $inactiveClass }}">
                                    <i class="fa-solid fa-boxes-packing w-5"></i>
                                    Paket Bundling
                                </a>
                            </li>
                        @endif

                        @if (Auth::user()->hasPermission('promos.view'))
                            <li>
                                <a href="{{ route('promos.index') }}"
                                    class="rounded-r-xl {{ Request::is('promos*') ? $activeClass : $inactiveClass }}">
                                    <i class="fa-solid fa-bullhorn w-5"></i>
                                    Promo & Diskon
                                </a>
                            </li>
                        @endif

                        @if (Auth::user()->hasPermission('therapists.view'))
                            <li>
                                <a href="{{ route('therapists.index') }}"
                                    class="rounded-r-xl {{ Request::is('therapists*') ? $activeClass : $inactiveClass }}">
                                    <i class="fa-solid fa-user-nurse w-5"></i>
                                    Terapis
                                </a>
                            </li>
                        @endif

                        @if (Auth::user()->hasPermission('customers.view'))
                        <li>
                            <a href="{{ route('customers.index') }}"
                                class="rounded-r-xl {{ Request::is('customers*') ? $activeClass : $inactiveClass }}">
                                <i class="fa-solid fa-users w-5"></i>
                                Pelanggan
                            </a>
                        </li>
                        @endif
                    @endif

                    @if (Auth::user()->hasAnyPermission(['suppliers.view', 'purchases.view']))
                        <li class="menu-title mt-4">
                            <span>Supply Chain</span>
                        </li>
                        @if (Auth::user()->hasPermission('suppliers.view'))
                        <li>
                            <a href="{{ route('suppliers.index') }}"
                                class="rounded-r-xl {{ Request::is('suppliers*') ? $activeClass : $inactiveClass }}">
                                <i class="fa-solid fa-truck w-5"></i>
                                Supplier
                            </a>
                        </li>
                        @endif
                        @if (Auth::user()->hasPermission('purchases.view'))
                        <li>
                            <a href="{{ route('purchase-orders.index') }}"
                                class="rounded-r-xl {{ Request::is('purchase-orders*') ? $activeClass : $inactiveClass }}">
                                <i class="fa-solid fa-file-invoice w-5"></i>
                                Purchase Orders
                            </a>
                        </li>
                        @endif
                    @endif

                    @if (Auth::user()->hasPermission('inventories.view'))
                        <li class="menu-title mt-4">
                            <span>Inventori</span>
                        </li>
                    @endif

                    @if (Auth::user()->hasPermission('inventories.view'))
                        <li>
                            <a href="{{ route('inventories.index') }}"
                                class="rounded-r-xl {{ Request::is('inventories*') ? $activeClass : $inactiveClass }}">
                                <i class="fa-solid fa-warehouse w-5"></i>
                                Stok Log
                            </a>
                        </li>
                    @endif

                    @if (Auth::user()->hasPermission('reports.view'))
                        <li class="menu-title mt-4">
                            <span>Laporan</span>
                        </li>

                        <li>
                            <a href="{{ route('reports.index') }}"
                                class="rounded-r-xl {{ Request::is('reports') || Request::is('reports/export*') ? $activeClass : $inactiveClass }}">
                                <i class="fa-solid fa-file-invoice-dollar w-5"></i>
                                Laporan Keuangan
                            </a>
                        </li>

                        <li>
                            <a href="{{ route('reports.sessions') }}"
                                class="rounded-r-xl {{ Request::is('reports/sessions') ? $activeClass : $inactiveClass }}">
                                <i class="fa-solid fa-cash-register w-5"></i>
                                Laporan Sesi Kasir
                            </a>
                        </li>

                        <li>
                            <a href="{{ route('birthday.export.index') }}"
                                class="rounded-r-xl {{ Request::is('birthday-export*') ? $activeClass : $inactiveClass }}">
                                <i class="fa-solid fa-cake-candles w-5"></i>
                                Export Ulang Tahun
                            </a>
                        </li>
                    @endif

                    @if (Auth::user()->hasAnyPermission(['users.view', 'roles.view', 'roles.manage']))
                        <li class="menu-title mt-4">
                            <span>Pengguna & Akses</span>
                        </li>

                        @if (Auth::user()->hasPermission('users.view'))
                        <li>
                            <a href="{{ route('users.index') }}"
                                class="rounded-r-xl {{ Request::is('users*') ? $activeClass : $inactiveClass }}">
                                <i class="fa-solid fa-user-gear w-5"></i>
                                Kelola Staf
                            </a>
                        </li>
                        @endif

                        @if (Auth::user()->hasAnyPermission(['roles.view', 'roles.manage']))
                        <li>
                            <a href="{{ route('roles.index') }}"
                                class="rounded-r-xl {{ Request::is('roles*') || Request::is('permissions*') ? $activeClass : $inactiveClass }}">
                                <i class="fa-solid fa-shield-halved w-5"></i>
                                Role & Hak Akses
                            </a>
                        </li>
                        @endif

                    @endif

                    @if (Auth::user()->hasAnyPermission(['settings.view', 'settings.edit']))
                        <li class="menu-title mt-4">
                            <span>Sistem</span>
                        </li>

                        <li>
                            <a href="{{ route('settings.index') }}"
                                class="rounded-r-xl {{ Request::is('settings') ? $activeClass : $inactiveClass }}">
                                <i class="fa-solid fa-gear w-5"></i>
                                Pengaturan Struk
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('settings.printer') }}"
                                class="rounded-r-xl {{ Request::is('settings/printer') ? $activeClass : $inactiveClass }}">
                                <i class="fa-solid fa-print w-5"></i>
                                Pengaturan Printer
                            </a>
                        </li>
                    @endif

                </ul>

                <!-- Footer Sidebar -->
                <div class="flex-none p-4 border-t border-base-200">
                    <form action="{{ route('logout') }}" method="POST" class="logout-form">
                        @csrf
                        <button type="submit" class="btn btn-error btn-outline w-full gap-2">
                            <i class="fa-solid fa-arrow-right-from-bracket"></i>
                            <span class="sidebar-logout-label">Keluar</span>
                        </button>
                    </form>
                </div>

            </div>
        </div>
    </div>

    <!-- Teleported modals (outside .drawer to avoid fixed-in-grid clipping) -->
    @stack('modals')

    <!-- Scripts section -->
    @if (Auth::check())
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const logoutForms = document.querySelectorAll('.logout-form');
                logoutForms.forEach(form => {
                    form.addEventListener('submit', function(e) {
                        @if (!Auth::user()->isAdmin() &&
                                \App\Models\CashierSession::where('user_id', auth()->id())->where('status', 'open')->exists())
                            e.preventDefault();
                            Swal.fire({
                                title: 'Kasir Belum Ditutup!',
                                text: 'Anda masih memiliki sesi kasir yang aktif. Harap tutup kasir terlebih dahulu sebelum keluar.',
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonColor: '#10b981',
                                cancelButtonColor: '#ef4444',
                                confirmButtonText: '<i class="fa-solid fa-lock"></i> Tutup Kasir',
                                cancelButtonText: 'Batal'
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    window.location.href = "{{ route('pos.session.edit') }}";
                                }
                            });
                        @endif
                    });
                });
            });
        </script>
    @endif

    <script>
        // Global numeric-only input behavior to block typing letters
        document.addEventListener('keydown', function(e) {
            const target = e.target;
            if (target && target.tagName === 'INPUT') {
                const isNumberType = target.type === 'number';
                const isNumericMode = target.getAttribute('inputmode') === 'numeric';
                const isNumberOnly = target.classList.contains('number-only') || target.hasAttribute(
                    'data-number-only');

                if (isNumberType || isNumericMode || isNumberOnly) {
                    // Allowed keys: backspace, delete, tab, escape, enter, arrow keys, home, end
                    const allowedKeys = [
                        'Backspace', 'Delete', 'Tab', 'Escape', 'Enter', 'Home', 'End',
                        'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'
                    ];

                    // Allow Ctrl+A, Ctrl+C, Ctrl+V, Ctrl+X, Ctrl+Z
                    const isShortcut = (e.ctrlKey || e.metaKey) && ['a', 'c', 'v', 'x', 'z'].includes(e.key
                        .toLowerCase());

                    if (allowedKeys.includes(e.key) || isShortcut) {
                        return;
                    }

                    // Prevent any character that is not a digit (0-9)
                    if (!/^[0-9]$/.test(e.key)) {
                        e.preventDefault();
                    }
                }
            }
        });
    </script>

    <script>
        // Prevent browser back button after logout
        (function() {
            @if (Auth::check())
                sessionStorage.setItem('auth_page', '1');
                history.replaceState(null, '', location.href);
                history.pushState(null, '', location.href);

                window.addEventListener('popstate', function(e) {
                    if (!sessionStorage.getItem('auth_page')) {
                        window.location.href = "{{ route('login') }}";
                    } else {
                        history.pushState(null, '', location.href);
                    }
                });
            @else
                sessionStorage.removeItem('auth_page');
                history.replaceState(null, '', location.href);
                history.pushState(null, '', location.href);

                window.addEventListener('popstate', function(e) {
                    window.location.href = "{{ route('login') }}";
                });

                window.addEventListener('pageshow', function(e) {
                    if (e.persisted) {
                        window.location.reload();
                    }
                });
            @endif
        })();
    </script>

    <script>
        // Keep the sidebar position when navigating between menu pages.
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarMenu = document.getElementById('sidebar-menu');
            if (!sidebarMenu) return;

            const storageKey = 'pos_sidebar_scroll_top';

            const restoreSidebarPosition = () => {
                try {
                    const savedPosition = parseInt(sessionStorage.getItem(storageKey) || '0', 10);
                    if (!Number.isNaN(savedPosition)) {
                        sidebarMenu.scrollTop = savedPosition;
                    }
                } catch (e) {}
            };

            const saveSidebarPosition = () => {
                try {
                    sessionStorage.setItem(storageKey, String(sidebarMenu.scrollTop));
                } catch (e) {}
            };

            restoreSidebarPosition();
            requestAnimationFrame(restoreSidebarPosition);
            setTimeout(restoreSidebarPosition, 100);

            sidebarMenu.addEventListener('scroll', saveSidebarPosition, { passive: true });
            sidebarMenu.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', saveSidebarPosition);
            });
        });
    </script>

    @yield('scripts')
</body>

</html>
