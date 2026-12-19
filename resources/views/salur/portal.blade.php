@extends('layouts.app')

@section('title', 'Portal Donatur')
@section('page_title', 'Portal Panduan Donatur')

@push('head')
<style>
html { scroll-behavior:smooth; }
body { overflow-x:hidden; }
#demo-mode-banner { display:none!important; }
.landing { background:#f7f4ed; color:#17130e; overflow:clip; }
.landing-nav { position:absolute; inset:0 0 auto; z-index:50; height:88px; }
.grain { background-image:radial-gradient(rgba(23,19,14,.08) .55px,transparent .55px); background-size:7px 7px; }
.hero-card { border:1px solid rgba(23,19,14,.10); box-shadow:0 32px 90px rgba(54,43,29,.15); }
.hero-stage { perspective:1200px; perspective-origin:50% 45%; }
.phone {
    width:258px; height:520px; border:7px solid #17130e; border-radius:38px;
    background:#fff; padding:7px; transform-style:preserve-3d;
    transform:rotateY(-10deg) rotateX(3deg) rotateZ(2deg);
    filter:drop-shadow(28px 38px 26px rgba(23,19,14,.24));
    animation:phoneFloat 5s ease-in-out infinite;
}
.phone-screen { height:100%; border-radius:27px; overflow:hidden; background:#f4f7f6; transform:translateZ(8px); }
@keyframes phoneFloat { 0%,100%{translate:0 0} 50%{translate:0 -12px} }
.float-card { box-shadow:0 20px 50px rgba(23,19,14,.16); backdrop-filter:blur(12px); animation:cardFloat 5.5s ease-in-out infinite; }
.float-card:nth-child(2n){ animation-delay:-2.4s; }
@keyframes cardFloat { 0%,100%{transform:translateY(0) rotate(var(--r,0deg))} 50%{transform:translateY(-14px) rotate(var(--r,0deg))} }
.blue-strip { background:#1557d6; }
.story-panel { height:300vh; background:#17130e; color:white; }
.story-sticky { height:100vh; position:sticky; top:0; overflow:hidden; }
.story-bg { background:radial-gradient(circle at 75% 25%,rgba(244,201,93,.18),transparent 26%),radial-gradient(circle at 20% 85%,rgba(21,87,214,.42),transparent 34%),#17130e; }
.story-grid {
    position:absolute; inset:-15% -20%; opacity:.22;
    background-image:linear-gradient(rgba(255,255,255,.16) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.16) 1px,transparent 1px);
    background-size:54px 54px; transform:perspective(700px) rotateX(58deg) rotateZ(-18deg) translateY(18%);
}
.orbit { position:absolute; border:1px solid rgba(255,255,255,.18); border-radius:999px; }
.orbit.one { width:520px;height:520px;left:calc(50% - 260px);top:calc(50% - 260px); }
.orbit.two { width:360px;height:360px;left:calc(50% - 180px);top:calc(50% - 180px); }
.signal {
    position:absolute; width:18px;height:18px;border-radius:50%; background:#f4c95d;
    box-shadow:0 0 0 10px rgba(244,201,93,.16),0 0 38px #f4c95d;
}
.signal.one { left:18%;top:30%; } .signal.two { right:19%;top:52%;background:#75d7c8;box-shadow:0 0 0 10px rgba(117,215,200,.14),0 0 38px #75d7c8; }
.signal.three { left:47%;bottom:14%;background:#1557d6;box-shadow:0 0 0 10px rgba(21,87,214,.22),0 0 38px #1557d6; }
.story-device {
    width:min(430px,78vw); height:min(560px,72vh); border-radius:34px; background:#f7f4ed; color:#17130e;
    box-shadow:0 55px 120px rgba(0,0,0,.48); transform:perspective(900px) rotateY(var(--turn,-8deg)) rotateX(var(--tilt,2deg));
    transition:transform .15s linear;
}
.story-3d-stage { position:absolute; inset:0; overflow:hidden; pointer-events:none; z-index:4; }
.story-road-asset { position:absolute; width:max(150vw,1200px); max-width:none; left:50%; bottom:-2%; transform:translateX(-50%); opacity:.82; filter:drop-shadow(0 24px 24px rgba(0,0,0,.45)); }
.story-truck-asset { position:absolute; width:min(520px,58vw); left:var(--truck-x,58%); bottom:-18%; transform:translateX(-50%) perspective(900px) rotateY(-8deg); filter:drop-shadow(20px 28px 18px rgba(0,0,0,.55)); will-change:left,transform; z-index:16; }
.story-wheel { display:none; }
@keyframes wheelSpin { to{transform:rotate(360deg)} }
.story-phone-overlay { position:absolute; z-index:22; right:8%; top:6%; transform:perspective(900px) rotateY(-5deg) rotateX(2deg); box-shadow:0 55px 120px rgba(0,0,0,.50); }
.blue-chapter { background:#1557d6; color:#fff; }
.ticker-track { width:max-content; animation:ticker 24s linear infinite; }
@keyframes ticker { to{transform:translateX(-50%)} }
.process-line { height:2px;background:#ded8cb; }
.process-dot { width:14px;height:14px;border:3px solid #1557d6;border-radius:50%;background:#fffdf7; }
.reveal { opacity:0;transform:translateY(32px);transition:.8s cubic-bezier(.2,.8,.2,1); }
.reveal.in { opacity:1;transform:none; }
@media (max-width:767px){
    .phone{width:220px;height:470px}.story-panel{height:260vh}.story-device{width:78vw;height:500px}
}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}.phone,.float-card,.ticker-track{animation:none}.reveal{opacity:1;transform:none}}
</style>
@endpush

@section('content')
<div class="landing">
    <nav class="landing-nav px-5 sm:px-8 lg:px-12 flex items-center justify-between">
        <a href="{{ route('portal') }}" class="flex items-center gap-3">
            <span class="grid h-10 w-10 place-items-center rounded-full bg-[#17130e] text-sm font-bold text-white">S</span>
            <span class="text-lg font-bold">SALUR.AI</span>
        </a>
        <div class="hidden md:flex items-center gap-7 text-sm font-semibold">
            <a href="#cara" class="hover:text-[#1557d6]">Cara kerja</a>
            <a href="#cerita" class="hover:text-[#1557d6]">Cerita</a>
            <a href="{{ route('peta') }}" class="hover:text-[#1557d6]">Peta posko</a>
        </div>
        <a href="{{ route('peta') }}" class="rounded-full bg-[#17130e] px-5 py-2.5 text-sm font-semibold text-white">Lihat posko</a>
    </nav>

    <section class="relative min-h-[760px] md:min-h-screen flex items-center px-5 sm:px-8 lg:px-12 pt-24 pb-14">
        <div class="absolute inset-0 grain opacity-30"></div>
        <div class="hero-card relative mx-auto grid w-full max-w-[1180px] overflow-hidden rounded-[30px] bg-[#fffdf7] md:grid-cols-[52%_48%]">
            <div class="relative z-10 flex min-h-[500px] flex-col justify-center px-7 py-12 sm:px-12 md:px-10 lg:px-16">
                <p class="mb-5 flex items-center gap-2 text-xs font-bold uppercase tracking-[.22em] text-[#1557d6]"><span class="h-px w-8 bg-[#1557d6]"></span>Koordinasi bantuan tepat</p>
                <h1 class="text-[44px] font-bold leading-[.94] tracking-[-.045em] sm:text-[64px] md:text-[50px] lg:text-[76px]">Bantuan Tepat.<br><span class="font-medium italic">Tanpa Salah Sasaran.</span></h1>
                <p class="mt-7 max-w-[490px] text-base leading-relaxed text-[#686158]">Lihat kebutuhan posko, hindari penumpukan bantuan, dan bantu koordinasi logistik dengan data yang transparan.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('peta') }}" class="rounded-full bg-[#17130e] px-6 py-3.5 text-sm font-bold text-white">Cek kebutuhan posko</a>
                    <a href="#cara" class="rounded-full border border-[#cfc8bc] px-6 py-3.5 text-sm font-bold">Pelajari alurnya</a>
                </div>
            </div>

            <div id="hero-stage" class="hero-stage relative min-h-[520px] overflow-hidden bg-[#ebeae4]">
                <div class="absolute inset-0 bg-[radial-gradient(circle_at_55%_38%,#fff_0%,#f5f4ef_52%,#deddd5_100%)]"></div>
                <div class="float-card absolute left-[4%] top-[15%] z-20 rounded-[18px] border border-white/80 bg-white/90 p-4" style="--r:-4deg">
                    <p class="text-[9px] font-bold uppercase tracking-[.16em] text-[#1557d6]">Posko prioritas</p><p class="mt-1 text-sm font-bold">Sukamaju</p>
                    <p class="mt-3 flex items-center gap-2 text-[10px] text-[#686158]"><span class="h-2 w-2 rounded-full bg-[#c2410c]"></span>3 kebutuhan kritis</p>
                </div>
                <div class="float-card absolute right-[3%] top-[29%] z-20 rounded-[18px] border border-white/80 bg-white/90 p-4" style="--r:5deg">
                    <p class="text-[9px] font-bold uppercase tracking-[.16em] text-[#1557d6]">Hari ini</p><p class="mt-1 text-lg font-bold">Rp0</p><p class="text-[10px] text-[#686158]">redistribusi tersedia</p>
                </div>
                <div class="float-card absolute bottom-[8%] left-[6%] z-20 rounded-[18px] border border-white/80 bg-[#17130e]/90 p-4 text-white" style="--r:3deg">
                    <p class="text-[9px] font-bold uppercase tracking-[.16em] text-[#f4c95d]">Status keputusan</p><p class="mt-1 text-sm font-bold">Menunggu tinjauan</p>
                </div>
                <div class="phone absolute left-1/2 top-[52%] -translate-x-1/2 -translate-y-1/2 md:scale-[.96] lg:scale-[1.08]" id="hero-phone">
                    <div class="phone-screen">
                        <div class="mx-auto mt-2 h-5 w-24 rounded-full bg-[#17130e]"></div>
                        <div class="px-5 pt-5"><p class="text-[9px] font-bold uppercase tracking-[.18em] text-[#1557d6]">Peta kebutuhan</p><p class="mt-1 text-lg font-bold leading-tight">Posko yang butuh bantuan</p></div>
                        <div class="mx-4 mt-4 rounded-[18px] bg-[#1557d6] p-4 text-white"><p class="text-[10px] opacity-70">Posko prioritas</p><p class="mt-1 text-sm font-bold">Posko Sukamaju</p><div class="mt-3 h-1.5 overflow-hidden rounded-full bg-white/30"><div class="h-full w-[28%] rounded-full bg-[#f4c95d]"></div></div></div>
                        <div class="mt-4 grid grid-cols-2 gap-2 px-4"><div class="rounded-[16px] bg-white p-3 shadow-sm"><p class="text-[9px] text-[#686158]">Obat Dasar</p><p class="mt-1 text-sm font-bold text-[#c2410c]">Defisit</p></div><div class="rounded-[16px] bg-white p-3 shadow-sm"><p class="text-[9px] text-[#686158]">Selimut</p><p class="mt-1 text-sm font-bold text-[#1557d6]">Surplus</p></div></div>
                        <div class="absolute bottom-0 inset-x-0 h-28 rounded-t-[28px] bg-[#0f4c45] p-4 text-white"><p class="text-[9px] opacity-70">Rekomendasi</p><p class="mt-1 text-sm font-bold">Distribusikan lewat rute terdekat</p></div>
                    </div>
                </div>
            </div>
            <div class="blue-strip col-span-full grid grid-cols-2 divide-x divide-white/25 text-white md:grid-cols-4">
                <div class="px-5 py-5 sm:px-8"><p class="text-3xl font-semibold">{{ count($poskos) }}</p><p class="mt-1 text-[11px] opacity-75">Posko terdaftar</p></div>
                <div class="px-5 py-5 sm:px-8"><p class="text-3xl font-semibold">{{ count($needs) }}</p><p class="mt-1 text-[11px] opacity-75">Jenis kebutuhan</p></div>
                <div class="px-5 py-5 sm:px-8"><p class="text-3xl font-semibold">{{ count($surpluses) }}</p><p class="mt-1 text-[11px] opacity-75">Surplus terdeteksi</p></div>
                <div class="px-5 py-5 sm:px-8"><p class="text-3xl font-semibold">AI</p><p class="mt-1 text-[11px] opacity-75">Bantuan keputusan</p></div>
            </div>
        </div>
    </section>

    <section id="cara" class="bg-[#fffdf7] px-5 py-28 sm:px-8 lg:px-12 lg:py-40">
        <div class="mx-auto max-w-[1180px]">
            <div class="reveal grid gap-12 md:grid-cols-[38%_62%] items-end">
                <div><p class="text-xs font-bold uppercase tracking-[.22em] text-[#1557d6]">Cara kerja</p><h2 class="mt-5 text-5xl font-bold leading-[.92] tracking-[-.04em] sm:text-6xl">Satu alur.<br>Keputusan jelas.</h2></div>
                <p class="max-w-xl text-lg leading-relaxed text-[#686158] md:pb-2">Bantuan tidak bergerak karena asumsi. Setiap langkah diturunkan dari kebutuhan terverifikasi, opsi redistribusi, dan persetujuan manusia.</p>
            </div>
            <div class="mt-16 grid gap-4 md:grid-cols-3">
                @foreach ([['01','Lihat','Stok dan target kebutuhan dipetakan per posko.'],['02','Pilih','Redistribusi dicari sebelum belanja tunai.'],['03','Setujui','Koordinator meninjau dan membuka eksekusi.']] as $step)
                <article class="reveal min-h-[300px] rounded-[26px] border border-[#ddd8ce] bg-white p-7 sm:p-9">
                    <p class="text-xs font-bold text-[#1557d6]">{{ $step[0] }}</p>
                    <h3 class="mt-16 text-4xl font-bold">{{ $step[1] }}</h3>
                    <p class="mt-5 text-sm leading-relaxed text-[#686158]">{{ $step[2] }}</p>
                </article>
                @endforeach
            </div>
        </div>
    </section>

    <section id="cerita" class="story-panel">
        <div class="story-sticky story-bg">
            <div class="absolute inset-x-0 top-0 z-30 h-1 bg-white/10"><div id="story-progress" class="h-full origin-left scale-x-0 bg-[#f4c95d]"></div></div>
            <div class="story-grid"></div>
            <div class="orbit one" id="orbit-one"></div><div class="orbit two" id="orbit-two"></div>
            <div class="signal one"></div><div class="signal two"></div><div class="signal three"></div>
            <div class="mx-auto grid h-full max-w-[1180px] grid-cols-1 items-center gap-8 px-5 sm:px-8 md:grid-cols-[39%_61%] lg:px-12">
                <div class="relative z-10 text-white">
                    <p class="text-xs font-bold uppercase tracking-[.22em] text-[#f4c95d]">Dari sinyal ke keputusan</p>
                    <h2 id="story-title" class="mt-5 text-5xl font-bold leading-[.92] tracking-[-.04em] sm:text-6xl">Temukan kebutuhan.</h2>
                    <p id="story-copy" class="mt-6 max-w-md text-base leading-relaxed text-white/65">Satu tampilan menghubungkan kebutuhan posko, stok tersedia, dan opsi tindak lanjut.</p>
                </div>
                <div class="relative h-full min-h-[560px] overflow-hidden rounded-[30px]" id="story-device">
                    <div class="story-3d-stage">
                        <img class="story-road-asset" src="{{ asset('3d/road.svg') }}" alt="">
                        <img class="story-truck-asset" src="{{ asset('3d/truck.svg') }}" alt="Truk bantuan SALUR.AI">
                    </div>
                    <div class="story-phone-overlay story-device overflow-hidden p-5" style="right:5%; top:4%; width:min(430px,78vw);">
                        <div class="mx-auto h-5 w-24 rounded-full bg-[#17130e]"></div>
                        <p class="mt-6 text-[10px] font-bold uppercase tracking-[.18em] text-[#1557d6]">Jaringan posko</p>
                        <h3 class="mt-2 text-3xl font-bold">Tindak lanjut hari ini</h3>
                        <div class="mt-8 space-y-3">
                            <div class="rounded-[18px] bg-[#1557d6] p-4 text-white"><p class="text-[10px] opacity-70">Prioritas</p><p class="mt-1 font-bold">Posko Sukamaju</p></div>
                            <div class="grid grid-cols-2 gap-3"><div class="rounded-[18px] bg-white p-4 shadow-sm"><p class="text-[10px] text-[#686158]">Redistribusi</p><p class="mt-1 font-bold">Rp0</p></div><div class="rounded-[18px] bg-white p-4 shadow-sm"><p class="text-[10px] text-[#686158]">Status</p><p class="mt-1 font-bold text-[#c2410c]">Tinjau</p></div></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="blue-chapter py-28 sm:py-36">
        <div class="overflow-hidden border-y border-white/20 py-5">
            <div class="ticker-track flex gap-12 whitespace-nowrap text-4xl font-bold sm:text-6xl">
                <span>Kebutuhan</span><span>·</span><span>Redistribusi</span><span>·</span><span>Persetujuan</span><span>·</span><span>Transparansi</span><span>·</span>
                <span>Kebutuhan</span><span>·</span><span>Redistribusi</span><span>·</span><span>Persetujuan</span><span>·</span><span>Transparansi</span><span>·</span>
            </div>
        </div>
        <div class="mx-auto max-w-[1180px] px-5 py-24 sm:px-8 lg:px-12">
            <div class="reveal grid gap-12 md:grid-cols-[42%_58%] items-end">
                <h2 class="text-5xl font-bold leading-[.92] tracking-[-.04em] sm:text-7xl">Lebih sedikit asumsi.<br>Lebih banyak kepastian.</h2>
                <p class="max-w-xl text-lg leading-relaxed text-white/75 md:pb-3">SALUR.AI membantu menjaga bantuan tetap relevan—memprioritaskan barang tersedia, kas yang jelas, dan manusia yang memiliki keputusan akhir.</p>
            </div>
        </div>
    </section>

    <section id="jejak" class="bg-[#f7f4ed] px-5 py-28 sm:px-8 lg:px-12 lg:py-40">
        <div class="mx-auto max-w-[1180px]">
            <div class="reveal relative overflow-hidden rounded-[34px] bg-[#17130e] px-7 py-16 text-white sm:px-12 sm:py-20 lg:px-16">
                <div class="absolute -right-24 -top-24 h-80 w-80 rounded-full border border-white/15"></div>
                <div class="absolute -right-8 top-10 h-48 w-48 rounded-full border border-[#f4c95d]/30"></div>
                <p class="text-xs font-bold uppercase tracking-[.22em] text-[#f4c95d]">Jejak keputusan</p>
                <div class="relative mt-10 grid gap-10 md:grid-cols-[58%_42%] items-end">
                    <h2 class="text-5xl font-bold leading-[.92] tracking-[-.04em] sm:text-7xl">Setiap bantuan punya alasan untuk bergerak.</h2>
                    <div>
                        <p class="text-lg leading-relaxed text-white/70">Dari kebutuhan terverifikasi sampai persetujuan manusia—semua konteks tetap terlihat dalam satu jejak yang transparan.</p>
                        <a href="{{ route('laporan') }}" class="mt-8 inline-flex rounded-full bg-[#1557d6] px-6 py-3.5 text-sm font-bold text-white">Lihat laporan transparansi</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="bg-[#17130e] px-5 py-24 text-white sm:px-8 lg:px-12">
        <div class="reveal mx-auto flex max-w-[1180px] flex-col items-start justify-between gap-8 rounded-[30px] bg-[#1557d6] px-8 py-12 sm:flex-row sm:items-center sm:px-12">
            <div><p class="text-xs font-bold uppercase tracking-[.18em] text-white/65">Mulai dari situasi lapangan</p><h2 class="mt-3 text-4xl font-bold leading-tight">Lihat kebutuhan posko sekarang.</h2></div>
            <a href="{{ route('peta') }}" class="shrink-0 rounded-full bg-white px-7 py-4 text-sm font-bold text-[#1557d6]">Buka peta posko</a>
        </div>
    </section>
</div>

@push('scripts')
<script>
(() => {
 const reduce=matchMedia('(prefers-reduced-motion: reduce)').matches;
 const stage=document.getElementById('hero-stage'),phone=document.getElementById('hero-phone');
 stage?.addEventListener('pointermove',(e)=>{
   if(reduce)return; const r=stage.getBoundingClientRect(),x=(e.clientX-r.left)/r.width-.5,y=(e.clientY-r.top)/r.height-.5;
   phone.style.transform=`translate(-50%,-50%) scale(.98) rotateY(${-10+x*12}deg) rotateX(${3-y*8}deg) rotateZ(${2+x*3}deg)`;
 });
 stage?.addEventListener('pointerleave',()=>{if(!reduce)phone.style.transform='';});

 const story=document.getElementById('cerita'),progress=document.getElementById('story-progress'),title=document.getElementById('story-title'),copy=document.getElementById('story-copy'),device=document.getElementById('story-device'),o1=document.getElementById('orbit-one'),o2=document.getElementById('orbit-two');
 const truck=story?.querySelector('.story-truck-asset'),road=story?.querySelector('.story-road-asset');
 let ticking=false;
 const update=()=>{
   const rect=story.getBoundingClientRect(),travel=story.offsetHeight-innerHeight,p=Math.max(0,Math.min(1,-rect.top/Math.max(travel,1)));
   if (progress) progress.style.transform=`scaleX(${p})`;
   if (device) { device.style.setProperty('--turn',`${-8+p*16}deg`); device.style.setProperty('--tilt',`${2-p*4}deg`); }
   if (truck) truck.style.setProperty('--truck-x',`${18+p*64}%`);
   if (road) road.style.transform=`translateX(calc(-50% + ${p*12}%))`;
   if (o1) o1.style.transform=`rotate(${p*90}deg) scale(${1-p*.08})`;
   if (o2) o2.style.transform=`rotate(${-p*130}deg) scale(${.92+p*.08})`;
   if(p<.34){title.textContent='Temukan kebutuhan.';copy.textContent='Satu tampilan menghubungkan kebutuhan posko, stok tersedia, dan opsi tindak lanjut.'}
   else if(p<.67){title.textContent='Pilih redistribusi.';copy.textContent='Surplus dicari lebih dulu sehingga bantuan bergerak tanpa membebani kas.'}
   else{title.textContent='Tinjau bersama.';copy.textContent='Koordinator mendapatkan konteks yang cukup sebelum membuka eksekusi.'}
   ticking=false;
 };
 addEventListener('scroll',()=>{if(!ticking){ticking=true;requestAnimationFrame(update)}},{passive:true}); update();

 const io=new IntersectionObserver(es=>es.forEach(e=>e.target.classList.toggle('in',e.isIntersecting)),{threshold:.18});
 document.querySelectorAll('.reveal').forEach(el=>io.observe(el));
})();
</script>
@endpush
@endsection
