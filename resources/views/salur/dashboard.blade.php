@extends('layouts.app')

@section('title', 'Dasbor Operasional')
@section('page_title', 'Dasbor Operasional')

@section('header_actions')
    <a href="{{ route('intake') }}" class="btn-secondary">
        <x-icon name="inbox" class="w-4 h-4" />
        <span>Input Logistik</span>
    </a>
    <a href="{{ route('alokasi') }}" class="btn-primary">
        <x-icon name="cpu" class="w-4 h-4" />
        <span>Jalankan Analisis AI</span>
    </a>
@endsection

@section('content')
    <x-role-notice :allowed="['VOLUNTEER', 'COORDINATOR']" :active-role="$activeRole" action-label="mengelola operasional posko" />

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
                    <li class="px-5 py-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold text-sm text-[#111816]">{{ $p['name'] }}</p>
                            <p class="text-xs text-[#5F6E69]">{{ $p['address_label'] }} · {{ $p['headcount_kk'] }} KK · {{ count($p['items']) }} item terpantau</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <x-status-badge :status="$p['status']" />
                            <a href="{{ route('peta') }}" class="text-xs font-semibold text-[#46544F] hover:text-[#0F4C45]">Peta</a>
                        </div>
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

    {{-- Cash reconciliation strip --}}
    <section class="mt-6 surface-card p-5 flex flex-wrap items-center justify-between gap-4">
        <div class="text-xs space-y-1">
            <p class="font-bold text-sm text-[#111816]">Status Rekonsiliasi Kas Real-Time</p>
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
    </section>
@endsection
