@extends('layouts.app')

@section('title', $activeRole === 'COORDINATOR' ? 'Saran AI Alokasi' : ($activeRole === 'VOLUNTEER' ? 'Eksekusi Redistribusi' : 'Portal Donatur'))
@section('page_title', $activeRole === 'COORDINATOR' ? 'Saran AI Alokasi & Redistribusi' : ($activeRole === 'VOLUNTEER' ? 'Eksekusi Redistribusi' : 'Portal Donatur'))

@section('header_actions')
    @if ($activeRole === 'COORDINATOR')
        <button type="button" id="btn-run-allocation" class="btn-hitl btn-ai-chase">
            <x-icon name="cpu" class="w-4 h-4" />
            <span>Jalankan Analisis Ulang</span>
        </button>
    @endif
    @if ($activeRole !== 'DONOR')
        <a href="{{ route('approval') }}" class="btn-secondary">
            <x-icon name="shield-check" class="w-4 h-4" />
            <span>Antrean Approval</span>
        </a>
    @endif
@endsection

@section('content')
    @if ($activeRole === 'COORDINATOR')

        <section class="surface-card p-6 mb-6" id="ask-ai-panel">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-xl font-bold text-[#111816]">Tanya AI</h2>
                    <p class="mt-1 text-sm leading-relaxed text-[#5F6E69]">Gemini menjawab dari snapshot data tervalidasi. Ia tidak mengubah stok, kas, atau rencana alokasi.</p>
                </div>
                <span class="shrink-0 px-2 py-1 rounded-[4px] bg-[#EEF1F0] text-[#46544F] text-xs font-semibold">Gemini Live</span>
            </div>
            @if (!empty($poskoContext))
                <div class="mt-4 rounded-[8px] border border-[#83B7AD] bg-[#F3F8F7] px-4 py-3">
                    <p class="text-sm font-semibold text-[#0F4C45]">Percakapan difokuskan: {{ $poskoContext->name }}</p>
                    <p class="mt-0.5 text-xs text-[#5F6E69]">Jawaban AI akan membatasi konteks pada posko ini.</p>
                </div>
            @endif
            <div class="mt-4 flex flex-wrap gap-2" aria-label="Pertanyaan cepat">
                <button type="button" class="ask-ai-chip rounded-full border border-[#C9D2CF] bg-white px-3 py-1.5 text-xs font-semibold text-[#46544F] hover:border-[#0F4C45]" data-question="Posko mana paling kritis dan kenapa?">Posko paling kritis?</button>
                <button type="button" class="ask-ai-chip rounded-full border border-[#C9D2CF] bg-white px-3 py-1.5 text-xs font-semibold text-[#46544F] hover:border-[#0F4C45]" data-question="Ringkas kebutuhan dan sisa bantuan pada posko ini.">Ringkas posko ini</button>
                <button type="button" class="ask-ai-chip rounded-full border border-[#C9D2CF] bg-white px-3 py-1.5 text-xs font-semibold text-[#46544F] hover:border-[#0F4C45]" data-question="Apa risiko utama jika rencana ini belum diproses?">Apa risikonya?</button>
            </div>
            <div id="ask-ai-answer" class="hidden mt-5 max-w-5xl space-y-4"></div>
            <p id="ask-ai-snapshot" class="hidden mt-2 text-xs text-[#6B7773]"></p>
            <form id="ask-ai-form" class="mt-5 flex flex-wrap gap-2">
                <input id="ask-ai-question" type="text" maxlength="1000" required class="field-input flex-1 min-w-[240px] text-base" placeholder="Contoh: posko mana paling prioritas dan kenapa?" />
                <button id="ask-ai-submit" type="submit" class="btn-hitl shrink-0 text-base px-5">Tanya</button>
            </form>
        </section>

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
                        <summary class="cursor-pointer text-xs font-semibold text-[#46544F]">Detail proses (opsional)</summary>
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
    @elseif ($activeRole === 'VOLUNTEER')
        <section class="surface-card p-8 text-center space-y-3">
            <x-icon name="shield-check" class="w-8 h-8 mx-auto text-[#0F4C45]" />
            <h2 class="text-base font-bold text-[#111816]">Analisis alokasi hanya dapat dijalankan Koordinator.</h2>
            <p class="text-sm text-[#5F6E69]">Sebagai Relawan, buka antrean untuk mengeksekusi redistribusi yang sudah disetujui.</p>
            <a href="{{ route('approval') }}" class="btn-primary">Buka Eksekusi Redistribusi</a>
        </section>
    @else
        <section class="surface-card p-8 text-center space-y-3">
            <x-icon name="lock" class="w-8 h-8 mx-auto text-[#5F6E69]" />
            <h2 class="text-base font-bold text-[#111816]">Analisis alokasi tidak tersedia untuk peran Donatur.</h2>
            <a href="{{ route('portal') }}" class="btn-primary">Buka Portal Donatur</a>
        </section>
    @endif
@endsection

@if ($activeRole === 'COORDINATOR')
@push('scripts')
    <script>
        const askAiForm = document.getElementById('ask-ai-form');
        const contextualPoskoId = new URLSearchParams(window.location.search).get('posko_id');

        document.querySelectorAll('.ask-ai-chip').forEach((chip) => {
            chip.addEventListener('click', () => {
                document.getElementById('ask-ai-question').value = chip.dataset.question || '';
                askAiForm?.requestSubmit();
            });
        });

        askAiForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const submit = document.getElementById('ask-ai-submit');
            const question = document.getElementById('ask-ai-question');
            const answer = document.getElementById('ask-ai-answer');
            const snapshot = document.getElementById('ask-ai-snapshot');
            const restore = window.SalurApp.setButtonProgress(submit, 'Memikirkan...');
            answer.replaceChildren();
            const loading = document.createElement('div');
            loading.className = 'animate-pulse rounded-[8px] border border-[#DCE5E2] bg-[#F8FAF9] p-4';
            loading.innerHTML = '<p class="h-4 w-32 rounded bg-[#DCE5E2]"></p><p class="mt-3 h-4 w-11/12 rounded bg-[#E8ECEB]"></p><p class="mt-2 h-4 w-3/4 rounded bg-[#E8ECEB]"></p>';
            answer.appendChild(loading);
            answer.classList.remove('hidden');
            snapshot.classList.add('hidden');

            try {
                const res = await window.SalurApp.apiFetch('/api/allocations/ask-ai', {
                    method: 'POST',
                    body: JSON.stringify({ question: question.value, posko_id: contextualPoskoId ? Number(contextualPoskoId) : null }),
                });
                answer.replaceChildren();
                const sections = [
                    { title: 'Fakta', key: 'Fakta:', color: 'border-[#83B7AD] bg-[#F3F8F7]' },
                    { title: 'Rekomendasi', key: 'Rekomendasi:', color: 'border-[#F0CFA3] bg-[#FFF9EE]' },
                    { title: 'Batasan', key: 'Batasan:', color: 'border-[#C9D2CF] bg-[#F6F7F7]' },
                ];

                const addFallbackCard = (text) => {
                    const card = document.createElement('div');
                    card.className = 'rounded-[8px] border border-[#C9D2CF] bg-[#F8FAF9] p-5 text-sm leading-7 whitespace-pre-line break-words';
                    card.textContent = text;
                    answer.appendChild(card);
                };

                const parsed = [];
                sections.forEach((section, index) => {
                    const start = res.answer.indexOf(section.key);
                    if (start < 0) return;
                    const next = sections.slice(index + 1).map((nextSection) => res.answer.indexOf(nextSection.key)).filter((position) => position > start);
                    const end = next.length ? Math.min(...next) : res.answer.length;
                    parsed.push({
                        ...section,
                        text: res.answer.slice(start + section.key.length, end).trim(),
                    });
                });

                if (parsed.length) {
                    parsed.forEach((section) => {
                        const card = document.createElement('div');
                        card.className = `rounded-[8px] border p-5 ${section.color}`;
                        const title = document.createElement('p');
                        title.className = 'mb-2 text-sm font-bold text-[#111816]';
                        title.textContent = section.title;
                        const body = document.createElement('p');
                        body.className = 'whitespace-pre-line break-words text-sm leading-7 text-[#46544F]';
                        body.textContent = section.text;
                        card.append(title, body);
                        answer.appendChild(card);
                    });
                } else {
                    addFallbackCard(res.answer);
                }
                answer.classList.remove('hidden');
                if (res.snapshot_at) {
                    snapshot.textContent = `Snapshot data: ${new Date(res.snapshot_at).toLocaleString('id-ID')}`;
                    snapshot.classList.remove('hidden');
                }
                restore();
                window.SalurApp.setButtonSuccess(submit, 'Terjawab', 1400);
            } catch (err) {
                window.SalurApp.showToast(err.message, 'error');
                answer.replaceChildren();
                const errorCard = document.createElement('div');
                errorCard.className = 'rounded-[8px] border border-[#E6A9A9] bg-[#FFF4F4] p-4';
                const title = document.createElement('p');
                title.className = 'font-bold text-[#8A2D2D]';
                title.textContent = 'Jawaban AI belum bisa dimuat';
                const body = document.createElement('p');
                body.className = 'mt-1 text-sm leading-6 text-[#704040]';
                body.textContent = 'Koneksi AI bermasalah atau membutuhkan waktu lebih lama. Silakan coba lagi; ringkasan rencana tetap tersedia di halaman ini.';
                errorCard.append(title, body);
                answer.replaceChildren(errorCard);
                answer.classList.remove('hidden');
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
    @endif
