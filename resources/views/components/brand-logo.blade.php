@props([
    'size' => 'md',
    'showSubtitle' => true,
])

@php
    $dim = match ($size) {
        'sm' => 'w-8 h-8',
        'lg' => 'w-11 h-11',
        default => 'w-9 h-9',
    };
    $titleClass = match ($size) {
        'sm' => 'text-sm',
        'lg' => 'text-lg',
        default => 'text-base',
    };
@endphp

<span {{ $attributes->merge(['class' => 'salur-brand-wrap inline-flex items-center gap-2.5']) }}>
    <svg class="{{ $dim }} shrink-0 rounded-[9px]" viewBox="0 0 64 64" fill="none" aria-hidden="true">
        <rect width="64" height="64" rx="16" fill="#0F4C45"/>
        <rect x="2" y="2" width="60" height="60" rx="14" stroke="#1B7A6E" stroke-width="1.5"/>
        <path d="M19 22H39C42.866 22 46 25.134 46 29C46 32.866 42.866 36 39 36H25C21.134 36 18 39.134 18 43C18 46.866 21.134 50 25 50H44" stroke="#FFFFFF" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M38.5 44.5L44.5 50L38.5 55.5" stroke="#FFFFFF" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M25.5 16.5L19.5 22L25.5 27.5" stroke="#6EE7B7" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
        <circle cx="45" cy="19" r="5" fill="#F97316" stroke="#0F4C45" stroke-width="2"/>
        <circle cx="18" cy="43" r="4" fill="#6EE7B7" stroke="#0F4C45" stroke-width="1.6"/>
    </svg>
    <span class="salur-brand-text min-w-0 leading-tight">
        <span class="block {{ $titleClass }} font-extrabold tracking-tight text-[#111816]">SALUR<span class="text-[#C2410C]">.AI</span></span>
        @if ($showSubtitle)
            <span class="block text-[11px] font-medium text-[#5F6E69]">Koordinator Logistik</span>
        @endif
    </span>
</span>
