@extends('layouts.app')

@section('title', $activeRole === 'DONOR' ? 'Portal Donatur' : 'Verifikasi & Opname')
@section('page_title', $activeRole === 'DONOR' ? 'Portal Donatur' : 'Verifikasi Barang Masuk & Opname Gudang')

@section('content')
    @if ($activeRole === 'DONOR')
        <section class="surface-card p-8 text-center space-y-3">
            <x-icon name="lock" class="w-8 h-8 mx-auto text-[#5F6E69]" />
            <h2 class="text-base font-bold text-[#111816]">Verifikasi operasional tidak tersedia untuk peran Donatur.</h2>
            <p class="text-sm text-[#5F6E69]">Gunakan Portal Donatur, Peta Posko, atau Laporan Publik.</p>
            <a href="{{ route('portal') }}" class="btn-primary">Buka Portal Donatur</a>
        </section>
    @else

    {{-- Section 1: Incoming queue (pending_verify_qty) --}}
    <section class="surface-card overflow-hidden mb-6">
        <div class="px-5 py-4 border-b border-[#E2E7E5] flex items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-[#111816]">Antrean Barang Masuk Belum Cek Fisik</h2>
                <p class="text-xs text-[#5F6E69]">Barang di antrean ini belum dihitung dalam stok tersedia sampai diverifikasi relawan.</p>
            </div>
            <span class="px-2.5 py-1 rounded-[6px] bg-[#FFF4ED] border border-[#FDBA74] text-[#9A3412] text-xs font-bold tabular-nums">{{ $pendingIncoming->count() }} entri</span>
        </div>

        @if ($pendingIncoming->isEmpty())
            <div class="p-8 text-center text-xs text-[#5F6E69]">
                <x-icon name="check-circle" class="w-6 h-6 mx-auto mb-2 text-[#047857]" />
                Tidak ada barang masuk yang menunggu cek fisik.
            </div>
        @else
            <ul class="divide-y divide-[#E2E7E5]">
                @foreach ($pendingIncoming as $entry)
                    <li class="p-4 sm:px-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4" data-incoming-row="{{ $entry->id }}">
                        <div class="space-y-1 min-w-0">
                            <p class="font-bold text-sm text-[#111816]">
                                {{ $entry->qty_or_amount }} {{ $entry->catalogItem?->base_unit }} {{ $entry->catalogItem?->name }}
                            </p>
                            <p class="text-xs text-[#5F6E69]">
                                Posko: <strong class="text-[#46544F]">{{ $entry->posko?->name }}</strong>
                                <span class="mx-1.5">|</span>
                                Dicatat {{ $entry->received_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                            </p>
                        </div>
                        <div class="flex flex-wrap items-end gap-2">
                            <div>
                                <label class="block text-[11px] font-medium text-[#5F6E69] mb-1">Diterima Fisik</label>
                                <input type="number" min="0" value="{{ $entry->qty_or_amount }}" class="inc-actual field-input w-24 text-xs tabular-nums min-h-[36px]">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-[#5F6E69] mb-1">Rusak Saat Terima</label>
                                <input type="number" min="0" value="0" class="inc-damaged field-input w-24 text-xs tabular-nums min-h-[36px]">
                            </div>
                            <button type="button" data-verify-entry="{{ $entry->id }}" class="btn-primary text-xs min-h-[36px]" @if($activeRole === 'DONOR') disabled @endif>
                                Verifikasi Fisik
                            </button>
                            @if ($activeRole === 'COORDINATOR')
                                <button type="button" data-cancel-entry="{{ $entry->id }}" class="btn-danger-outline text-xs">
                                    Batalkan
                                </button>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Section 2: Warehouse Stock Opname --}}
    <div class="space-y-5">
        @foreach ($poskos as $posko)
            <section class="surface-card overflow-hidden">
                <div class="px-5 py-3.5 border-b border-[#E2E7E5] flex items-center justify-between">
                    <h2 class="text-sm font-bold text-[#111816]">Opname Gudang: {{ $posko['name'] }}</h2>
                    <x-status-badge :status="$posko['status']" />
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs min-w-[780px]">
                        <thead class="bg-[#F7F8F7] border-b border-[#E2E7E5] text-[#46544F] text-[11px] uppercase">
                            <tr>
                                <th class="px-4 py-2.5 font-semibold">Item</th>
                                <th class="px-3 py-2.5 font-semibold text-right">Verified</th>
                                <th class="px-3 py-2.5 font-semibold text-right">Damaged</th>
                                <th class="px-3 py-2.5 font-semibold text-right">Expired</th>
                                <th class="px-3 py-2.5 font-semibold text-right">Reserved</th>
                                <th class="px-3 py-2.5 font-semibold text-right">Tersedia</th>
                                <th class="px-4 py-2.5 font-semibold text-right">Aksi Opname</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E7E5]">
                            @foreach ($posko['items'] as $it)
                                <tr data-opname-row="{{ $it['id'] }}" class="hover:bg-[#F7F8F7]/60">
                                    <td class="px-4 py-2.5 font-semibold text-[#111816]">
                                        {{ $it['item_name'] }}
                                        <span class="block text-[11px] font-normal text-[#5F6E69]">{{ $it['base_unit'] }}</span>
                                    </td>
                                    <td class="px-3 py-2.5 text-right">
                                        <input type="number" min="0" value="{{ $it['verified_qty'] }}" class="op-ver w-20 text-right border border-[#C9D2CF] rounded-[4px] px-2 py-1 tabular-nums bg-white" @if($activeRole === 'DONOR') disabled @endif>
                                    </td>
                                    <td class="px-3 py-2.5 text-right">
                                        <input type="number" min="0" value="{{ $it['damaged_qty'] }}" class="op-dmg w-20 text-right border border-[#C9D2CF] rounded-[4px] px-2 py-1 tabular-nums bg-white" @if($activeRole === 'DONOR') disabled @endif>
                                    </td>
                                    <td class="px-3 py-2.5 text-right">
                                        <input type="number" min="0" value="{{ $it['expired_qty'] }}" class="op-exp w-20 text-right border border-[#C9D2CF] rounded-[4px] px-2 py-1 tabular-nums bg-white" @if($activeRole === 'DONOR') disabled @endif>
                                    </td>
                                    <td class="px-3 py-2.5 text-right tabular-nums text-[#9A3412] font-semibold">{{ $it['reserved_qty'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums font-bold text-[#111816]">{{ $it['stok_tersedia'] }}</td>
                                    <td class="px-4 py-2.5 text-right space-x-1.5 whitespace-nowrap">
                                        <button type="button" data-save-opname="{{ $it['id'] }}" class="relative overflow-hidden px-2.5 py-1.5 rounded-[6px] bg-[#0F4C45] hover:bg-[#0B3934] text-white font-semibold disabled:opacity-50" @if($activeRole === 'DONOR') disabled @endif>
                                            Simpan
                                        </button>
                                        @if (($it['damaged_qty'] + $it['expired_qty']) > 0 && $activeRole !== 'DONOR')
                                            <button type="button" data-purge-damaged="{{ $it['id'] }}" class="px-2.5 py-1.5 rounded-[6px] border border-[#FCA5A5] bg-[#FEF2F2] text-[#B91C1C] font-semibold hover:bg-[#FEE2E2]">
                                                Musnahkan Rusak
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    </div>
    @endif
@endsection

@if ($activeRole !== 'DONOR')
@push('scripts')
    <script>
        document.querySelectorAll('[data-verify-entry]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const id = Number(btn.getAttribute('data-verify-entry'));
                const row = document.querySelector(`[data-incoming-row="${id}"]`);
                const actual = Number(row.querySelector('.inc-actual').value || 0);
                const damaged = Number(row.querySelector('.inc-damaged').value || 0);

                const restore = window.SalurApp.setButtonProgress(btn, 'Memverifikasi...');
                try {
                    await window.SalurApp.apiFetch('/api/inventory/verify-incoming', {
                        method: 'POST',
                        body: JSON.stringify({
                            donation_entry_id: id,
                            actual_received_qty: actual,
                            damaged_on_arrival_qty: damaged,
                        }),
                    });
                    window.SalurApp.setButtonSuccess(btn, 'Terverifikasi');
                    window.SalurApp.showToast('Barang masuk berhasil diverifikasi fisik.', 'success');
                    window.setTimeout(() => window.location.reload(), 650);
                } catch (err) {
                    window.SalurApp.showToast(err.message, 'error');
                    restore();
                }
            });
        });

        document.querySelectorAll('[data-cancel-entry]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const { confirmed } = await window.SalurApp.confirmDialog({
                    title: 'Batalkan Barang Masuk?',
                    message: 'Entri barang masuk yang belum dicek fisik ini akan dibatalkan dan dikeluarkan dari antrean verifikasi.',
                    confirmText: 'Ya, Batalkan',
                    variant: 'danger',
                });
                if (!confirmed) return;
                const id = Number(btn.getAttribute('data-cancel-entry'));
                btn.disabled = true;
                try {
                    await window.SalurApp.apiFetch(`/api/donations/${id}/cancel`, { method: 'POST' });
                    window.SalurApp.showToast('Entri donasi dibatalkan.', 'success');
                    window.setTimeout(() => window.location.reload(), 550);
                } catch (err) {
                    window.SalurApp.showToast(err.message, 'error');
                    btn.disabled = false;
                }
            });
        });

        document.querySelectorAll('[data-save-opname]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const id = Number(btn.getAttribute('data-save-opname'));
                const row = document.querySelector(`[data-opname-row="${id}"]`);
                const restore = window.SalurApp.setButtonProgress(btn, 'Menyimpan...');
                try {
                    await window.SalurApp.apiFetch(`/api/inventory/${id}`, {
                        method: 'PATCH',
                        body: JSON.stringify({
                            verified_qty: Number(row.querySelector('.op-ver').value || 0),
                            damaged_qty: Number(row.querySelector('.op-dmg').value || 0),
                            expired_qty: Number(row.querySelector('.op-exp').value || 0),
                            note: 'Opname fisik Screen 07',
                        }),
                    });
                    window.SalurApp.setButtonSuccess(btn, 'Tersimpan');
                    window.SalurApp.showToast('Opname gudang disimpan. Sistem memeriksa ulang konflik reservasi.', 'success');
                    window.setTimeout(() => window.location.reload(), 650);
                } catch (err) {
                    window.SalurApp.showToast(err.message, 'error');
                    restore();
                }
            });
        });

        document.querySelectorAll('[data-purge-damaged]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const { confirmed } = await window.SalurApp.confirmDialog({
                    title: 'Musnahkan Barang Rusak?',
                    message: 'Seluruh jumlah barang rusak dan kedaluwarsa pada baris ini akan dikurangi permanen dari stok terverifikasi dan direset menjadi 0.',
                    confirmText: 'Ya, Keluarkan Barang Rusak',
                    variant: 'danger',
                });
                if (!confirmed) return;
                const id = Number(btn.getAttribute('data-purge-damaged'));
                btn.disabled = true;
                try {
                    await window.SalurApp.apiFetch(`/api/inventory/${id}`, {
                        method: 'PATCH',
                        body: JSON.stringify({ purge_damaged: true }),
                    });
                    window.SalurApp.showToast('Barang rusak/kedaluwarsa berhasil dikeluarkan dari stok.', 'success');
                    window.setTimeout(() => window.location.reload(), 550);
                } catch (err) {
                    window.SalurApp.showToast(err.message, 'error');
                    btn.disabled = false;
                }
            });
        });
    </script>
@endpush
    @endif
