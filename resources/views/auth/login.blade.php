<!DOCTYPE html>
<html lang="id" data-theme="emerald">

@php
    $loginLogo = \App\Models\Setting::get('clinic_logo', '');
    $loginClinicName = \App\Models\Setting::get('clinic_name', 'KLINIK KECANTIKAN');
    $loginLogoPath = $loginLogo ? public_path($loginLogo) : public_path('images/logo.png');
    $loginLogoUrl = $loginLogo ? asset($loginLogo) : asset('images/logo.png');
    $loginLogoVersion = file_exists($loginLogoPath) ? filemtime($loginLogoPath) : time();
@endphp

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Halaman masuk sistem POS Klinik Kecantikan.">
    <title>Masuk - {{ $loginClinicName }}</title>
    <link rel="icon" href="{{ $loginLogoUrl }}?v={{ $loginLogoVersion }}">
    <meta name="theme-color" content="#10b981">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        [x-cloak] {
            display: none !important;
        }

        input:-webkit-autofill,
        input:-webkit-autofill:hover,
        input:-webkit-autofill:focus {
            -webkit-box-shadow: 0 0 0 1000px rgba(255, 255, 255, 0.95) inset;
            transition: background-color 9999s ease-in-out 0s;
        }

        .login-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #f0fdf4;
            padding: 1rem;
        }

        .login-card {
            display: flex;
            width: 100%;
            max-width: 820px;
            min-height: 460px;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 25px 60px -12px rgba(0, 0, 0, 0.12), 0 8px 20px -8px rgba(0, 0, 0, 0.06);
            background: #fff;
        }

        .login-left {
            width: 38%;
            background: #10b981;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2.5rem 2rem;
            text-align: center;
        }

        .login-left .avatar-ring {
            width: 110px;
            height: 110px;
            border-radius: 50%;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
        }

        .login-left .avatar-ring img {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            object-fit: cover;
            background: #fff;
        }



        .login-left .brand-name {
            font-size: 0.95rem;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            margin-bottom: 0.5rem;
        }

        .login-left .brand-desc {
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.8);
            line-height: 1.5;
            max-width: 220px;
        }

        .login-right {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 3rem 3rem 2.5rem;
        }

        .login-right .heading {
            text-align: center;
            margin-bottom: 2rem;
        }

        .login-right .heading h1 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 0.35rem;
        }

        .login-right .heading p {
            font-size: 0.85rem;
            color: #94a3b8;
        }

        .login-right .field-label {
            display: block;
            font-size: 0.8rem;
            font-weight: 600;
            color: #475569;
            margin-bottom: 0.4rem;
        }

        .login-right input[type="email"],
        .login-right input[type="password"],
        .login-right input[type="text"] {
            width: 100%;
            padding: 0.65rem 0.85rem;
            border: 1.5px solid #e2e8f0;
            border-radius: 0.5rem;
            font-size: 0.875rem;
            color: #1e293b;
            background: #fff;
            outline: none;
            transition: border-color 0.2s;
        }

        .login-right input[type="email"]:focus,
        .login-right input[type="password"]:focus,
        .login-right input[type="text"]:focus {
            border-color: #10b981;
        }

        .login-right .input-error {
            border-color: #ef4444 !important;
        }

        .login-right .field-group {
            margin-bottom: 1rem;
        }

        .login-right .password-wrapper {
            position: relative;
        }

        .login-right .password-wrapper input {
            padding-right: 2.5rem;
        }

        .login-right .toggle-password {
            position: absolute;
            right: 0.65rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 0.25rem;
            font-size: 0.85rem;
            transition: color 0.2s;
        }

        .login-right .toggle-password:hover {
            color: #10b981;
        }

        .login-right .error-text {
            font-size: 0.72rem;
            color: #ef4444;
            margin-top: 0.3rem;
        }

        .login-right .forgot-link {
            display: block;
            text-align: right;
            margin-top: 0.3rem;
            font-size: 0.78rem;
            color: #10b981;
            text-decoration: none;
            font-weight: 500;
            cursor: pointer;
        }

        .login-right .forgot-link:hover {
            text-decoration: underline;
        }

        .login-right .btn-signin {
            width: 100%;
            padding: 0.7rem;
            border: none;
            border-radius: 0.5rem;
            background: #10b981;
            color: #fff;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 0.75rem;
            transition: background 0.2s;
        }

        .login-right .btn-signin:hover {
            background: #059669;
        }

        .login-right .btn-signin:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        .login-card-footer {
            text-align: center;
            margin-top: 1rem;
            font-size: 0.72rem;
            color: #94a3b8;
        }

        @media (prefers-reduced-motion: no-preference) {
            .card-enter {
                animation: card-enter 0.6s cubic-bezier(0.16, 1, 0.3, 1) both;
            }

            @keyframes card-enter {
                from {
                    opacity: 0;
                    transform: translateY(16px) scale(0.98);
                }

                to {
                    opacity: 1;
                    transform: translateY(0) scale(1);
                }
            }

            .fade-in {
                animation: fade-in 0.4s ease-out both;
            }

            @keyframes fade-in {
                from {
                    opacity: 0;
                    transform: translateY(8px);
                }

                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
        }

        @keyframes shake {

            0%,
            100% {
                transform: translateX(0);
            }

            10%,
            30%,
            50%,
            70%,
            90% {
                transform: translateX(-4px);
            }

            20%,
            40%,
            60%,
            80% {
                transform: translateX(4px);
            }
        }

        .shake {
            animation: shake 0.4s ease-in-out;
        }

        .demo-divider {
            display: flex;
            align-items: center;
            margin: 1.25rem 0 1rem;
            gap: 0.75rem;
        }

        .demo-divider::before,
        .demo-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e2e8f0;
        }

        .demo-divider span {
            font-size: 0.68rem;
            color: #94a3b8;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            white-space: nowrap;
        }

        .demo-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 0.5rem;
        }

        .demo-btn {
            padding: 0.5rem;
            border: 1.5px solid #e2e8f0;
            border-radius: 0.45rem;
            background: #fff;
            color: #475569;
            font-size: 0.72rem;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            transition: all 0.2s;
        }

        .demo-btn:hover {
            border-color: #10b981;
            color: #10b981;
        }

        .demo-btn.active {
            background: #10b981;
            border-color: #10b981;
            color: #fff;
        }

        .demo-btn i {
            font-size: 0.7rem;
        }

        .demo-hint {
            text-align: center;
            font-size: 0.68rem;
            color: #94a3b8;
            margin-top: 0.5rem;
        }

        @media (max-width: 700px) {
            .login-card {
                flex-direction: column;
                max-width: 420px;
            }

            .login-left {
                width: 100%;
                padding: 2rem 2rem 1.5rem;
            }

            .login-right {
                padding: 2rem 1.75rem 2rem;
            }
        }
    </style>
