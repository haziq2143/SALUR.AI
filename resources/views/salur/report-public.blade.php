@extends('layouts.app')

@section('title', 'Laporan Transparansi Publik')
@section('page_title', 'Laporan Transparansi Publik')

@section('header_actions')
    @if ($report)
        <button type="button" onclick="window.print()" class="btn-secondary text-xs min-h-[36px] no-print">
            <x-icon name="printer" class="w-3.5 h-3.5" />
            <span>Cetak / PDF</span>
        </button>
    @endif
    @if ($versions->isNotEmpty())
        <form method="GET" action="{{ route('laporan') }}" class="flex items-center gap-2 no-print">
            <label for="version-select" class="text-xs font-medium text-[#5F6E69]">Versi:</label>
            <select id="version-select" name="version" onchange="this.form.submit()" class="field-input py-1.5 min-h-[36px] text-xs w-auto">
                @foreach ($versions as $v)
                    <option value="{{ $v->version_no }}" {{ $report && $report->version_no === $v->version_no ? 'selected' : '' }}>
                        v{{ $v->version_no }} ({{ $v->status }})
                    </option>
                @endforeach
            </select>
        </form>
    @endif
@endsection

@section('content')
    @if (!$report)
        <section class="surface-card p-10 text-center space-y-3">
            <x-icon name="lock" class="w-8 h-8 mx-auto text-[#5F6E69]" />
            <h2 class="text-base font-bold text-[#111816]">Belum ada snapshot laporan dipublikasikan</h2>
            <p class="text-sm text-[#5F6E69] max-w-md mx-auto">
                Koordinator harus meninjau prasyarat di menu Draf Laporan dan menekan publikasi sebelum snapshot tampil di halaman publik ini.
            </p>
            <a href="{{ route('laporan.draft') }}" class="btn-secondary">Buka Draf Laporan</a>
        </section>
    @else
        @php
            $snap = is_array($report->snapshot_json) ? $report->snapshot_json : [];
            $r = $snap['reconciliation'] ?? $reconciliation;
        @endphp

        {{-- Approval Seal Banner --}}
        <section class="surface-card p-5 mb-6 flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-[6px] bg-[#D1FAE5] border border-[#10B981] text-[#065F46] text-xs font-bold">
                        <x-icon name="lock" class="w-3.5 h-3.5" />
                        <span>DISETUJUI KOORDINATOR · DATA DEMO</span>
                    </span>
                    <x-status-badge :status="$report->status" />
                    <span class="text-xs font-semibold text-[#5F6E69]">Versi {{ $report->version_no }}</span>
                </div>
                <p class="text-xs text-[#46544F]">
                    Disetujui oleh <strong>{{ $report->approved_by }}</strong> pada {{ $report->published_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB.
                    Laporan ini merupakan catatan snapshot yang disetujui koordinator pada simulasi PADECO 2026 (bukan hasil audit independen pihak ketiga).
                </p>
            </div>
        </section>

        {{-- Canonical SHA-256 Hash Card + Client-Side Verification --}}
        <section class="surface-card p-4 mb-6 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#5F6E69]">Hash Integritas Kanonis (SHA-256)</p>
                    <p id="expected-hash" class="font-mono text-xs text-[#111816] break-all mt-0.5">{{ $report->snapshot_hash }}</p>
                </div>
                <div class="flex flex-wrap gap-2 shrink-0 no-print">
                    <button type="button" id="btn-verify-hash" class="btn-primary text-xs min-h-[36px]">
                        <x-icon name="shield-check" class="w-3.5 h-3.5" />
                        <span>Cek Integritas</span>
                    </button>
                    <button type="button" data-copy-text="{{ $report->snapshot_hash }}" class="btn-secondary text-xs min-h-[36px]">
                        <x-icon name="copy" class="w-3.5 h-3.5" />
                        <span>Salin Hash</span>
                    </button>
                </div>
            </div>
            <div id="hash-verify-result" class="hidden rounded-[8px] border px-3 py-2 text-xs font-medium" role="status"></div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7 space-y-6">
                {{-- Cumulative Reconciliation --}}
                <section class="surface-card p-5 space-y-3">
                    <h2 class="text-base font-bold text-[#111816]">Rekonsiliasi Kas Kumulatif (Snapshot v{{ $report->version_no }})</h2>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs tabular-nums">
                        <div class="bg-[#F7F8F7] border border-[#E2E7E5] rounded-[8px] p-3">
                            <dt class="text-[#5F6E69]">Total Kas Diterima</dt>
                            <dd class="text-base font-bold text-[#111816] mt-0.5">{{ \App\Services\LogisticsCalculator::formatRupiah((int) ($r['total_cash_received'] ?? 0)) }}</dd>
                        </div>
                        <div class="bg-[#F7F8F7] border border-[#E2E7E5] rounded-[8px] p-3">
                            <dt class="text-[#5F6E69]">Belanja Selesai (EXECUTED)</dt>
                            <dd class="text-base font-bold text-[#B91C1C] mt-0.5">{{ \App\Services\LogisticsCalculator::formatRupiah((int) ($r['executed_cash_spent'] ?? 0)) }}</dd>
                        </div>
                        <div class="bg-[#F7F8F7] border border-[#E2E7E5] rounded-[8px] p-3">
                            <dt class="text-[#5F6E69]">Saldo Kas Tercatat</dt>
                            <dd class="text-base font-bold text-[#111816] mt-0.5">{{ \App\Services\LogisticsCalculator::formatRupiah((int) ($r['cash_balance'] ?? 0)) }}</dd>
                        </div>
                        <div class="bg-[#F7F8F7] border border-[#E2E7E5] rounded-[8px] p-3">
                            <dt class="text-[#5F6E69]">Dana Terpesan (APPROVED)</dt>
                            <dd class="text-base font-bold text-[#9A3412] mt-0.5">{{ \App\Services\LogisticsCalculator::formatRupiah((int) ($r['reserved_cash_committed'] ?? 0)) }}</dd>
                        </div>
                    </dl>
                </section>

                {{-- Executed Actions in Snapshot --}}
                <section class="surface-card p-5 space-y-4">
                    <h2 class="text-base font-bold text-[#111816]">Ringkasan Eksekusi dalam Snapshot</h2>

                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#5F6E69] mb-2">Redistribusi Antar-Posko (Selesai)</h3>
                        @if (empty($snap['executed_transfers']))
                            <p class="text-xs text-[#5F6E69]">Belum ada transfer antar-posko yang selesai saat snapshot ini dikunci.</p>
                        @else
                            <ul class="space-y-1.5 text-xs">
                                @foreach ($snap['executed_transfers'] as $tr)
                                    <li class="bg-[#F7F8F7] border border-[#E2E7E5] rounded-[6px] px-3 py-2 flex justify-between gap-2">
                                        <span><strong>{{ $tr['item'] }}</strong> ({{ $tr['from'] }} ke {{ $tr['to'] }})</span>
                                        <span class="font-bold tabular-nums">{{ $tr['executed_qty'] }} {{ $tr['unit'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#5F6E69] mb-2">Belanja Tunai (Selesai)</h3>
                        @if (empty($snap['executed_purchases']))
                            <p class="text-xs text-[#5F6E69]">Belum ada belanja tunai yang selesai saat snapshot ini dikunci.</p>
                        @else
                            <ul class="space-y-1.5 text-xs">
                                @foreach ($snap['executed_purchases'] as $pu)
                                    <li class="bg-[#F7F8F7] border border-[#E2E7E5] rounded-[6px] px-3 py-2 flex justify-between gap-2">
                                        <span><strong>{{ $pu['executed_qty'] }} {{ $pu['unit'] }} {{ $pu['item'] }}</strong> ke {{ $pu['to'] }}</span>
                                        <span class="font-bold tabular-nums">{{ \App\Services\LogisticsCalculator::formatRupiah((int) $pu['actual_cost']) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </section>
            </div>

            {{-- Public Audit Log (never exposes private donor_name) --}}
            <aside class="lg:col-span-5 surface-card overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E2E7E5]">
                    <h2 class="text-sm font-bold text-[#111816]">Log Audit Operasional</h2>
                    <p class="text-xs text-[#5F6E69]">Catatan aktivitas sistem tanpa menampilkan nama pribadi donatur.</p>
                </div>
                <ul class="divide-y divide-[#E2E7E5] max-h-[520px] overflow-y-auto">
                    @foreach ($logs as $log)
                        <li class="px-5 py-3 text-xs space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[11px] font-semibold text-[#0F4C45]">{{ $log->action_type }}</span>
                                <span class="text-[#5F6E69] tabular-nums">{{ $log->created_at?->timezone('Asia/Jakarta')->format('d M, H:i') }} WIB</span>
                            </div>
                            <p class="text-[#46544F] leading-relaxed">{{ $log->summary }}</p>
                        </li>
                    @endforeach
                </ul>
            </aside>
        </div>
    @endif
@endsection

@if ($report)
    @php
        $verifyPayload = [
            'campaign_id' => $report->campaign_id,
            'version_no' => $report->version_no,
            'published_at' => $report->published_at?->utc()->toIso8601String(),
            'approved_by' => $report->approved_by,
            'snapshot_json' => $report->snapshot_json,
        ];
    @endphp
    @push('scripts')
        <script>
            (() => {
                const payload = @json($verifyPayload);
                const expected = @json($report->snapshot_hash);

                const sortKeys = (val) => {
                    if (Array.isArray(val)) return val.map(sortKeys);
                    if (val !== null && typeof val === 'object') {
                        const out = {};
                        Object.keys(val).sort().forEach((k) => {
                            out[k] = sortKeys(val[k]);
                        });
                        return out;
                    }
                    return val;
                };

                document.getElementById('btn-verify-hash')?.addEventListener('click', async () => {
                    const box = document.getElementById('hash-verify-result');
                    if (!window.crypto?.subtle) {
                        box.className = 'rounded-[8px] border border-[#FCD34D] bg-[#FFFBEB] text-[#B45309] px-3 py-2 text-xs font-medium';
                        box.textContent = 'Browser ini tidak mengizinkan Web Crypto API di konteks non-HTTPS.';
                        return;
                    }

                    const canonical = JSON.stringify(sortKeys(payload));
                    const bytes = new TextEncoder().encode(canonical);
                    const digest = await window.crypto.subtle.digest('SHA-256', bytes);
                    const computed = Array.from(new Uint8Array(digest)).map((b) => b.toString(16).padStart(2, '0')).join('');

                    if (computed === expected) {
                        window.SalurApp.setButtonSuccess(document.getElementById('btn-verify-hash'), 'Cocok', 2400);
                        box.className = 'rounded-[8px] border border-[#6EE7B7] bg-[#ECFDF5] text-[#047857] px-3 py-2 text-xs font-medium';
                        box.textContent = `Cocok. Hash dihitung ulang di browser: ${computed.slice(0, 16)}... sama persis dengan hash snapshot server.`;
                    } else {
                        box.className = 'rounded-[8px] border border-[#FCA5A5] bg-[#FEF2F2] text-[#B91C1C] px-3 py-2 text-xs font-medium';
                        box.textContent = `Tidak cocok. Hasil browser: ${computed.slice(0, 16)}... berbeda dari hash tersimpan (${String(expected).slice(0, 16)}...).`;
                    }
                });
            })();
        </script>
    @endpush
@endif
