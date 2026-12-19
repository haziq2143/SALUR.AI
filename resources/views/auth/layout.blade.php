<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') | SALUR.AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            background: #F7F4ED;
            color: #111816;
            font-family: var(--font-sans);
            overflow-x: clip;
        }
        .auth-grain {
            background-image: radial-gradient(rgba(17, 24, 22, .045) .5px, transparent .5px);
            background-size: 10px 10px;
        }
        .auth-shell {
            border: 1px solid rgba(17, 24, 22, .08);
            box-shadow: 0 24px 64px -28px rgba(15, 76, 69, .30);
        }
        .salur-auth-header {
            padding-top: calc(1.5rem + var(--salur-safe-top));
        }
        .salur-auth-footer {
            padding-bottom: calc(1.5rem + var(--salur-safe-bottom));
        }
        .auth-visual {
            background:
                radial-gradient(circle at 18% 18%, rgba(27, 122, 110, 0.30) 0%, transparent 48%),
                radial-gradient(circle at 86% 78%, rgba(194, 65, 12, 0.16) 0%, transparent 45%),
                linear-gradient(165deg, #071F1C 0%, #0A2A25 62%, #08241F 100%);
        }
        .auth-input {
            width: 100%;
            min-height: 46px;
            border-radius: 8px;
            border: 1px solid #C9D2CF;
            background: #FFFFFF;
            color: #111816;
            padding: 0.65rem 0.9rem;
            font-size: 0.9rem;
            transition: border-color .18s ease, box-shadow .18s ease;
        }
        .auth-input:focus {
            outline: none;
            border-color: #0F4C45;
            box-shadow: 0 0 0 3px rgba(15, 76, 69, 0.14);
        }
        .auth-input.has-error {
            border-color: #DC2626;
        }
        .auth-input.has-error:focus {
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.14);
        }
        .auth-role-card {
            border: 1px solid #E2E7E5;
            background: #FFFFFF;
            border-radius: 12px;
            padding: 0.65rem 0.75rem;
            cursor: pointer;
            transition: border-color .18s ease, background-color .18s ease, box-shadow .18s ease;
        }
        .auth-role-card:has(input:checked) {
            border-color: #0F4C45;
            background: #ECF6F4;
            box-shadow: 0 0 0 3px rgba(15, 76, 69, 0.10);
        }
        @keyframes wheelSpin {
            from { transform: rotate3d(0, 0, 1, 0deg); }
            to { transform: rotate3d(0, 0, 1, 360deg); }
        }
        .auth-truck-wrap {
            position: relative;
            width: 210px;
            aspect-ratio: 520 / 240;
        }
        .auth-truck-wheel {
            position: absolute;
            top: 66.25%;
            width: 13.846%;
            height: 30%;
            transform-origin: center center;
            animation: wheelSpin 8s linear infinite;
        }
        .auth-truck-wheel.rear { left: 11.346%; }
        .auth-truck-wheel.front { left: 69.038%; }
        @media (prefers-reduced-motion: reduce) {
            .auth-truck-wheel { animation: none !important; }
        }
    </style>
