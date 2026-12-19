@extends('layouts.app')

@section('title', 'Beranda')
@section('page_title', 'Beranda')

@php
    // Aggregate live posko counts per status
    $pinCounts = [
        'Defisit Kritis' => 0,
        'Defisit' => 0,
        'Aman' => 0,
        'Surplus' => 0,
        'Belum Ditentukan' => 0,
    ];
    $itemStats = [];
    $topCriticalPosko = null;
    $topCriticalCount = 0;

    foreach ($poskos as $p) {
        $status = $p['status'] ?? 'Belum Ditentukan';
        if (array_key_exists($status, $pinCounts)) {
            $pinCounts[$status]++;
        } else {
            $pinCounts['Belum Ditentukan']++;
        }

        $critInPosko = 0;
        foreach ($p['items'] as $it) {
            if (($it['status'] ?? '') === 'Defisit Kritis') {
                $critInPosko++;
            }
            $name = $it['item_name'] ?? '';
            if (!isset($itemStats[$name])) {
                $itemStats[$name] = ['need' => 0, 'surplus' => 0, 'gap' => 0, 'unit' => $it['base_unit'] ?? 'unit'];
            }
            if (($it['gap'] ?? 0) > 0) {
                $itemStats[$name]['need']++;
                $itemStats[$name]['gap'] += (int) $it['gap'];
            }
            if (($it['status'] ?? '') === 'Surplus') {
                $itemStats[$name]['surplus']++;
            }
        }
        if ($critInPosko > $topCriticalCount || ($topCriticalPosko === null && $status === 'Defisit Kritis')) {
            $topCriticalCount = $critInPosko;
            $topCriticalPosko = $p['name'];
        }
    }

    $topCriticalPosko = $topCriticalPosko ?? ($poskos[0]['name'] ?? 'Posko Sukamaju');

    $supplyCatalog = [
        ['key' => 'Beras', 'label' => 'Beras', 'sub' => 'Pangan pokok', 'img' => '3d/item-beras.svg', 'accent' => '#d97706', 'bg' => '#fffbeb'],
        ['key' => 'Air Mineral', 'label' => 'Air Mineral', 'sub' => 'Hidrat darurat', 'img' => '3d/item-air-mineral.svg', 'accent' => '#0284c7', 'bg' => '#f0f9ff'],
        ['key' => 'Popok Bayi M', 'label' => 'Popok Bayi', 'sub' => 'Balita & anak', 'img' => '3d/item-popok-bayi.svg', 'accent' => '#7c3aed', 'bg' => '#f5f3ff'],
        ['key' => 'Obat Dasar', 'label' => 'Obat Dasar', 'sub' => 'P3K & medis', 'img' => '3d/item-obat-dasar.svg', 'accent' => '#dc2626', 'bg' => '#fef2f2'],
        ['key' => 'Selimut', 'label' => 'Selimut', 'sub' => 'Hunian hangat', 'img' => '3d/item-selimut.svg', 'accent' => '#0f766e', 'bg' => '#f0fdfa'],
        ['key' => 'Pakaian Dewasa', 'label' => 'Pakaian Dewasa', 'sub' => 'Sandang layak', 'img' => '3d/item-pakaian.svg', 'accent' => '#0F4C45', 'bg' => '#ECF6F4'],
    ];

    $pinLegend = [
        ['status' => 'Defisit Kritis', 'label' => 'Defisit Kritis', 'desc' => 'Stok < 40% target, butuh aksi segera.', 'img' => '3d/pin-kritis.svg', 'tone' => '#dc2626', 'pill' => 'bg-red-50 text-red-700 border-red-200'],
        ['status' => 'Defisit', 'label' => 'Defisit', 'desc' => 'Di bawah target, masih perlu tambahan.', 'img' => '3d/pin-defisit.svg', 'tone' => '#d97706', 'pill' => 'bg-amber-50 text-amber-800 border-amber-200'],
        ['status' => 'Aman', 'label' => 'Aman', 'desc' => 'Target terpenuhi sesuai kebutuhan.', 'img' => '3d/pin-aman.svg', 'tone' => '#047857', 'pill' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        ['status' => 'Surplus', 'label' => 'Surplus', 'desc' => 'Siap diredistribusikan ke posko lain.', 'img' => '3d/pin-surplus.svg', 'tone' => '#2563EB', 'pill' => 'bg-blue-50 text-blue-700 border-blue-200'],
        ['status' => 'Belum Ditentukan', 'label' => 'Belum Ditentukan', 'desc' => 'Menunggu target atau verifikasi awal.', 'img' => '3d/pin-belum.svg', 'tone' => '#475569', 'pill' => 'bg-slate-100 text-slate-700 border-slate-200'],
    ];

    $decisionStatuses = [
        ['code' => 'PENDING', 'label' => 'Menunggu Tinjauan', 'desc' => 'Rekomendasi AI siap diperiksa koordinator.', 'img' => '3d/status-pending.svg', 'ring' => 'rgba(245, 158, 11, 0.35)'],
        ['code' => 'CONFLICT', 'label' => 'Konflik Stok', 'desc' => 'Ditandai otomatis bila stok tak lagi cukup.', 'img' => '3d/status-conflict.svg', 'ring' => 'rgba(220, 38, 38, 0.35)'],
        ['code' => 'STALE', 'label' => 'Perlu Segarkan', 'desc' => 'Data lapangan berubah setelah draf dibuat.', 'img' => '3d/status-stale.svg', 'ring' => 'rgba(148, 163, 184, 0.35)'],
        ['code' => 'APPROVED', 'label' => 'Disetujui & Terpesan', 'desc' => 'Disetujui manusia, stok atau kas dikunci.', 'img' => '3d/status-approved.svg', 'ring' => 'rgba(15, 76, 69, 0.42)'],
        ['code' => 'EXECUTED', 'label' => 'Selesai Dieksekusi', 'desc' => 'Bantuan sudah bergerak dan tercatat.', 'img' => '3d/status-executed.svg', 'ring' => 'rgba(16, 185, 129, 0.40)'],
        ['code' => 'INFO_ONLY', 'label' => 'Panduan Donatur', 'desc' => 'Saran arah donasi publik tanpa kunci stok.', 'img' => '3d/status-info-only.svg', 'ring' => 'rgba(56, 189, 248, 0.35)'],
        ['code' => 'CANCELLED', 'label' => 'Dibatalkan', 'desc' => 'Reservasi dilepas kembali secara transparan.', 'img' => '3d/status-cancelled.svg', 'ring' => 'rgba(100, 116, 139, 0.35)'],
    ];

    $availableCashFormatted = \App\Services\LogisticsCalculator::formatRupiah($reconciliation['available_cash'] ?? 0);
    $isAuthenticated = auth()->check();
@endphp

@push('head')
<style>
html { scroll-behavior: smooth; }
body { overflow-x: clip; }
#demo-mode-banner { display: none !important; }

.landing {
    background: #f7f4ed;
    color: #111816;
    overflow-x: clip;
    font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
}

/* Sticky frosted nav */
.landing-nav {
    position: fixed;
    inset: 0 0 auto;
    z-index: 60;
    height: 76px;
    transition: background-color .25s ease, border-color .25s ease, box-shadow .25s ease;
    border-bottom: 1px solid transparent;
}
.landing-nav.scrolled {
    background: rgba(255, 255, 255, 0.94);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border-bottom-color: rgba(17, 24, 22, 0.08);
    box-shadow: 0 6px 22px rgba(17, 24, 22, 0.06);
}

/* Below-the-fold rendering optimization */
.cv-section {
    content-visibility: auto;
    contain-intrinsic-size: auto 720px;
}

/* Pause animations cleanly when parent section is off-screen */
.anim-paused,
.anim-paused * {
    animation-play-state: paused !important;
}

/* Subtle paper grain */
.grain {
    background-image: radial-gradient(rgba(17, 24, 22, .09) .6px, transparent .6px);
    background-size: 8px 8px;
}
.hero-glow-pine {
    background: radial-gradient(circle, rgba(15, 76, 69, 0.16) 0%, rgba(15, 76, 69, 0) 70%);
}
.hero-glow-gold {
    background: radial-gradient(circle, rgba(244, 201, 93, 0.22) 0%, rgba(244, 201, 93, 0) 70%);
}
.jejak-glow-pine {
    background: radial-gradient(circle, rgba(15, 76, 69, 0.38) 0%, rgba(15, 76, 69, 0) 70%);
}
.jejak-glow-gold {
    background: radial-gradient(circle, rgba(244, 201, 93, 0.14) 0%, rgba(244, 201, 93, 0) 70%);
}

#cara,
#cerita,
#katalog,
#peta-3d,
#jejak {
    scroll-margin-top: 88px;
}

