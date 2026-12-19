<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') | SALUR.AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            background: #f7f4ed;
            color: #17130e;
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
            overflow-x: clip;
        }
        .auth-grain {
            background-image: radial-gradient(rgba(23, 19, 14, .09) .6px, transparent .6px);
            background-size: 8px 8px;
        }
        .auth-shell {
            border: 1px solid rgba(23, 19, 14, .09);
            box-shadow: 0 36px 96px rgba(48, 38, 24, .14);
        }
        .auth-visual {
            background:
                radial-gradient(circle at 18% 18%, rgba(21, 87, 214, 0.34) 0%, transparent 48%),
                radial-gradient(circle at 86% 78%, rgba(255, 90, 60, 0.20) 0%, transparent 45%),
                linear-gradient(165deg, #0b111c 0%, #131e31 62%, #0e1522 100%);
        }
        .auth-input {
            width: 100%;
            min-height: 46px;
            border-radius: 12px;
            border: 1.5px solid #ddd6c9;
            background: #ffffff;
            color: #17130e;
            padding: 0.65rem 0.9rem;
            font-size: 0.9rem;
            transition: border-color .18s ease, box-shadow .18s ease;
        }
        .auth-input:focus {
            outline: none;
            border-color: #1557d6;
            box-shadow: 0 0 0 3px rgba(21, 87, 214, 0.14);
        }
        .auth-input.has-error {
            border-color: #dc2626;
        }
        .auth-input.has-error:focus {
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.14);
        }
        .auth-role-card {
            border: 1.5px solid #e2dcd0;
            background: #fcfbf7;
            border-radius: 14px;
            padding: 0.65rem 0.75rem;
            cursor: pointer;
            transition: border-color .18s ease, background-color .18s ease, box-shadow .18s ease;
        }
        .auth-role-card:has(input:checked) {
            border-color: #1557d6;
            background: #eff6ff;
            box-shadow: 0 0 0 3px rgba(21, 87, 214, 0.10);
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
            animation: wheelSpin 2.4s linear infinite;
        }
        .auth-truck-wheel.rear { left: 11.346%; }
        .auth-truck-wheel.front { left: 69.038%; }
        @media (prefers-reduced-motion: reduce) {
            .auth-truck-wheel { animation: none !important; }
        }
    </style>
</head>
<body class="min-h-screen flex flex-col">
    <div class="pointer-events-none fixed inset-0 auth-grain opacity-35"></div>

    {{-- Top Minimal Header --}}
    <header class="relative z-10 mx-auto flex w-full max-w-[1160px] items-center justify-between px-5 sm:px-8 pt-6 pb-4">
        <a href="{{ route('portal') }}" class="flex items-center gap-2.5 group">
            <span class="grid h-10 w-10 place-items-center rounded-full bg-[#17130e] text-sm font-extrabold text-white shadow-sm transition-transform group-hover:scale-105">S</span>
            <span class="text-lg font-bold tracking-tight text-[#17130e]">SALUR<span class="text-[#1557d6]">.AI</span></span>
        </a>
        <a href="{{ route('portal') }}" class="inline-flex items-center gap-1.5 rounded-full border border-[#d6cfc2] bg-white/85 px-4 py-2 text-xs font-bold text-[#17130e] hover:border-[#1557d6] hover:text-[#1557d6] transition-colors">
            <span aria-hidden="true">←</span>
            <span>Kembali ke beranda</span>
        </a>
    </header>

    {{-- Centered Auth Card --}}
    <main class="relative z-10 flex-1 flex items-center justify-center px-4 sm:px-8 py-6 pb-12">
        <div class="auth-shell w-full max-w-[1040px] overflow-hidden rounded-[30px] bg-[#fffdf7] grid lg:grid-cols-[46%_54%]">
            {{-- Left Visual 3D Panel --}}
            <aside class="auth-visual hidden lg:flex flex-col justify-between p-9 text-white relative overflow-hidden">
                <div>
                    <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-bold uppercase tracking-[.18em] text-[#f4c95d]">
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
                        <p class="text-[10px] font-bold uppercase tracking-[.16em] text-[#f4c95d]">PADECO 2026</p>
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
                <div class="mb-7 inline-grid w-full grid-cols-2 rounded-full bg-[#f0ece3] p-1 border border-[#e3ddd1]">
                    <a href="{{ route('login') }}"
                       class="rounded-full py-2.5 text-center text-xs sm:text-sm font-bold transition-all {{ request()->routeIs('login') ? 'bg-[#17130e] text-white shadow-sm' : 'text-[#5e574e] hover:text-[#17130e]' }}">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}"
                       class="rounded-full py-2.5 text-center text-xs sm:text-sm font-bold transition-all {{ request()->routeIs('register') ? 'bg-[#17130e] text-white shadow-sm' : 'text-[#5e574e] hover:text-[#17130e]' }}">
                        Daftar Akun
                    </a>
                </div>

                @yield('auth_content')
            </section>
        </div>
    </main>

    <footer class="relative z-10 pb-6 text-center text-[11px] text-[#6d655b] px-4">
        SALUR.AI · PADECO 2026. Data operasional di aplikasi ini menggunakan <strong class="text-[#17130e]">DATA DEMO</strong>.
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
