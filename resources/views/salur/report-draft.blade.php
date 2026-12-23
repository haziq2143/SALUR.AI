@extends('layouts.app')

@section('title', $activeRole === 'COORDINATOR' ? 'Draf Laporan Transparansi' : 'Laporan Publik')
@section('page_title', $activeRole === 'COORDINATOR' ? 'Draf Laporan & Prasyarat Publikasi' : 'Laporan Publik')

@section('header_actions')
    @if ($activeRole === 'COORDINATOR')
        <button type="button" id="btn-generate-draft" class="btn-secondary">
            <x-icon name="file-text" class="w-4 h-4" />
            <span>Buat Draf Baru</span>
        </button>
    @endif
    <a href="{{ route('laporan') }}" class="btn-primary">
        <x-icon name="lock" class="w-4 h-4" />
        <span>Lihat Laporan Publik</span>
    </a>
@endsection

@section('content')
    @if ($activeRole === 'COORDINATOR')

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left: Reconciliation & Prerequisite checklist --}}
        <section class="lg:col-span-5 space-y-5">
            <div class="surface-card p-5 space-y-3">
                <h2 class="text-sm font-bold text-[#111816]">Rekonsiliasi Kas Kumulatif</h2>
                <dl class="text-xs space-y-2 tabular-nums">
                    <div class="flex justify-between"><dt class="text-[#5F6E69]">Total Kas Diterima</dt><dd class="font-semibold">{{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['total_cash_received']) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-[#5F6E69]">Belanja Dieksekusi (EXECUTED)</dt><dd class="font-semibold text-[#B91C1C]">- {{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['executed_cash_spent']) }}</dd></div>
                    <div class="flex justify-between pt-2 border-t border-[#E2E7E5]"><dt class="font-bold text-[#111816]">Saldo Kas Tercatat</dt><dd class="font-bold text-[#111816]">{{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['cash_balance']) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-[#5F6E69]">Dana Terpesan (APPROVED)</dt><dd class="font-semibold text-[#9A3412]">{{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['reserved_cash_committed']) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-[#5F6E69]">Kas Tersedia</dt><dd class="font-bold text-[#0F4C45]">{{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['available_cash']) }}</dd></div>
                </dl>
                <div class="pt-1">
                    @if ($reconciliation['is_balanced'])
                        <x-status-badge status="Aman" label="Persamaan Seimbang" />
                    @else
                        <x-status-badge status="Defisit Kritis" label="Tidak Seimbang" />
                    @endif
                </div>
            </div>

            <div class="surface-card p-5 space-y-3">
                <h2 class="text-sm font-bold text-[#111816]">Checklist Prasyarat Publikasi</h2>
                <ul class="text-xs space-y-2.5">
                    <li class="flex items-start justify-between gap-2">
                        <span>Item PENDING / STALE / CONFLICT</span>
                        <span class="font-bold tabular-nums {{ $prereq['blocking_items'] === 0 ? 'text-[#047857]' : 'text-[#B91C1C]' }}">
                            {{ $prereq['blocking_items'] }} {{ $prereq['blocking_items'] === 0 ? '(Lolos)' : '(Blokir)' }}
                        </span>
                    </li>
                    <li class="flex items-start justify-between gap-2">
                        <span>Item APPROVED belum dieksekusi</span>
                        <span class="font-bold tabular-nums {{ $prereq['approved_not_executed'] === 0 ? 'text-[#047857]' : 'text-[#B45309]' }}">
                            {{ $prereq['approved_not_executed'] }}
                        </span>
                    </li>
                    <li class="flex items-start justify-between gap-2">
                        <span>Barang masuk belum cek fisik</span>
                        <span class="font-bold tabular-nums {{ $prereq['pending_verify_incoming'] === 0 ? 'text-[#047857]' : 'text-[#B45309]' }}">
                            {{ $prereq['pending_verify_incoming'] }} unit
                        </span>
                    </li>
                </ul>
                @if ($prereq['blocking_items'] > 0)
                    <a href="{{ route('approval') }}" class="btn-secondary w-full text-xs">Selesaikan di Approval &amp; Eksekusi</a>
                @endif
            </div>
        </section>

        {{-- Right: Draft preview & Publish --}}
        <section class="lg:col-span-7 surface-card p-5 space-y-4">
            @if (!$draft)
                <div class="py-10 text-center space-y-3">
                    <x-icon name="file-text" class="w-8 h-8 mx-auto text-[#5F6E69]" />
                    <h2 class="text-base font-bold text-[#111816]">Belum ada draf laporan aktif</h2>
                    <p class="text-xs text-[#5F6E69] max-w-md mx-auto">Buat draf laporan untuk menghasilkan ringkasan kumulatif dari data kas, stok, dan alokasi yang sudah dieksekusi.</p>
                    @if ($activeRole === 'COORDINATOR')
                        <button type="button" data-trigger-draft class="btn-primary">Buat Draf Laporan</button>
                    @endif
                </div>
            @else
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#E2E7E5]">
                    <div>
                        <h2 class="text-base font-bold text-[#111816]">Draf Snapshot Versi {{ $draft->version_no }}</h2>
                        <p class="text-xs text-[#5F6E69]">Saat dipublikasikan, versi sebelumnya otomatis berubah menjadi <strong>SUPERSEDED</strong>.</p>
                    </div>
                    <x-status-badge status="DRAFT" />
                </div>

                <div class="rounded-[8px] border border-[#E2E7E5] bg-[#F7F8F7] p-4 text-xs text-[#111816] whitespace-pre-line leading-relaxed font-mono">{{ $draft->narrative_md }}</div>

                <form id="publish-report-form" class="space-y-3 pt-2 border-t border-[#E2E7E5]">
                    <div>
                        <label for="approver-name" class="block text-xs font-semibold mb-1">Nama Penanggung Jawab (Koordinator)</label>
                        <input id="approver-name" type="text" required value="Koordinator Demo" class="field-input">
                    </div>

                    @if ($prereq['requires_ack'])
                        <label class="flex items-start gap-2.5 text-xs bg-[#FFFBEB] border border-[#FCD34D] text-[#B45309] rounded-[8px] p-3">
                            <input id="ack-pending" type="checkbox" required class="mt-0.5 accent-[#C2410C]">
                            <span>Saya menyatakan keterbukaan publik bahwa laporan ini diterbitkan saat masih ada item APPROVED belum dieksekusi atau barang masuk belum cek fisik.</span>
                        </label>
                    @endif

                    <div class="flex flex-wrap justify-end gap-2">
                        <button type="submit"
                                class="btn-hitl"
                                @if(!$prereq['can_publish'] || $activeRole !== 'COORDINATOR') disabled @endif>
                            <x-icon name="lock" class="w-4 h-4" />
                            <span>Setujui &amp; Publikasikan Snapshot Demo</span>
                        </button>
                    </div>
                </form>
            @endif
        </section>
    </div>
    @else
        <section class="surface-card p-8 text-center space-y-3">
            <x-icon name="lock" class="w-8 h-8 mx-auto text-[#5F6E69]" />
            <h2 class="text-base font-bold text-[#111816]">Pembuatan dan publikasi draf hanya tersedia untuk Koordinator.</h2>
            <p class="text-sm text-[#5F6E69]">Laporan yang sudah dipublikasikan dapat dilihat di halaman publik.</p>
            <a href="{{ route('laporan') }}" class="btn-primary">Buka Laporan Publik</a>
        </section>
    @endif
@endsection

@if ($activeRole === 'COORDINATOR')
@push('scripts')
    <script>
        const createDraft = async (btn) => {
            const restore = window.SalurApp.setButtonProgress(btn, 'Membuat Draf...');
            try {
                await window.SalurApp.apiFetch('/api/reports/draft', { method: 'POST' });
                window.SalurApp.setButtonSuccess(btn, 'Draf Siap');
                window.SalurApp.showToast('Draf laporan kumulatif berhasil dibuat.', 'success');
                window.setTimeout(() => window.location.reload(), 650);
            } catch (err) {
                window.SalurApp.showToast(err.message, 'error');
                restore();
            }
        };
        document.getElementById('btn-generate-draft')?.addEventListener('click', (e) => createDraft(e.currentTarget));
        document.querySelectorAll('[data-trigger-draft]').forEach((b) => b.addEventListener('click', () => createDraft(b)));

        document.getElementById('publish-report-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = e.currentTarget.querySelector('button[type="submit"]');
            const restore = window.SalurApp.setButtonProgress(submitBtn, 'Mempublikasikan...');
            const ackEl = document.getElementById('ack-pending');
            const draftId = @json($draft?->id);
            try {
                await window.SalurApp.apiFetch(`/api/reports/${draftId}/publish`, {
                    method: 'POST',
                    body: JSON.stringify({
                        approver_name: document.getElementById('approver-name').value.trim(),
                        ack_pending: ackEl ? ackEl.checked : false,
                    }),
                });
                window.SalurApp.setButtonSuccess(submitBtn, 'Dipublikasikan');
                window.SalurApp.showToast('Snapshot laporan berhasil dipublikasikan.', 'success');
                window.setTimeout(() => window.location.href = '{{ route('laporan') }}', 750);
            } catch (err) {
                window.SalurApp.showToast(err.message, 'error');
                restore();
            }
        });
    </script>
@endpush
    @endif