.landing .story-panel :focus-visible,
.landing #peta-3d :focus-visible,
.landing .landing-dark :focus-visible {
    outline-color: #F4C95D;
}

.hero-card {
    border: 1px solid rgba(17, 24, 22, .09);
    box-shadow: 0 36px 96px rgba(15, 76, 69, .12);
}

/* 3D Hero Stage */
.hero-stage {
    perspective: 1200px;
    background:
        radial-gradient(circle at 20% 15%, rgba(255, 255, 255, 0.95) 0%, transparent 45%),
        radial-gradient(circle at 82% 78%, rgba(15, 76, 69, 0.16) 0%, transparent 50%),
        linear-gradient(155deg, #F4F2EC 0%, #E6EEEB 100%);
}
.iso-map-frame {
    position: relative;
    aspect-ratio: 900 / 460;
    width: 100%;
    border-radius: 22px;
    overflow: hidden;
    background: linear-gradient(180deg, #dbeafe 0%, #eef4ff 100%);
    border: 1px solid rgba(255, 255, 255, 0.9);
    box-shadow:
        0 28px 56px -18px rgba(15, 76, 69, 0.24),
        inset 0 1px 0 rgba(255, 255, 255, 0.85);
    transform: rotateX(var(--rx, 4deg)) rotateY(var(--ry, -4deg));
    transition: transform .2s ease-out, box-shadow .25s ease;
}
.iso-map-frame:hover {
    box-shadow:
        0 34px 70px -18px rgba(15, 76, 69, 0.38),
        inset 0 1px 0 rgba(255, 255, 255, 0.95);
}

/* Gentle floating animations */
@keyframes floatY {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-8px); }
}
@keyframes floatTilt {
    0%, 100% { transform: translateY(0px) rotate(-1.5deg); }
    50% { transform: translateY(-7px) rotate(1.5deg); }
}
@keyframes wheelSpin {
    from { transform: rotate3d(0, 0, 1, 0deg); }
    to { transform: rotate3d(0, 0, 1, 360deg); }
}
@keyframes roadLoop {
    from { transform: translate3d(0, 0, 0); }
    to { transform: translate3d(-800px, 0, 0); }
}
@keyframes pulseDot {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.45; transform: scale(1.22); }
}
@keyframes ticker {
    from { transform: translate3d(0, 0, 0); }
    to { transform: translate3d(-50%, 0, 0); }
}
@keyframes truckBob {
    0%, 100% { transform: translate3d(0, 0, 0); }
    50% { transform: translate3d(0, -2.5px, 0); }
}

.float-soft { animation: floatY 4.8s ease-in-out infinite; }
.float-soft-d1 { animation: floatY 5.2s ease-in-out -1.1s infinite; }
/* Keep card grids calm at idle; lift smoothly on hover */
.float-soft-d2, .float-soft-d3, .float-tilt { animation: none; }
.pulse-dot { animation: pulseDot 2s ease-in-out infinite; }

/* Full-bleed Story Chapter */
.story-panel {
    position: relative;
    height: 290vh;
    background: #071F1C;
    color: #fff;
}
.story-sticky {
    position: sticky;
    top: 0;
    height: 100vh;
    min-height: 680px;
    width: 100%;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    background:
        radial-gradient(circle at 18% 22%, rgba(15, 76, 69, 0.38) 0%, transparent 45%),
        radial-gradient(circle at 82% 28%, rgba(194, 65, 12, 0.20) 0%, transparent 42%),
        radial-gradient(circle at 50% 80%, rgba(244, 201, 93, 0.10) 0%, transparent 48%),
        linear-gradient(180deg, #071F1C 0%, #0A2A25 62%, #08241F 100%);
}
.story-grid {
    position: absolute;
    inset: -10% -15% 180px;
    opacity: .16;
    background-image:
        linear-gradient(rgba(255, 255, 255, .20) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255, 255, 255, .20) 1px, transparent 1px);
    background-size: 56px 56px;
    transform: perspective(800px) rotateX(60deg) translateY(22%);
    pointer-events: none;
}
.story-orbit {
    position: absolute;
    border: 1px solid rgba(255, 255, 255, .10);
    border-radius: 999px;
    pointer-events: none;
}
.story-orbit.one { width: 520px; height: 520px; right: -120px; top: -140px; }
.story-orbit.two { width: 340px; height: 340px; left: -100px; top: 120px; border-color: rgba(244, 201, 93, 0.18); }

/* Story chapter cards (CSS Grid stacking so height auto-fits tallest chapter on EVERY viewport!) */
.story-stage-card {
    display: grid;
    position: relative;
    min-height: 290px;
    border-radius: 20px;
    background: linear-gradient(155deg, rgba(14, 58, 51, 0.94) 0%, rgba(8, 36, 31, 0.96) 100%);
    border: 1px solid rgba(255, 255, 255, 0.14);
    box-shadow:
        0 28px 60px rgba(0, 0, 0, 0.38),
        inset 0 1px 0 rgba(255, 255, 255, 0.10);
    overflow: hidden;
    contain: layout paint style;
}
.story-chapter-view {
    grid-area: 1 / 1;
    padding: 1.15rem;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    opacity: 0;
    transform: translateY(14px) scale(0.985);
    pointer-events: none;
    transition: opacity .4s cubic-bezier(.2, .8, .2, 1), transform .4s cubic-bezier(.2, .8, .2, 1);
}
@media (min-width: 640px) {
    .story-chapter-view { padding: 1.5rem; }
}
.story-chapter-view.active {
    opacity: 1;
    transform: translateY(0) scale(1);
    pointer-events: auto;
}

.story-step-pill {
    transition: background-color .25s ease, color .25s ease, border-color .25s ease, transform .2s ease;
}
.story-step-pill.active {
    background: #f4c95d;
    color: #111816;
    border-color: #f4c95d;
}

/* Full-bleed seamless road + calibrated truck & spinning wheels (100% GPU composited) */
.road-stage {
    position: relative;
    width: 100%;
    height: 186px;
    flex-shrink: 0;
    z-index: 15;
    pointer-events: none;
    overflow: hidden;
    contain: layout paint style;
}
.road-strip {
    position: absolute;
    inset: auto 0 0;
    width: 100%;
    height: 144px;
    overflow: hidden;
    box-shadow: 0 -16px 40px rgba(0, 0, 0, 0.35);
}
.road-strip::before {
    content: '';
    position: absolute;
    inset: -24px 0 auto;
    height: 24px;
    z-index: 2;
    background: linear-gradient(180deg, rgba(8, 36, 31, 0) 0%, rgba(8, 36, 31, 0.85) 100%);
}
.road-track {
    position: absolute;
    top: 0;
    left: 0;
    height: 100%;
    width: calc(100% + 800px);
    background-image: url('/3d/road.svg');
    background-repeat: repeat-x;
    background-size: 800px 144px;
    transform: translate3d(0, 0, 0);
    animation: roadLoop 4.8s linear infinite;
    will-change: transform;
}
.truck-runner {
    position: absolute;
    left: 0;
    bottom: 54px;
    width: clamp(230px, 32vw, 390px);
    aspect-ratio: 520 / 240;
    transform: translate3d(var(--truck-x, 8vw), 0, 0);
    will-change: transform;
    z-index: 20;
}
.truck-body-bob {
    position: relative;
    width: 100%;
    height: 100%;
    animation: truckBob .62s ease-in-out infinite;
    will-change: transform;
}
.truck-headlight {
    position: absolute;
    right: -34%;
    bottom: 18%;
    width: 42%;
    height: 44%;
    background: radial-gradient(ellipse at 0% 50%, rgba(255, 246, 178, 0.42) 0%, rgba(255, 246, 178, 0.12) 45%, rgba(255, 246, 178, 0) 78%);
    clip-path: polygon(0 38%, 100% 0, 100% 100%, 0 62%);
    pointer-events: none;
    z-index: -1;
}
.truck-ground-shadow {
    position: absolute;
    left: 4%;
    right: 6%;
    bottom: 1%;
    height: 12%;
    border-radius: 999px;
    background: radial-gradient(ellipse at center, rgba(0, 0, 0, 0.58) 0%, rgba(0, 0, 0, 0) 72%);
    z-index: -1;
}
/* Exact axle coordinates from truck.svg (viewBox 520x240):
   Rear arch center: (95, 195), Front arch center: (395, 195)
   Wheel size: 72x72 -> left: (cx-36)/520, top: (cy-36)/240, w: 72/520, h: 72/240 */
