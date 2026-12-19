@extends('layouts.app')

@section('title', 'Portal Donatur')
@section('page_title', 'Portal Panduan Donatur')

@section('header_actions')
    <a href="{{ route('peta') }}" class="btn-secondary">
        <x-icon name="map-pin" class="w-4 h-4" />
        <span>Buka Peta Posko</span>
    </a>
    <a href="{{ route('laporan') }}" class="btn-primary">
        <x-icon name="lock" class="w-4 h-4" />
        <span>Lihat Laporan Publik</span>
    </a>
@endsection

@section('content')
    {{-- Asymmetric editorial summary strip (no generic marketing hero) --}}
    <section class="surface-card p-5 sm:p-6 mb-6 grid grid-cols-1 lg:grid-cols-12 gap-5 items-center">
        <div class="lg:col-span-8 space-y-2.5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-[6px] bg-[#ECF6F4] border border-[#1B7A6E]/30 text-[#0F4C45] text-xs font-semibold">
                    <x-icon name="shield-check" class="w-3.5 h-3.5" />
                    <span>Panduan Anti-Salah Sasaran</span>
                </span>
                <span class="text-xs text-[#5F6E69] font-medium">{{ $campaign->location }}</span>
            </div>
            <h2 class="text-xl sm:text-2xl font-bold tracking-tight text-[#111816]">
                Prioritaskan barang yang benar-benar kurang di posko, hindari penumpukan surplus.
            </h2>
            <p class="text-sm text-[#46544F] max-w-2xl leading-relaxed">
                Halaman ini menampilkan ringkasan stok tersedia yang sudah diverifikasi fisik oleh relawan (data pribadi donatur dan rincian kelompok rentan disembunyikan dari publik).
                Seluruh angka merupakan data simulasi demo PADECO 2026.
            </p>
            <div class="pt-1 flex flex-wrap gap-2.5">
                <a href="{{ route('peta') }}" class="btn-primary">
                    <x-icon name="map-pin" class="w-4 h-4" />
                    <span>Cek Kondisi Tiap Posko</span>
                </a>
                <a href="{{ route('laporan') }}" class="btn-secondary">
                    <x-icon name="file-text" class="w-4 h-4" />
                    <span>Transparansi Kas &amp; Snapshot</span>
                </a>
            </div>
        </div>
        <div class="lg:col-span-4 bg-[#F7F8F7] border border-[#E2E7E5] rounded-[10px] p-4 space-y-3">
            <div class="flex items-center justify-between text-xs">
                <span class="font-medium text-[#5F6E69]">Posko Terdaftar</span>
                <span class="font-bold text-[#111816] tabular-nums">{{ count($poskos) }} Posko</span>
            </div>
            <div class="flex items-center justify-between text-xs">
                <span class="font-medium text-[#5F6E69]">Item Defisit / Kurang</span>
                <span class="font-bold text-[#B91C1C] tabular-nums">{{ count($needs) }} Jenis</span>
            </div>
            <div class="flex items-center justify-between text-xs">
                <span class="font-medium text-[#5F6E69]">Item Surplus (Tunda Kirim)</span>
                <span class="font-bold text-[#1D4ED8] tabular-nums">{{ count($surpluses) }} Jenis</span>
            </div>
            <div class="pt-2 border-t border-[#E2E7E5] flex items-center justify-between text-xs">
                <span class="font-medium text-[#5F6E69]">Snapshot Publik Aktif</span>
                @if ($published)
                    <span class="font-semibold text-[#047857]">Versi {{ $published->version_no }}</span>
                @else
                    <span class="font-medium text-[#5F6E69]">Belum dipublikasikan</span>
                @endif
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Priority Needs (including DONOR_REDIRECT from orchestrator) --}}
        <section class="lg:col-span-7 surface-card overflow-hidden">
            <div class="px-5 py-4 border-b border-[#E2E7E5] flex items-center justify-between gap-2">
                <div>
                    <h3 class="text-base font-bold text-[#111816]">Kebutuhan Mendesak Saat Ini</h3>
                    <p class="text-xs text-[#5F6E69]">Diurutkan berdasarkan rasio pemenuhan terendah (stok layak bebas reservasi dibanding target).</p>
                </div>
                <span class="text-xs font-semibold text-[#B91C1C] tabular-nums">{{ count($needs) }} item</span>
            </div>

            @if (count($needs) === 0)
                <div class="p-8 text-center text-sm text-[#5F6E69]">
                    <x-icon name="check-circle" class="w-6 h-6 mx-auto mb-2 text-[#047857]" />
                    <p class="font-semibold text-[#111816]">Tidak ada item berstatus defisit saat ini.</p>
                    <p class="text-xs mt-1">Semua target posko yang sudah ditentukan telah terpenuhi oleh stok tersedia.</p>
                </div>
            @else
                <ul class="divide-y divide-[#E2E7E5]">
                    @foreach ($needs as $n)
                        @php
                            $nPct = $n['persen_ui'] === null ? 0 : min(100, $n['persen_ui']);
                            $nBar = $n['status'] === 'Defisit Kritis' ? '#DC2626' : '#D97706';
                        @endphp
                        <li class="px-5 py-4 space-y-2">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-semibold text-sm text-[#111816]">{{ $n['item_name'] }}</span>
                                        <x-status-badge :status="$n['status']" />
                                        @if ($n['donor_redirect_qty'] > 0)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-[4px] bg-[#FFF4ED] border border-[#FDBA74] text-[#9A3412] text-[11px] font-semibold">
                                                Prioritas Donatur
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-[#5F6E69]">
                                        Posko: <strong class="text-[#46544F]">{{ $n['posko_name'] }}</strong>
                                        <span class="mx-1.5" aria-hidden="true">|</span>
                                        Tersedia <span class="tabular-nums font-medium">{{ $n['stok_tersedia'] }}</span> dari target <span class="tabular-nums font-medium">{{ $n['target_qty'] }}</span> {{ $n['base_unit'] }}
                                    </p>
                                </div>
                                <div class="shrink-0 sm:text-right">
                                    <p class="text-xs text-[#5F6E69]">Kekurangan</p>
                                    <p class="text-base font-bold text-[#B91C1C] tabular-nums">{{ $n['gap'] }} {{ $n['base_unit'] }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 text-[11px] text-[#5F6E69]">
                                <div class="flex-1 h-1.5 bg-[#EEF1F0] rounded-full overflow-hidden">
                                    <div class="h-full rounded-full" style="width: {{ $nPct }}%; background-color: {{ $nBar }}"></div>
                                </div>
                                <span class="tabular-nums font-medium w-9 text-right">{{ $n['persen_ui'] ?? 0 }}%</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Anti-waste Surplus Warning --}}
        <section class="lg:col-span-5 space-y-5">
            <div class="surface-card overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E2E7E5] flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-bold text-[#111816]">Barang Surplus (Hindari Penumpukan)</h3>
                        <p class="text-xs text-[#5F6E69]">Stok sudah mencapai minimal 120% target di posko terkait.</p>
                    </div>
                </div>

                @if (count($surpluses) === 0)
                    <div class="p-6 text-center text-xs text-[#5F6E69]">
                        Belum ada item yang berada di atas ambang surplus 120%.
                    </div>
                @else
                    <ul class="divide-y divide-[#E2E7E5]">
                        @foreach ($surpluses as $s)
                            <li class="px-5 py-3.5 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-semibold text-sm text-[#111816] truncate">{{ $s['item_name'] }}</p>
                                    <p class="text-xs text-[#5F6E69]">{{ $s['posko_name'] }} (tersedia {{ $s['stok_tersedia'] }} / target {{ $s['target_qty'] }} {{ $s['base_unit'] }})</p>
                                </div>
                                <x-status-badge status="Surplus" :label="'+' . $s['max_transferable'] . ' ' . $s['base_unit']" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="surface-card p-5 space-y-2.5">
                <h3 class="text-sm font-bold text-[#111816]">Cara Kerja Koordinasi SALUR.AI</h3>
                <ol class="text-xs text-[#46544F] space-y-2 list-decimal list-inside leading-relaxed">
                    <li>Relawan mencatat barang masuk dan melakukan cek fisik di posko.</li>
                    <li>Mesin alokasi memeriksa surplus posko lain lebih dulu (hemat kas, Rp 0) sebelum menyarankan belanja tunai.</li>
                    <li>Koordinator meninjau, menyetujui, dan mengeksekusi setiap alokasi (Human-in-the-Loop).</li>
                    <li>Laporan publik hanya menampilkan snapshot kumulatif yang disetujui koordinator beserta hash SHA-256.</li>
                </ol>
            </div>
        </section>
    </div>
@endsection
