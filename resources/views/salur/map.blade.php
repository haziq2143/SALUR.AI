@extends('layouts.app')

@section('title', 'Peta Posko')
@section('page_title', 'Peta Sebaran Posko')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endpush

@section('header_actions')
    <div class="inline-flex rounded-[6px] border border-[#C9D2CF] bg-white p-0.5" role="group" aria-label="Pilih mode tampilan peta">
        <button type="button" id="btn-mode-map" class="px-3 py-1.5 rounded-[4px] text-xs font-semibold bg-[#0F4C45] text-white">Peta Interaktif</button>
        <button type="button" id="btn-mode-list" class="px-3 py-1.5 rounded-[4px] text-xs font-semibold text-[#46544F] hover:bg-[#EEF1F0]">Mode Daftar Posko</button>
    </div>
@endsection

@section('content')
    {{-- Filter bar --}}
    <section class="surface-card p-4 mb-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2" id="catalog-filter-chips" role="group" aria-label="Filter kebutuhan barang">
            <button type="button" data-filter-item="ALL" class="filter-chip px-3 py-1.5 rounded-[6px] border text-xs font-semibold bg-[#0F4C45] border-[#0F4C45] text-white">
                Semua Item
            </button>
            @foreach ($catalog as $cat)
                <button type="button" data-filter-item="{{ $cat->id }}" class="filter-chip px-3 py-1.5 rounded-[6px] border text-xs font-semibold bg-white border-[#C9D2CF] text-[#46544F] hover:bg-[#EEF1F0]">
                    {{ $cat->name }}
                </button>
            @endforeach
        </div>
        <div class="flex flex-wrap items-center gap-2 text-[11px] font-medium text-[#5F6E69] shrink-0">
            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-[#DC2626]" aria-hidden="true"></span>Kritis (&lt;40%)</span>
            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-[#D97706]" aria-hidden="true"></span>Defisit</span>
            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-[#059669]" aria-hidden="true"></span>Aman</span>
            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-[#2563EB]" aria-hidden="true"></span>Surplus</span>
        </div>
    </section>

    <div class="mb-3 text-xs text-[#5F6E69] flex flex-wrap items-center justify-between gap-2">
        <p>
            Garis putus-putus antar-posko hanya menggambarkan <strong>relasi redistribusi logistik</strong> (jarak garis lurus Haversine), <strong>bukan rute jalan aman</strong>.
        </p>
        @if ($activeRole === 'DONOR')
            <span class="inline-flex items-center gap-1 text-[#0F4C45] font-medium">
                <x-icon name="lock" class="w-3.5 h-3.5" />
                Detail kelompok rentan disembunyikan untuk peran Donatur.
            </span>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- Map / Fallback List Column --}}
        <div class="lg:col-span-8">
            <div id="map-panel" class="surface-card overflow-hidden">
                <div id="leaflet-map-fallback" class="hidden p-4 bg-[#FFFBEB] border-b border-[#FCD34D] text-xs text-[#B45309]">
                    Tile peta eksternal tidak dapat dimuat (koneksi dibatasi atau offline). Gunakan <strong>Mode Daftar Posko</strong> di kanan atau di bawah untuk membaca status seluruh posko.
                </div>
                <div id="salur-map" class="w-full h-[460px] bg-[#EEF1F0]" role="region" aria-label="Peta interaktif lokasi posko"></div>
            </div>

            <div id="list-panel" class="hidden surface-card overflow-hidden">
                <div class="px-5 py-3.5 border-b border-[#E2E7E5] flex items-center justify-between">
                    <h2 class="text-sm font-bold text-[#111816]">Daftar Status Posko (Mode Tanpa Peta)</h2>
                    <span class="text-xs text-[#5F6E69]">{{ count($poskos) }} posko</span>
                </div>
                <ul class="divide-y divide-[#E2E7E5]" id="posko-fallback-list">
                    @foreach ($poskos as $p)
                        <li>
                            <button type="button" data-select-posko="{{ $p['id'] }}" class="w-full text-left px-5 py-4 hover:bg-[#F7F8F7] transition-colors flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="font-semibold text-sm text-[#111816]">{{ $p['name'] }}</p>
                                    <p class="text-xs text-[#5F6E69]">{{ $p['address_label'] }} ({{ $p['headcount_kk'] }} KK)</p>
                                </div>
                                <x-status-badge :status="$p['status']" />
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- Posko Inspector Drawer --}}
        <aside class="lg:col-span-4 surface-card p-5" aria-live="polite" id="posko-inspector">
            <div class="flex items-start justify-between gap-2 pb-3 border-b border-[#E2E7E5]">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#5F6E69]">Inspektor Posko</p>
                    <h2 class="text-base font-bold text-[#111816] mt-0.5" id="insp-name">Pilih salah satu posko</h2>
                    <p class="text-xs text-[#5F6E69]" id="insp-addr">Klik penanda pada peta atau baris pada mode daftar.</p>
                </div>
                <div id="insp-status-badge"></div>
            </div>

            <div id="insp-meta" class="py-3 border-b border-[#E2E7E5] text-xs space-y-1.5 hidden">
                <div class="flex justify-between">
                    <span class="text-[#5F6E69]">Jumlah Pengungsi</span>
                    <span class="font-semibold text-[#111816] tabular-nums" id="insp-kk">0 KK</span>
                </div>
                @if ($activeRole !== 'DONOR')
                    <div class="flex justify-between gap-3">
                        <span class="text-[#5F6E69] shrink-0">Kelompok Rentan</span>
                        <span class="font-medium text-[#111816] text-right" id="insp-vuln">-</span>
                    </div>
                @endif
                <div class="flex justify-between">
                    <span class="text-[#5F6E69]">Koordinat</span>
                    <span class="font-mono text-[11px] text-[#46544F]" id="insp-coords">-</span>
                </div>
            </div>

            <div id="insp-items" class="mt-3 space-y-2.5 max-h-[340px] overflow-y-auto pr-1">
                <p class="text-xs text-[#5F6E69]">Data kebutuhan item akan tampil di sini.</p>
            </div>

            @if ($activeRole !== 'DONOR')
                <div class="mt-4 pt-3 border-t border-[#E2E7E5] flex flex-wrap gap-2">
                    <a href="{{ route('intake') }}" class="btn-secondary flex-1 text-xs">
                        <x-icon name="inbox" class="w-3.5 h-3.5" />
                        <span>Catat Logistik</span>
                    </a>
                    <a id="map-ai-suggestion" href="{{ route('alokasi') }}" class="btn-primary flex-1 text-xs">
                        <x-icon name="cpu" class="w-3.5 h-3.5" />
                        <span>Saran AI</span>
                    </a>
                </div>
            @endif
        </aside>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        (() => {
            const poskos = @json($poskos);
            const transfers = @json($transfers);
            const isDonor = @json($activeRole === 'DONOR');

            let selectedItemFilter = 'ALL';
            let selectedPoskoId = poskos[0]?.id ?? null;
            let mapInstance = null;
            let markerLayer = null;
            let transferLayer = null;

            const statusMeta = (status) => {
                const table = {
                    'Defisit Kritis': { cls: 'salur-pin-critical', sym: '!', bg: '#FEF2F2', border: '#FCA5A5', text: '#B91C1C' },
                    'Defisit': { cls: 'salur-pin-deficit', sym: '–', bg: '#FFFBEB', border: '#FCD34D', text: '#B45309' },
                    'Aman': { cls: 'salur-pin-safe', sym: '✓', bg: '#ECFDF5', border: '#6EE7B7', text: '#047857' },
                    'Surplus': { cls: 'salur-pin-surplus', sym: '+', bg: '#EFF6FF', border: '#93C5FD', text: '#1D4ED8' },
                    'Belum Ditentukan': { cls: 'salur-pin-undefined', sym: '?', bg: '#F1F5F9', border: '#CBD5E1', text: '#475569' },
                };
                return table[status] || table['Belum Ditentukan'];
            };

            const effectiveStatus = (posko) => {
                if (selectedItemFilter === 'ALL') return posko.status;
                const match = posko.items.find((i) => String(i.catalog_item_id) === String(selectedItemFilter));
                return match ? match.status : 'Belum Ditentukan';
            };

            const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));

            const renderInspector = (poskoId) => {
                const p = poskos.find((x) => Number(x.id) === Number(poskoId));
                if (!p) return;
                selectedPoskoId = p.id;
                const aiLink = document.getElementById('map-ai-suggestion');
                if (aiLink) aiLink.href = `{{ route('alokasi') }}?posko_id=${encodeURIComponent(p.id)}`;
                const eff = effectiveStatus(p);
                const m = statusMeta(eff);

                document.getElementById('insp-name').textContent = p.name;
                document.getElementById('insp-addr').textContent = p.address_label;
                document.getElementById('insp-status-badge').innerHTML =
                    `<span class="inline-flex items-center px-2.5 py-1 rounded-[6px] border text-xs font-semibold" style="background:${m.bg};border-color:${m.border};color:${m.text}">${esc(eff)}</span>`;
                document.getElementById('insp-meta').classList.remove('hidden');
                document.getElementById('insp-kk').textContent = `${p.headcount_kk} KK`;
                if (!isDonor && document.getElementById('insp-vuln')) {
                    document.getElementById('insp-vuln').textContent = p.vulnerable_groups || 'Tidak tercatat';
                }
                document.getElementById('insp-coords').textContent =
                    p.latitude !== null && p.longitude !== null ? `${Number(p.latitude).toFixed(4)}, ${Number(p.longitude).toFixed(4)}` : 'Belum ada koordinat';

                const itemsToShow = selectedItemFilter === 'ALL'
                    ? p.items
                    : p.items.filter((i) => String(i.catalog_item_id) === String(selectedItemFilter));

                const wrap = document.getElementById('insp-items');
                if (!itemsToShow.length) {
                    wrap.innerHTML = `<p class="text-xs text-[#5F6E69]">Tidak ada catatan item yang cocok dengan filter di posko ini.</p>`;
                    return;
                }

                wrap.innerHTML = itemsToShow.map((it) => {
                    const sm = statusMeta(it.status);
                    const pct = it.persen_ui === null ? 0 : Math.min(100, it.persen_ui);
                    const redirectBadge = it.donor_redirect_qty > 0
                        ? `<span class="ml-1 px-1.5 py-0.5 rounded bg-[#FFF4ED] border border-[#FDBA74] text-[#9A3412] text-[10px] font-semibold">Prioritas Donatur</span>`
                        : '';
                    return `
                        <div class="rounded-[8px] border border-[#E2E7E5] p-3 space-y-1.5 bg-[#F7F8F7]">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-xs font-bold text-[#111816]">${esc(it.item_name)}${redirectBadge}</p>
                                <span class="text-[11px] font-semibold px-1.5 py-0.5 rounded border whitespace-nowrap" style="background:${sm.bg};border-color:${sm.border};color:${sm.text}">${esc(it.status)}</span>
                            </div>
                            <div class="w-full h-1.5 bg-[#E2E7E5] rounded-full overflow-hidden">
                                <div class="h-full rounded-full" style="width:${pct}%;background:${sm.text}"></div>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-[#5F6E69] tabular-nums">
                                <span>Tersedia: <strong class="text-[#111816]">${it.stok_tersedia}</strong> / Target: ${it.target_qty} ${esc(it.base_unit)}</span>
                                <span>${it.persen_ui === null ? 'N/A' : it.persen_ui + '%'}</span>
                            </div>
                            ${it.gap > 0 ? `<p class="text-[11px] font-semibold text-[#B91C1C]">Defisit ${it.gap} ${esc(it.base_unit)}</p>` : ''}
                            ${it.max_transferable > 0 ? `<p class="text-[11px] font-semibold text-[#1D4ED8]">Surplus dapat ditransfer: ${it.max_transferable} ${esc(it.base_unit)}</p>` : ''}
                        </div>
                    `;
                }).join('');
            };

            const renderMarkers = () => {
                if (!mapInstance || !markerLayer) return;
                markerLayer.clearLayers();
                transferLayer.clearLayers();

                const bounds = [];
                poskos.forEach((p) => {
                    if (p.latitude === null || p.longitude === null) return;
                    const eff = effectiveStatus(p);
                    const sm = statusMeta(eff);
                    const icon = L.divIcon({
                        className: 'salur-pin-wrapper',
                        html: `<div class="flex flex-col items-center"><div class="salur-pin ${sm.cls}" aria-label="${esc(p.name)}: ${esc(eff)}">${sm.sym}</div><span class="salur-pin-label">${esc(p.name)}</span></div>`,
                        iconSize: [96, 54],
                        iconAnchor: [48, 22],
                    });
                    const marker = L.marker([p.latitude, p.longitude], { icon }).addTo(markerLayer);
                    marker.on('click', () => renderInspector(p.id));
                    bounds.push([p.latitude, p.longitude]);
                });

                transfers.forEach((t) => {
                    const line = L.polyline([[t.from_lat, t.from_lng], [t.to_lat, t.to_lng]], {
                        color: t.decision === 'EXECUTED' ? '#047857' : '#0F4C45',
                        weight: 2.5,
                        dashArray: '6, 8',
                        opacity: 0.85,
                    }).addTo(transferLayer);
                    line.bindTooltip(
                        `${t.item}: ${t.qty} ${t.unit} (${t.from_name} ke ${t.to_name}) · Relasi logistik, bukan rute jalan aman`,
                        { sticky: true }
                    );
                });

                if (bounds.length > 0) {
                    mapInstance.fitBounds(bounds, { padding: [55, 55], maxZoom: 14 });
                }
            };

            // View toggle
            const mapPanel = document.getElementById('map-panel');
            const listPanel = document.getElementById('list-panel');
            const btnMap = document.getElementById('btn-mode-map');
            const btnList = document.getElementById('btn-mode-list');

            const setMode = (mode) => {
                if (mode === 'list') {
                    mapPanel.classList.add('hidden');
                    listPanel.classList.remove('hidden');
                    btnList.classList.add('bg-[#0F4C45]', 'text-white');
                    btnList.classList.remove('text-[#46544F]');
                    btnMap.classList.remove('bg-[#0F4C45]', 'text-white');
                    btnMap.classList.add('text-[#46544F]');
                } else {
                    listPanel.classList.add('hidden');
                    mapPanel.classList.remove('hidden');
                    btnMap.classList.add('bg-[#0F4C45]', 'text-white');
                    btnMap.classList.remove('text-[#46544F]');
                    btnList.classList.remove('bg-[#0F4C45]', 'text-white');
                    btnList.classList.add('text-[#46544F]');
                    window.setTimeout(() => mapInstance?.invalidateSize(), 120);
                }
            };

            btnMap.addEventListener('click', () => setMode('map'));
            btnList.addEventListener('click', () => setMode('list'));

            document.querySelectorAll('[data-select-posko]').forEach((btn) => {
                btn.addEventListener('click', () => renderInspector(btn.getAttribute('data-select-posko')));
            });

            // Filter chips
            document.querySelectorAll('.filter-chip').forEach((chip) => {
                chip.addEventListener('click', () => {
                    selectedItemFilter = chip.getAttribute('data-filter-item');
                    document.querySelectorAll('.filter-chip').forEach((c) => {
                        c.classList.remove('bg-[#0F4C45]', 'border-[#0F4C45]', 'text-white');
                        c.classList.add('bg-white', 'border-[#C9D2CF]', 'text-[#46544F]');
                    });
                    chip.classList.add('bg-[#0F4C45]', 'border-[#0F4C45]', 'text-white');
                    chip.classList.remove('bg-white', 'border-[#C9D2CF]', 'text-[#46544F]');
                    renderMarkers();
                    if (selectedPoskoId) renderInspector(selectedPoskoId);
                });
            });

            // Init Leaflet with safe fallback
            if (typeof L !== 'undefined') {
                try {
                    mapInstance = L.map('salur-map', { zoomControl: true }).setView([-6.2088, 106.8456], 12);
                    const tiles = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 18,
                        attribution: '&copy; OpenStreetMap contributors',
                    });
                    let tileErrors = 0;
                    tiles.on('tileerror', () => {
                        tileErrors++;
                        if (tileErrors >= 3) {
                            document.getElementById('leaflet-map-fallback').classList.remove('hidden');
                        }
                    });
                    tiles.addTo(mapInstance);
                    markerLayer = L.layerGroup().addTo(mapInstance);
                    transferLayer = L.layerGroup().addTo(mapInstance);
                    renderMarkers();
                } catch {
                    document.getElementById('leaflet-map-fallback').classList.remove('hidden');
                    setMode('list');
                }
            } else {
                document.getElementById('leaflet-map-fallback').classList.remove('hidden');
                setMode('list');
            }

            if (selectedPoskoId) renderInspector(selectedPoskoId);
        })();
    </script>
@endpush
