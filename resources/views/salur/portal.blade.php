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
        @keyframes pin-card-float { 0%,100% { transform:translateY(0) rotate(var(--card-r,0deg)) } 50% { transform:translateY(-12px) rotate(var(--card-r,0deg)) } }
        .hero-floating-card { animation:pin-card-float 5s ease-in-out infinite; box-shadow:0 18px 45px rgba(23,19,14,.14); backdrop-filter:blur(10px); }
        .hero-floating-card:nth-of-type(2n) { animation-delay:-2.2s; }
        #phone-dock { perspective:1200px; }
        .dock-phone { left:50%; top:48%; width:210px; transform:translate(-50%,-50%) rotateY(-14deg) rotateX(3deg) rotateZ(2deg); transform-style:preserve-3d; filter:drop-shadow(22px 32px 22px rgba(23,19,14,.28)); animation:phone-float 5s ease-in-out infinite; }
        .story-diorama { perspective:900px; transform-style:preserve-3d; }
        .story-grid {
            position:absolute; inset:11% 5% 8%;
            transform:rotateX(58deg) rotateZ(-24deg);
            transform-style:preserve-3d;
            border-radius:28px;
            background:
                linear-gradient(90deg,rgba(255,255,255,.10) 1px,transparent 1px),
                linear-gradient(rgba(255,255,255,.10) 1px,transparent 1px),
                linear-gradient(135deg,#315d55,#1b3b37);
            background-size:38px 38px,38px 38px,100% 100%;
            box-shadow:0 55px 90px rgba(0,0,0,.45);
        }
        .story-road {
            position:absolute; left:-5%; right:-5%; top:48%; height:18%;
            transform:translateZ(8px);
            background:#c9c1ad;
            clip-path:polygon(0 44%,100% 0,100% 78%,0 100%);
            border-top:3px solid rgba(255,255,255,.28);
            border-bottom:3px solid rgba(23,19,14,.25);
        }
        .story-road::after {
            content:'';
            position:absolute; left:8%; right:8%; top:48%;
            border-top:3px dashed rgba(255,255,255,.75);
        }
        .disaster-zone {
            position:absolute; right:-2%; bottom:4%; width:38%; height:28%;
            transform:translateZ(16px);
            border-radius:45% 55% 36% 64%;
            background:rgba(73,166,188,.78);
            box-shadow:inset 0 12px 28px rgba(255,255,255,.18),0 12px 30px rgba(36,110,133,.35);
        }
        .disaster-house { position:absolute; width:54px; height:38px; background:#d9b879; transform:translateZ(22px) skewY(-8deg); box-shadow:10px 14px 18px rgba(0,0,0,.28); }
        .disaster-house::before { content:''; position:absolute; left:-8px; top:-19px; width:70px; height:24px; background:#a84434; clip-path:polygon(50% 0,100% 100%,0 100%); }
        .rescue-truck {
            position:absolute; left:-22%; top:48%; width:150px; height:76px;
            transform:translateZ(55px) rotateX(8deg) rotateY(-18deg) rotateZ(-8deg);
            transform-style:preserve-3d;
            will-change:left,transform;
            filter:drop-shadow(12px 18px 10px rgba(0,0,0,.38));
        }
        .truck-cabin { position:absolute; right:-2px; bottom:0; width:60px; height:58px; border-radius:8px 14px 5px 5px; background:#dfeae6; border:3px solid #173c38; transform:translateZ(12px); transform-style:preserve-3d; }
        .truck-cabin::before { content:''; position:absolute; left:7px; top:7px; width:40px; height:23px; border-radius:5px; background:linear-gradient(135deg,#9ad1dc,#558fa1); border:2px solid #173c38; transform:rotateY(-8deg) translateZ(3px); }
        .truck-cabin::after { content:''; position:absolute; right:-15px; top:8px; width:15px; height:44px; background:#9bb0aa; border:3px solid #173c38; transform:skewY(32deg) translateZ(-4px); transform-origin:left bottom; }
        .truck-box { position:absolute; left:0; bottom:0; width:94px; height:62px; border-radius:6px; background:#f4c95d; border:3px solid #173c38; transform:translateZ(18px); transform-style:preserve-3d; box-shadow:-8px 10px 0 #bd8e35; }
        .truck-box::before { content:''; position:absolute; right:-13px; top:-2px; width:13px; height:62px; background:#d6a93d; transform:skewY(38deg); transform-origin:left top; border:3px solid #173c38; }
        .truck-box::after { content:'SALUR'; position:absolute; left:20px; top:20px; color:#173c38; font-size:13px; font-weight:900; letter-spacing:.12em; }
        .truck-wheel { position:absolute; bottom:-10px; width:28px; height:28px; border-radius:50%; background:#17130e; border:5px solid #6f726e; }
        .truck-wheel.left { left:18px; } .truck-wheel.right { right:8px; }
        .truck-light { position:absolute; right:-3px; bottom:14px; width:8px; height:8px; border-radius:50%; background:#fff; box-shadow:0 0 16px #fff; }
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

            <div id="hero-device" class="relative min-h-[520px] overflow-hidden bg-[#ebeae4]">
                <div class="absolute inset-0 bg-[radial-gradient(circle_at_55%_38%,#ffffff_0%,#f5f4ef_52%,#deddd5_100%)]"></div>
                <div class="hero-floating-card absolute left-[4%] top-[16%] z-20 rounded-[18px] border border-white/80 bg-white/90 p-4" style="--card-r:-4deg">
                    <p class="text-[9px] font-bold uppercase tracking-[.16em] text-[#1557d6]">Posko prioritas</p>
                    <p class="mt-1 text-sm font-bold text-[#17130e]">Sukamaju</p>
                    <div class="mt-3 flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-[#c2410c]"></span><span class="text-[10px] text-[#686158]">3 kebutuhan kritis</span></div>
                </div>
                <div class="hero-floating-card absolute right-[3%] top-[28%] z-20 rounded-[18px] border border-white/80 bg-white/90 p-4" style="--card-r:5deg">
                    <p class="text-[9px] font-bold uppercase tracking-[.16em] text-[#1557d6]">Hari ini</p>
                    <p class="mt-1 text-lg font-bold text-[#17130e]">Rp0</p>
                    <p class="text-[10px] text-[#686158]">redistribusi tersedia</p>
                </div>
                <div class="hero-floating-card absolute bottom-[8%] left-[6%] z-20 rounded-[18px] border border-white/80 bg-[#17130e]/90 p-4 text-white" style="--card-r:3deg">
                    <p class="text-[9px] font-bold uppercase tracking-[.16em] text-[#f4c95d]">Status keputusan</p>
                    <p class="mt-1 text-sm font-bold">Menunggu tinjauan</p>
                </div>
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

    <section id="cerita" class="relative h-[340vh] bg-[#17130e] text-white">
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
                    <div id="story-diorama" class="story-diorama relative h-[430px] sm:h-[560px]">
                        <div class="story-grid">
                            <div class="story-road"></div>
                            <div class="disaster-zone"></div>
                            <div class="disaster-house left-[16%] top-[19%]"></div>
                            <div class="disaster-house left-[29%] top-[12%] scale-75"></div>
                            <div id="rescue-truck" class="rescue-truck">
                                <div class="truck-box"></div>
                                <div class="truck-cabin"></div>
                                <div class="truck-wheel left"></div>
                                <div class="truck-wheel right"></div>
                                <div class="truck-light"></div>
                            </div>
                        </div>
                        <div class="absolute bottom-4 right-4 rounded-full border border-white/25 bg-[#17130e]/70 px-4 py-2 text-[10px] font-bold uppercase tracking-[.18em] backdrop-blur">Scroll untuk bergerak</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="cara" class="bg-[#fffdf7] px-5 py-24 sm:px-8 lg:px-12 lg:py-32">
        <div class="mx-auto max-w-[1180px]">
            <div class="reveal grid items-center gap-10 md:grid-cols-[45%_55%]">
                <div id="phone-dock" class="relative min-h-[720px] overflow-hidden rounded-[28px] bg-[#dfe5de]">
                    <div class="absolute inset-0 bg-[radial-gradient(circle_at_50%_45%,#fff_0%,#edf0ec_58%,#d7ddd7_100%)]"></div>
                    <div class="absolute left-1/2 top-[48%] h-[530px] w-[530px] -translate-x-1/2 -translate-y-1/2 rounded-full border border-[#1557d6]/20"></div>
                    <div class="absolute left-1/2 top-[48%] h-[430px] w-[430px] -translate-x-1/2 -translate-y-1/2 rounded-full border border-[#1557d6]/20"></div>
                    <div class="absolute left-7 top-16 rounded-[16px] border border-white/70 bg-white/85 p-3 shadow-xl backdrop-blur">
                        <p class="text-[9px] font-bold uppercase tracking-[.16em] text-[#1557d6]">Posko aktif</p>
                        <p class="mt-1 text-sm font-bold">Sukamaju · 45 KK</p>
                    </div>
                    <div class="absolute right-6 top-28 rounded-[16px] border border-white/70 bg-[#1557d6] p-3 text-white shadow-xl">
                        <p class="text-[9px] opacity-70">Redistribusi</p>
                        <p class="mt-1 text-sm font-bold">1 rute aktif</p>
                    </div>
                    <div class="dock-phone absolute rounded-[34px] border-[6px] border-[#17130e] bg-white p-2">
                        <div class="relative h-[470px] w-[235px] overflow-hidden rounded-[26px] bg-[#f4f7f6] p-4">
                            <div class="mx-auto h-4 w-20 rounded-full bg-[#17130e]"></div>
                            <p class="mt-5 text-[9px] font-bold uppercase tracking-[.18em] text-[#1557d6]">Command center</p>
                            <p class="mt-1 text-xl font-bold leading-tight">Semua bantuan dalam satu layar</p>
                            <div class="mt-5 grid grid-cols-2 gap-2">
                                <div class="rounded-[14px] bg-white p-3 shadow-sm"><p class="text-[9px] text-[#686158]">Defisit</p><p class="mt-1 text-lg font-bold text-[#c2410c]">4</p></div>
                                <div class="rounded-[14px] bg-white p-3 shadow-sm"><p class="text-[9px] text-[#686158]">Surplus</p><p class="mt-1 text-lg font-bold text-[#1557d6]">3</p></div>
                            </div>
                            <div class="mt-3 rounded-[16px] bg-[#1557d6] p-3 text-white">
                                <p class="text-[9px] opacity-70">Redistribusi</p>
                                <p class="mt-1 text-sm font-bold">3 posko terhubung</p>
                            </div>
                            <div class="absolute bottom-0 inset-x-0 h-28 rounded-t-[22px] bg-[#0f4c45] p-4 text-white">
                                <p class="text-[9px] opacity-70">Status hari ini</p>
                                <p class="mt-1 text-sm font-bold">Siap ditinjau koordinator</p>
                            </div>
                        </div>
                    </div>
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

    <section id="dampak" class="relative h-[190vh] bg-[#1557d6] text-white">
        <div class="sticky top-0 h-screen overflow-hidden">
            <div class="absolute inset-0 opacity-20 bg-[radial-gradient(circle_at_20%_20%,#fff_0%,transparent_28%),radial-gradient(circle_at_85%_70%,#f4c95d_0%,transparent_24%)]"></div>
            <div class="mx-auto flex h-full max-w-[1180px] items-center px-5 sm:px-8 lg:px-12">
                <div class="grid w-full gap-10 md:grid-cols-[36%_64%] items-center">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[.22em] text-[#f4c95d]">Dampak koordinasi</p>
                        <h2 class="mt-4 text-5xl font-bold leading-[.92] tracking-[-.04em] sm:text-6xl">Lebih sedikit asumsi.<br>Lebih banyak kepastian.</h2>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <article class="impact-card rounded-[24px] border border-white/25 bg-white/10 p-6 backdrop-blur sm:p-8">
                            <p class="text-6xl font-bold">Rp0</p><p class="mt-3 text-sm text-white/70">redistribusi barang antar-posko yang tersedia</p>
                        </article>
                        <article class="impact-card rounded-[24px] border border-white/25 bg-white/10 p-6 backdrop-blur sm:p-8">
                            <p class="text-6xl font-bold">1×</p><p class="mt-3 text-sm text-white/70">alasan keputusan yang dapat ditinjau bersama</p>
                        </article>
                        <article class="impact-card col-span-2 rounded-[24px] border border-white/25 bg-[#17130e] p-6 sm:p-8">
                            <div class="flex items-end justify-between gap-4"><p class="max-w-sm text-2xl font-bold">Data diubah menjadi rencana—rencana kembali ke manusia untuk disetujui.</p><span class="h-14 w-14 shrink-0 rounded-full border border-white/30 bg-[#f4c95d]"></span></div>
                        </article>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="transparansi" class="min-h-[150vh] bg-[#f7f4ed] px-5 py-28 sm:px-8 lg:px-12">
        <div class="mx-auto max-w-[1180px]">
            <div class="reveal grid gap-10 md:grid-cols-[40%_60%] items-start">
                <div class="md:sticky md:top-24">
                    <p class="text-xs font-bold uppercase tracking-[.22em] text-[#1557d6]">Jejak keputusan</p>
                    <h2 class="mt-4 text-5xl font-bold leading-[.92] tracking-[-.04em]">Setiap langkah punya konteks.</h2>
                    <p class="mt-5 max-w-md text-base leading-relaxed text-[#686158]">Tidak hanya “ya” atau “tidak”—rencana disusun dari kebutuhan, stok, kas, dan persetujuan manusia.</p>
                </div>
                <div class="space-y-5">
                    @foreach ([['01','Kebutuhan terdeteksi','Stok dibanding target dan status posko dipetakan.'],['02','Opsi disusun','Redistribusi dicari sebelum belanja tunai.'],['03','AI menjelaskan','Ringkasan dibuat dari angka tervalidasi, bukan keputusan diam-diam.'],['04','Koordinator menyetujui','Manusia tetap menjadi gerbang eksekusi.']] as $step)
                        <article class="reveal rounded-[24px] border border-[#ddd8ce] bg-white p-7 sm:p-9">
                            <p class="text-xs font-bold text-[#1557d6]">{{ $step[0] }}</p>
                            <h3 class="mt-3 text-3xl font-bold">{{ $step[1] }}</h3>
                            <p class="mt-3 max-w-lg text-sm leading-relaxed text-[#686158]">{{ $step[2] }}</p>
                        </article>
                    @endforeach
                </div>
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
    const title = document.getElementById('story-title');
    const copy = document.getElementById('story-copy');
    const heroDevice = document.getElementById('hero-device');
    const phone = heroDevice?.querySelector('.phone-shell');
    const truck = document.getElementById('rescue-truck');
    const diorama = document.getElementById('story-diorama');

    const setStory = () => {
        if (!story || reduceMotion) return;
        const rect = story.getBoundingClientRect();
        const travel = story.offsetHeight - window.innerHeight;
        const p = Math.max(0, Math.min(1, -rect.top / Math.max(travel, 1)));
        progress.style.transform = `scaleX(${p})`;
        if (truck) truck.style.left = `${-22 + p * 118}%`;
        if (diorama) diorama.style.setProperty('--scene-p', p);
        if (truck) truck.style.transform = `translateZ(55px) rotateX(8deg) rotateY(-18deg) rotateZ(${-8 + p * 3}deg)`;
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
        requestAnimationFrame(() => { setStory(); setHero(); ticking=false; });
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