.truck-wheel {
    position: absolute;
    top: 66.25%;
    width: 13.846%;
    height: 30%;
    transform-origin: center center;
    animation: wheelSpin 1.15s linear infinite;
    will-change: transform;
}
.truck-wheel-rear { left: 11.346%; }
.truck-wheel-front { left: 69.038%; }

/* Mini parked truck in CTA banner */
.mini-truck-wrap {
    position: relative;
    width: 240px;
    aspect-ratio: 520 / 240;
    flex-shrink: 0;
}
.mini-truck-wrap .truck-wheel {
    animation-duration: 2.2s;
}

/* Marquee ticker */
.ticker-track {
    width: max-content;
    animation: ticker 26s linear infinite;
}
.ticker-track:hover {
    animation-play-state: paused;
}

/* Cards hover lift */
.card-3d {
    transition: transform .32s cubic-bezier(.2, .8, .2, 1), box-shadow .32s ease, border-color .32s ease;
}
.card-3d:hover {
    transform: translateY(-6px);
    box-shadow: 0 24px 48px -16px rgba(17, 24, 22, 0.16);
}
.card-3d:hover .asset-pop {
    transform: translateY(-5px) scale(1.08);
}
.asset-pop {
    transition: transform .32s cubic-bezier(.2, .8, .2, 1);
}

/* Status medallion glow */
.status-card {
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.10);
    transition: transform .3s cubic-bezier(.2, .8, .2, 1), background-color .3s ease, border-color .3s ease, box-shadow .3s ease;
}
.status-card:hover {
    transform: translateY(-5px);
    background: rgba(255, 255, 255, 0.09);
    border-color: rgba(255, 255, 255, 0.24);
    box-shadow: 0 18px 40px -12px var(--glow, rgba(15, 76, 69, 0.38));
}
.status-card:hover .asset-pop {
    transform: scale(1.12) rotate(-4deg);
}

/* Scroll reveal */
.reveal {
    opacity: 0;
    transform: translateY(28px);
    transition: opacity .75s cubic-bezier(.2, .8, .2, 1), transform .75s cubic-bezier(.2, .8, .2, 1);
}
.reveal.in {
    opacity: 1;
    transform: translateY(0);
}
.reveal-d1 { transition-delay: .08s; }
.reveal-d2 { transition-delay: .16s; }
.reveal-d3 { transition-delay: .24s; }

@media (max-width: 767px) {
    .story-panel { height: 250vh; }
    .story-sticky { min-height: 100svh; height: 100svh; }
    .road-stage { height: 132px; }
    .road-strip { height: 100px; }
    .road-track { width: calc(100% + 800px); background-size: 800px 100px; }
    .truck-runner { width: 205px; bottom: 34px; }
    .story-stage-card { min-height: 0; }
}

@media (prefers-reduced-motion: reduce) {
    html { scroll-behavior: auto; }
    .float-soft, .float-soft-d1, .float-soft-d2, .float-soft-d3, .float-tilt,
    .pulse-dot, .ticker-track, .truck-body-bob, .truck-wheel, .road-track {
        animation: none !important;
    }
    .reveal { opacity: 1; transform: none; }
}
</style>
@endpush