</head>
<body class="min-h-screen flex flex-col">
    <div class="pointer-events-none fixed inset-0 auth-grain opacity-25"></div>

    {{-- Top Minimal Header --}}
    <header class="salur-auth-header relative z-10 mx-auto flex w-full max-w-[1160px] items-center justify-between px-5 sm:px-8 pb-4">
        <a href="{{ route('home') }}" class="inline-flex items-center" aria-label="SALUR.AI, kembali ke beranda">
            <x-brand-logo size="lg" :show-subtitle="false" />
        </a>
        <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 rounded-[8px] border border-[#C9D2CF] bg-white/85 px-4 py-2 text-xs font-bold text-[#111816] hover:border-[#0F4C45] hover:text-[#0F4C45] transition-colors">
            <span aria-hidden="true">←</span>
            <span>Kembali ke beranda</span>
        </a>
    </header>

    {{-- Centered Auth Card --}}
    <main class="relative z-10 flex-1 flex items-center justify-center px-4 sm:px-8 py-6 pb-12">
        <div class="auth-shell w-full max-w-[1040px] overflow-hidden rounded-[24px] bg-[#FFFDF7] grid lg:grid-cols-[46%_54%]">
            {{-- Left Visual 3D Panel --}}
            <aside class="auth-visual hidden lg:flex flex-col justify-between p-9 text-white relative overflow-hidden">
                <div>
                    <p class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[11px] font-semibold text-[#f4c95d]">
                        Koordinasi Logistik 3D
                    </p>
                    <h1 class="mt-5 text-3xl font-bold leading-[1.08] tracking-[-.03em]">
                        Satu akun untuk akses seluruh alur bantuan.
                    </h1>
                    <p class="mt-3 text-sm leading-relaxed text-white/70">
                        Pantau peta posko Kota Cilegon, catat bantuan masuk, jalankan saran alokasi AI, dan tinjau laporan transparansi secara aman.
                    </p>

                    <div class="relative mt-6 overflow-hidden rounded-2xl border border-white/15 bg-[#dbeafe] aspect-[900/460]">
                        <img src="{{ asset('3d/map-base.svg') }}" alt="Peta 3D jaringan posko SALUR.AI" class="block h-full w-full object-cover">
                        <img src="{{ asset('3d/map-route.svg') }}" alt="" class="pointer-events-none absolute inset-0 h-full w-full object-cover">
                    </div>

                    <ul class="mt-6 space-y-2.5 text-xs text-white/80">
                        <li class="flex items-center gap-3">
                            <img src="{{ asset('3d/status-approved.svg') }}" alt="" class="h-7 w-7 shrink-0">
                            <span>Persetujuan manusia tetap memegang kendali akhir</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <img src="{{ asset('3d/pin-aman.svg') }}" alt="" class="h-7 w-6 shrink-0">
                            <span>Status stok &amp; posko terpantau real-time</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <img src="{{ asset('3d/item-beras.svg') }}" alt="" class="h-7 w-7 shrink-0">
                            <span>Prioritas redistribusi sebelum belanja kas baru</span>
                        </li>
                    </ul>
                </div>

                <div class="mt-7 pt-5 border-t border-white/10 flex items-center justify-between gap-4">
                    <div>
                        <p class="text-[11px] font-semibold tracking-[.04em] text-[#f4c95d]">PADECO 2026</p>
                        <p class="text-xs text-white/65">Mode Simulasi Terisolasi</p>
                    </div>
                    <div class="auth-truck-wrap shrink-0" aria-hidden="true">
                        <img src="{{ asset('3d/truck.svg') }}" alt="" class="block h-full w-full">
                        <img src="{{ asset('3d/wheel.svg') }}" alt="" class="auth-truck-wheel rear">
                        <img src="{{ asset('3d/wheel.svg') }}" alt="" class="auth-truck-wheel front">
                    </div>
                </div>
            </aside>

            {{-- Right Form Panel --}}
            <section class="p-6 sm:p-10 lg:p-12 flex flex-col justify-center">
                {{-- Switch Tabs --}}
                <div class="mb-7 inline-grid w-full grid-cols-2 rounded-[12px] bg-[#EEF1F0] p-1 border border-[#E2E7E5]">
                    <a href="{{ route('login') }}"
                       class="rounded-[8px] py-2.5 text-center text-xs sm:text-sm font-bold transition-colors {{ request()->routeIs('login') ? 'bg-[#0F4C45] text-white shadow-sm' : 'text-[#5F6E69] hover:text-[#111816]' }}">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}"
                       class="rounded-[8px] py-2.5 text-center text-xs sm:text-sm font-bold transition-colors {{ request()->routeIs('register') ? 'bg-[#0F4C45] text-white shadow-sm' : 'text-[#5F6E69] hover:text-[#111816]' }}">
                        Daftar Akun
                    </a>
                </div>

                @yield('auth_content')
            </section>
        </div>
    </main>

    <footer class="salur-auth-footer relative z-10 text-center text-[11px] text-[#5F6E69] px-4">
        SALUR.AI · PADECO 2026. Data operasional di aplikasi ini menggunakan <strong class="text-[#111816]">DATA DEMO</strong>.
    </footer>

    <script>
        document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetId = btn.getAttribute('data-toggle-password');
                const input = document.getElementById(targetId);
                if (!input) return;
                const isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';
                btn.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Lihat kata sandi');
                btn.textContent = isHidden ? 'Tutup' : 'Lihat';
            });
        });

        document.querySelectorAll('form[data-auth-form]').forEach((form) => {
            form.addEventListener('submit', () => {
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.classList.add('opacity-70');
                    const label = submitBtn.getAttribute('data-loading-text');
                    if (label) submitBtn.textContent = label;
                }
            });
        });
    </script>
</body>
</html>
