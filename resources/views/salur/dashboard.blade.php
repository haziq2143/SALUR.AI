@extends('layouts.app')

@section('title', $activeRole === 'DONOR' ? 'Portal Donatur' : 'Dashboard')
@section('page_title', $activeRole === 'DONOR' ? 'Portal Donatur' : 'Dashboard')

@section('header_actions')
    @if ($activeRole !== 'DONOR')
        <a href="{{ route('intake') }}" class="btn-secondary">
            <x-icon name="inbox" class="w-4 h-4" />
            <span>Input Logistik</span>
        </a>
        @if ($activeRole === 'COORDINATOR')
            <a href="{{ route('alokasi') }}" class="btn-primary">
                <x-icon name="cpu" class="w-4 h-4" />
                <span>Jalankan Analisis AI</span>
            </a>
        @endif
    @endif
@endsection

@section('content')
    @if ($activeRole === 'DONOR')
        <section class="surface-card p-8 text-center space-y-3">
            <x-icon name="heart" class="w-8 h-8 mx-auto text-[#0F4C45]" />
            <h2 class="text-base font-bold text-[#111816]">Dashboard operasional tidak tersedia untuk peran Donatur.</h2>
            <p class="text-sm text-[#5F6E69]">Gunakan Portal Donatur, Peta Posko, atau Laporan Publik untuk melihat informasi yang tersedia bagi publik.</p>
            <a href="{{ route('portal') }}" class="btn-primary">Buka Portal Donatur</a>
        </section>
    @else
    <x-role-notice :allowed="['VOLUNTEER', 'COORDINATOR']" :active-role="$activeRole" action-label="mengelola operasional posko" />

    @if ($activeRole === 'COORDINATOR')
    {{-- Guided 4-Step Demo Workflow Stepper --}}
    <section class="surface-card p-4 mb-5" aria-label="Alur kerja utama">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <a href="{{ route('intake') }}" class="flex items-center gap-2.5 rounded-[8px] border border-[#E2E7E5] hover:border-[#0F4C45] bg-[#F7F8F7] px-3 py-2.5 transition-colors">
                <span class="w-6 h-6 rounded-full bg-[#0F4C45] text-white font-bold flex items-center justify-center shrink-0 tabular-nums">1</span>
                <span class="min-w-0">
                    <span class="block font-bold text-[#111816] truncate">Input Logistik</span>
                    <span class="block text-[11px] text-[#5F6E69] truncate">Catat / parse teks</span>
                </span>
            </a>
            <a href="{{ route('alokasi') }}" class="flex items-center gap-2.5 rounded-[8px] border border-[#E2E7E5] hover:border-[#0F4C45] bg-[#F7F8F7] px-3 py-2.5 transition-colors">
                <span class="w-6 h-6 rounded-full bg-[#0F4C45] text-white font-bold flex items-center justify-center shrink-0 tabular-nums">2</span>
                <span class="min-w-0">
                    <span class="block font-bold text-[#111816] truncate">Analisis AI</span>
                    <span class="block text-[11px] text-[#5F6E69] truncate">Redistribusi &amp; belanja</span>
                </span>
            </a>
            <a href="{{ route('approval') }}" class="flex items-center gap-2.5 rounded-[8px] border border-[#E2E7E5] hover:border-[#C2410C] bg-[#F7F8F7] px-3 py-2.5 transition-colors">
                <span class="w-6 h-6 rounded-full bg-[#C2410C] text-white font-bold flex items-center justify-center shrink-0 tabular-nums">3</span>
                <span class="min-w-0">
                    <span class="block font-bold text-[#111816] truncate">Approval HITL</span>
                    <span class="block text-[11px] text-[#5F6E69] truncate">{{ $pendingApprovalCount }} menunggu tinjauan</span>
                </span>
            </a>
            <a href="{{ route('laporan') }}" class="flex items-center gap-2.5 rounded-[8px] border border-[#E2E7E5] hover:border-[#047857] bg-[#F7F8F7] px-3 py-2.5 transition-colors">
                <span class="w-6 h-6 rounded-full bg-[#047857] text-white font-bold flex items-center justify-center shrink-0 tabular-nums">4</span>
                <span class="min-w-0">
                    <span class="block font-bold text-[#111816] truncate">Laporan Publik</span>
                    <span class="block text-[11px] text-[#5F6E69] truncate">Snapshot SHA-256</span>
                </span>
            </a>
        </div>
    </section>
    @else
    <section class="surface-card p-4 mb-5" aria-label="Alur kerja Relawan">
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
            <a href="{{ route('intake') }}" class="flex items-center gap-2.5 rounded-[8px] border border-[#E2E7E5] hover:border-[#0F4C45] bg-[#F7F8F7] px-3 py-2.5 transition-colors">
                <span class="w-6 h-6 rounded-full bg-[#0F4C45] text-white font-bold flex items-center justify-center shrink-0">1</span>
                <span><span class="block font-bold text-[#111816]">Input Logistik</span><span class="block text-[11px] text-[#5F6E69]">Catat bantuan masuk</span></span>
            </a>
            <a href="{{ route('verifikasi') }}" class="flex items-center gap-2.5 rounded-[8px] border border-[#E2E7E5] hover:border-[#0F4C45] bg-[#F7F8F7] px-3 py-2.5 transition-colors">
                <span class="w-6 h-6 rounded-full bg-[#0F4C45] text-white font-bold flex items-center justify-center shrink-0">2</span>
                <span><span class="block font-bold text-[#111816]">Verifikasi Fisik</span><span class="block text-[11px] text-[#5F6E69]">Cek barang &amp; stok</span></span>
            </a>
            <a href="{{ route('approval') }}" class="flex items-center gap-2.5 rounded-[8px] border border-[#E2E7E5] hover:border-[#0F4C45] bg-[#F7F8F7] px-3 py-2.5 transition-colors">
                <span class="w-6 h-6 rounded-full bg-[#047857] text-white font-bold flex items-center justify-center shrink-0">3</span>
                <span><span class="block font-bold text-[#111816]">Eksekusi Redistribusi</span><span class="block text-[11px] text-[#5F6E69]">Jalankan yang disetujui</span></span>
            </a>
        </div>
    </section>
    @endif

    {{-- Top KPI Grid --}}
    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <div class="surface-card p-5 space-y-1.5">
            <div class="flex items-center justify-between text-xs font-medium text-[#5F6E69]">
                <span>Posko Defisit Kritis</span>
                <x-icon name="alert-triangle" class="w-4 h-4 text-[#DC2626]" />
            </div>
            <p class="text-2xl font-bold text-[#111816] tabular-nums">{{ $criticalPoskosCount }} Posko</p>
            <p class="text-xs text-[#B91C1C] font-medium">{{ $criticalItemsCount }} item di bawah 40% target</p>
        </div>

        <div class="surface-card p-5 space-y-1.5">
            <div class="flex items-center justify-between text-xs font-medium text-[#5F6E69]">
                <span>Unit Surplus Siap Transfer</span>
                <x-icon name="package-plus" class="w-4 h-4 text-[#2563EB]" />
            </div>
            <p class="text-2xl font-bold text-[#111816] tabular-nums">{{ $surplusUnits }} Unit</p>
            <p class="text-xs text-[#5F6E69]">Di atas 100% target posko sumber</p>
        </div>

        <div class="surface-card p-5 space-y-1.5">
            <div class="flex items-center justify-between text-xs font-medium text-[#5F6E69]">
                <span>Kas Tersedia (Bebas Reservasi)</span>
                <x-icon name="shield-check" class="w-4 h-4 text-[#0F4C45]" />
            </div>
            <p class="text-2xl font-bold text-[#111816] tabular-nums">{{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['available_cash']) }}</p>
            <p class="text-xs text-[#5F6E69] tabular-nums">Saldo: {{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['cash_balance']) }} | Terpesan: {{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['reserved_cash_committed']) }}</p>
        </div>

        <div class="surface-card p-5 space-y-1.5">
            <div class="flex items-center justify-between text-xs font-medium text-[#5F6E69]">
                <span>Antrean HITL Aktif</span>
                <x-icon name="clock" class="w-4 h-4 text-[#C2410C]" />
            </div>
            <p class="text-2xl font-bold text-[#111816] tabular-nums">{{ $pendingApprovalCount }}</p>
            <p class="text-xs text-[#5F6E69]">{{ $approvedReadyCount }} item siap eksekusi | {{ $pendingVerifyCount }} barang belum cek fisik</p>
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Posko Snapshot --}}
        <section class="lg:col-span-7 surface-card overflow-hidden">
            <div class="px-5 py-4 border-b border-[#E2E7E5] flex items-center justify-between">
                <h2 class="text-base font-bold text-[#111816]">Ringkasan Status Tiap Posko</h2>
                <a href="{{ route('inventaris') }}" class="text-xs font-semibold text-[#0F4C45] hover:underline">Lihat matriks lengkap</a>
            </div>
            <ul class="divide-y divide-[#E2E7E5]">
                @foreach ($poskos as $p)
                    @php
                        $cov = $p['coverage_pct'] ?? 0;
                        $barColor = match ($p['status']) {
                            'Defisit Kritis' => '#DC2626',
                            'Defisit' => '#D97706',
                            'Surplus' => '#2563EB',
                            'Aman' => '#059669',
                            default => '#64748B',
                        };
                    @endphp
                    <li class="px-5 py-4 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-sm text-[#111816]">{{ $p['name'] }}</p>
                                <p class="text-xs text-[#5F6E69]">{{ $p['address_label'] }} · {{ $p['headcount_kk'] }} KK · {{ count($p['items']) }} item terpantau</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <x-status-badge :status="$p['status']" />
                                <a href="{{ route('peta') }}" class="text-xs font-semibold text-[#46544F] hover:text-[#0F4C45]">Peta</a>
                            </div>
                        </div>
                        @if ($p['coverage_pct'] !== null)
                            <div class="flex items-center gap-2.5 text-[11px] text-[#5F6E69]">
                                <div class="flex-1 h-2 bg-[#EEF1F0] rounded-full overflow-hidden">
                                    <div class="h-full rounded-full" style="width: {{ min(100, $cov) }}%; background-color: {{ $barColor }}"></div>
                                </div>
                                <span class="font-semibold tabular-nums text-[#111816] w-10 text-right">{{ $cov }}%</span>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- Recent Audit Log --}}
        <section class="lg:col-span-5 surface-card overflow-hidden">
            <div class="px-5 py-4 border-b border-[#E2E7E5] flex items-center justify-between">
                <h2 class="text-base font-bold text-[#111816]">Jejak Audit Terbaru</h2>
                <a href="{{ route('approval') }}" class="text-xs font-semibold text-[#0F4C45] hover:underline">Ke Approval</a>
            </div>
            @if ($recentLogs->isEmpty())
                <div class="p-6 text-xs text-[#5F6E69] text-center">Belum ada aktivitas operasional tercatat.</div>
            @else
                <ul class="divide-y divide-[#E2E7E5]">
                    @foreach ($recentLogs as $log)
                        <li class="px-5 py-3 text-xs space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[11px] font-semibold text-[#0F4C45]">{{ $log->action_type }}</span>
                                <span class="text-[#5F6E69] tabular-nums">{{ $log->created_at?->timezone('Asia/Jakarta')->format('H:i') }} WIB</span>
                            </div>
                            <p class="text-[#46544F] leading-relaxed">{{ $log->summary }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    {{-- Stacked Cash Bar & Reconciliation --}}
    @php
        $totalCash = max(1, (int) $reconciliation['total_cash_received']);
        $pctExecuted = round(($reconciliation['executed_cash_spent'] / $totalCash) * 100, 1);
        $pctReserved = round(($reconciliation['reserved_cash_committed'] / $totalCash) * 100, 1);
        $pctAvail = max(0, round(100 - $pctExecuted - $pctReserved, 1));
    @endphp
    <section class="mt-6 surface-card p-5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs space-y-1">
                <p class="font-bold text-sm text-[#111816]">Distribusi &amp; Rekonsiliasi Kas Real-Time</p>
                <p class="text-[#46544F] tabular-nums">
                    Kas Diterima ({{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['total_cash_received']) }})
                    − Belanja Dieksekusi ({{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['executed_cash_spent']) }})
                    = Saldo Kas ({{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['cash_balance']) }})
                </p>
            </div>
            @if ($reconciliation['is_balanced'])
                <x-status-badge status="Aman" label="Kas Seimbang" />
            @else
                <x-status-badge status="Defisit Kritis" label="Perlu Cek Rekonsiliasi" />
            @endif
        </div>

        <div class="w-full h-3.5 rounded-full bg-[#EEF1F0] overflow-hidden flex" role="img" aria-label="Proporsi kas: dibelanjakan {{ $pctExecuted }}%, terpesan {{ $pctReserved }}%, tersedia {{ $pctAvail }}%">
            @if ($pctExecuted > 0)
                <div class="h-full bg-[#047857]" style="width: {{ $pctExecuted }}%" title="Belanja Dieksekusi: {{ $pctExecuted }}%"></div>
            @endif
            @if ($pctReserved > 0)
                <div class="h-full bg-[#C2410C]" style="width: {{ $pctReserved }}%" title="Terpesan (Approved): {{ $pctReserved }}%"></div>
            @endif
            @if ($pctAvail > 0)
                <div class="h-full bg-[#0F4C45]" style="width: {{ $pctAvail }}%" title="Kas Tersedia: {{ $pctAvail }}%"></div>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-[11px] font-medium text-[#46544F] tabular-nums">
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-[2px] bg-[#047857]" aria-hidden="true"></span>Dibelanjakan: {{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['executed_cash_spent']) }} ({{ $pctExecuted }}%)</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-[2px] bg-[#C2410C]" aria-hidden="true"></span>Terpesan: {{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['reserved_cash_committed']) }} ({{ $pctReserved }}%)</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-[2px] bg-[#0F4C45]" aria-hidden="true"></span>Tersedia: {{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['available_cash']) }} ({{ $pctAvail }}%)</span>
        </div>
    </section>
    @endif
@endsection