@section('content')
<div class="landing">
    {{-- Sticky Navigation --}}
    <header id="landing-nav" class="landing-nav">
        <div class="mx-auto flex h-full max-w-[1240px] items-center justify-between px-5 sm:px-8 lg:px-10">
            <a href="{{ route('home') }}" class="inline-flex items-center" aria-label="SALUR.AI Beranda">
                <x-brand-logo size="lg" :show-subtitle="false" />
            </a>

            <nav aria-label="Navigasi landing page" class="hidden md:flex items-center gap-7 text-sm font-semibold text-[#46544F]">
                <a href="#cara" class="hover:text-[#0F4C45] transition-colors">Cara kerja</a>
                <a href="#cerita" class="hover:text-[#0F4C45] transition-colors">Alur 3D</a>
                <a href="#katalog" class="hover:text-[#0F4C45] transition-colors">Logistik</a>
                <a href="#peta-3d" class="hover:text-[#0F4C45] transition-colors">Peta &amp; Status</a>
                <a href="#jejak" class="hover:text-[#0F4C45] transition-colors">Jejak</a>
            </nav>

            <div class="flex items-center gap-2 sm:gap-2.5">
                @auth
                    <a href="{{ route('dashboard') }}" class="hidden sm:inline-flex items-center gap-2 rounded-[8px] border border-[#C9D2CF] bg-white/90 px-3.5 py-1.5 text-xs font-bold text-[#111816] hover:border-[#0F4C45] hover:text-[#0F4C45] transition-colors">
                        <span class="grid h-6 w-6 place-items-center rounded-full bg-[#0F4C45] text-[10px] font-extrabold text-white">
                            {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                        </span>
                        <span class="max-w-[110px] truncate">{{ auth()->user()->name }}</span>
                    </a>
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 rounded-[8px] bg-[#0F4C45] px-4 sm:px-5 py-2.5 text-xs sm:text-sm font-semibold text-white hover:bg-[#0B3934] transition-colors shadow-sm">
                        <span>Dasbor</span>
                        <span aria-hidden="true">→</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="inline-flex">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center justify-center gap-1.5 rounded-[8px] border border-[#C9D2CF] bg-white/90 px-3 py-2.5 text-xs sm:text-sm font-bold text-[#46544F] hover:border-[#FCA5A5] hover:bg-[#FEF2F2] hover:text-[#B91C1C] transition-colors"
                                aria-label="Keluar dari akun"
                                title="Keluar dari akun">
                            <x-icon name="log-out" class="w-4 h-4" />
                            <span class="hidden lg:inline">Keluar</span>
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="inline-flex rounded-[8px] border border-[#C9D2CF] bg-white/90 px-4 py-2 text-xs sm:text-sm font-bold text-[#111816] hover:border-[#0F4C45] hover:text-[#0F4C45] transition-colors">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="inline-flex items-center gap-1.5 rounded-[8px] bg-[#0F4C45] px-4 sm:px-5 py-2 sm:py-2.5 text-xs sm:text-sm font-semibold text-white hover:bg-[#0B3934] transition-colors shadow-sm">
                        <span>Daftar</span>
                        <span aria-hidden="true" class="hidden sm:inline">→</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    @if (session('auth_success'))
        <div id="portal-auth-toast" role="status" class="fixed top-20 right-4 sm:right-6 z-50 flex items-center gap-2.5 rounded-[10px] border border-[#6EE7B7] bg-[#ECFDF5] px-4 py-3 text-xs font-semibold text-[#065F46] shadow-lg">
            <img src="{{ asset('3d/status-executed.svg') }}" alt="" class="h-5 w-5 shrink-0">
            <span>{{ session('auth_success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup notifikasi" class="ml-1 font-bold text-[#047857] hover:text-[#065F46]">×</button>
        </div>
    @endif

    {{-- HERO SECTION (Zero Overlap Architecture) --}}
    <section class="relative px-4 sm:px-8 lg:px-10 pt-24 sm:pt-28 pb-16 sm:pb-20">
        <div class="pointer-events-none absolute inset-0 grain opacity-35"></div>
        <div class="pointer-events-none absolute -top-24 -right-24 h-80 w-80 rounded-full hero-glow-pine"></div>
        <div class="pointer-events-none absolute bottom-10 -left-24 h-72 w-72 rounded-full hero-glow-gold"></div>

        <div class="hero-card relative mx-auto w-full max-w-[1200px] overflow-hidden rounded-[24px] bg-[#FFFFFF]">
            <div class="grid lg:grid-cols-[49%_51%]">
                {{-- Left Editorial Column --}}
                <div class="relative z-10 flex flex-col justify-center px-6 py-11 sm:px-11 lg:px-14 lg:py-14">
                    <p class="mb-5 inline-flex w-fit items-center gap-2 rounded-full border border-[#0F4C45]/20 bg-[#0F4C45]/5 px-3.5 py-1.5 text-[11px] font-bold uppercase tracking-[.18em] text-[#0F4C45]">
                        <span class="pulse-dot h-2 w-2 rounded-full bg-[#0F4C45]"></span>
                        Koordinasi bantuan tepat
                    </p>

                    <h1 class="text-[42px] font-bold leading-[.96] tracking-[-.042em] sm:text-[58px] lg:text-[64px]">
                        Bantuan Tepat.<br>
                        <span class="font-medium italic text-[#0F4C45]">Tanpa Salah Sasaran.</span>
                    </h1>

                    <p class="mt-6 max-w-[460px] text-[15px] sm:text-base leading-relaxed text-[#5F6E69]">
                        Pantau kebutuhan posko secara langsung, prioritaskan redistribusi barang berlebih, dan pastikan setiap keputusan logistik tetap disetujui manusia.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <a href="{{ route('peta') }}" class="inline-flex items-center gap-2 rounded-[8px] bg-[#0F4C45] px-6 py-3.5 text-sm font-bold text-white shadow-md hover:bg-[#0B3934] transition-colors">
                            <span>{{ $isAuthenticated ? 'Cek kebutuhan posko' : 'Masuk untuk cek posko' }}</span>
                            <span aria-hidden="true">→</span>
                        </a>
                        <a href="#cerita" class="inline-flex items-center gap-2 rounded-[8px] border border-[#C9D2CF] bg-white px-6 py-3.5 text-sm font-bold text-[#111816] hover:border-[#0F4C45] hover:text-[#0F4C45] transition-colors">
                            <span>Lihat simulasi 3D</span>
                        </a>
                    </div>

                    <div class="mt-8 flex flex-wrap items-center gap-4 border-t border-[#E2E7E5] pt-6 text-xs text-[#5F6E69]">
                        <div class="flex items-center gap-2">
                            <img src="{{ asset('3d/status-approved.svg') }}" alt="" class="h-7 w-7 shrink-0">
                            <span class="font-semibold text-[#111816]">Human-in-the-loop</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <img src="{{ asset('3d/pin-kritis.svg') }}" alt="" class="h-7 w-6 shrink-0">
                            <span class="font-semibold text-[#111816]">{{ $pinCounts['Defisit Kritis'] }} posko kritis</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <img src="{{ asset('3d/status-executed.svg') }}" alt="" class="h-7 w-7 shrink-0">
                            <span class="font-semibold text-[#111816]">Kas: {{ $availableCashFormatted }}</span>
                        </div>
                    </div>
                </div>

                {{-- Right 3D Stage (Stacked cleanly so NOTHING overlaps!) --}}
                <div id="hero-stage" class="hero-stage relative flex flex-col justify-between gap-4 border-t lg:border-t-0 lg:border-l border-[#E2E7E5] p-5 sm:p-7 lg:p-8">
                    {{-- Top Callout Row (Above map, never overlapping!) --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="float-soft flex items-center gap-3 rounded-[12px] border border-white/90 bg-white/92 px-4 py-3 shadow-md">
                            <img src="{{ asset('3d/pin-kritis.svg') }}" alt="Posko Kritis" class="h-10 w-8 shrink-0 object-contain">
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold uppercase tracking-[.14em] text-[#dc2626]">Prioritas utama</p>
                                <p class="truncate text-sm font-bold text-[#111816]">{{ $topCriticalPosko }}</p>
                            </div>
                        </div>

                        <div class="float-soft-d1 flex items-center gap-3 rounded-[12px] border border-white/90 bg-[#0F4C45] px-4 py-3 text-white shadow-md">
                            <img src="{{ asset('3d/status-pending.svg') }}" alt="Status Menunggu Tinjauan" class="h-9 w-9 shrink-0 object-contain">
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold uppercase tracking-[.14em] text-[#f4c95d]">Redistribusi</p>
                                <p class="truncate text-sm font-bold">{{ count($surpluses) }} stok siap geser</p>
                            </div>
                        </div>
                    </div>

                    {{-- Centerpiece Interactive 3D Isometric Map --}}
                    <div class="iso-map-frame" id="hero-map-tilt">
                        <img src="{{ asset('3d/map-base.svg') }}" alt="Peta 3D isometrik jaringan posko SALUR.AI" class="block h-full w-full object-cover">
                        <img src="{{ asset('3d/map-route.svg') }}" alt="Animasi rute distribusi bantuan 3D" class="pointer-events-none absolute inset-0 h-full w-full object-cover">
                        <div class="pointer-events-none absolute left-3 top-3 inline-flex items-center gap-1.5 rounded-full bg-[#111816]/90 px-3 py-1 text-[10px] font-bold text-white">
                            <span class="pulse-dot h-1.5 w-1.5 rounded-full bg-[#4ade80]"></span>
                            Rute aktif 3D
                        </div>
                    </div>

                    {{-- Bottom Supply Preview Strip (Below map, never overlapping!) --}}
                    <div class="grid grid-cols-3 gap-2.5 sm:gap-3">
                        @foreach ([
                            ['name' => 'Beras', 'label' => 'Beras', 'img' => '3d/item-beras.svg', 'anim' => 'float-soft'],
                            ['name' => 'Air Mineral', 'label' => 'Air Mineral', 'img' => '3d/item-air-mineral.svg', 'anim' => 'float-soft-d1'],
                            ['name' => 'Obat Dasar', 'label' => 'Obat Dasar', 'img' => '3d/item-obat-dasar.svg', 'anim' => 'float-soft-d2'],
                        ] as $mini)
                            @php $ms = $itemStats[$mini['name']] ?? ['need' => 0, 'surplus' => 0]; @endphp
                            <div class="card-3d flex flex-col items-center rounded-[12px] border border-white/90 bg-white/92 px-2.5 py-3 text-center shadow-sm">
                                <img src="{{ asset($mini['img']) }}" alt="{{ $mini['label'] }}" class="asset-pop {{ $mini['anim'] }} h-11 w-11 sm:h-12 sm:w-12 object-contain">
                                <p class="mt-1.5 text-[11px] font-bold text-[#111816] leading-tight">{{ $mini['label'] }}</p>
                                <p class="mt-0.5 text-[10px] font-semibold {{ $ms['need'] > 0 ? 'text-[#dc2626]' : 'text-[#047857]' }}">
                                    {{ $ms['need'] > 0 ? $ms['need'] . ' butuh' : 'Aman' }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Brand Pine KPI Strip --}}
            <div class="grid grid-cols-2 divide-x divide-y md:divide-y-0 divide-white/20 bg-[#0F4C45] text-white md:grid-cols-4">
                <div class="px-6 py-5 sm:px-8">
                    <p class="text-3xl font-bold tabular-nums" data-count="{{ count($poskos) }}">{{ count($poskos) }}</p>
                    <p class="mt-1 text-xs font-medium text-white/80">Posko terdaftar</p>
                </div>
                <div class="px-6 py-5 sm:px-8">
                    <p class="text-3xl font-bold tabular-nums" data-count="{{ count($needs) }}">{{ count($needs) }}</p>
                    <p class="mt-1 text-xs font-medium text-white/80">Kebutuhan aktif</p>
                </div>
                <div class="px-6 py-5 sm:px-8">
                    <p class="text-3xl font-bold tabular-nums" data-count="{{ count($surpluses) }}">{{ count($surpluses) }}</p>
                    <p class="mt-1 text-xs font-medium text-white/80">Surplus terdeteksi</p>
                </div>
                <div class="px-6 py-5 sm:px-8">
                    <p class="text-3xl font-bold">HITL</p>
                    <p class="mt-1 text-xs font-medium text-white/80">AI saran, manusia putuskan</p>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 2: CARA KERJA --}}
    <section id="cara" class="cv-section bg-[#FFFFFF] px-5 py-24 sm:px-8 lg:px-10 lg:py-32 border-t border-[#E2E7E5]">
        <div class="mx-auto max-w-[1200px]">
            <div class="reveal grid gap-8 md:grid-cols-[42%_58%] items-end">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[.22em] text-[#0F4C45]">Cara kerja</p>
                    <h2 class="mt-4 text-4xl font-bold leading-[.96] tracking-[-.04em] sm:text-5xl lg:text-6xl">
                        Satu alur.<br>Keputusan jelas.
                    </h2>
                </div>
                <p class="max-w-xl text-base sm:text-lg leading-relaxed text-[#5F6E69] md:pb-1">
                    Bantuan tidak bergerak karena asumsi. Setiap langkah diturunkan dari kebutuhan terverifikasi, opsi redistribusi barang berlebih, dan persetujuan akhir koordinator lapangan.
                </p>
            </div>

            <div class="mt-14 grid gap-5 md:grid-cols-3">
                @foreach ([
                    ['num' => '01', 'title' => 'Lihat', 'desc' => 'Stok layak, barang rusak, dan target kebutuhan dipetakan transparan per posko.', 'img' => '3d/pin-defisit.svg', 'badge' => 'Pemetaan real-time', 'delay' => 'reveal-d1', 'anim' => 'float-soft'],
                    ['num' => '02', 'title' => 'Pilih', 'desc' => 'Surplus antar-posko dicari otomatis sebelum mengusulkan belanja tunai baru.', 'img' => '3d/item-beras.svg', 'badge' => 'Prioritas redistribusi', 'delay' => 'reveal-d2', 'anim' => 'float-soft-d1'],
                    ['num' => '03', 'title' => 'Setujui', 'desc' => 'Koordinator meninjau dampak dan konflik stok sebelum membuka eksekusi.', 'img' => '3d/status-approved.svg', 'badge' => 'Kontrol manusia', 'delay' => 'reveal-d3', 'anim' => 'float-soft-d2'],
                ] as $step)
                <article class="reveal {{ $step['delay'] }} card-3d flex flex-col justify-between rounded-[20px] border border-[#E2E7E5] bg-[#FFFFFF] p-7 sm:p-8">
                    <div class="flex items-start justify-between gap-4">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-[#0F4C45]/10 text-xs font-extrabold text-[#0F4C45]">
                            {{ $step['num'] }}
                        </span>
                        <div class="grid h-20 w-20 place-items-center rounded-[12px] bg-white border border-[#E2E7E5] shadow-sm">
                            <img src="{{ asset($step['img']) }}" alt="{{ $step['title'] }}" class="asset-pop {{ $step['anim'] }} h-14 w-14 object-contain">
                        </div>
                    </div>
                    <div class="mt-10">
                        <span class="text-[11px] font-bold uppercase tracking-[.16em] text-[#0F4C45]">{{ $step['badge'] }}</span>
                        <h3 class="mt-2 text-3xl font-bold tracking-tight text-[#111816]">{{ $step['title'] }}</h3>
                        <p class="mt-3 text-sm leading-relaxed text-[#5F6E69]">{{ $step['desc'] }}</p>
                    </div>
                </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- SECTION 3: FULL-BLEED SCROLL STORY WITH TRUCK + SPINNING WHEELS + SEAMLESS ROAD --}}
    <section id="cerita" class="story-panel">
        <div class="story-sticky">
            {{-- Top scroll progress bar --}}
            <div class="absolute inset-x-0 top-0 z-40 h-1 bg-white/10">
                <div id="story-progress" class="h-full origin-left scale-x-0 bg-[#f4c95d]"></div>
            </div>

            {{-- Ambient background geometry (strictly behind content) --}}
            <div class="story-grid"></div>
            <div class="story-orbit one" id="orbit-one"></div>
            <div class="story-orbit two" id="orbit-two"></div>

            {{-- Upper Content Grid (never collides with road below!) --}}
            <div class="relative z-20 mx-auto grid w-full max-w-[1200px] flex-1 grid-cols-1 items-center gap-4 sm:gap-6 px-5 pt-20 sm:pt-24 pb-2 sm:pb-4 sm:px-8 lg:grid-cols-[44%_56%] lg:gap-10 lg:px-10">
                {{-- Left Dynamic Story Copy --}}
                <div class="text-white">
                    <div class="mb-3 sm:mb-5 flex flex-wrap gap-1.5 sm:gap-2">
                        <button type="button" data-story-jump="0" class="story-step-pill active rounded-full border border-white/25 px-3 py-1 sm:px-3.5 sm:py-1.5 text-[10px] sm:text-[11px] font-bold uppercase tracking-[.14em] text-white/80">01 Sinyal</button>
                        <button type="button" data-story-jump="0.5" class="story-step-pill rounded-full border border-white/25 px-3 py-1 sm:px-3.5 sm:py-1.5 text-[10px] sm:text-[11px] font-bold uppercase tracking-[.14em] text-white/80">02 Rute</button>
                        <button type="button" data-story-jump="0.92" class="story-step-pill rounded-full border border-white/25 px-3 py-1 sm:px-3.5 sm:py-1.5 text-[10px] sm:text-[11px] font-bold uppercase tracking-[.14em] text-white/80">03 Keputusan</button>
                    </div>

                    <h2 id="story-title" class="text-[32px] font-bold leading-[.98] tracking-[-.04em] sm:text-5xl lg:text-6xl">
                        Temukan kebutuhan.
                    </h2>
                    <p id="story-copy" class="mt-2.5 sm:mt-4 max-w-md text-[13px] sm:text-base leading-relaxed text-white/72">
                        Satu tampilan menghubungkan peta posko kritis, stok terverifikasi, dan kebutuhan paling mendesak di lapangan.
                    </p>
                </div>

                {{-- Right Glassmorphic Chapter Panel (cleanly separated from truck & road!) --}}
                <div class="story-stage-card">
                    {{-- Chapter 1: Map Detection --}}
                    <div class="story-chapter-view active" data-chapter="0">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#f4c95d]">Tahap 01 · Deteksi</p>
                                <p class="mt-1 text-lg font-bold text-white">Peta 3D Kebutuhan Posko</p>
                            </div>
                            <img src="{{ asset('3d/pin-kritis.svg') }}" alt="Pin Kritis" class="h-11 w-9 shrink-0 float-soft">
                        </div>
                        <div class="relative mt-3 overflow-hidden rounded-[12px] border border-white/15 bg-[#dbeafe] aspect-[900/460] max-h-[175px] w-full">
                            <img loading="lazy" decoding="async" src="{{ asset('3d/map-base.svg') }}" alt="" class="h-full w-full object-cover">
                            <img loading="lazy" decoding="async" src="{{ asset('3d/map-route.svg') }}" alt="" class="absolute inset-0 h-full w-full object-cover">
                        </div>
                    </div>

                    {{-- Chapter 2: Redistribution --}}
                    <div class="story-chapter-view" data-chapter="1">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#6EE7B7]">Tahap 02 · Redistribusi</p>
                                <p class="mt-0.5 text-base sm:text-lg font-bold text-white">Geser Surplus Sebelum Belanja</p>
                            </div>
                            <img src="{{ asset('3d/pin-surplus.svg') }}" alt="Pin Surplus" class="h-10 w-8 sm:h-11 sm:w-9 shrink-0">
                        </div>
                        <div class="mt-3 grid grid-cols-3 gap-2 sm:gap-3">
                            <div class="rounded-[12px] border border-white/15 bg-white/10 p-2.5 sm:p-3.5 text-center">
                                <img src="{{ asset('3d/item-beras.svg') }}" alt="Beras" class="mx-auto h-10 w-10 sm:h-12 sm:w-12 object-contain">
                                <p class="mt-1.5 text-[11px] sm:text-xs font-bold text-white">Beras</p>
                                <p class="text-[10px] text-[#6EE7B7]">Siap alokasi</p>
                            </div>
                            <div class="rounded-[12px] border border-white/15 bg-white/10 p-2.5 sm:p-3.5 text-center">
                                <img src="{{ asset('3d/item-selimut.svg') }}" alt="Selimut" class="mx-auto h-10 w-10 sm:h-12 sm:w-12 object-contain">
                                <p class="mt-1.5 text-[11px] sm:text-xs font-bold text-white">Selimut</p>
                                <p class="text-[10px] text-[#4ade80]">Surplus posko</p>
                            </div>
                            <div class="rounded-[12px] border border-white/15 bg-white/10 p-2.5 sm:p-3.5 text-center">
                                <img src="{{ asset('3d/item-air-mineral.svg') }}" alt="Air Mineral" class="mx-auto h-10 w-10 sm:h-12 sm:w-12 object-contain">
                                <p class="mt-1.5 text-[11px] sm:text-xs font-bold text-white">Air Mineral</p>
                                <p class="text-[10px] text-[#f4c95d]">Rute terdekat</p>
                            </div>
                        </div>
                        <div class="mt-3 rounded-[10px] bg-[#0F4C45]/40 border border-[#1B7A6E]/30 px-3.5 py-2 text-[11px] sm:text-xs font-medium text-white/90">
                            Prioritas: memindahkan barang yang sudah ada menghemat kas operasional.
                        </div>
                    </div>

                    {{-- Chapter 3: Human Approval --}}
                    <div class="story-chapter-view" data-chapter="2">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#4ade80]">Tahap 03 · Eksekusi</p>
                                <p class="mt-0.5 text-base sm:text-lg font-bold text-white">Disetujui &amp; Diaudit Manusia</p>
                            </div>
                            <img src="{{ asset('3d/status-executed.svg') }}" alt="Executed" class="h-10 w-10 sm:h-11 sm:w-11 shrink-0">
                        </div>
                        <div class="mt-3 space-y-2">
                            <div class="flex items-center gap-3 rounded-[12px] border border-white/15 bg-white/10 px-3.5 py-2.5">
                                <img src="{{ asset('3d/status-pending.svg') }}" alt="" class="h-8 w-8 sm:h-9 sm:w-9 shrink-0">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-white">Saran AI disiapkan</p>
                                    <p class="text-[10px] sm:text-[11px] text-white/65">Lengkap dengan alasan &amp; uji kelayakan stok</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 rounded-[12px] border border-[#1B7A6E]/40 bg-[#0F4C45]/30 px-3.5 py-2.5">
                                <img src="{{ asset('3d/status-approved.svg') }}" alt="" class="h-8 w-8 sm:h-9 sm:w-9 shrink-0">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-white">Koordinator menyetujui</p>
                                    <p class="text-[10px] sm:text-[11px] text-white/75">Stok &amp; kas terpesan aman tanpa double-booking</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 rounded-[12px] border border-emerald-400/35 bg-emerald-500/20 px-3.5 py-2.5">
                                <img src="{{ asset('3d/status-executed.svg') }}" alt="" class="h-8 w-8 sm:h-9 sm:w-9 shrink-0">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-white">Armada bergerak</p>
                                    <p class="text-[10px] sm:text-[11px] text-white/75">Tercatat otomatis dalam jejak laporan publik</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Lower Full-Bleed Seamless 3D Road + Moving SALUR.AI Truck + Spinning Wheels --}}
            <div class="road-stage">
                <div class="road-strip" id="story-road">
                    <div class="road-track"></div>
                </div>

                <div class="truck-runner" id="story-truck">
                    <div class="truck-body-bob">
                        <div class="truck-headlight"></div>
                        <div class="truck-ground-shadow"></div>
                        <img loading="lazy" decoding="async" src="{{ asset('3d/truck.svg') }}" alt="Truk Bantuan SALUR.AI" class="block h-full w-full">
                        <img loading="lazy" decoding="async" src="{{ asset('3d/wheel.svg') }}" alt="" class="truck-wheel truck-wheel-rear" id="wheel-rear">
                        <img loading="lazy" decoding="async" src="{{ asset('3d/wheel.svg') }}" alt="" class="truck-wheel truck-wheel-front" id="wheel-front">
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 4: ALL 6 3D SUPPLY ITEMS GALLERY --}}
    <section id="katalog" class="cv-section bg-[#f7f4ed] px-5 py-24 sm:px-8 lg:px-10 lg:py-32">
        <div class="mx-auto max-w-[1200px]">
            <div class="reveal flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[.22em] text-[#0F4C45]">Katalog logistik 3D</p>
                    <h2 class="mt-3 text-4xl font-bold leading-[.96] tracking-[-.04em] sm:text-5xl">
                        Enam kebutuhan utama.<br>Dipantau tiap posko.
                    </h2>
                </div>
                <a href="{{ route('peta') }}" class="inline-flex w-fit items-center gap-2 rounded-[8px] border border-[#0F4C45] bg-transparent px-5 py-2.5 text-sm font-bold text-[#0F4C45] hover:bg-[#0F4C45] hover:text-white transition-colors">
                    <span>{{ $isAuthenticated ? 'Lihat detail stok' : 'Masuk untuk lihat stok' }}</span>
                    <span aria-hidden="true">→</span>
                </a>
            </div>

            <div class="mt-12 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($supplyCatalog as $idx => $item)
                    @php
                        $st = $itemStats[$item['key']] ?? ['need' => 0, 'surplus' => 0, 'gap' => 0, 'unit' => 'unit'];
                        $isUrgent = $st['need'] > 0;
                        $floatClass = ['float-soft', 'float-soft-d1', 'float-soft-d2', 'float-soft-d3'][$idx % 4];
                    @endphp
                    <a href="{{ route('peta') }}" class="reveal card-3d group flex flex-col items-center rounded-[16px] border border-[#E2E7E5] bg-[#FFFFFF] p-5 text-center" style="transition-delay: {{ $idx * 55 }}ms;">
                        <div class="grid h-24 w-24 place-items-center rounded-[12px] transition-colors" style="background: {{ $item['bg'] }};">
                            <img src="{{ asset($item['img']) }}" alt="{{ $item['label'] }}" class="asset-pop {{ $floatClass }} h-16 w-16 object-contain">
                        </div>
                        <h3 class="mt-4 text-sm font-bold text-[#111816] leading-tight">{{ $item['label'] }}</h3>
                        <p class="mt-1 text-[11px] text-[#5F6E69]">{{ $item['sub'] }}</p>
                        <div class="mt-4 inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-bold {{ $isUrgent ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700' }}">
                            @if ($isUrgent)
                                <span>{{ $st['need'] }} posko butuh</span>
                            @elseif ($st['surplus'] > 0)
                                <span>{{ $st['surplus'] }} surplus</span>
                            @else
                                <span>Terpenuhi</span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- SECTION 5: PINE CHAPTER — INTERACTIVE 3D MAP + ALL 5 STATUS PINS --}}
    <section id="peta-3d" class="cv-section bg-[#0F4C45] text-white overflow-hidden">
        {{-- Infinite Ticker --}}
        <div class="overflow-hidden border-y border-white/20 py-4">
            <div class="ticker-track flex gap-10 whitespace-nowrap text-3xl font-bold tracking-tight sm:text-5xl">
                <span>Kebutuhan</span><span class="text-[#f4c95d]">·</span>
                <span>Redistribusi</span><span class="text-[#f4c95d]">·</span>
                <span>Persetujuan</span><span class="text-[#f4c95d]">·</span>
                <span>Transparansi</span><span class="text-[#f4c95d]">·</span>
                <span>Kebutuhan</span><span class="text-[#f4c95d]">·</span>
                <span>Redistribusi</span><span class="text-[#f4c95d]">·</span>
                <span>Persetujuan</span><span class="text-[#f4c95d]">·</span>
                <span>Transparansi</span><span class="text-[#f4c95d]">·</span>
            </div>
        </div>

        <div class="mx-auto max-w-[1200px] px-5 py-24 sm:px-8 lg:px-10 lg:py-28">
            <div class="reveal grid gap-10 lg:grid-cols-[44%_56%] items-center">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[.22em] text-[#f4c95d]">Peta &amp; status posko</p>
                    <h2 class="mt-4 text-4xl font-bold leading-[.95] tracking-[-.04em] sm:text-5xl lg:text-6xl">
                        Lebih sedikit asumsi.<br>Lebih banyak kepastian.
                    </h2>
                    <p class="mt-5 text-base leading-relaxed text-white/80">
                        Setiap posko diberi penanda visual 3D berdasarkan rasio pemenuhan kebutuhan layak, sehingga donatur dan relawan langsung tahu ke mana bantuan harus diarahkan.
                    </p>
                    <a href="{{ route('peta') }}" class="mt-8 inline-flex items-center gap-2 rounded-[8px] bg-white px-6 py-3.5 text-sm font-bold text-[#0F4C45] shadow-lg hover:bg-[#f4c95d] hover:text-[#111816] transition-colors">
                        <span>{{ $isAuthenticated ? 'Buka peta interaktif' : 'Masuk untuk buka peta' }}</span>
                        <span aria-hidden="true">→</span>
                    </a>
                </div>

                {{-- Full Interactive 3D Map Card (caption below map so NOTHING is covered on mobile!) --}}
                <div class="rounded-[20px] bg-white/15 p-3 sm:p-4 border border-white/25 shadow-2xl space-y-3">
                    <div class="iso-map-frame" id="showcase-map-tilt">
                        <img loading="lazy" decoding="async" src="{{ asset('3d/map-base.svg') }}" alt="Peta 3D isometrik kota SALUR.AI" class="block h-full w-full object-cover">
                        <img loading="lazy" decoding="async" src="{{ asset('3d/map-route.svg') }}" alt="Jalur distribusi bantuan aktif" class="pointer-events-none absolute inset-0 h-full w-full object-cover">
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-[12px] bg-[#111816]/90 px-4 py-2.5 text-[11px] font-semibold text-white">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="pulse-dot h-2 w-2 rounded-full bg-[#C2410C]"></span>
                            Simulasi pengiriman antar-posko
                        </span>
                        <span class="text-[#f4c95d]">{{ count($poskos) }} titik terpantau</span>
                    </div>
                </div>
            </div>

            {{-- All 5 3D Posko Status Pins --}}
            <div class="mt-14 grid grid-cols-2 gap-3.5 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($pinLegend as $idx => $pin)
                    <div class="reveal card-3d rounded-[16px] bg-[#FFFFFF] p-4 sm:p-5 text-[#111816] shadow-md {{ $loop->last ? 'col-span-2 sm:col-span-1 flex items-center gap-4 sm:flex-col sm:items-start sm:gap-0' : 'flex flex-col items-start' }}" style="transition-delay: {{ $idx * 55 }}ms;">
                        <div class="{{ $loop->last ? 'flex items-center gap-3 shrink-0 sm:w-full sm:justify-between sm:items-start' : 'flex w-full items-start justify-between gap-2' }}">
                            <img loading="lazy" decoding="async" src="{{ asset($pin['img']) }}" alt="{{ $pin['label'] }}" class="asset-pop h-14 w-11 object-contain">
                            <span class="rounded-full border px-2.5 py-1 text-xs font-extrabold tabular-nums {{ $pin['pill'] }}">
                                {{ $pinCounts[$pin['status']] ?? 0 }}
                            </span>
                        </div>
                        <div class="{{ $loop->last ? 'min-w-0 sm:mt-3' : 'mt-3' }}">
                            <h3 class="text-sm font-bold text-[#111816]">{{ $pin['label'] }}</h3>
                            <p class="mt-1 text-xs leading-relaxed text-[#5F6E69]">{{ $pin['desc'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- SECTION 6: JEJAK KEPUTUSAN — ALL 7 3D STATUS MEDALLIONS --}}
    <section id="jejak" class="cv-section bg-[#f7f4ed] px-5 py-24 sm:px-8 lg:px-10 lg:py-32">
        <div class="mx-auto max-w-[1200px]">
            <div class="reveal landing-dark relative overflow-hidden rounded-[24px] bg-[#111816] px-6 py-14 text-white sm:px-12 sm:py-16 lg:px-14 lg:py-20 shadow-2xl">
                <div class="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full jejak-glow-pine"></div>
                <div class="pointer-events-none absolute -left-24 bottom-0 h-72 w-72 rounded-full jejak-glow-gold"></div>

                <div class="relative z-10 grid gap-8 lg:grid-cols-[56%_44%] items-end">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[.22em] text-[#f4c95d]">Jejak keputusan &amp; status</p>
                        <h2 class="mt-4 text-4xl font-bold leading-[.95] tracking-[-.04em] sm:text-5xl lg:text-6xl">
                            Setiap bantuan punya alasan untuk bergerak.
                        </h2>
                    </div>
                    <div>
                        <p class="text-base leading-relaxed text-white/75">
                            Dari draf rekomendasi AI sampai eksekusi lapangan, setiap perubahan status tercatat jelas agar audit tetap mudah bagi publik maupun koordinator.
                        </p>
                        <a href="{{ route('laporan') }}" class="mt-6 inline-flex items-center gap-2 rounded-[8px] bg-white px-6 py-3.5 text-sm font-bold text-[#0F4C45] hover:bg-[#f4c95d] hover:text-[#111816] transition-colors">
                            <span>{{ $isAuthenticated ? 'Lihat laporan transparansi' : 'Masuk untuk lihat laporan' }}</span>
                            <span aria-hidden="true">→</span>
                        </a>
                    </div>
                </div>

                {{-- All 7 3D Decision Status Medallions --}}
                <div class="relative z-10 mt-12 grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($decisionStatuses as $idx => $ds)
                        <div class="status-card rounded-[12px] p-4 sm:p-5 flex items-start gap-3.5 {{ $idx === 6 ? 'sm:col-span-2 lg:col-span-2' : '' }}" style="--glow: {{ $ds['ring'] }};">
                            <img src="{{ asset($ds['img']) }}" alt="{{ $ds['label'] }}" class="asset-pop h-12 w-12 shrink-0 object-contain">
                            <div class="min-w-0">
                                <p class="font-mono text-[10px] font-bold tracking-[.12em] text-[#f4c95d]">{{ $ds['code'] }}</p>
                                <h3 class="mt-0.5 text-sm font-bold text-white leading-tight">{{ $ds['label'] }}</h3>
                                <p class="mt-1 text-xs leading-relaxed text-white/65">{{ $ds['desc'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- FINAL CTA BANNER WITH 3D TRUCK --}}
    <section class="landing-dark bg-[#111816] px-5 pt-16 pb-12 text-white sm:px-8 lg:px-10">
        <div class="reveal mx-auto max-w-[1200px] overflow-hidden rounded-[24px] bg-[#0F4C45] px-7 py-10 sm:px-12 sm:py-12">
            <div class="flex flex-col items-start justify-between gap-8 lg:flex-row lg:items-center">
                <div class="max-w-xl">
                    <p class="text-xs font-bold uppercase tracking-[.18em] text-[#f4c95d]">Mulai dari situasi lapangan</p>
                    <h2 class="mt-3 text-3xl font-bold leading-tight sm:text-4xl">Lihat kebutuhan posko sekarang.</h2>
                    <div class="mt-6 flex flex-wrap gap-3">
                        <a href="{{ route('peta') }}" class="rounded-[8px] bg-white px-7 py-3.5 text-sm font-bold text-[#0F4C45] shadow-md hover:bg-[#f4c95d] hover:text-[#111816] transition-colors">
                            {{ $isAuthenticated ? 'Buka peta posko' : 'Masuk untuk buka peta' }}
                        </a>
                        <a href="{{ route('dashboard') }}" class="rounded-[8px] border border-white/40 px-6 py-3.5 text-sm font-bold text-white hover:bg-white/15 transition-colors">
                            {{ $isAuthenticated ? 'Buka dasbor' : 'Masuk dasbor' }}
                        </a>
                    </div>
                </div>

                <div class="mini-truck-wrap self-center lg:self-auto" aria-hidden="true">
                    <div class="truck-body-bob">
                        <div class="truck-ground-shadow"></div>
                        <img src="{{ asset('3d/truck.svg') }}" alt="" class="block h-full w-full">
                        <img src="{{ asset('3d/wheel.svg') }}" alt="" class="truck-wheel truck-wheel-rear">
                        <img src="{{ asset('3d/wheel.svg') }}" alt="" class="truck-wheel truck-wheel-front">
                    </div>
                </div>
            </div>
        </div>

        {{-- Minimal Footer --}}
        <footer class="mx-auto mt-10 flex max-w-[1200px] flex-col gap-4 border-t border-white/10 pt-6 text-xs text-white/55 sm:flex-row sm:items-center sm:justify-between">
            <p>SALUR.AI · PADECO 2026 (Tema 01: Produktivitas &amp; Bisnis Sosial). Sesi ini menggunakan <strong class="text-white/85">DATA DEMO</strong>.</p>
            <div class="flex flex-wrap items-center gap-5 font-semibold text-white/75">
                <a href="{{ route('portal') }}" class="hover:text-[#f4c95d] transition-colors">Portal Donatur</a>
                <a href="{{ route('peta') }}" class="hover:text-[#f4c95d] transition-colors">Peta Posko</a>
                <a href="{{ route('laporan') }}" class="hover:text-[#f4c95d] transition-colors">Laporan Publik</a>
                <a href="{{ route('dashboard') }}" class="hover:text-[#f4c95d] transition-colors">Operasional</a>
            </div>
        </footer>
    </section>
</div>

@push('scripts')
<script>
(() => {
    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

    // 1. Sticky navbar frosted transition
    const nav = document.getElementById('landing-nav');
    const syncNav = () => nav?.classList.toggle('scrolled', window.scrollY > 24);
    window.addEventListener('scroll', syncNav, { passive: true });
    syncNav();

    // 2. Interactive 3D perspective tilt on maps (rAF-throttled)
    const bindTilt = (el, maxDeg = 5) => {
        if (!el || reduce) return;
        let tiltRaf = false;
        let lastX = 0, lastY = 0;
        el.addEventListener('pointermove', (e) => {
            lastX = e.clientX;
            lastY = e.clientY;
            if (tiltRaf) return;
            tiltRaf = true;
            requestAnimationFrame(() => {
                tiltRaf = false;
                const r = el.getBoundingClientRect();
                const px = (lastX - r.left) / r.width - 0.5;
                const py = (lastY - r.top) / r.height - 0.5;
                el.style.setProperty('--ry', `${px * maxDeg * 2}deg`);
                el.style.setProperty('--rx', `${-py * maxDeg * 1.6}deg`);
            });
        }, { passive: true });
        el.addEventListener('pointerleave', () => {
            el.style.setProperty('--ry', '-4deg');
            el.style.setProperty('--rx', '4deg');
        });
    };
    bindTilt(document.getElementById('hero-map-tilt'), 4.5);
    bindTilt(document.getElementById('showcase-map-tilt'), 4.5);

    // 3. Scroll-driven Story + Truck + Spinning Wheels + Full-bleed Road
    const story = document.getElementById('cerita');
    const progress = document.getElementById('story-progress');
    const titleEl = document.getElementById('story-title');
    const copyEl = document.getElementById('story-copy');
    const truckEl = document.getElementById('story-truck');
    const o1 = document.getElementById('orbit-one');
    const o2 = document.getElementById('orbit-two');
    const views = Array.from(document.querySelectorAll('.story-chapter-view'));
    const pills = Array.from(document.querySelectorAll('[data-story-jump]'));

    const chapters = [
        {
            title: 'Temukan kebutuhan.',
            copy: 'Satu tampilan menghubungkan peta posko kritis, stok terverifikasi, dan kebutuhan paling mendesak di lapangan.'
        },
        {
            title: 'Pilih redistribusi.',
            copy: 'Surplus antar-posko diprioritaskan lebih dulu agar bantuan bergerak cepat tanpa membebani kas tunai.'
        },
        {
            title: 'Tinjau bersama.',
            copy: 'Koordinator memeriksa dampak dan konflik stok secara utuh sebelum menyetujui eksekusi pengiriman.'
        }
    ];

    let activeChapter = -1;
    const setChapter = (idx) => {
        if (idx === activeChapter) return;
        activeChapter = idx;
        if (titleEl) titleEl.textContent = chapters[idx].title;
        if (copyEl) copyEl.textContent = chapters[idx].copy;
        views.forEach((v, i) => v.classList.toggle('active', i === idx));
        pills.forEach((p, i) => p.classList.toggle('active', i === idx));
    };

    pills.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!story) return;
            const targetP = parseFloat(btn.getAttribute('data-story-jump') || '0');
            const travel = Math.max(1, story.offsetHeight - window.innerHeight);
            const y = story.offsetTop + travel * targetP;
            window.scrollTo({ top: y, behavior: reduce ? 'auto' : 'smooth' });
        });
    });

    let rafPending = false;
    let cachedMaxTravelPx = 600;
    const recalcTruckBounds = () => {
        if (!story || !truckEl) return;
        const containerW = story.clientWidth || window.innerWidth;
        const truckW = truckEl.offsetWidth || 320;
        cachedMaxTravelPx = Math.max(80, containerW - truckW - 32);
    };
    recalcTruckBounds();
    window.addEventListener('resize', recalcTruckBounds, { passive: true });

    const updateStory = () => {
        rafPending = false;
        if (!story) return;
        const rect = story.getBoundingClientRect();
        const travel = Math.max(1, story.offsetHeight - window.innerHeight);
        const p = Math.max(0, Math.min(1, -rect.top / travel));

        if (progress) progress.style.transform = `scaleX(${p})`;
        if (truckEl) {
            const xPx = 16 + p * cachedMaxTravelPx; // Pure GPU translate3d!
            truckEl.style.setProperty('--truck-x', `${xPx.toFixed(1)}px`);
        }
        if (o1 && !reduce) o1.style.transform = `rotate(${(p * 75).toFixed(1)}deg) scale(${(1 - p * 0.06).toFixed(3)})`;
        if (o2 && !reduce) o2.style.transform = `rotate(${(-p * 95).toFixed(1)}deg) scale(${(0.94 + p * 0.08).toFixed(3)})`;

        if (p < 0.34) setChapter(0);
        else if (p < 0.68) setChapter(1);
        else setChapter(2);
    };

    window.addEventListener('scroll', () => {
        if (!rafPending) {
            rafPending = true;
            requestAnimationFrame(updateStory);
        }
    }, { passive: true });
    updateStory();

    // Pause CSS animations automatically when sections are off-screen
    if ('IntersectionObserver' in window) {
        const animObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                entry.target.classList.toggle('anim-paused', !entry.isIntersecting);
            });
        }, { rootMargin: '120px 0px' });
        document.querySelectorAll('section').forEach((sec) => animObserver.observe(sec));
    }

    // 4. Scroll Reveal Observer
    const revealEls = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window && !reduce) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('in');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.14 });
        revealEls.forEach((el) => io.observe(el));
    } else {
        revealEls.forEach((el) => el.classList.add('in'));
    }

    // 5. KPI Count-Up Animation
    if (!reduce) {
        document.querySelectorAll('[data-count]').forEach((el) => {
            const target = parseInt(el.getAttribute('data-count') || '0', 10);
            if (!target || isNaN(target)) return;
            const duration = 900;
            const start = performance.now();
            const tick = (now) => {
                const t = Math.min(1, (now - start) / duration);
                const eased = 1 - Math.pow(1 - t, 3);
                el.textContent = String(Math.round(target * eased));
                if (t < 1) requestAnimationFrame(tick);
            };
            requestAnimationFrame(tick);
        });
    }
})();
</script>
@endpush
@endsection
