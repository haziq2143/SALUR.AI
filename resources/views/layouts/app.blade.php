<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SALUR.AI') | SALUR.AI</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <script>
        try {
            if (window.localStorage.getItem('salur_sidebar_expanded') === '1') {
                document.documentElement.setAttribute('data-sidebar-expanded', 'true');
            }
        } catch (e) {}
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-[#F7F8F7] text-[#111816] min-h-screen flex flex-col">
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    @if (($activeNav ?? '') !== 'landing')
        <div class="no-print bg-white border-b border-[#E2E7E5]">
            <div class="max-w-[1440px] mx-auto px-4 sm:px-6 py-1.5 flex justify-end">
                <div class="flex items-center gap-1.5 bg-white border border-[#E2E7E5] rounded-[8px] px-2 py-1">
                    <label for="salur-role-switcher" class="text-[11px] font-medium text-[#5F6E69]">Peran:</label>
                    <select id="salur-role-switcher" class="text-xs font-semibold text-[#111816] bg-transparent focus:outline-none">
                        <option value="COORDINATOR" {{ ($activeRole ?? 'COORDINATOR') === 'COORDINATOR' ? 'selected' : '' }}>Koordinator (Admin)</option>
                        <option value="VOLUNTEER" {{ ($activeRole ?? '') === 'VOLUNTEER' ? 'selected' : '' }}>Relawan Lapangan</option>
                        <option value="DONOR" {{ ($activeRole ?? '') === 'DONOR' ? 'selected' : '' }}>Donatur (Publik)</option>
                    </select>
                </div>
            </div>
        </div>
    @endif

    @php
        $currentRole = $activeRole ?? 'COORDINATOR';
        $publicNav = [
            ['id' => 'portal', 'label' => 'Portal Donatur', 'href' => route('portal'), 'icon' => 'heart'],
            ['id' => 'peta', 'label' => 'Peta Posko', 'href' => route('peta'), 'icon' => 'map-pin'],
            ['id' => 'laporan', 'label' => 'Laporan Publik', 'href' => route('laporan'), 'icon' => 'lock'],
        ];
        $allOpsNav = [
            ['id' => 'dashboard', 'label' => 'Dashboard', 'href' => route('dashboard'), 'icon' => 'home', 'roles' => ['COORDINATOR', 'VOLUNTEER']],
            ['id' => 'intake', 'label' => 'Input & Parsing', 'href' => route('intake'), 'icon' => 'inbox', 'roles' => ['COORDINATOR', 'VOLUNTEER']],
            ['id' => 'inventaris', 'label' => 'Inventaris Matriks', 'href' => route('inventaris'), 'icon' => 'database', 'roles' => ['COORDINATOR', 'VOLUNTEER']],
            ['id' => 'alokasi', 'label' => 'Saran AI Alokasi', 'href' => route('alokasi'), 'icon' => 'cpu', 'roles' => ['COORDINATOR']],
            ['id' => 'verifikasi', 'label' => 'Verifikasi & Opname', 'href' => route('verifikasi'), 'icon' => 'clipboard-check', 'badge' => $pendingVerifyCount ?? 0, 'roles' => ['COORDINATOR', 'VOLUNTEER']],
            ['id' => 'approval', 'label' => $currentRole === 'VOLUNTEER' ? 'Eksekusi Redistribusi' : 'Approval & Eksekusi', 'href' => route('approval'), 'icon' => 'shield-check', 'badge' => $pendingApprovalCount ?? 0, 'roles' => ['COORDINATOR', 'VOLUNTEER']],
            ['id' => 'laporan-draft', 'label' => 'Draf Laporan', 'href' => route('laporan.draft'), 'icon' => 'file-text', 'roles' => ['COORDINATOR']],
        ];
        $opsNav = array_values(array_filter(
            $allOpsNav,
            fn (array $item): bool => in_array($currentRole, $item['roles'], true)
        ));
        $currentNav = $activeNav ?? '';
    @endphp

    <div class="flex-1 flex {{ ($activeNav ?? '') === 'landing' ? 'w-full' : 'max-w-[1440px] w-full mx-auto' }}">
        {{-- Desktop Sidebar (Icon Rail 256px <-> 68px) --}}
        @if (($activeNav ?? '') !== 'landing')
        <aside id="desktop-sidebar" class="no-print hidden lg:flex lg:flex-col shrink-0 bg-white border-r border-[#E2E7E5] relative z-20">
            <div class="salur-sidebar-header px-4 py-4 border-b border-[#E2E7E5] flex items-center justify-between gap-2">
                <a href="{{ $currentRole === 'DONOR' ? route('portal') : route('dashboard') }}" class="inline-flex min-w-0" title="SALUR.AI">
                    <x-brand-logo />
                </a>
                <button type="button"
                        id="sidebar-rail-toggle"
                        aria-label="Perkecil atau lebarkan navigasi samping"
                        aria-expanded="true"
                        aria-controls="desktop-sidebar"
                        title="Perkecil / lebarkan sidebar"
                        class="w-8 h-8 inline-flex items-center justify-center rounded-[8px] border border-[#E2E7E5] text-[#46544F] hover:bg-[#EEF1F0] hover:text-[#111816] shrink-0 transition-colors">
                    <x-icon name="panel-left-close" class="salur-rail-icon-close w-4 h-4" />
                    <x-icon name="panel-left-open" class="salur-rail-icon-open w-4 h-4 hidden" />
                </button>
            </div>

            <nav aria-label="Navigasi utama" class="salur-nav-scroll flex-1 px-2.5 py-4 space-y-5 overflow-y-auto">
                <div>
                    <p class="salur-nav-group-title px-3 mb-2 text-[11px] font-semibold text-[#5F6E69]">Portal &amp; Transparansi</p>
                    <ul class="space-y-1">
                        @foreach ($publicNav as $item)
                            @php $isActive = $currentNav === $item['id']; @endphp
                            <li>
                                <a href="{{ $item['href'] }}"
                                   title="{{ $item['label'] }}"
                                   aria-label="{{ $item['label'] }}"
                                   class="salur-nav-link relative flex items-center justify-between rounded-[8px] text-sm font-medium {{ $isActive ? 'font-semibold' : 'text-[#46544F]' }}"
                                   @if($isActive) aria-current="page" @endif>
                                    <span class="salur-nav-link-inner flex items-center min-w-0">
                                        <x-icon :name="$item['icon']" class="w-[18px] h-[18px] shrink-0" />
                                        <span class="salur-nav-label">{{ $item['label'] }}</span>
                                    </span>
                                    <span class="salur-rail-tooltip" role="tooltip">{{ $item['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                @if ($opsNav !== [])
                <hr class="salur-nav-divider border-[#E2E7E5]">
                <div>
                    <p class="salur-nav-group-title px-3 text-[11px] font-semibold text-[#5F6E69]">Operasional Posko</p>
                    <ul class="space-y-1">
                        @foreach ($opsNav as $item)
                            @php $isActive = $currentNav === $item['id']; @endphp
                            <li>
                                <a href="{{ $item['href'] }}"
                                   title="{{ $item['label'] }}"
                                   aria-label="{{ $item['label'] }}"
                                   class="salur-nav-link relative flex items-center justify-between rounded-[8px] text-sm font-medium {{ $isActive ? 'font-semibold' : 'text-[#46544F]' }}"
                                   @if($isActive) aria-current="page" @endif>
                                    <span class="salur-nav-link-inner flex items-center min-w-0">
                                        <x-icon :name="$item['icon']" class="w-[18px] h-[18px] shrink-0" />
                                        <span class="salur-nav-label">{{ $item['label'] }}</span>
                                    </span>
                                    @if (!empty($item['badge']) && $item['badge'] > 0)
                                        <span class="salur-nav-badge inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full bg-[#C2410C] text-white text-[11px] font-bold tabular-nums">
                                            {{ $item['badge'] }}
                                        </span>
                                    @endif
                                    <span class="salur-rail-tooltip" role="tooltip">
                                        {{ $item['label'] }}
                                        @if (!empty($item['badge']) && $item['badge'] > 0)
                                            <span class="px-1.5 py-0.5 rounded-full bg-[#C2410C] text-white text-[10px] font-bold tabular-nums">{{ $item['badge'] }}</span>
                                        @endif
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
                @endif
            </nav>

            @if (isset($reconciliation) && $currentRole !== 'DONOR')
                <div class="p-3 border-t border-[#E2E7E5] bg-[#F7F8F7] text-xs">
                    <div class="salur-sidebar-cash-full space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="text-[#5F6E69] font-medium">Kas Tersedia</span>
                            <span class="font-bold text-[#111816] tabular-nums">{{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['available_cash']) }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-[#5F6E69]">Terpesan (Approved)</span>
                            <span class="font-semibold text-[#9A3412] tabular-nums">{{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['reserved_cash_committed']) }}</span>
                        </div>
                    </div>
                    <div class="salur-sidebar-cash-mini items-center justify-center py-1"
                         title="Kas Tersedia: {{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['available_cash']) }} | Terpesan: {{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['reserved_cash_committed']) }}">
                        <span class="w-8 h-8 rounded-[8px] bg-[#ECF6F4] border border-[#1B7A6E]/30 text-[#0F4C45] flex items-center justify-center">
                            <x-icon name="shield-check" class="w-4 h-4" />
                        </span>
                    </div>
                </div>
            @endif

            @auth
                <div class="p-3.5 border-t border-[#E2E7E5] bg-white">
                    <div class="flex items-center gap-2.5 mb-2.5">
                        <span class="w-8 h-8 rounded-full bg-[#0F4C45] text-white text-xs font-bold flex items-center justify-center shrink-0">
                            {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-[#111816] truncate">{{ auth()->user()->name }}</p>
                            <p class="text-[11px] text-[#5F6E69] truncate">{{ auth()->user()->email }}</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 rounded-[8px] border border-[#E2E7E5] bg-[#F7F8F7] hover:bg-[#FEF2F2] hover:border-[#FCA5A5] hover:text-[#B91C1C] px-3 py-2 text-xs font-semibold text-[#46544F] transition-colors">
                            <span>Keluar Akun</span>
                        </button>
                    </form>
                </div>
            @endauth
        </aside>
        @endif

        {{-- Main column --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Mobile Header --}}
            @if (($activeNav ?? '') !== 'landing')
            <header class="no-print lg:hidden sticky top-0 z-30 bg-white border-b border-[#E2E7E5] px-4 py-3 flex items-center">
                <a href="{{ $currentRole === 'DONOR' ? route('portal') : route('dashboard') }}" class="inline-flex" aria-label="SALUR.AI">
                    <x-brand-logo size="sm" :show-subtitle="false" />
                </a>
            </header>
            @endif

            {{-- Desktop compact header --}}
            @if (($activeNav ?? '') !== 'landing')
            <header class="no-print hidden lg:flex items-center justify-between px-8 py-4 bg-white border-b border-[#E2E7E5]">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-[#5F6E69] truncate">{{ $campaign->title ?? 'Kampanye Simulasi' }}</p>
                    <h1 class="text-xl font-bold tracking-tight text-[#111816] truncate">@yield('page_title', 'SALUR.AI')</h1>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    @yield('header_actions')
                </div>
            </header>
            @endif

            {{-- Page content --}}
            <main id="main-content" class="flex-1 {{ ($activeNav ?? '') === 'landing' ? '' : 'px-4 sm:px-6 lg:px-8 py-5 salur-mobile-safe-pb lg:pb-8' }} min-w-0">
                @if (($activeNav ?? '') !== 'landing')
                <div class="lg:hidden mb-4">
                    <p class="text-xs font-medium text-[#5F6E69]">{{ $campaign->title ?? 'Kampanye Simulasi' }}</p>
                    <h1 class="text-lg font-bold tracking-tight text-[#111816]">@yield('page_title', 'SALUR.AI')</h1>
                    <div class="mt-2 flex flex-wrap gap-2">@yield('header_actions')</div>
                </div>
                @endif

                @if (($activeNav ?? '') !== 'landing' && session('auth_success'))
                    <div role="status" class="mb-4 flex items-center justify-between gap-3 rounded-[10px] border border-[#6EE7B7] bg-[#ECFDF5] px-4 py-2.5 text-xs font-semibold text-[#065F46]">
                        <span>{{ session('auth_success') }}</span>
                        <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup pesan" class="font-bold text-[#047857] hover:text-[#065F46]">×</button>
                    </div>
                @endif

                @yield('content')
            </main>

            @if (($activeNav ?? '') !== 'landing')
            <footer class="border-t border-[#E2E7E5] bg-white px-4 sm:px-8 py-4 salur-mobile-safe-pb lg:pb-4 text-xs text-[#5F6E69]">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p>SALUR.AI (PADECO 2026, Tema 01: Produktivitas &amp; Bisnis Sosial). Seluruh angka dan laporan di sesi ini menggunakan <strong class="text-[#111816]">DATA DEMO</strong>.</p>
                    <div class="flex items-center gap-4">
                        @if ($currentRole !== 'DONOR')
                            <a href="{{ route('dashboard') }}" class="hover:text-[#0F4C45] underline-offset-2 hover:underline">Dashboard</a>
                        @endif
                        <a href="{{ route('portal') }}" class="hover:text-[#0F4C45] underline-offset-2 hover:underline">Portal Donatur</a>
                        <a href="{{ route('peta') }}" class="hover:text-[#0F4C45] underline-offset-2 hover:underline">Peta Posko</a>
                        <a href="{{ route('laporan') }}" class="hover:text-[#0F4C45] underline-offset-2 hover:underline">Laporan Publik</a>
                    </div>
                </div>
            </footer>
            @endif
        </div>
    </div>

    {{-- Mobile Bottom Navigation: 01 Liquid Glass (5 slots: 4 primary links + drawer toggle) --}}
    @if (($activeNav ?? '') !== 'landing')
    <div class="no-print lg:hidden salur-mobile-bottom-offset fixed inset-x-0 z-[1050] pointer-events-none px-3">
        <nav id="mobile-expand-nav"
             aria-label="Navigasi bawah seluler"
             class="salur-liquid-dock pointer-events-auto relative mx-auto max-w-md rounded-full p-1.5 grid {{ $currentRole === 'DONOR' ? 'grid-cols-4' : 'grid-cols-5' }} items-stretch gap-1">
            <span id="mobile-glass-pill" class="salur-glass-pill" aria-hidden="true"></span>
            @php
                $mobileQuick = match ($currentRole) {
                    'DONOR' => [
                        ['id' => 'portal', 'label' => 'Portal', 'href' => route('portal'), 'icon' => 'heart'],
                        ['id' => 'peta', 'label' => 'Peta', 'href' => route('peta'), 'icon' => 'map-pin'],
                        ['id' => 'laporan', 'label' => 'Laporan', 'href' => route('laporan'), 'icon' => 'lock'],
                    ],
                    'VOLUNTEER' => [
                        ['id' => 'dashboard', 'label' => 'Dashboard', 'href' => route('dashboard'), 'icon' => 'home'],
                        ['id' => 'peta', 'label' => 'Peta', 'href' => route('peta'), 'icon' => 'map-pin'],
                        ['id' => 'verifikasi', 'label' => 'Verifikasi', 'href' => route('verifikasi'), 'icon' => 'clipboard-check', 'badge' => $pendingVerifyCount ?? 0],
                        ['id' => 'approval', 'label' => 'Eksekusi', 'href' => route('approval'), 'icon' => 'shield-check'],
                    ],
                    default => [
                        ['id' => 'dashboard', 'label' => 'Dashboard', 'href' => route('dashboard'), 'icon' => 'home'],
                        ['id' => 'peta', 'label' => 'Peta', 'href' => route('peta'), 'icon' => 'map-pin'],
                        ['id' => 'approval', 'label' => 'Approval', 'href' => route('approval'), 'icon' => 'shield-check', 'badge' => $pendingApprovalCount ?? 0],
                        ['id' => 'laporan', 'label' => 'Laporan', 'href' => route('laporan'), 'icon' => 'lock'],
                    ],
                };
                $isMoreActive = $currentNav !== '' && ! in_array($currentNav, array_column($mobileQuick, 'id'), true);
            @endphp
            @foreach ($mobileQuick as $idx => $m)
                @php $isActive = $currentNav === $m['id']; @endphp
                <a href="{{ $m['href'] }}"
                   data-tab-id="{{ $m['id'] }}"
                   data-tab-idx="{{ $idx }}"
                   aria-label="{{ $m['label'] }}"
                   class="salur-mob-tab relative z-[1] {{ $isActive ? 'is-active' : '' }}"
                   @if($isActive) aria-current="page" @endif>
                    <span class="salur-mob-icon relative inline-flex items-center justify-center shrink-0">
                        <x-icon :name="$m['icon']" class="w-5 h-5" />
                        @if (!empty($m['badge']) && $m['badge'] > 0)
                            <span class="salur-mob-badge inline-flex items-center justify-center min-w-[16px] h-4 px-1 rounded-full bg-[#C2410C] text-white text-[10px] font-bold tabular-nums">
                                {{ $m['badge'] }}
                            </span>
                        @endif
                    </span>
                    <span class="salur-mob-label">{{ $m['label'] }}</span>
                </a>
            @endforeach
            <button type="button"
                    id="mobile-menu-toggle"
                    data-tab-id="lainnya"
                    data-tab-idx="4"
                    aria-label="Buka menu navigasi lainnya"
                    aria-expanded="false"
                    aria-controls="mobile-nav-drawer"
                    class="salur-mob-tab relative z-[1] {{ $isMoreActive ? 'is-active' : '' }}">
                <span class="salur-mob-icon relative inline-flex items-center justify-center shrink-0">
                    <x-icon name="menu" class="w-5 h-5" />
                </span>
                <span class="salur-mob-label">Lainnya</span>
            </button>
        </nav>
    </div>
    @endif

    {{-- Mobile Full Drawer (Smooth Slide, always above Leaflet) --}}
    <div id="mobile-drawer-backdrop" class="hidden fixed inset-0 z-[1100] bg-[#111816]/35 backdrop-blur-[2px]"></div>
    <aside id="mobile-nav-drawer" role="dialog" aria-modal="true" aria-labelledby="mobile-drawer-title" aria-hidden="true" class="salur-mobile-drawer hidden fixed top-0 right-0 bottom-0 z-[1200] w-72 max-w-[85vw] bg-white shadow-[0_0_40px_rgba(17,24,22,0.18)] flex flex-col">
        <div class="px-4 py-3.5 border-b border-[#E2E7E5] flex items-center justify-between">
            <span id="mobile-drawer-title" class="font-semibold text-sm text-[#111816]">Menu SALUR.AI</span>
            <button type="button" id="mobile-menu-close" aria-label="Tutup menu" class="w-10 h-10 inline-flex items-center justify-center rounded-[10px] hover:bg-[#EEF1F0] transition-colors">
                <x-icon name="x" class="w-5 h-5" />
            </button>
        </div>
        <div class="flex-1 overflow-y-auto p-3 space-y-5">
            <div>
                <p class="px-3 mb-1.5 text-[11px] font-semibold text-[#5F6E69]">Portal &amp; Transparansi</p>
                @foreach ($publicNav as $item)
                    <a href="{{ $item['href'] }}" class="flex items-center gap-3 px-3 py-3 rounded-[10px] text-sm font-medium transition-colors {{ $currentNav === $item['id'] ? 'bg-[#ECF6F4] text-[#0F4C45] font-semibold' : 'text-[#46544F] hover:bg-[#F5F7F6]' }}">
                        <x-icon :name="$item['icon']" class="w-4 h-4" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
            @if ($opsNav !== [])
            <div>
                <p class="px-3 mb-1.5 text-[11px] font-semibold text-[#5F6E69]">Operasional Posko</p>
                @foreach ($opsNav as $item)
                    <a href="{{ $item['href'] }}" class="flex items-center justify-between px-3 py-3 rounded-[10px] text-sm font-medium transition-colors {{ $currentNav === $item['id'] ? 'bg-[#ECF6F4] text-[#0F4C45] font-semibold' : 'text-[#46544F] hover:bg-[#F5F7F6]' }}">
                        <span class="flex items-center gap-3">
                            <x-icon :name="$item['icon']" class="w-4 h-4" />
                            <span>{{ $item['label'] }}</span>
                        </span>
                        @if (!empty($item['badge']) && $item['badge'] > 0)
                            <span class="px-1.5 py-0.5 rounded-full bg-[#C2410C] text-white text-[11px] font-bold tabular-nums">{{ $item['badge'] }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
            @endif
        </div>
        @auth
            <div class="p-3 border-t border-[#E2E7E5] bg-[#F9FAF9]">
                <div class="flex items-center gap-2.5 mb-2.5 px-1">
                    <span class="w-8 h-8 rounded-full bg-[#0F4C45] text-white text-xs font-bold flex items-center justify-center shrink-0">
                        {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-[#111816] truncate">{{ auth()->user()->name }}</p>
                        <p class="text-[11px] text-[#5F6E69] truncate">{{ auth()->user()->email }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full inline-flex items-center justify-center rounded-[8px] border border-[#FCA5A5] bg-[#FEF2F2] hover:bg-[#FEE2E2] px-3 py-2.5 text-xs font-bold text-[#B91C1C] transition-colors">
                        Keluar Akun
                    </button>
                </form>
            </div>
        @endauth
    </aside>

    {{-- Reusable Custom Confirmation / Prompt Modal (replaces native confirm/prompt) --}}
    <div id="salur-confirm-modal" data-modal class="hidden fixed inset-0 z-[1300] flex items-center justify-center bg-[#111816]/45 backdrop-blur-[2px] p-4" role="dialog" aria-modal="true" aria-labelledby="scm-title">
        <div class="bg-white rounded-[16px] border border-[#E2E7E5] w-full max-w-md p-5 space-y-4 shadow-[0_24px_64px_-20px_rgba(17,24,22,0.35)]">
            <div class="flex items-start justify-between gap-3">
                <h2 id="scm-title" class="text-base font-bold text-[#111816]">Konfirmasi Tindakan</h2>
                <button type="button" id="scm-close-btn" aria-label="Tutup dialog" class="w-9 h-9 inline-flex items-center justify-center rounded-[8px] hover:bg-[#EEF1F0] text-[#46544F] shrink-0 transition-colors">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>
            <p id="scm-message" class="text-sm text-[#46544F] leading-relaxed"></p>
            <div id="scm-input-wrap" class="hidden space-y-1.5">
                <label id="scm-input-label" for="scm-input" class="block text-xs font-semibold text-[#111816]">Alasan / Catatan</label>
                <textarea id="scm-input" rows="2" class="field-input text-sm"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-[#E2E7E5]">
                <button type="button" id="scm-cancel-btn" class="btn-secondary text-xs min-h-[38px]">Batal</button>
                <button type="button" id="scm-confirm-btn" class="btn-primary text-xs min-h-[38px]">Lanjutkan</button>
            </div>
        </div>
    </div>

    {{-- Toast Notification Container --}}
    <div id="toast-container" class="pointer-events-none fixed {{ ($activeNav ?? '') === 'landing' ? 'bottom-20' : 'salur-mobile-toast-offset' }} lg:bottom-6 right-4 z-[1400] flex flex-col gap-2" aria-live="polite"></div>

    @stack('scripts')
</body>
</html>
