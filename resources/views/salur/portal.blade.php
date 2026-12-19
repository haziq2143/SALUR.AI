@extends('layouts.app')

@section('title', 'Portal Donatur')
@section('page_title', 'Portal Panduan Donatur')

@push('head')
    <style>
        html { scroll-behavior: smooth; }
        .landing-shell { position:relative; background:#f7f4ed; color:#17130e; overflow:clip; }
        .landing-nav { position:absolute; inset:0 0 auto 0; z-index:20; height:88px; }
        #demo-mode-banner { display:none !important; }
        body { overflow-x:hidden; }
        .landing-card { border:1px solid rgba(23,19,14,.08); box-shadow:0 28px 80px rgba(43,35,24,.13); }
        .blue-panel { background:#1557d6; }
        #hero-device { perspective:1200px; perspective-origin:50% 48%; }
        .phone-shell {
            left:50%;
            top:52%;
            width:230px;
            transform-origin:50% 70%;
            transform:translate3d(-50%,-50%,0) rotateX(var(--phone-x,3deg)) rotateY(var(--phone-y,-12deg)) rotateZ(var(--phone-z,2deg));
            transform-style:preserve-3d;
            filter:drop-shadow(24px 34px 24px rgba(23,19,14,.25));
            will-change:transform;
            transition:filter .35s ease;
        }
        .phone-shell > div { transform:translateZ(18px); transform-style:preserve-3d; }
        .phone-shell .phone-screen { transform:translateZ(8px); }
        .phone-shell.is-active { filter:drop-shadow(34px 44px 28px rgba(23,19,14,.30)); }
        @keyframes phone-float { 0%,100% { margin-top:0 } 50% { margin-top:-10px } }
        .phone-shell { animation:phone-float 4.8s ease-in-out infinite; }
        .scroll-phone-clone { pointer-events:none; z-index:60; will-change:left,top,transform,opacity; }
        .scroll-phone-clone.in-dock {
            position:absolute !important;
            left:50% !important;
            top:50% !important;
            transform:translate(-50%,-50%) scale(.72) rotate(-4deg) !important;
        }
        #phone-dock { perspective:1200px; }
        .scene-progress { transform-origin:left center; }
        .reveal { opacity:0; transform:translateY(28px); transition:opacity .8s ease,transform .8s cubic-bezier(.2,.8,.2,1); }
        .reveal.is-visible { opacity:1; transform:none; }
        .landing-grain { background-image:radial-gradient(rgba(23,19,14,.08) .55px, transparent .55px); background-size:7px 7px; }
        @media (prefers-reduced-motion:reduce) { html{scroll-behavior:auto} .reveal{opacity:1;transform:none;transition:none} }
    </style>
@endpush

@section('content')
<div class="landing-shell">
    <nav class="landing-nav px-5 sm:px-8 lg:px-12 flex items-center justify-between">
        <a href="{{ route('portal') }}" class="flex items-center gap-3 text-[#17130e]">
            <span class="grid h-10 w-10 place-items-center rounded-full bg-[#17130e] text-sm font-bold text-white">S</span>
            <span class="text-lg font-bold tracking-tight">SALUR.AI</span>
        </a>
        <div class="hidden md:flex items-center gap-7 text-sm font-semibold">
            <a href="#cerita" class="hover:text-[#1557d6]">Cerita</a>
            <a href="#cara" class="hover:text-[#1557d6]">Cara kerja</a>
            <a href="{{ route('peta') }}" class="hover:text-[#1557d6]">Peta posko</a>
        </div>
        <a href="{{ route('peta') }}" class="rounded-full bg-[#17130e] px-5 py-2.5 text-sm font-semibold text-white transition-transform hover:-translate-y-0.5">Lihat posko</a>
    </nav>

    <section class="relative min-h-[760px] md:min-h-screen flex items-center px-5 sm:px-8 lg:px-12 pt-24 pb-14">
        <div class="absolute inset-0 landing-grain opacity-30 pointer-events-none"></div>
        <div class="landing-card relative mx-auto grid w-full max-w-[1180px] overflow-hidden rounded-[28px] bg-[#fffdf7] md:grid-cols-[52%_48%]">
            <div class="relative z-10 flex min-h-[500px] flex-col justify-center px-7 py-12 sm:px-12 md:px-10 lg:px-16">
                <p class="mb-5 flex items-center gap-2 text-xs font-bold uppercase tracking-[0.22em] text-[#1557d6]">
                    <span class="h-px w-8 bg-[#1557d6]"></span> Koordinasi bantuan yang tepat
                </p>
                <h1 class="max-w-[650px] text-[44px] font-bold leading-[0.94] tracking-[-0.045em] sm:text-[64px] md:text-[48px] lg:text-[76px]">
                    Bantuan Tepat.<br>
                    <span class="italic font-medium">Tanpa Salah Sasaran.</span>
                </h1>
                <p class="mt-7 max-w-[490px] text-base leading-relaxed text-[#686158]">
                    Lihat kebutuhan posko, hindari penumpukan bantuan, dan bantu koordinasi logistik dengan data yang transparan.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('peta') }}" class="rounded-full bg-[#17130e] px-6 py-3.5 text-sm font-bold text-white transition-transform hover:-translate-y-1">Cek kebutuhan posko</a>
                    <a href="#cerita" class="rounded-full border border-[#cfc8bc] px-6 py-3.5 text-sm font-bold text-[#17130e]">Pelajari alurnya</a>
                </div>
            </div>

            <div id="hero-device" class="relative min-h-[520px] overflow-hidden bg-[#dfe2df]">
                <div class="absolute inset-0 bg-[radial-gradient(circle_at_55%_38%,#ffffff_0%,#eef1ef_45%,#d7dcda_100%)]"></div>
                <div class="absolute left-[10%] top-[13%] h-20 w-20 rounded-full border border-[#1557d6]/30"></div>
                <div class="phone-shell absolute md:w-[250px] lg:w-[280px]">
                    <div class="rounded-[38px] border-[7px] border-[#17130e] bg-white p-2 shadow-2xl">
                        <div class="phone-screen relative h-[500px] overflow-hidden rounded-[30px] bg-[#f4f7f6]">
                            <div class="mx-auto mt-2 h-5 w-24 rounded-full bg-[#17130e]"></div>
                            <div class="px-5 pt-5">
                                <p class="text-[9px] font-bold uppercase tracking-[0.18em] text-[#1557d6]">Peta kebutuhan</p>
                                <p class="mt-1 text-lg font-bold leading-tight">Posko yang butuh bantuan</p>
                            </div>
                            <div class="mx-4 mt-4 rounded-[18px] bg-[#1557d6] p-4 text-white">
                                <p class="text-[10px] opacity-70">Posko prioritas</p>
                                <p class="mt-1 text-sm font-bold">Posko Sukamaju</p>
                                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-white/30"><div class="h-full w-[28%] rounded-full bg-[#f4c95d]"></div></div>
                            </div>
                            <div class="mt-4 grid grid-cols-2 gap-2 px-4">
                                <div class="rounded-[16px] bg-white p-3 shadow-sm"><p class="text-[9px] text-[#686158]">Obat Dasar</p><p class="mt-1 text-sm font-bold text-[#c2410c]">Defisit</p></div>
                                <div class="rounded-[16px] bg-white p-3 shadow-sm"><p class="text-[9px] text-[#686158]">Selimut</p><p class="mt-1 text-sm font-bold text-[#1557d6]">Surplus</p></div>
                            </div>
                            <div class="absolute bottom-0 inset-x-0 h-28 rounded-t-[28px] bg-[#0f4c45] p-4 text-white">
                                <p class="text-[9px] opacity-70">Rekomendasi</p>
                                <p class="mt-1 text-sm font-bold">Distribusikan lewat rute terdekat</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="blue-panel col-span-full grid grid-cols-2 divide-x divide-white/25 text-white md:grid-cols-4">
                <div class="px-5 py-5 sm:px-8"><p class="text-3xl font-semibold">{{ count($poskos) }}</p><p class="mt-1 text-[11px] opacity-75">Posko terdaftar</p></div>
                <div class="px-5 py-5 sm:px-8"><p class="text-3xl font-semibold">{{ count($needs) }}</p><p class="mt-1 text-[11px] opacity-75">Jenis kebutuhan</p></div>
                <div class="px-5 py-5 sm:px-8"><p class="text-3xl font-semibold">{{ count($surpluses) }}</p><p class="mt-1 text-[11px] opacity-75">Surplus terdeteksi</p></div>
                <div class="px-5 py-5 sm:px-8"><p class="text-3xl font-semibold">AI</p><p class="mt-1 text-[11px] opacity-75">Bantuan keputusan</p></div>
            </div>
        </div>
    </section>

    <section id="cerita" class="relative h-[240vh] bg-[#17130e] text-white">
        <div class="sticky top-0 h-screen overflow-hidden">
            <div class="absolute inset-0 bg-[url('https://images.unsplash.com/photo-1593113598332-cd288d649433?auto=format&fit=crop&w=2200&q=85')] bg-cover bg-center"></div>
            <div class="absolute inset-0 bg-[#17130e]/45"></div>
            <div class="absolute inset-0 bg-gradient-to-r from-[#17130e]/80 via-[#17130e]/45 to-[#17130e]/10"></div>
            <div class="absolute inset-x-0 top-0 h-1 bg-white/10"><div id="story-progress" class="scene-progress h-full w-full scale-x-0 bg-[#f4c95d]"></div></div>
            <div class="mx-auto flex h-full max-w-[1180px] items-center px-5 sm:px-8 lg:px-12">
                <div class="grid w-full gap-10 md:grid-cols-[42%_58%] items-center">
                    <div class="relative z-10">
                        <p class="text-xs font-bold uppercase tracking-[0.22em] text-[#f4c95d]">Satu alur, keputusan jelas</p>
                        <h2 id="story-title" class="mt-5 text-5xl font-bold leading-[0.95] tracking-[-0.04em] sm:text-6xl">Tahu mana yang kurang.</h2>
                        <p id="story-copy" class="mt-6 max-w-md text-base leading-relaxed text-white/65">Stok posko ditampilkan dari kebutuhan riil, bukan asumsi, sehingga donasi bisa diarahkan ke tujuan yang tepat.</p>
                    </div>
                    <div class="relative h-[430px] sm:h-[560px]">
                        <div id="story-orbit" class="absolute inset-[8%] rounded-[28px] border border-white/25 bg-[#10231f]/55 backdrop-blur-md shadow-[0_30px_90px_rgba(0,0,0,.38)]"></div>
                        <div id="story-map" class="absolute left-1/2 top-1/2 h-[300px] w-[82%] -translate-x-1/2 -translate-y-1/2 overflow-hidden rounded-[24px] bg-[#e9eee9]/95 text-[#17130e] shadow-[0_35px_90px_rgba(0,0,0,.35)] sm:h-[390px] sm:w-[78%]">
                            <div class="absolute inset-0 opacity-70 bg-[linear-gradient(35deg,transparent_49%,rgba(23,19,14,.12)_50%,transparent_51%),linear-gradient(125deg,transparent_49%,rgba(23,19,14,.10)_50%,transparent_51%)] bg-[length:54px_54px]"></div>
                            <div class="absolute left-[18%] top-[24%] h-4 w-4 rounded-full bg-[#f4c95d] shadow-[0_0_0_8px_rgba(244,201,93,.28)]"></div>
                            <div class="absolute right-[18%] top-[38%] h-4 w-4 rounded-full bg-[#1557d6] shadow-[0_0_0_8px_rgba(21,87,214,.18)]"></div>
                            <div class="absolute bottom-[20%] left-[42%] h-4 w-4 rounded-full bg-[#0f7b65] shadow-[0_0_0_8px_rgba(15,123,101,.16)]"></div>
                            <svg class="absolute inset-0 h-full w-full" viewBox="0 0 100 100" fill="none" aria-hidden="true"><path d="M23 28 C43 15 58 41 79 41" stroke="#1557d6" stroke-opacity=".8" stroke-width="1.2" stroke-dasharray="3 3"/><path d="M79 41 C64 65 48 68 46 78" stroke="#1557d6" stroke-opacity=".8" stroke-width="1.2" stroke-dasharray="3 3"/></svg>
                            <div class="absolute bottom-4 left-4 right-4 rounded-[14px] bg-white/90 p-3 backdrop-blur">
                                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#1557d6]">Peta bantuan</p>
                                <p class="mt-1 text-sm font-bold">Redistribusi &amp; kebutuhan posko</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="cara" class="bg-[#fffdf7] px-5 py-24 sm:px-8 lg:px-12 lg:py-32">
        <div class="mx-auto max-w-[1180px]">
            <div class="reveal grid items-center gap-10 md:grid-cols-[45%_55%]">
                <div id="phone-dock" class="relative min-h-[620px] overflow-hidden rounded-[28px] bg-[#e9ece7]">
                    <div class="absolute inset-0 bg-[radial-gradient(circle_at_50%_45%,#fff_0%,#edf0ec_58%,#d7ddd7_100%)]"></div>
                    <p class="absolute bottom-5 left-0 right-0 text-center text-xs font-bold uppercase tracking-[0.18em] text-[#686158]">SALUR.AI di tangan pengguna</p>
                </div>
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.22em] text-[#1557d6]">Cara kerja</p>
                    <h2 class="mt-4 text-5xl font-bold leading-[.95] tracking-[-0.04em]">Bantuan bergerak dengan alasan.</h2>
                    <div class="mt-8 grid gap-4 sm:grid-cols-3">
                        <article class="rounded-[22px] border border-[#ddd8ce] p-5"><span class="text-4xl font-bold text-[#1557d6]/15">01</span><h3 class="mt-8 text-base font-bold">Catat & verifikasi</h3><p class="mt-3 text-sm leading-relaxed text-[#686158]">Relawan mencatat bantuan dan memeriksa kondisi fisik barang.</p></article>
                        <article class="rounded-[22px] border border-[#ddd8ce] p-5"><span class="text-4xl font-bold text-[#1557d6]/15">02</span><h3 class="mt-8 text-base font-bold">Cari redistribusi</h3><p class="mt-3 text-sm leading-relaxed text-[#686158]">Surplus dicari lebih dulu sebelum belanja tunai.</p></article>
                        <article class="rounded-[22px] border border-[#ddd8c1] p-5"><span class="text-4xl font-bold text-[#1557d6]/15">03</span><h3 class="mt-8 text-base font-bold">Setujui bersama</h3><p class="mt-3 text-sm leading-relaxed text-[#686158]">Koordinator meninjau sebelum eksekusi.</p></article>
                    </div>
                </div>
            </div>
            <div class="reveal mt-20 flex flex-col items-start justify-between gap-6 rounded-[26px] bg-[#1557d6] px-7 py-9 text-white sm:flex-row sm:items-center sm:px-10">
                <div><p class="text-xs font-bold uppercase tracking-[0.18em] text-white/65">Mulai dari situasi lapangan</p><h2 class="mt-2 text-3xl font-bold">Lihat kebutuhan posko sekarang.</h2></div>
                <a href="{{ route('peta') }}" class="shrink-0 rounded-full bg-white px-6 py-3.5 text-sm font-bold text-[#1557d6]">Buka peta posko</a>
            </div>
        </div>
    </section>
</div>

@push('scripts')
<script>
(() => {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const story = document.getElementById('cerita');
    const progress = document.getElementById('story-progress');
    const map = document.getElementById('story-map');
    const orbit = document.getElementById('story-orbit');
    const title = document.getElementById('story-title');
    const copy = document.getElementById('story-copy');
    const heroDevice = document.getElementById('hero-device');
    const phone = heroDevice?.querySelector('.phone-shell');
    const landingShell = document.querySelector('.landing-shell');
    const phoneDock = document.getElementById('phone-dock');
    let scrollPhone = null;
    let phoneDocked = false;

    if (phone && landingShell) {
        scrollPhone = phone.cloneNode(true);
        scrollPhone.classList.remove('phone-shell', 'is-active');
        scrollPhone.classList.add('scroll-phone-clone');
        scrollPhone.style.position = 'fixed';
        scrollPhone.style.width = `${phone.getBoundingClientRect().width || 280}px`;
        scrollPhone.style.left = '-1000px';
        scrollPhone.style.top = '-1000px';
        scrollPhone.style.opacity = '0';
        scrollPhone.style.animation = 'none';
        scrollPhone.style.marginTop = '0';
        scrollPhone.style.transform = 'translate(-50%, -50%) rotate(-8deg)';
        landingShell.appendChild(scrollPhone);
    }

    const updatePhoneHandoff = () => {
        if (!phone || !scrollPhone || !heroDevice || !phoneDock) return;

        const heroRect = heroDevice.getBoundingClientRect();
        const originalPhoneRect = phone.getBoundingClientRect();
        const dockRect = phoneDock.getBoundingClientRect();

        if (heroRect.bottom > window.innerHeight * .72) {
            phone.style.opacity = '1';
            if (phoneDocked) {
                phoneDock.removeChild(scrollPhone);
                landingShell.appendChild(scrollPhone);
                phoneDocked = false;
            }
            scrollPhone.style.opacity = '0';
            scrollPhone.style.position = 'fixed';
            scrollPhone.style.left = '-1000px';
            scrollPhone.style.top = '-1000px';
            return;
        }

        phone.style.opacity = '0';

        if (dockRect.top < window.innerHeight * .72 && dockRect.bottom > 0) {
            if (!phoneDocked) {
                phoneDock.appendChild(scrollPhone);
                phoneDocked = true;
            }
            scrollPhone.style.opacity = '1';
            scrollPhone.classList.add('in-dock');
            return;
        }

        if (phoneDocked) {
            phoneDock.removeChild(scrollPhone);
            landingShell.appendChild(scrollPhone);
            phoneDocked = false;
        }

        const heroAbsBottom = heroRect.bottom + window.scrollY;
        const dockAbsTop = dockRect.top + window.scrollY;
        const start = heroAbsBottom - window.innerHeight * .2;
        const end = dockAbsTop - window.innerHeight * .55;
        const p = Math.max(0, Math.min(1, (window.scrollY - start) / Math.max(end - start, 1)));

        scrollPhone.style.position = 'fixed';
        scrollPhone.style.opacity = `${Math.min(1, p * 3)}`;
        scrollPhone.classList.remove('in-dock');
        const startX = heroRect.right > 0
            ? originalPhoneRect.left + originalPhoneRect.width / 2
            : window.innerWidth * .75;
        const startY = heroRect.bottom > 0
            ? originalPhoneRect.top + originalPhoneRect.height / 2
            : window.innerHeight * .82;
        const endX = dockRect.left + dockRect.width / 2;
        const endY = window.innerHeight * .55;
        const x = startX + (endX - startX) * p;
        const y = startY + (endY - startY) * p;
        scrollPhone.style.left = `${x}px`;
        scrollPhone.style.top = `${y}px`;
        scrollPhone.style.transform = `translate(-50%, -50%) scale(${1 - p * .28}) rotate(${-8 + p * 4}deg)`;
    };

    const setStory = () => {
        if (!story || reduceMotion) return;
        const rect = story.getBoundingClientRect();
        const travel = story.offsetHeight - window.innerHeight;
        const p = Math.max(0, Math.min(1, -rect.top / Math.max(travel, 1)));
        progress.style.transform = `scaleX(${p})`;
        map.style.transform = `translate(-50%, -50%) scale(${0.94 + p * 0.06})`;
        orbit.style.transform = `scale(${1 - p * 0.04})`;
        if (p < .34) {
            title.textContent = 'Tahu mana yang kurang.';
            copy.textContent = 'Stok posko ditampilkan dari kebutuhan riil, bukan asumsi, sehingga donasi bisa diarahkan ke tujuan yang tepat.';
        } else if (p < .67) {
            title.textContent = 'Temukan bantuan terdekat.';
            copy.textContent = 'Sistem memprioritaskan redistribusi dari posko yang memiliki surplus sebelum membebani kas.';
        } else {
            title.textContent = 'Eksekusi lewat persetujuan.';
            copy.textContent = 'Koordinator meninjau rencana, lalu stok dan kas bergerak hanya setelah keputusan disetujui.';
        }
    };

    let pointerX = 0;
    let pointerY = 0;
    let scrollTilt = 0;

    const setHero = () => {
        if (!phone || reduceMotion) return;
        const rect = heroDevice.getBoundingClientRect();
        const progress = Math.max(0, Math.min(1, 1 - rect.top / window.innerHeight));
        scrollTilt = (progress - 0.5) * 5;
        phone.style.setProperty('--phone-x', `${3 + pointerY * 7 + scrollTilt * 0.35}deg`);
        phone.style.setProperty('--phone-y', `${-12 + pointerX * 10}deg`);
        phone.style.setProperty('--phone-z', `${2 - pointerX * 2}deg`);
    };

    heroDevice?.addEventListener('pointermove', (event) => {
        if (reduceMotion) return;
        const rect = heroDevice.getBoundingClientRect();
        pointerX = ((event.clientX - rect.left) / rect.width - 0.5) * 2;
        pointerY = -(((event.clientY - rect.top) / rect.height - 0.5) * 2);
        phone?.classList.add('is-active');
        setHero();
    });

    heroDevice?.addEventListener('pointerleave', () => {
        pointerX = 0;
        pointerY = 0;
        phone?.classList.remove('is-active');
        setHero();
    });

    if (reduceMotion) {
        phone?.style.setProperty('animation', 'none');
    }

    let ticking = false;
    const onScroll = () => {
        if (ticking) return;
        ticking = true;
        requestAnimationFrame(() => { setStory(); setHero(); updatePhoneHandoff(); ticking=false; });
    };
    window.addEventListener('scroll', onScroll, {passive:true});
    window.addEventListener('resize', onScroll);
    onScroll();

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => entry.target.classList.toggle('is-visible', entry.isIntersecting));
    }, {threshold:.18});
    document.querySelectorAll('.reveal').forEach((el) => observer.observe(el));
})();
</script>
@endpush
@endsection