</head>

<body>

    <main class="login-page" x-data="{
        email: '',
        password: '',
        showPassword: false,
        submitting: false,
        filled: '',
        errors: {},
        shaking: false,
        validate() {
            this.errors = {};
            if (!this.email) {
                this.errors.email = 'Email wajib diisi.';
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.email)) {
                this.errors.email = 'Format email tidak valid.';
            }
            if (!this.password) {
                this.errors.password = 'Kata sandi wajib diisi.';
            }
            if (Object.keys(this.errors).length > 0) {
                this.shaking = true;
                setTimeout(() => { this.shaking = false; }, 400);
            }
            return Object.keys(this.errors).length === 0;
        },
        setCreds(role) {
            if (role === 'admin') {
                this.email = 'admin@klinik.com';
                this.password = 'password';
            } else if (role === 'cashier') {
                this.email = 'kasir@klinik.com';
                this.password = 'password';
            } else if (role === 'stok') {
                this.email = 'stok@klinik.com';
                this.password = 'password';
            }
            this.errors = {};
            this.filled = role;
            setTimeout(() => { this.filled = ''; }, 2200);
        }
    }">

        <div class="card-enter" :class="shaking && 'shake'" style="width:100%;max-width:820px;">

            <div class="login-card">

                <!-- Left Panel - Branding -->
                <div class="login-left">
                    <div class="avatar-ring">
                        @if ($loginLogo)
                            <img src="{{ asset($loginLogo) }}" alt="{{ $loginClinicName }}">
                        @else
                            <img src="{{ asset('images/logo.png') }}" alt="{{ $loginClinicName }}">
                        @endif
                    </div>

                    <div class="brand-name">{{ strtoupper($loginClinicName) }}</div>
                    <div class="brand-desc">Sistem Point of Sale dan Supply Chain untuk manajemen klinik kecantikan yang
                        terintegrasi dan mudah dioperasikan.</div>
                </div>

                <!-- Right Panel - Login Form -->
                <div class="login-right">

                    <div class="heading fade-in">
                        <h1>Selamat Datang</h1>
                        <p>Silakan masuk ke akun Anda</p>
                    </div>

                    <!-- Alert Notifications -->
                    @if (session('success'))
                        <div class="fade-in"
                            style="padding: 0.6rem 0.85rem; border-radius: 0.5rem; background: #ecfdf5; color: #065f46; font-size: 0.8rem; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fa-solid fa-circle-check"></i>
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="fade-in"
                            style="padding: 0.6rem 0.85rem; border-radius: 0.5rem; background: #fef2f2; color: #991b1b; font-size: 0.8rem; margin-bottom: 1rem;">
                            <div style="display: flex; align-items: flex-start; gap: 0.5rem;">
                                <i class="fa-solid fa-triangle-exclamation" style="margin-top: 2px;"></i>
                                <div>
                                    <span style="font-weight: 600;">Tidak dapat masuk</span>
                                    @foreach ($errors->all() as $error)
                                        <p style="font-size: 0.72rem; margin-top: 2px;">{{ $error }}</p>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Login Form -->
                    <form action="{{ route('login.post') }}" method="POST" class="fade-in"
                        style="animation-delay: 60ms"
                        @submit="if (validate()) { submitting = true } else { $event.preventDefault() }" novalidate>
                        @csrf

                        <!-- Email -->
                        <div class="field-group">
                            <label for="email" class="field-label">Email</label>
                            <input type="email" id="email" name="email" x-model="email" required
                                autocomplete="email" autofocus autocapitalize="none" autocorrect="off"
                                spellcheck="false" @input="errors.email = ''" :class="errors.email && 'input-error'"
                                placeholder="nama@email.com">
                            <div class="error-text" x-show="errors.email" x-cloak x-text="errors.email"></div>
                        </div>

                        <!-- Password -->
                        <div class="field-group">
                            <label for="password" class="field-label">Password</label>
                            <div class="password-wrapper">
                                <input :type="showPassword ? 'text' : 'password'" id="password" name="password"
                                    x-model="password" required autocomplete="current-password"
                                    @input="errors.password = ''" :class="errors.password && 'input-error'"
                                    placeholder="&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;">
                                <button type="button" @click="showPassword = !showPassword" class="toggle-password"
                                    :title="showPassword ? 'Sembunyikan' : 'Tampilkan'">
                                    <i class="fa-solid" :class="showPassword ? 'fa-eye-slash' : 'fa-eye'"></i>
                                </button>
                            </div>
                            <button type="button" class="forgot-link"
                                onclick="Swal.fire({ title: 'Lupa Password?', text: 'Harap hubungi Admin untuk mereset kata sandi Anda.', icon: 'info', confirmButtonText: 'Mengerti', confirmButtonColor: '#10b981' })">
                                Lupa password?
                            </button>
                            <div class="error-text" x-show="errors.password" x-cloak x-text="errors.password"></div>
                        </div>

                        <!-- Submit -->
                        <button type="submit" class="btn-signin" x-bind:disabled="submitting">
                            <span x-show="!submitting" x-cloak>Masuk</span>
                            <span x-show="submitting" x-cloak
                                style="display:flex;align-items:center;justify-content:center;gap:0.5rem;">
                                <span class="loading loading-spinner loading-sm"></span> Memproses...
                            </span>
                        </button>
                    </form>

                    <!-- Quick Login by Role -->
                    <div class="demo-divider fade-in" style="animation-delay: 120ms;">
                        <span>Akun Demo</span>
                    </div>

                    <div class="demo-grid fade-in" style="animation-delay: 160ms;">
                        <button type="button" @click="setCreds('admin')" class="demo-btn"
                            :class="filled === 'admin' && 'active'">
                            <i class="fa-solid fa-user-shield"></i> Admin
                        </button>
                        <button type="button" @click="setCreds('cashier')" class="demo-btn"
                            :class="filled === 'cashier' && 'active'">
                            <i class="fa-solid fa-cash-register"></i> Kasir
                        </button>
                        <button type="button" @click="setCreds('stok')" class="demo-btn"
                            :class="filled === 'stok' && 'active'">
                            <i class="fa-solid fa-boxes-stacked"></i> Stok
                        </button>
                    </div>

                    <p class="demo-hint fade-in" style="animation-delay: 200ms;">
                        Klik role untuk mengisi email dan password secara otomatis.
                    </p>

                </div>

            </div>

            <p class="login-card-footer fade-in" style="animation-delay: 240ms;">
                &copy; {{ date('Y') }} {{ strtoupper($loginClinicName) }} &middot; Point of Sale & Supply Chain
            </p>

        </div>

    </main>

    <script>
        sessionStorage.removeItem('auth_page');
        history.replaceState(null, '', location.href);
        history.pushState(null, '', location.href);

        window.addEventListener('popstate', function () {
            window.location.href = "{{ route('login') }}";
        });

        window.addEventListener('pageshow', function (e) {
            if (e.persisted) {
                window.location.reload();
            }
        });
    </script>
</body>

</html>
