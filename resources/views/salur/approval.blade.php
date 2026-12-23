@extends('layouts.app')

@section('title', $activeRole === 'DONOR' ? 'Portal Donatur' : ($activeRole === 'VOLUNTEER' ? 'Eksekusi Redistribusi' : 'Approval & Eksekusi'))
@section('page_title', $activeRole === 'DONOR' ? 'Portal Donatur' : ($activeRole === 'VOLUNTEER' ? 'Eksekusi Redistribusi' : 'HITL Approval & Eksekusi'))

@section('header_actions')
    @if ($activeRole === 'COORDINATOR')
        <a href="{{ route('alokasi') }}" class="btn-secondary">
            <x-icon name="cpu" class="w-4 h-4" />
            <span>Saran AI</span>
        </a>
        <a href="{{ route('laporan.draft') }}" class="btn-primary">
            <x-icon name="file-text" class="w-4 h-4" />
            <span>Draf Laporan</span>
        </a>
    @endif
@endsection

@section('content')
    @if ($activeRole === 'DONOR')
        <section class="surface-card p-8 text-center space-y-3">
            <x-icon name="lock" class="w-8 h-8 mx-auto text-[#5F6E69]" />
            <h2 class="text-base font-bold text-[#111816]">Approval operasional tidak tersedia untuk peran Donatur.</h2>
            <p class="text-sm text-[#5F6E69]">Gunakan Portal Donatur, Peta Posko, atau Laporan Publik.</p>
            <a href="{{ route('portal') }}" class="btn-primary">Buka Portal Donatur</a>
        </section>
    @else
    @php
        $visibleActiveItems = $activeRole === 'VOLUNTEER'
            ? $activeItems->filter(fn ($item) => $item->decision === 'APPROVED' && $item->allocation_type === 'REDISTRIBUTION')->values()
            : $activeItems;
        $visibleCompletedItems = $activeRole === 'VOLUNTEER'
            ? $completedItems->filter(fn ($item) => $item->decision === 'EXECUTED' && $item->allocation_type === 'REDISTRIBUTION')->values()
            : $completedItems;
    @endphp

    @if ($activeRole === 'COORDINATOR')
    {{-- Cash & Reservation Strip --}}
    <section class="surface-card p-4 mb-6 grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
        <div>
            <p class="text-[#5F6E69] font-medium">Saldo Kas Tercatat</p>
            <p class="text-base font-bold text-[#111816] tabular-nums mt-0.5">{{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['cash_balance']) }}</p>
        </div>
        <div>
            <p class="text-[#5F6E69] font-medium">Dana Terpesan (APPROVED / CONFLICT)</p>
            <p class="text-base font-bold text-[#9A3412] tabular-nums mt-0.5">{{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['reserved_cash_committed']) }}</p>
        </div>
        <div>
            <p class="text-[#5F6E69] font-medium">Kas Bebas Reservasi (Tersedia)</p>
            <p class="text-base font-bold text-[#0F4C45] tabular-nums mt-0.5">{{ \App\Services\LogisticsCalculator::formatRupiah($reconciliation['available_cash']) }}</p>
        </div>
    </section>
    @endif

    {{-- Active HITL Queue --}}
    <section class="mb-8">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-base font-bold text-[#111816]">{{ $activeRole === 'COORDINATOR' ? 'Antrean Aktif' : 'Redistribusi Siap Dieksekusi' }} ({{ $visibleActiveItems->count() }})</h2>
            <p class="text-xs text-[#5F6E69]">Tidak ada mutasi stok atau kas terjadi sebelum <strong>Mark as Executed</strong>.</p>
        </div>

        @if ($visibleActiveItems->isEmpty())
            <div class="surface-card p-8 text-center text-sm text-[#5F6E69] space-y-2">
                <x-icon name="check-circle" class="w-6 h-6 mx-auto text-[#047857]" />
                @if ($activeRole === 'VOLUNTEER')
                    <p class="font-semibold text-[#111816]">Belum ada redistribusi yang disetujui untuk dieksekusi.</p>
                    <p class="text-xs">Koordinator perlu menyetujui usulan sebelum Relawan dapat menjalankan pengiriman.</p>
                @else
                    <p class="font-semibold text-[#111816]">Seluruh item alokasi sudah selesai ditangani.</p>
                    <p class="text-xs">Lanjutkan ke Draf Laporan untuk mengunci snapshot transparansi atau jalankan analisis baru di Saran AI.</p>
                @endif
            </div>
        @else
            <div class="space-y-4">
                @foreach ($visibleActiveItems as $it)
                    @php
                        $isRedist = $it->allocation_type === 'REDISTRIBUTION';
                        $displayQty = $it->approved_qty ?? $it->suggested_qty;
                        $unitPrice = $it->approved_unit_price ?? $it->est_unit_price_snapshot ?? 0;
                        $borderClass = match ($it->decision) {
                            'CONFLICT' => 'border-[#DC2626] bg-[#FEF2F2]/30',
                            'STALE' => 'border-[#F59E0B] bg-[#FFFBEB]/40',
                            'APPROVED' => 'border-[#1B7A6E] bg-[#ECF6F4]/40',
                            default => 'border-[#E2E7E5] bg-white',
                        };
                    @endphp
                    <article class="rounded-[10px] border {{ $borderClass }} p-5 space-y-3">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-[4px] bg-[#EEF1F0] text-[#111816] text-[11px] font-bold">
                                        {{ $isRedist ? 'REDISTRIBUSI' : 'BELANJA TUNAI' }}
                                    </span>
                                    <x-status-badge :status="$it->decision" />
                                    @if ($it->is_modified)
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#EFF6FF] border border-[#93C5FD] text-[#1D4ED8] text-[11px] font-semibold">Dimodifikasi</span>
                                    @endif
                                    @if ($it->is_partial)
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#FFFBEB] border border-[#FCD34D] text-[#B45309] text-[11px] font-semibold">Parsial</span>
                                    @endif
                                </div>
                                <h3 class="text-base font-bold text-[#111816]">
                                    {{ $displayQty }} {{ $it->catalogItem->base_unit }} {{ $it->catalogItem->name }}
                                    @if ($it->approved_qty && $it->approved_qty !== $it->suggested_qty)
                                        <span class="text-xs font-normal text-[#5F6E69]">(saran awal: {{ $it->suggested_qty }})</span>
                                    @endif
                                </h3>
                                <p class="text-xs text-[#46544F]">
                                    @if ($isRedist)
                                        Dari <strong>{{ $it->sourcePosko?->name }}</strong> ke <strong>{{ $it->targetPosko?->name }}</strong> (Rp 0)
                                    @else
                                        Tujuan: <strong>{{ $it->targetPosko?->name }}</strong> · Harga: {{ \App\Services\LogisticsCalculator::formatRupiah((int) $unitPrice) }}/{{ $it->catalogItem->base_unit }} · Reservasi/Est: <strong>{{ \App\Services\LogisticsCalculator::formatRupiah((int) ($it->decision === 'APPROVED' || $it->decision === 'CONFLICT' ? $it->reserved_cost : $it->suggested_cost)) }}</strong>
                                    @endif
                                </p>
                            </div>
                        </div>

                        <p class="text-xs text-[#5F6E69] bg-white/80 border border-[#E2E7E5] rounded-[6px] px-3 py-2">{{ $it->rationale }}</p>

                        @if ($it->decision === 'CONFLICT')
                            <div class="rounded-[6px] border border-[#FCA5A5] bg-[#FEF2F2] px-3 py-2 text-xs text-[#991B1B] font-medium">
                                Stok sumber atau saldo kas tidak lagi mencukupi reservasi ini. Revisi jumlah di bawah atau batalkan reservasi sebelum dapat dieksekusi.
                            </div>
                        @elseif ($it->decision === 'STALE')
                            <div class="rounded-[6px] border border-[#FCD34D] bg-[#FFFBEB] px-3 py-2 text-xs text-[#B45309] font-medium">
                                Kondisi stok atau kas berubah sehingga saran awal tidak lagi layak penuh. Klik <strong>Hitung Ulang Item</strong> atau tolak.
                            </div>
                        @endif

                        {{-- Action Bar --}}
                        <div class="pt-2 flex flex-wrap items-center gap-2 border-t border-[#E2E7E5]">
                            @if ($it->decision === 'PENDING' && $activeRole === 'COORDINATOR')
                                    <button type="button" data-quick-approve="{{ $it->id }}" class="btn-primary text-xs min-h-[36px]">
                                        <x-icon name="check" class="w-3.5 h-3.5" />
                                        <span>Setujui</span>
                                    </button>
                                    <button type="button"
                                            data-open-edit="{{ $it->id }}"
                                            data-item-name="{{ $it->catalogItem->name }}"
                                            data-type="{{ $it->allocation_type }}"
                                            data-qty="{{ $displayQty }}"
                                            data-price="{{ $unitPrice }}"
                                            data-unit="{{ $it->catalogItem->base_unit }}"
                                            class="btn-secondary text-xs min-h-[36px]">
                                        Ubah &amp; Setujui
                                    </button>
                                <button type="button" data-reject="{{ $it->id }}" class="btn-danger-outline text-xs">Tolak</button>
                            @elseif ($it->decision === 'STALE' && $activeRole === 'COORDINATOR')
                                <button type="button" data-recalc="{{ $it->id }}" class="btn-hitl text-xs min-h-[36px]">
                                    <x-icon name="refresh-cw" class="w-3.5 h-3.5" />
                                    <span>Hitung Ulang Item</span>
                                </button>
                                <button type="button" data-reject="{{ $it->id }}" class="btn-danger-outline text-xs">Tolak</button>
                            @elseif ($it->decision === 'CONFLICT' && $activeRole === 'COORDINATOR')
                                <button type="button"
                                        data-open-edit="{{ $it->id }}"
                                        data-item-name="{{ $it->catalogItem->name }}"
                                        data-type="{{ $it->allocation_type }}"
                                        data-qty="{{ $displayQty }}"
                                        data-price="{{ $unitPrice }}"
                                        data-unit="{{ $it->catalogItem->base_unit }}"
                                        class="btn-hitl text-xs min-h-[36px]">
                                    Revisi Jumlah
                                </button>
                                <button type="button" data-cancel-alloc="{{ $it->id }}" class="btn-danger-outline text-xs">Batalkan Reservasi</button>
                            @elseif ($it->decision === 'APPROVED')
                                @if ($isRedist ? in_array($activeRole, ['VOLUNTEER', 'COORDINATOR'], true) : $activeRole === 'COORDINATOR')
                                    <button type="button"
                                            data-open-exec="{{ $it->id }}"
                                            data-item-name="{{ $it->catalogItem->name }}"
                                            data-type="{{ $it->allocation_type }}"
                                            data-approved-qty="{{ $it->approved_qty }}"
                                            data-reserved-cost="{{ (int) $it->reserved_cost }}"
                                            data-unit="{{ $it->catalogItem->base_unit }}"
                                            class="btn-primary text-xs min-h-[36px]">
                                        <x-icon name="check-circle" class="w-3.5 h-3.5" />
                                        <span>Konfirmasi Selesai (Executed)</span>
                                    </button>
                                @endif
                                @if ($activeRole === 'COORDINATOR')
                                    <button type="button" data-cancel-alloc="{{ $it->id }}" class="btn-danger-outline text-xs">Batalkan Reservasi</button>
                                @endif
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Completed History --}}
    <section class="surface-card overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E2E7E5]">
            <h2 class="text-sm font-bold text-[#111816]">{{ $activeRole === 'VOLUNTEER' ? 'Riwayat Redistribusi Selesai' : 'Riwayat Keputusan Selesai' }}</h2>
        </div>
        @if ($visibleCompletedItems->isEmpty())
            <div class="p-6 text-xs text-[#5F6E69] text-center">
                {{ $activeRole === 'VOLUNTEER' ? 'Belum ada redistribusi yang selesai dieksekusi.' : 'Belum ada alokasi yang tereksekusi, ditolak, atau dibatalkan.' }}
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs min-w-[680px]">
                    <thead class="bg-[#F7F8F7] border-b border-[#E2E7E5] text-[#46544F] text-[11px] uppercase">
                        <tr>
                            <th class="px-4 py-2.5 font-semibold">Item</th>
                            <th class="px-3 py-2.5 font-semibold">Jenis</th>
                            <th class="px-3 py-2.5 font-semibold text-right">Qty Eksekusi</th>
                            @if ($activeRole === 'COORDINATOR')
                                <th class="px-3 py-2.5 font-semibold text-right">Biaya Aktual</th>
                            @endif
                            <th class="px-4 py-2.5 font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E7E5]">
                        @foreach ($visibleCompletedItems as $c)
                            <tr>
                                <td class="px-4 py-2.5 font-semibold text-[#111816]">
                                    {{ $c->catalogItem->name }}
                                    <span class="block text-[11px] font-normal text-[#5F6E69]">{{ $c->targetPosko?->name }}</span>
                                </td>
                                <td class="px-3 py-2.5">{{ $c->allocation_type }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums">{{ $c->executed_qty ?? '-' }} {{ $c->catalogItem->base_unit }}</td>
                                @if ($activeRole === 'COORDINATOR')
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $c->actual_cost !== null ? \App\Services\LogisticsCalculator::formatRupiah((int) $c->actual_cost) : '-' }}</td>
                                @endif
                                <td class="px-4 py-2.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-status-badge :status="$c->decision" />
                                        @if ($c->decision === 'EXECUTED' && $c->handover_token)
                                            <button type="button"
                                                    data-show-handover
                                                    data-handover-url="{{ route('handover.receipt', $c->handover_token) }}"
                                                    data-handover-title="{{ $c->executed_qty }} {{ $c->catalogItem->base_unit }} {{ $c->catalogItem->name }}"
                                                    class="btn-secondary min-h-[30px] px-2 py-1 text-[11px]">
                                                QR Bukti
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- Handover QR Modal --}}
    <div id="handover-qr-modal" data-modal class="hidden fixed inset-0 z-[1300] flex items-center justify-center bg-[#111816]/45 backdrop-blur-[2px] p-4" role="dialog" aria-modal="true" aria-labelledby="handover-qr-title">
        <div class="bg-white rounded-[16px] border border-[#E2E7E5] w-full max-w-sm p-5 space-y-4 text-center shadow-[0_24px_64px_-20px_rgba(17,24,22,0.35)]">
            <div class="flex items-center justify-between gap-3 text-left">
                <h2 id="handover-qr-title" class="text-base font-bold text-[#111816]">QR Bukti Serah Terima</h2>
                <button type="button" data-close-modal="handover-qr-modal" aria-label="Tutup QR" class="w-9 h-9 inline-flex items-center justify-center rounded-[8px] hover:bg-[#EEF1F0]">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>
            <p id="handover-qr-item" class="text-xs font-semibold text-[#46544F]"></p>
            <canvas id="handover-qr-canvas" class="mx-auto rounded-[8px] border border-[#E2E7E5] p-2" aria-label="QR untuk membuka bukti serah terima"></canvas>
            <a id="handover-qr-link" href="#" target="_blank" rel="noopener noreferrer" class="block break-all text-xs text-[#0F4C45] underline"></a>
            <p class="text-[11px] leading-relaxed text-[#5F6E69]">Pindai untuk membuka catatan eksekusi publik. Nama donatur dan data kelompok rentan tidak ditampilkan.</p>
        </div>
    </div>

    @if ($activeRole === 'COORDINATOR')
    {{-- Edit & Approve Modal --}}
    <div id="edit-modal" data-modal class="hidden fixed inset-0 z-[1300] flex items-center justify-center bg-[#111816]/45 backdrop-blur-[2px] p-4" role="dialog" aria-modal="true" aria-labelledby="edit-modal-title">
        <div class="bg-white rounded-[16px] border border-[#E2E7E5] w-full max-w-md p-5 space-y-4 shadow-[0_24px_64px_-20px_rgba(17,24,22,0.35)]">
            <div class="flex items-center justify-between">
                <h2 id="edit-modal-title" class="text-base font-bold text-[#111816]">Edit &amp; Approve Alokasi</h2>
                <button type="button" data-close-modal="edit-modal" aria-label="Tutup modal" class="w-9 h-9 inline-flex items-center justify-center rounded-[8px] hover:bg-[#EEF1F0]">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>
            <form id="edit-approve-form" class="space-y-3">
                <input type="hidden" id="edit-id">
                <input type="hidden" id="edit-type">
                <p id="edit-item-label" class="text-xs font-semibold text-[#46544F]"></p>
                <div>
                    <label for="edit-qty" class="block text-xs font-semibold mb-1">Jumlah Disetujui</label>
                    <input id="edit-qty" type="number" min="1" required class="field-input tabular-nums">
                </div>
                <div id="edit-price-group">
                    <label for="edit-price" class="block text-xs font-semibold mb-1">Harga Satuan Disetujui (Rp)</label>
                    <input id="edit-price" type="number" min="1" class="field-input tabular-nums">
                </div>
                <label id="edit-override-group" class="flex items-start gap-2 text-xs text-[#46544F]">
                    <input id="edit-override" type="checkbox" class="mt-0.5 accent-[#C2410C]">
                    <span>Konfirmasi override jika jumlah mengambil stok di bawah target posko sumber.</span>
                </label>
                <div>
                    <label for="edit-note" class="block text-xs font-semibold mb-1">Catatan Keputusan (Wajib bila Override)</label>
                    <textarea id="edit-note" rows="2" class="field-input" placeholder="Alasan revisi atau override"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" data-close-modal="edit-modal" class="btn-secondary">Batal</button>
                    <button type="submit" class="btn-primary">Simpan &amp; Approve</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- Execute Modal --}}
    <div id="exec-modal" data-modal class="hidden fixed inset-0 z-[1300] flex items-center justify-center bg-[#111816]/45 backdrop-blur-[2px] p-4" role="dialog" aria-modal="true" aria-labelledby="exec-modal-title">
        <div class="bg-white rounded-[16px] border border-[#E2E7E5] w-full max-w-md p-5 space-y-4 shadow-[0_24px_64px_-20px_rgba(17,24,22,0.35)]">
            <div class="flex items-center justify-between">
                <h2 id="exec-modal-title" class="text-base font-bold text-[#111816]">Konfirmasi Eksekusi Lapangan</h2>
                <button type="button" data-close-modal="exec-modal" aria-label="Tutup modal" class="w-9 h-9 inline-flex items-center justify-center rounded-[8px] hover:bg-[#EEF1F0]">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>
            <form id="exec-form" class="space-y-3">
                <input type="hidden" id="exec-id">
                <input type="hidden" id="exec-type">
                <p id="exec-item-label" class="text-xs font-semibold text-[#46544F]"></p>
                <div>
                    <label for="exec-qty" class="block text-xs font-semibold mb-1">Jumlah Aktual Tereksekusi</label>
                    <input id="exec-qty" type="number" min="1" required class="field-input tabular-nums">
                </div>
                @if ($activeRole === 'COORDINATOR')
                    <div id="exec-cost-group">
                        <label for="exec-cost" class="block text-xs font-semibold mb-1">Biaya Aktual Belanja (Rp)</label>
                        <input id="exec-cost" type="number" min="0" class="field-input tabular-nums">
                    </div>
                @endif
                <div>
                    <label for="exec-note" class="block text-xs font-semibold mb-1">Catatan Eksekusi (Opsional)</label>
                    <textarea id="exec-note" rows="2" class="field-input" placeholder="Nomor nota / nama pengantar"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" data-close-modal="exec-modal" class="btn-secondary">Batal</button>
                    <button type="submit" class="btn-primary">Konfirmasi Executed</button>
                </div>
            </form>
        </div>
    </div>
    @endif
