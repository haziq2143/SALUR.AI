<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SALUR.AI') | SALUR.AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-[#F7F8F7] text-[#111816] min-h-screen flex flex-col">
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    {{-- Demo Mode Banner --}}
    <div id="demo-mode-banner" class="bg-[#FFF4ED] border-b border-[#FDBA74] text-[#9A3412] text-xs">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 py-2 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 font-semibold">
                <x-icon name="alert-circle" class="w-4 h-4 shrink-0 text-[#C2410C]" />
                <span>MODE SIMULASI / DATA DEMO PADECO 2026</span>
                <span class="hidden md:inline font-normal text-[#9A3412]">
                    Data terisolasi per sesi browser (bukan data bencana nyata).
                </span>
            </div>
            <div class="flex items-center gap-2">
                <label for="salur-role-switcher" class="sr-only">Pilih Peran Demo</label>
                <div class="flex items-center gap-1.5 bg-white border border-[#FDBA74] rounded-[6px] px-2 py-1">
                    <span class="text-[11px] font-medium text-[#5F6E69]">Peran:</span>
                    <select id="salur-role-switcher" class="text-xs font-semibold text-[#111816] bg-transparent focus:outline-none">
                        <option value="COORDINATOR" {{ ($activeRole ?? 'COORDINATOR') === 'COORDINATOR' ? 'selected' : '' }}>Koordinator (Admin)</option>
                        <option value="VOLUNTEER" {{ ($activeRole ?? '') === 'VOLUNTEER' ? 'selected' : '' }}>Relawan Lapangan</option>
                        <option value="DONOR" {{ ($activeRole ?? '') === 'DONOR' ? 'selected' : '' }}>Donatur (Publik)</option>
                    </select>
                </div>
                <button type="button" data-reset-demo class="inline-flex items-center gap-1.5 bg-white hover:bg-[#FEF2F2] text-[#9A3412] border border-[#FDBA74] rounded-[6px] px-2.5 py-1.5 text-xs font-semibold transition-colors">
                    <x-icon name="refresh-cw" class="w-3.5 h-3.5" />
                    <span class="hidden sm:inline">Reset Data Demo</span>
                    <span class="sm:hidden">Reset</span>
                </button>
            </div>
        </div>
    </div>

    @php
        $publicNav = [
            ['id' => 'portal', 'label' => 'Portal Donatur', 'href' => route('portal'), 'icon' => 'home'],
            ['id' => 'peta', 'label' => 'Peta Posko', 'href' => route('peta'), 'icon' => 'map-pin'],
            ['id' => 'laporan', 'label' => 'Laporan Publik', 'href' => route('laporan'), 'icon' => 'lock'],
        ];
        $opsNav = [
            ['id' => 'dashboard', 'label' => 'Dasbor Operasional', 'href' => route('dashboard'), 'icon' => 'layout-grid'],
            ['id' => 'intake', 'label' => 'Input & Parsing', 'href' => route('intake'), 'icon' => 'inbox'],
            ['id' => 'inventaris', 'label' => 'Inventaris Matriks', 'href' => route('inventaris'), 'icon' => 'database'],
            ['id' => 'alokasi', 'label' => 'Saran AI Alokasi', 'href' => route('alokasi'), 'icon' => 'cpu'],
            ['id' => 'verifikasi', 'label' => 'Verifikasi & Opname', 'href' => route('verifikasi'), 'icon' => 'clipboard-check', 'badge' => $pendingVerifyCount ?? 0],
            ['id' => 'approval', 'label' => 'Approval & Eksekusi', 'href' => route('approval'), 'icon' => 'shield-check', 'badge' => $pendingApprovalCount ?? 0],
            ['id' => 'laporan-draft', 'label' => 'Draf Laporan', 'href' => route('laporan.draft'), 'icon' => 'file-text'],
        ];
        $currentNav = $activeNav ?? '';
    @endphp

    <div class="flex-1 flex {{ ($activeNav ?? '') === 'portal' ? 'w-full' : 'max-w-[1440px] w-full mx-auto' }}">
        {{-- Desktop Sidebar --}}
        @if (($activeNav ?? '') !== 'portal')
        <aside class="hidden lg:flex lg:flex-col lg:w-64 shrink-0 bg-white border-r border-[#E2E7E5]">
            <div class="px-5 py-5 border-b border-[#E2E7E5]">
                <a href="{{ route('portal') }}" class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-[8px] bg-[#0F4C45] text-white flex items-center justify-center shrink-0">
                        <x-icon name="arrow-left-right" class="w-5 h-5" />
                    </span>
                    <div>
                        <span class="block text-base font-bold tracking-tight text-[#111816] leading-tight">SALUR.AI</span>
                        <span class="block text-[11px] font-medium text-[#5F6E69] leading-tight">Koordinator Logistik</span>
                    </div>
                </a>
            </div>

            <nav aria-label="Navigasi utama" class="flex-1 px-3 py-4 space-y-5 overflow-y-auto">
                <div>
                    <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-[#5F6E69]">Akses Publik</p>
                    <ul class="space-y-1">
                        @foreach ($publicNav as $item)
                            @php $isActive = $currentNav === $item['id']; @endphp
                            <li>
                                <a href="{{ $item['href'] }}"
                                   class="flex items-center justify-between gap-2.5 px-3 py-2.5 rounded-[8px] text-sm font-medium transition-colors {{ $isActive ? 'bg-[#ECF6F4] text-[#0F4C45] font-semibold' : 'text-[#46544F] hover:bg-[#EEF1F0] hover:text-[#111816]' }}"
                                   @if($isActive) aria-current="page" @endif>
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        <x-icon :name="$item['icon']" class="w-4 h-4 shrink-0" />
                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div>
                    <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-[#5F6E69]">Operasional Posko</p>
                    <ul class="space-y-1">
                        @foreach ($opsNav as $item)
                            @php $isActive = $currentNav === $item['id']; @endphp
                            <li>
                                <a href="{{ $item['href'] }}"
                                   class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-[8px] text-sm font-medium transition-colors {{ $isActive ? 'bg-[#ECF6F4] text-[#0F4C45] font-semibold' : 'text-[#46544F] hover:bg-[#EEF1F0] hover:text-[#111816]' }}"
                                   @if($isActive) aria-current="page" @endif>
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        <x-icon :name="$item['icon']" class="w-4 h-4 shrink-0" />
                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </span>
                                    @if (!empty($item['badge']) && $item['badge'] > 0)
                                        <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full bg-[#C2410C] text-white text-[11px] font-bold tabular-nums">
                                            {{ $item['badge'] }}
                                        </span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </nav>

            @if (isset($reconciliation))
                <div class="p-4 border-t border-[#E2E7E5] bg-[#F7F8F7] text-xs space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="text-[#5F6E69] font-medium">Kas Tersedia</span>
                        <span class="font-bold text-[#111816] tabular-nums">{{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['available_cash']) }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-[#5F6E69]">Terpesan (Approved)</span>
                        <span class="font-semibold text-[#9A3412] tabular-nums">{{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['reserved_cash_committed']) }}</span>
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
            @if (($activeNav ?? '') !== 'portal')
            <header class="lg:hidden sticky top-0 z-30 bg-white border-b border-[#E2E7E5] px-4 py-3 flex items-center justify-between">
                <a href="{{ route('portal') }}" class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-[6px] bg-[#0F4C45] text-white flex items-center justify-center shrink-0">
                        <x-icon name="arrow-left-right" class="w-4 h-4" />
                    </span>
                    <span class="text-sm font-bold tracking-tight text-[#111816]">SALUR.AI</span>
                </a>
                <button type="button"
                        id="mobile-menu-toggle"
                        aria-label="Buka menu navigasi"
                        aria-expanded="false"
                        aria-controls="mobile-nav-drawer"
                        class="inline-flex items-center justify-center w-11 h-11 rounded-[8px] border border-[#E2E7E5] text-[#111816]">
                    <x-icon name="menu" class="w-5 h-5" />
                </button>
            </header>
            @endif

            {{-- Desktop compact header --}}
            @if (($activeNav ?? '') !== 'portal')
            <header class="hidden lg:flex items-center justify-between px-8 py-4 bg-white border-b border-[#E2E7E5]">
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
            <main id="main-content" class="flex-1 {{ ($activeNav ?? '') === 'portal' ? '' : 'px-4 sm:px-6 lg:px-8 py-5 pb-24 lg:pb-8' }} min-w-0">
                @if (($activeNav ?? '') !== 'portal')
                <div class="lg:hidden mb-4">
                    <p class="text-xs font-medium text-[#5F6E69]">{{ $campaign->title ?? 'Kampanye Simulasi' }}</p>
                    <h1 class="text-lg font-bold tracking-tight text-[#111816]">@yield('page_title', 'SALUR.AI')</h1>
                    <div class="mt-2 flex flex-wrap gap-2">@yield('header_actions')</div>
                </div>
                @endif

                @if (($activeNav ?? '') !== 'portal' && session('auth_success'))
                    <div role="status" class="mb-4 flex items-center justify-between gap-3 rounded-[10px] border border-[#6EE7B7] bg-[#ECFDF5] px-4 py-2.5 text-xs font-semibold text-[#065F46]">
                        <span>{{ session('auth_success') }}</span>
                        <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup pesan" class="font-bold text-[#047857] hover:text-[#065F46]">×</button>
                    </div>
                @endif

                @yield('content')
            </main>

            @if (($activeNav ?? '') !== 'portal')
            <footer class="border-t border-[#E2E7E5] bg-white px-4 sm:px-8 py-4 pb-24 lg:pb-4 text-xs text-[#5F6E69]">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p>SALUR.AI (PADECO 2026, Tema 01: Produktivitas &amp; Bisnis Sosial). Seluruh angka dan laporan di sesi ini menggunakan <strong class="text-[#111816]">DATA DEMO</strong>.</p>
                    <div class="flex items-center gap-4">
                        <a href="{{ route('portal') }}" class="hover:text-[#0F4C45] underline-offset-2 hover:underline">Portal Donatur</a>
                        <a href="{{ route('peta') }}" class="hover:text-[#0F4C45] underline-offset-2 hover:underline">Peta Posko</a>
                        <a href="{{ route('laporan') }}" class="hover:text-[#0F4C45] underline-offset-2 hover:underline">Laporan Publik</a>
                    </div>
                </div>
            </footer>
            @endif
        </div>
    </div>

    {{-- Mobile Bottom Navigation (44px+ targets) --}}
    @if (($activeNav ?? '') !== 'portal')
    <nav aria-label="Navigasi bawah seluler" class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white border-t border-[#E2E7E5] px-1 py-1 grid grid-cols-4">
        @php
            $mobileQuick = [
                ['id' => 'portal', 'label' => 'Portal', 'href' => route('portal'), 'icon' => 'home'],
                ['id' => 'peta', 'label' => 'Peta', 'href' => route('peta'), 'icon' => 'map-pin'],
                ['id' => 'approval', 'label' => 'Approval', 'href' => route('approval'), 'icon' => 'shield-check'],
                ['id' => 'laporan', 'label' => 'Laporan', 'href' => route('laporan'), 'icon' => 'lock'],
            ];
        @endphp
        @foreach ($mobileQuick as $m)
            @php $isActive = $currentNav === $m['id']; @endphp
            <a href="{{ $m['href'] }}"
               class="flex flex-col items-center justify-center min-h-[48px] rounded-[8px] text-[11px] font-medium {{ $isActive ? 'text-[#0F4C45] bg-[#ECF6F4] font-semibold' : 'text-[#5F6E69]' }}">
                <x-icon :name="$m['icon']" class="w-5 h-5 mb-0.5" />
                <span>{{ $m['label'] }}</span>
            </a>
        @endforeach
    </nav>
    @endif

    {{-- Mobile Full Drawer --}}
    <div id="mobile-drawer-backdrop" class="hidden fixed inset-0 z-40 bg-black/40"></div>
    <aside id="mobile-nav-drawer" aria-label="Menu lengkap" class="hidden fixed top-0 right-0 bottom-0 z-50 w-72 max-w-[85vw] bg-white shadow-xl flex flex-col">
        <div class="px-4 py-3 border-b border-[#E2E7E5] flex items-center justify-between">
            <span class="font-bold text-sm text-[#111816]">Menu SALUR.AI</span>
            <button type="button" id="mobile-menu-close" aria-label="Tutup menu" class="w-10 h-10 inline-flex items-center justify-center rounded-[8px] hover:bg-[#EEF1F0]">
                <x-icon name="x" class="w-5 h-5" />
            </button>
        </div>
        <div class="flex-1 overflow-y-auto p-3 space-y-4">
            <div>
                <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-[#5F6E69]">Akses Publik</p>
                @foreach ($publicNav as $item)
                    <a href="{{ $item['href'] }}" class="flex items-center gap-3 px-3 py-3 rounded-[8px] text-sm font-medium {{ $currentNav === $item['id'] ? 'bg-[#ECF6F4] text-[#0F4C45] font-semibold' : 'text-[#46544F]' }}">
                        <x-icon :name="$item['icon']" class="w-4 h-4" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
            <div>
                <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-[#5F6E69]">Operasional Posko</p>
                @foreach ($opsNav as $item)
                    <a href="{{ $item['href'] }}" class="flex items-center justify-between px-3 py-3 rounded-[8px] text-sm font-medium {{ $currentNav === $item['id'] ? 'bg-[#ECF6F4] text-[#0F4C45] font-semibold' : 'text-[#46544F]' }}">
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
        </div>
        @auth
            <div class="p-3 border-t border-[#E2E7E5] bg-[#F7F8F7]">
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
                    <button type="submit" class="w-full inline-flex items-center justify-center rounded-[8px] border border-[#FCA5A5] bg-[#FEF2F2] px-3 py-2.5 text-xs font-bold text-[#B91C1C]">
                        Keluar Akun
                    </button>
                </form>
            </div>
        @endauth
    </aside>

    {{-- Toast Notification Container --}}
    <div id="toast-container" class="pointer-events-none fixed bottom-20 lg:bottom-6 right-4 z-50 flex flex-col gap-2" aria-live="polite"></div>

    @stack('scripts')
</body>
</html>
