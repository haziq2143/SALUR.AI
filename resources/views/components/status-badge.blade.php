@props([
    'status' => 'Belum Ditentukan',
    'label' => null,
])

@php
    $map = [
        'Defisit Kritis' => ['bg' => 'bg-[#FEF2F2]', 'border' => 'border-[#FCA5A5]', 'text' => 'text-[#B91C1C]', 'icon' => 'alert-triangle', 'label' => 'Defisit Kritis'],
        'Defisit' => ['bg' => 'bg-[#FFFBEB]', 'border' => 'border-[#FCD34D]', 'text' => 'text-[#B45309]', 'icon' => 'alert-circle', 'label' => 'Defisit'],
        'Aman' => ['bg' => 'bg-[#ECFDF5]', 'border' => 'border-[#6EE7B7]', 'text' => 'text-[#047857]', 'icon' => 'check-circle', 'label' => 'Aman'],
        'Surplus' => ['bg' => 'bg-[#EFF6FF]', 'border' => 'border-[#93C5FD]', 'text' => 'text-[#1D4ED8]', 'icon' => 'package-plus', 'label' => 'Surplus'],
        'Belum Ditentukan' => ['bg' => 'bg-[#F1F5F9]', 'border' => 'border-[#CBD5E1]', 'text' => 'text-[#475569]', 'icon' => 'help-circle', 'label' => 'Belum Ditentukan'],

        'PENDING' => ['bg' => 'bg-[#FEF3C7]', 'border' => 'border-[#F59E0B]', 'text' => 'text-[#92400E]', 'icon' => 'clock', 'label' => 'Menunggu Approval'],
        'STALE' => ['bg' => 'bg-[#FEF3C7]', 'border' => 'border-[#F59E0B]', 'text' => 'text-[#92400E]', 'icon' => 'refresh-cw', 'label' => 'Perlu Hitung Ulang'],
        'CONFLICT' => ['bg' => 'bg-[#FEE2E2]', 'border' => 'border-[#DC2626]', 'text' => 'text-[#991B1B]', 'icon' => 'alert-triangle', 'label' => 'Konflik Stok'],
        'APPROVED' => ['bg' => 'bg-[#D2EBE6]', 'border' => 'border-[#1B7A6E]', 'text' => 'text-[#0B3934]', 'icon' => 'shield-check', 'label' => 'Disetujui'],
        'EXECUTED' => ['bg' => 'bg-[#D1FAE5]', 'border' => 'border-[#10B981]', 'text' => 'text-[#065F46]', 'icon' => 'check-circle', 'label' => 'Tereksekusi'],
        'REJECTED' => ['bg' => 'bg-[#F1F5F9]', 'border' => 'border-[#CBD5E1]', 'text' => 'text-[#475569]', 'icon' => 'x', 'label' => 'Ditolak'],
        'CANCELLED' => ['bg' => 'bg-[#F1F5F9]', 'border' => 'border-[#CBD5E1]', 'text' => 'text-[#475569]', 'icon' => 'ban', 'label' => 'Dibatalkan'],
        'INFO_ONLY' => ['bg' => 'bg-[#EFF6FF]', 'border' => 'border-[#93C5FD]', 'text' => 'text-[#1D4ED8]', 'icon' => 'alert-circle', 'label' => 'Info Donatur'],
        'PUBLISHED' => ['bg' => 'bg-[#D1FAE5]', 'border' => 'border-[#10B981]', 'text' => 'text-[#065F46]', 'icon' => 'lock', 'label' => 'Dipublikasikan'],
        'SUPERSEDED' => ['bg' => 'bg-[#F1F5F9]', 'border' => 'border-[#CBD5E1]', 'text' => 'text-[#475569]', 'icon' => 'clock', 'label' => 'Digantikan'],
        'DRAFT' => ['bg' => 'bg-[#FFF4ED]', 'border' => 'border-[#FDBA74]', 'text' => 'text-[#9A3412]', 'icon' => 'file-text', 'label' => 'Draf'],
    ];

    $meta = $map[$status] ?? $map['Belum Ditentukan'];
    $displayLabel = $label ?? $meta['label'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 px-2.5 py-1 rounded-[6px] border text-xs font-semibold leading-none whitespace-nowrap {$meta['bg']} {$meta['border']} {$meta['text']}"]) }}>
    <x-icon :name="$meta['icon']" class="w-3.5 h-3.5 shrink-0" />
    <span>{{ $displayLabel }}</span>
</span>
