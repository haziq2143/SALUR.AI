@extends('layouts.app')

@section('title', $activeRole === 'DONOR' ? 'Portal Donatur' : 'Inventaris Matriks')
@section('page_title', $activeRole === 'DONOR' ? 'Portal Donatur' : 'Inventaris Matriks Surplus-Defisit')

@section('header_actions')
    @if ($activeRole !== 'DONOR')
        <a href="{{ route('inventaris.csv') }}" class="btn-secondary">
            <x-icon name="download" class="w-4 h-4" />
            <span>Unduh CSV</span>
        </a>
        <a href="{{ route('verifikasi') }}" class="btn-secondary">
            <x-icon name="clipboard-check" class="w-4 h-4" />
            <span>Verifikasi &amp; Opname</span>
        </a>
        @if ($activeRole === 'COORDINATOR')
            <a href="{{ route('alokasi') }}" class="btn-primary">
                <x-icon name="cpu" class="w-4 h-4" />
                <span>Hitung Saran AI</span>
            </a>
        @endif
    @endif
@endsection

@section('content')
    @if ($activeRole === 'DONOR')
        <section class="surface-card p-8 text-center space-y-3">
            <x-icon name="lock" class="w-8 h-8 mx-auto text-[#5F6E69]" />
            <h2 class="text-base font-bold text-[#111816]">Inventaris internal tidak tersedia untuk peran Donatur.</h2>
            <p class="text-sm text-[#5F6E69]">Kebutuhan dan surplus yang relevan untuk publik tersedia di Portal Donatur.</p>
            <a href="{{ route('portal') }}" class="btn-primary">Buka Portal Donatur</a>
        </section>
    @else

    <div class="space-y-6">
        @foreach ($poskos as $posko)
            <section class="surface-card overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E2E7E5] flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h2 class="text-base font-bold text-[#111816]">{{ $posko['name'] }}</h2>
                            <x-status-badge :status="$posko['status']" />
                        </div>
                        <p class="text-xs text-[#5F6E69] mt-0.5">{{ $posko['address_label'] }} · {{ $posko['headcount_kk'] }} KK</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs min-w-[820px]">
                        <thead class="bg-[#F7F8F7] border-b border-[#E2E7E5] text-[#46544F] uppercase tracking-wider text-[11px]">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Item</th>
                                <th class="px-3 py-3 font-semibold text-right">Cek Fisik?</th>
                                <th class="px-3 py-3 font-semibold text-right">Verified</th>
                                <th class="px-3 py-3 font-semibold text-right">Rusak / Exp</th>
                                <th class="px-3 py-3 font-semibold text-right">Reserved</th>
                                <th class="px-3 py-3 font-semibold text-right">Tersedia</th>
                                <th class="px-3 py-3 font-semibold text-right">Target</th>
                                <th class="px-3 py-3 font-semibold text-right">Est. Harga</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                @if ($activeRole === 'COORDINATOR')
                                    <th class="px-3 py-3 font-semibold text-right">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E7E5]">
                            @foreach ($posko['items'] as $it)
                                <tr class="hover:bg-[#F7F8F7]/60" data-inv-row="{{ $it['id'] }}">
                                    <td class="px-4 py-3 font-semibold text-[#111816]">
                                        {{ $it['item_name'] }}
                                        <span class="block text-[11px] font-normal text-[#5F6E69]">{{ $it['base_unit'] }}</span>
                                    </td>
                                    <td class="px-3 py-3 text-right tabular-nums {{ $it['pending_verify_qty'] > 0 ? 'font-bold text-[#9A3412]' : 'text-[#5F6E69]' }}">
                                        {{ $it['pending_verify_qty'] }}
                                    </td>
                                    <td class="px-3 py-3 text-right tabular-nums font-medium">{{ $it['verified_qty'] }}</td>
                                    <td class="px-3 py-3 text-right tabular-nums text-[#B91C1C]">{{ $it['damaged_qty'] }} / {{ $it['expired_qty'] }}</td>
                                    <td class="px-3 py-3 text-right tabular-nums text-[#9A3412]">{{ $it['reserved_qty'] }}</td>
                                    <td class="px-3 py-3 text-right tabular-nums font-bold text-[#111816]">{{ $it['stok_tersedia'] }}</td>
                                    <td class="px-3 py-3 text-right tabular-nums">
                                        @if ($activeRole === 'COORDINATOR')
                                            <input type="number" min="0" value="{{ $it['target_qty'] }}" class="inv-target w-20 text-right border border-[#C9D2CF] rounded-[4px] px-2 py-1 text-xs tabular-nums bg-white" aria-label="Target {{ $it['item_name'] }}">
                                        @else
                                            {{ $it['target_qty'] }}
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-right tabular-nums">
                                        @if ($activeRole === 'COORDINATOR')
                                            <input type="number" min="0" step="500" value="{{ $it['est_unit_price'] ?? '' }}" placeholder="Kosong" class="inv-price w-24 text-right border border-[#C9D2CF] rounded-[4px] px-2 py-1 text-xs tabular-nums bg-white" aria-label="Estimasi harga {{ $it['item_name'] }}">
                                        @else
                                            {{ $it['est_unit_price'] ? \App\Services\LogisticsCalculator::formatRupiah($it['est_unit_price']) : 'Belum diisi' }}
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <x-status-badge :status="$it['status']" />
                                        @if ($it['persen_ui'] !== null)
                                            <span class="block text-[11px] text-[#5F6E69] mt-1 tabular-nums">{{ $it['persen_ui'] }}% terpenuhi</span>
                                        @endif
                                    </td>
                                    @if ($activeRole === 'COORDINATOR')
                                        <td class="px-3 py-3 text-right">
                                            <button type="button" data-save-inv="{{ $it['id'] }}" class="relative overflow-hidden px-2.5 py-1.5 rounded-[6px] bg-[#0F4C45] hover:bg-[#0B3934] text-white text-xs font-semibold">
                                                Simpan
                                            </button>
                                        </td>
                                    @endif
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
        document.querySelectorAll('[data-save-inv]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const id = btn.getAttribute('data-save-inv');
                const row = document.querySelector(`[data-inv-row="${id}"]`);
                const targetQty = Number(row.querySelector('.inv-target').value || 0);
                const priceRaw = row.querySelector('.inv-price').value.trim();

                const restore = window.SalurApp.setButtonProgress(btn, 'Menyimpan...');
                try {
                    await window.SalurApp.apiFetch(`/api/inventory/${id}`, {
                        method: 'PATCH',
                        body: JSON.stringify({
                            target_qty: targetQty,
                            est_unit_price: priceRaw === '' ? null : Number(priceRaw),
                        }),
                    });
                    window.SalurApp.setButtonSuccess(btn, 'Tersimpan');
                    window.SalurApp.showToast('Target/harga diperbarui. Memuat ulang matriks.', 'success');
                    window.setTimeout(() => window.location.reload(), 650);
                } catch (err) {
                    window.SalurApp.showToast(err.message, 'error');
                    restore();
                }
            });
        });
    </script>
@endpush
    @endif
