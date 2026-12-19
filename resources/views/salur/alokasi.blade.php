@extends('layouts.app')

@section('title', 'Saran AI Alokasi')
@section('page_title', 'Saran AI Alokasi & Redistribusi')

@section('header_actions')
    @if ($activeRole === 'COORDINATOR')
        <button type="button" id="btn-run-allocation" class="btn-hitl btn-ai-chase">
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

    @if ($activeRole === 'COORDINATOR')
        <section class="surface-card p-5 mb-6" id="ask-ai-panel">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-base font-bold text-[#111816]">Tanya AI</h2>
                    <p class="mt-1 text-xs text-[#5F6E69]">Gemini menjawab dari snapshot data tervalidasi. Ia tidak mengubah stok, kas, atau rencana alokasi.</p>
                </div>
                <span class="px-2 py-0.5 rounded-[4px] bg-[#EEF1F0] text-[#46544F] text-[11px] font-semibold">Gemini Live</span>
            </div>
            <div id="ask-ai-answer" class="hidden mt-4 rounded-[8px] border border-[#DCE5E2] bg-[#F8FAF9] p-4 text-sm whitespace-pre-wrap text-[#46544F]"></div>
            <p id="ask-ai-snapshot" class="hidden mt-2 text-[11px] text-[#6B7773]"></p>
            <form id="ask-ai-form" class="mt-4 flex gap-2">
                <input id="ask-ai-question" type="text" maxlength="1000" required class="field-input flex-1" placeholder="Contoh: posko mana paling prioritas dan kenapa?" />
                <button id="ask-ai-submit" type="submit" class="btn-hitl shrink-0">Tanya</button>
            </form>
        </section>
    @endif

    @if (!$latestPlan)
        <section class="surface-card p-10 text-center space-y-3">
            <x-icon name="cpu" class="w-8 h-8 mx-auto text-[#0F4C45]" />
            <h2 class="text-base font-bold text-[#111816]">Belum ada rencana alokasi dibuat</h2>
            <p class="text-sm text-[#5F6E69] max-w-md mx-auto">
                Jalankan orkestrasi dua tahap: Tahap 1 memprioritaskan redistribusi surplus antar-posko (Rp 0), Tahap 2 menyusun belanja tunai sesuai kas tersedia dan menandai kekurangan yang diarahkan ke donatur.
            </p>
            @if ($activeRole === 'COORDINATOR')
                <div class="pt-2">
                    <button type="button" data-trigger-run class="btn-hitl btn-ai-chase">
                        <x-icon name="cpu" class="w-4 h-4" />
                        <span>Jalankan Analisis AI Pertama</span>
                    </button>
                </div>
            @endif
        </section>
    @else
        {{-- Plan summary strip + Cash Saved Callout --}}
        <section class="surface-card p-5 mb-6 grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
            <div class="lg:col-span-6 space-y-1">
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
            <div class="lg:col-span-3 rounded-[8px] border border-[#6EE7B7] bg-[#ECFDF5] px-4 py-2.5">
                <p class="text-[11px] font-semibold text-[#047857]">Kas Dihemat (Redistribusi)</p>
                <p class="text-base font-bold text-[#065F46] tabular-nums">{{ \App\Services\LogisticsCalculator::formatRupiah((int) ($savedByRedistribution ?? 0)) }}</p>
            </div>
            <div class="lg:col-span-3 lg:text-right">
                <p class="text-xs text-[#5F6E69]">Estimasi Belanja Tunai</p>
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

            {{-- User-friendly execution summary --}}
            <aside class="xl:col-span-4 surface-card overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E2E7E5]">
                    <p class="text-xs font-semibold text-[#0F4C45]">Ringkasan proses</p>
                    <h2 class="mt-1 text-base font-bold text-[#111816]">Bagaimana rencana ini disusun?</h2>
                </div>
                <div class="p-5 space-y-4 text-sm">
                    <div class="flex gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#E8F3F1] text-xs font-bold text-[#0F4C45]">1</span>
                        <div>
                            <p class="font-semibold text-[#111816]">Cek kebutuhan posko</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-[#5F6E69]">Sistem memeriksa stok, target kebutuhan, dan prioritas yang belum terpenuhi.</p>
                        </div>
                    </div>
                    <div class="flex gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#E8F3F1] text-xs font-bold text-[#0F4C45]">2</span>
                        <div>
                            <p class="font-semibold text-[#111816]">Cari bantuan yang sudah tersedia</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-[#5F6E69]">
                                {{ $redists->count() }} usulan redistribusi barang dari posko lain ditemukan.
                            </p>
                        </div>
                    </div>
                    <div class="flex gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#E8F3F1] text-xs font-bold text-[#0F4C45]">3</span>
                        <div>
                            <p class="font-semibold text-[#111816]">Gunakan kas lalu arahkan kekurangan</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-[#5F6E69]">
                                {{ $purchases->count() }} usulan belanja tunai dan {{ $redirects->count() + $unfunded->count() }} kebutuhan dialihkan ke donatur atau belum terdanai.
                            </p>
                        </div>
                    </div>

                    <div class="rounded-[8px] border border-[#F0CFA3] bg-[#FFF9EE] p-3">
                        <p class="text-xs font-semibold text-[#7C4A03]">Menunggu keputusan koordinator</p>
                        <p class="mt-1 text-xs leading-relaxed text-[#76552B]">Angka di atas masih usulan. Stok dan kas baru berubah setelah persetujuan dan eksekusi.</p>
                    </div>

                    <details class="rounded-[8px] border border-[#DCE5E2] bg-[#F8FAF9] p-3">
                        <summary class="cursor-pointer text-xs font-semibold text-[#46544F]">Detail teknis untuk pengembang</summary>
                        <div class="mt-3 space-y-2.5 font-mono text-[10px] leading-relaxed max-h-[380px] overflow-y-auto">
                            @forelse ($traces as $ev)
                                <div class="border-l-2 border-[#9DB6AF] pl-3 py-0.5">
                                    <p class="font-semibold text-[#0F4C45]">
                                        {{ is_array($ev) ? ($ev['label'] ?? ('[' . ($ev['step'] ?? 'EVENT') . ']')) : 'LOG' }}
                                    </p>
                                    <p class="mt-0.5 text-[#46544F]">
                                        {{ is_array($ev) ? ($ev['detail'] ?? $ev['message'] ?? json_encode($ev)) : $ev }}
                                    </p>
                                </div>
                            @empty
                                <p class="text-[#5F6E69]">Tidak ada jejak eksekusi tersimpan untuk rencana ini.</p>
                            @endforelse
                        </div>
                    </details>
                </div>
            </aside>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        const askAiForm = document.getElementById('ask-ai-form');
        askAiForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const submit = document.getElementById('ask-ai-submit');
            const question = document.getElementById('ask-ai-question');
            const answer = document.getElementById('ask-ai-answer');
            const snapshot = document.getElementById('ask-ai-snapshot');
            const restore = window.SalurApp.setButtonProgress(submit, 'Memikirkan...');
            answer.classList.add('hidden');
            snapshot.classList.add('hidden');

            try {
                const res = await window.SalurApp.apiFetch('/api/allocations/ask-ai', {
                    method: 'POST',
                    body: JSON.stringify({ question: question.value }),
                });
                answer.textContent = res.answer;
                answer.classList.remove('hidden');
                if (res.snapshot_at) {
                    snapshot.textContent = `Snapshot data: ${new Date(res.snapshot_at).toLocaleString('id-ID')}`;
                    snapshot.classList.remove('hidden');
                }
                restore();
                window.SalurApp.setButtonSuccess(submit, 'Terjawab', 1400);
            } catch (err) {
                window.SalurApp.showToast(err.message, 'error');
                restore();
            }
        });

        const runAlloc = async (btn) => {
            const restore = window.SalurApp.setButtonProgress(btn, 'Menganalisis...');
            try {
                await window.SalurApp.apiFetch('/api/allocations/run', { method: 'POST' });
                window.SalurApp.setButtonSuccess(btn, 'Rencana Siap');
                window.SalurApp.showToast('Rencana alokasi baru selesai disusun.', 'success');
                window.setTimeout(() => window.location.reload(), 650);
            } catch (err) {
                window.SalurApp.showToast(err.message, 'error');
                restore();
            }
        };

        document.getElementById('btn-run-allocation')?.addEventListener('click', (e) => runAlloc(e.currentTarget));
        document.querySelectorAll('[data-trigger-run]').forEach((b) =>
            b.addEventListener('click', () => runAlloc(b))
        );
    </script>
@endpush
