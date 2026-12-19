@extends('layouts.app')

@section('title', 'Saran AI Alokasi')
@section('page_title', 'Saran AI Alokasi & Redistribusi')

@section('header_actions')
    @if ($activeRole === 'COORDINATOR')
        <button type="button" id="btn-run-allocation" class="btn-hitl">
            <x-icon name="cpu" class="w-4 h-4" />
            <span>Jalankan Analisis Ulang</span>
        </button>
    @endif
    <a href="{{ route('approval') }}" class="btn-secondary">
        <x-icon name="shield-check" class="w-4 h-4" />
        <span>Antrean Approval</span>
    </a>
@endsection

@section('content')
    <x-role-notice :allowed="['COORDINATOR']" :active-role="$activeRole" action-label="menjalankan ulang orkestrasi alokasi AI" />

    @if (!$latestPlan)
        <section class="surface-card p-10 text-center space-y-3">
            <x-icon name="cpu" class="w-8 h-8 mx-auto text-[#0F4C45]" />
            <h2 class="text-base font-bold text-[#111816]">Belum ada rencana alokasi dibuat</h2>
            <p class="text-sm text-[#5F6E69] max-w-md mx-auto">
                Jalankan orkestrasi dua tahap: Tahap 1 memprioritaskan redistribusi surplus antar-posko (Rp 0), Tahap 2 menyusun belanja tunai sesuai kas tersedia dan menandai kekurangan yang diarahkan ke donatur.
            </p>
            @if ($activeRole === 'COORDINATOR')
                <div class="pt-2">
                    <button type="button" data-trigger-run class="btn-hitl">
                        <x-icon name="cpu" class="w-4 h-4" />
                        <span>Jalankan Analisis AI Pertama</span>
                    </button>
                </div>
            @endif
        </section>
    @else
        {{-- Plan summary strip --}}
        <section class="surface-card p-5 mb-6 flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-xs font-bold text-[#0F4C45]">{{ $latestPlan->code }}</span>
                    <span class="px-2 py-0.5 rounded-[4px] bg-[#EEF1F0] text-[#46544F] text-[11px] font-semibold">
                        {{ $latestPlan->engine_mode === 'LLM_ORCHESTRATED' ? 'Gemini + Tool Deterministik' : 'Deterministic Engine (Fallback)' }}
                    </span>
                    <span class="px-2 py-0.5 rounded-[4px] bg-[#FFF4ED] border border-[#FDBA74] text-[#9A3412] text-[11px] font-semibold">
                        Status Plan: {{ $latestPlan->status }}
                    </span>
                </div>
                <p class="text-xs text-[#5F6E69]">
                    Menjalankan ulang akan membatalkan item <strong>PENDING/STALE</strong> lama yang belum disetujui, namun menjaga item <strong>APPROVED/CONFLICT</strong>.
                </p>
            </div>
            <div class="text-right">
                <p class="text-xs text-[#5F6E69]">Estimasi Total Belanja Disarankan</p>
                <p class="text-lg font-bold text-[#111816] tabular-nums">{{ \App\Services\LogisticsCalculator::formatRupiah((int) $latestPlan->total_suggested_cost) }}</p>
            </div>
        </section>

        @php
            $redists = $latestPlan->items->where('allocation_type', 'REDISTRIBUTION')->values();
            $purchases = $latestPlan->items->where('allocation_type', 'CASH_PURCHASE')->values();
            $redirects = $latestPlan->items->where('allocation_type', 'DONOR_REDIRECT')->values();
            $unfunded = $latestPlan->items->where('allocation_type', 'UNFUNDED')->values();
            $traces = is_array($latestPlan->trace_events_json) ? $latestPlan->trace_events_json : [];
        @endphp

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
            <div class="xl:col-span-8 space-y-6">
                {{-- Stage 1: Redistribution --}}
                <section class="surface-card overflow-hidden">
                    <div class="px-5 py-4 border-b border-[#E2E7E5] flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-[#111816]">Tahap 1: Redistribusi Antar-Posko (Rp 0)</h2>
                            <p class="text-xs text-[#5F6E69]">Diprioritaskan berdasarkan surplus terbesar, jarak Haversine terdekat, lalu ID sumber terkecil.</p>
                        </div>
                        <span class="text-xs font-bold text-[#0F4C45] tabular-nums">{{ $redists->count() }} item</span>
                    </div>
                    @if ($redists->isEmpty())
                        <div class="p-6 text-xs text-[#5F6E69] text-center">Tidak ada peluang redistribusi antar-posko saat rencana ini dibuat.</div>
                    @else
                        <ul class="divide-y divide-[#E2E7E5]">
                            @foreach ($redists as $it)
                                <li class="p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="space-y-1 min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-bold text-sm text-[#111816]">{{ $it->suggested_qty }} {{ $it->catalogItem->base_unit }} {{ $it->catalogItem->name }}</span>
                                            <x-status-badge :status="$it->decision" />
                                        </div>
                                        <p class="text-xs text-[#46544F]">
                                            Dari <strong>{{ $it->sourcePosko?->name }}</strong> ke <strong>{{ $it->targetPosko?->name }}</strong>
                                        </p>
                                        <p class="text-xs text-[#5F6E69]">{{ $it->rationale }}</p>
                                    </div>
                                    <span class="text-xs font-bold text-[#047857] shrink-0">Biaya Rp 0</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                {{-- Stage 2: Cash Purchase --}}
                <section class="surface-card overflow-hidden">
                    <div class="px-5 py-4 border-b border-[#E2E7E5] flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-[#111816]">Tahap 2: Daftar Belanja Tunai Prioritas</h2>
                            <p class="text-xs text-[#5F6E69]">Menyesuaikan kas bebas reservasi (greedy). Kekurangan di luar saldo diarahkan ke donatur.</p>
                        </div>
                        <span class="text-xs font-bold text-[#9A3412] tabular-nums">{{ $purchases->count() }} item</span>
                    </div>
                    @if ($purchases->isEmpty())
                        <div class="p-6 text-xs text-[#5F6E69] text-center">Tidak ada usulan belanja tunai pada rencana ini.</div>
                    @else
                        <ul class="divide-y divide-[#E2E7E5]">
                            @foreach ($purchases as $it)
                                <li class="p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="space-y-1 min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-bold text-sm text-[#111816]">{{ $it->suggested_qty }} {{ $it->catalogItem->base_unit }} {{ $it->catalogItem->name }}</span>
                                            <x-status-badge :status="$it->decision" />
                                            @if ($it->is_partial)
                                                <span class="px-2 py-0.5 rounded-[4px] bg-[#FFFBEB] border border-[#FCD34D] text-[#B45309] text-[11px] font-semibold">Parsial</span>
                                            @endif
                                        </div>
                                        <p class="text-xs text-[#46544F]">Tujuan: <strong>{{ $it->targetPosko?->name }}</strong> · Harga est. {{ \App\Services\LogisticsCalculator::formatRupiah((int) $it->est_unit_price_snapshot) }}/{{ $it->catalogItem->base_unit }}</p>
                                        <p class="text-xs text-[#5F6E69]">{{ $it->rationale }}</p>
                                    </div>
                                    <p class="text-sm font-bold text-[#111816] tabular-nums shrink-0">{{ \App\Services\LogisticsCalculator::formatRupiah((int) $it->suggested_cost) }}</p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                {{-- Info-only: Donor Redirect & Unfunded --}}
                @if ($redirects->isNotEmpty() || $unfunded->isNotEmpty())
                    <section class="surface-card overflow-hidden">
                        <div class="px-5 py-4 border-b border-[#E2E7E5]">
                            <h2 class="text-base font-bold text-[#111816]">Arahkan ke Donatur &amp; Belum Terdanai (INFO_ONLY)</h2>
                            <p class="text-xs text-[#5F6E69]">Item ini otomatis ditampilkan di Portal Donatur dan tidak membebani kas kampanye.</p>
                        </div>
                        <ul class="divide-y divide-[#E2E7E5]">
                            @foreach ($redirects->merge($unfunded) as $it)
                                <li class="p-4 sm:px-5 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-semibold text-sm text-[#111816]">{{ $it->suggested_qty }} {{ $it->catalogItem->base_unit }} {{ $it->catalogItem->name }}</span>
                                        <x-status-badge status="INFO_ONLY" :label="$it->allocation_type === 'DONOR_REDIRECT' ? 'Arahkan ke Donatur' : 'Harga / Dana Belum Tersedia'" />
                                    </div>
                                    <p class="text-xs text-[#5F6E69]">Posko: <strong>{{ $it->targetPosko?->name }}</strong>. {{ $it->rationale }}</p>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>

            {{-- System & Agent Execution Trace Panel --}}
            <aside class="xl:col-span-4 bg-[#111816] text-[#EEF1F0] rounded-[10px] border border-[#24302C] overflow-hidden">
                <div class="px-4 py-3 border-b border-[#24302C] flex items-center gap-2">
                    <x-icon name="terminal" class="w-4 h-4 text-[#6EE7B7]" />
                    <h2 class="text-xs font-bold uppercase tracking-wider text-white">System &amp; Agent Execution Trace</h2>
                </div>
                <div class="p-4 space-y-2.5 font-mono text-[11px] leading-relaxed max-h-[540px] overflow-y-auto">
                    @forelse ($traces as $idx => $ev)
                        <div class="border-l-2 border-[#1B7A6E] pl-3 py-0.5 space-y-0.5">
                            <p class="text-[#6EE7B7] font-semibold">
                                {{ is_array($ev) ? ($ev['label'] ?? ('[' . ($ev['step'] ?? 'EVENT') . ']')) : 'LOG' }}
                            </p>
                            <p class="text-[#D1DBD8]">
                                {{ is_array($ev) ? ($ev['detail'] ?? $ev['message'] ?? json_encode($ev)) : $ev }}
                            </p>
                        </div>
                    @empty
                        <p class="text-[#94A39E]">Tidak ada jejak eksekusi tersimpan untuk rencana ini.</p>
                    @endforelse
                </div>
            </aside>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        const runAlloc = async (btn) => {
            btn.disabled = true;
            const prev = btn.innerHTML;
            btn.textContent = 'Menghitung...';
            try {
                await window.SalurApp.apiFetch('/api/allocations/run', { method: 'POST' });
                window.SalurApp.showToast('Rencana alokasi baru selesai disusun.', 'success');
                window.setTimeout(() => window.location.reload(), 550);
            } catch (err) {
                window.SalurApp.showToast(err.message, 'error');
                btn.disabled = false;
                btn.innerHTML = prev;
            }
        };

        document.getElementById('btn-run-allocation')?.addEventListener('click', (e) => runAlloc(e.currentTarget));
        document.querySelectorAll('[data-trigger-run]').forEach((b) =>
            b.addEventListener('click', () => runAlloc(b))
        );
    </script>
@endpush