@endsection

@if ($activeRole !== 'DONOR')
@push('scripts')
    <script>
        const decide = async (id, body, btn) => {
            const restore = btn ? window.SalurApp.setButtonProgress(btn, 'Memproses...') : () => {};
            try {
                await window.SalurApp.apiFetch(`/api/allocations/items/${id}/decision`, {
                    method: 'POST',
                    body: JSON.stringify(body),
                });
                if (btn) window.SalurApp.setButtonSuccess(btn, 'Tersimpan');
                window.SalurApp.showToast('Keputusan tersimpan.', 'success');
                window.setTimeout(() => window.location.reload(), 650);
            } catch (err) {
                window.SalurApp.showToast(err.message, 'error');
                restore();
            }
        };

        document.querySelectorAll('[data-quick-approve]').forEach((btn) =>
            btn.addEventListener('click', () => decide(btn.dataset.quickApprove, { action: 'APPROVE' }, btn))
        );
        document.querySelectorAll('[data-recalc]').forEach((btn) =>
            btn.addEventListener('click', () => decide(btn.dataset.recalc, { action: 'RECALCULATE_STALE' }, btn))
        );
        document.querySelectorAll('[data-reject]').forEach((btn) =>
            btn.addEventListener('click', async () => {
                const { confirmed, value } = await window.SalurApp.confirmDialog({
                    title: 'Tolak Item Alokasi?',
                    message: 'Item ini akan ditandai DITOLAK dan tidak lagi masuk antrean persetujuan.',
                    confirmText: 'Tolak Item',
                    variant: 'danger',
                    showInput: true,
                    inputLabel: 'Alasan penolakan (opsional)',
                    inputDefault: 'Tidak prioritas saat ini',
                });
                if (!confirmed) return;
                decide(btn.dataset.reject, { action: 'REJECT', decision_note: value || 'Ditolak oleh koordinator.' }, btn);
            })
        );
        document.querySelectorAll('[data-cancel-alloc]').forEach((btn) =>
            btn.addEventListener('click', async () => {
                const { confirmed } = await window.SalurApp.confirmDialog({
                    title: 'Batalkan Reservasi?',
                    message: 'Reservasi stok sumber atau saldo kas pada item ini akan dilepas kembali ke saldo tersedia.',
                    confirmText: 'Ya, Batalkan Reservasi',
                    variant: 'danger',
                });
                if (!confirmed) return;
                decide(btn.dataset.cancelAlloc, { action: 'CANCEL' }, btn);
            })
        );

        // Close modal helper
        document.querySelectorAll('[data-close-modal]').forEach((btn) =>
            btn.addEventListener('click', () => document.getElementById(btn.dataset.closeModal).classList.add('hidden'))
        );

        const handoverQrModal = document.getElementById('handover-qr-modal');
        document.querySelectorAll('[data-show-handover]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const url = btn.dataset.handoverUrl;
                document.getElementById('handover-qr-item').textContent = btn.dataset.handoverTitle;
                const link = document.getElementById('handover-qr-link');
                link.href = url;
                link.textContent = url;
                handoverQrModal.classList.remove('hidden');

                try {
                    await window.SalurApp.renderQrCode(document.getElementById('handover-qr-canvas'), url);
                } catch (error) {
                    window.SalurApp.showToast(`QR gagal dibuat: ${error.message}`, 'error');
                }
            });
        });

        // Edit Modal
        const editModal = document.getElementById('edit-modal');
        if (editModal) {
            document.querySelectorAll('[data-open-edit]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    document.getElementById('edit-id').value = btn.dataset.openEdit;
                    document.getElementById('edit-type').value = btn.dataset.type;
                    document.getElementById('edit-item-label').textContent = `${btn.dataset.itemName} (${btn.dataset.unit})`;
                    document.getElementById('edit-qty').value = btn.dataset.qty;
                    document.getElementById('edit-price').value = btn.dataset.price || '';
                    document.getElementById('edit-override').checked = false;
                    document.getElementById('edit-note').value = '';
                    document.getElementById('edit-price-group').classList.toggle('hidden', btn.dataset.type !== 'CASH_PURCHASE');
                    document.getElementById('edit-override-group').classList.toggle('hidden', btn.dataset.type !== 'REDISTRIBUTION');
                    editModal.classList.remove('hidden');
                });
            });

            document.getElementById('edit-approve-form').addEventListener('submit', (e) => {
                e.preventDefault();
                const id = document.getElementById('edit-id').value;
                const type = document.getElementById('edit-type').value;
                const payload = {
                    action: 'APPROVE',
                    approved_qty: Number(document.getElementById('edit-qty').value),
                    decision_note: document.getElementById('edit-note').value.trim() || null,
                };
                if (type === 'CASH_PURCHASE') {
                    payload.approved_unit_price = Number(document.getElementById('edit-price').value);
                } else {
                    payload.override_source_target = document.getElementById('edit-override').checked;
                }
                decide(id, payload);
            });
        }

        // Execute Modal
        const execModal = document.getElementById('exec-modal');
        const execCostGroup = document.getElementById('exec-cost-group');
        const execCostInput = document.getElementById('exec-cost');
        document.querySelectorAll('[data-open-exec]').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.getElementById('exec-id').value = btn.dataset.openExec;
                document.getElementById('exec-type').value = btn.dataset.type;
                document.getElementById('exec-item-label').textContent = `${btn.dataset.itemName} (maks ${btn.dataset.approvedQty} ${btn.dataset.unit})`;
                document.getElementById('exec-qty').value = btn.dataset.approvedQty;
                document.getElementById('exec-qty').max = btn.dataset.approvedQty;
                if (execCostInput) execCostInput.value = btn.dataset.reservedCost;
                document.getElementById('exec-note').value = '';
                if (execCostGroup) execCostGroup.classList.toggle('hidden', btn.dataset.type !== 'CASH_PURCHASE');
                execModal.classList.remove('hidden');
            });
        });

        document.getElementById('exec-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = e.currentTarget.querySelector('button[type="submit"]');
            const restore = window.SalurApp.setButtonProgress(submitBtn, 'Mencatat...');
            const id = document.getElementById('exec-id').value;
            const type = document.getElementById('exec-type').value;
            const payload = {
                executed_qty: Number(document.getElementById('exec-qty').value),
                decision_note: document.getElementById('exec-note').value.trim() || null,
            };
            if (type === 'CASH_PURCHASE' && execCostInput) {
                payload.actual_cost = Number(execCostInput.value || 0);
            }
            try {
                await window.SalurApp.apiFetch(`/api/allocations/items/${id}/execute`, {
                    method: 'POST',
                    body: JSON.stringify(payload),
                });
                window.SalurApp.setButtonSuccess(submitBtn, 'Selesai');
                window.SalurApp.showToast('Eksekusi berhasil dikonfirmasi. Stok dan kas telah diperbarui.', 'success');
                window.setTimeout(() => window.location.reload(), 650);
            } catch (err) {
                window.SalurApp.showToast(err.message, 'error');
                restore();
            }
        });
    </script>
@endpush
    @endif
