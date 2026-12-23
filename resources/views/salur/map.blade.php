@extends('layouts.app')

@section('title', 'Peta Posko')
@section('page_title', 'Peta Sebaran Posko')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endpush

@section('header_actions')
    <button type="button" id="btn-refresh-map" class="btn-secondary text-xs min-h-[36px]">
        <x-icon name="refresh-cw" class="w-3.5 h-3.5" />
        <span>Segarkan</span>
    </button>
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
        <div class="flex flex-wrap items-center gap-3">
            <span id="map-live-status" class="inline-flex items-center gap-1.5 font-medium text-[#047857]" aria-live="polite">
                <span class="w-2 h-2 rounded-full bg-[#10B981]" aria-hidden="true"></span>
                <span id="map-sync-text">Sinkron otomatis 15 dtk · {{ $updatedAtWib ?? now()->timezone('Asia/Jakarta')->format('H:i:s') . ' WIB' }}</span>
            </span>
            @if ($activeRole === 'DONOR')
                <span class="inline-flex items-center gap-1 text-[#0F4C45] font-medium">
                    <x-icon name="lock" class="w-3.5 h-3.5" />
                    Detail kelompok rentan disembunyikan untuk peran Donatur.
                </span>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- Map / Fallback List Column --}}
        <div class="lg:col-span-8">
            <div id="map-panel" class="surface-card overflow-hidden">
                <div id="leaflet-map-fallback" class="hidden p-4 bg-[#FFFBEB] border-b border-[#FCD34D] text-xs text-[#B45309]">
                    Tile peta eksternal tidak dapat dimuat (koneksi dibatasi atau offline). Gunakan <strong>Mode Daftar Posko</strong> di kanan atau di bawah untuk membaca status seluruh posko.
                </div>
                <div id="salur-map" class="w-full h-[460px] bg-[#EEF1F0]" role="region" aria-label="Peta interaktif lokasi posko"></div>
                <p id="map-location-status" class="px-4 py-2.5 border-t border-[#E2E7E5] text-xs text-[#5F6E69]" aria-live="polite">
                    Klik peta atau pin untuk melihat kelurahan.
                </p>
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
                <div class="flex justify-between gap-3">
                    <span class="text-[#5F6E69]">Lokasi</span>
                    <span class="font-medium text-[#111816] text-right" id="insp-location">Mencari...</span>
                </div>
                @if ($activeRole !== 'DONOR')
                    <div class="flex justify-between gap-3">
                        <span class="text-[#5F6E69] shrink-0">Kelompok Rentan</span>
                        <span class="font-medium text-[#111816] text-right" id="insp-vuln">-</span>
                    </div>
                @endif
                <div class="flex justify-between items-center gap-2">
                    <span class="text-[#5F6E69]">Koordinat</span>
                    <span class="font-mono text-[11px] text-[#46544F]" id="insp-coords">-</span>
                </div>
                <div class="flex items-center justify-between gap-2 pt-1">
                    <button type="button" id="btn-focus-posko" class="text-[11px] font-semibold text-[#0F4C45] hover:underline">Fokus di Peta</button>
                    <a id="insp-osm-link" href="#" target="_blank" rel="noopener noreferrer" class="hidden text-[11px] font-semibold text-[#1D4ED8] hover:underline">Buka di OpenStreetMap</a>
                </div>
            </div>

            <div id="insp-items" class="mt-3 space-y-2.5 max-h-[340px] overflow-y-auto pr-1">
                <p class="text-xs text-[#5F6E69]">Data kebutuhan item akan tampil di sini.</p>
            </div>

            @if ($activeRole !== 'DONOR')
                <div class="mt-4 pt-3 border-t border-[#E2E7E5] flex flex-wrap gap-2">
                    @if (in_array($activeRole, ['VOLUNTEER', 'COORDINATOR'], true))
                        <a href="{{ route('intake') }}" class="btn-secondary flex-1 text-xs">
                            <x-icon name="inbox" class="w-3.5 h-3.5" />
                            <span>Catat Logistik</span>
                        </a>
                    @endif
                    @if ($activeRole === 'COORDINATOR')
                        <a id="map-ai-suggestion" href="{{ route('alokasi') }}" class="btn-primary flex-1 text-xs">
                            <x-icon name="cpu" class="w-3.5 h-3.5" />
                            <span>Saran AI</span>
                        </a>
                    @endif
                </div>
            @endif
        </aside>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        (() => {
            let poskos = @json($poskos);
            let transfers = @json($transfers);
            const isDonor = @json($activeRole === 'DONOR');

            let selectedItemFilter = 'ALL';
            let selectedPoskoId = poskos[0]?.id ?? null;
            let mapInstance = null;
            let markerLayer = null;
            let transferLayer = null;
            let pickedLocationMarker = null;
            let hasFittedOnce = false;
            let isRefreshing = false;
            const locationCache = new Map();
            let locationLookupId = 0;
            let reverseLookupQueue = Promise.resolve();
            let lastReverseLookupAt = 0;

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

            const lookupLocation = (lat, lng) => {
                const key = `${Number(lat).toFixed(5)},${Number(lng).toFixed(5)}`;
                if (locationCache.has(key)) return locationCache.get(key);

                const request = reverseLookupQueue.then(async () => {
                    const waitMs = Math.max(0, 1100 - (Date.now() - lastReverseLookupAt));
                    if (waitMs > 0) await new Promise((resolve) => window.setTimeout(resolve, waitMs));
                    lastReverseLookupAt = Date.now();
                    return window.SalurApp.apiFetch(`/api/map/reverse-geocode?lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}`);
                }).then((data) => ({
                    kelurahan: data.kelurahan || null,
                    wilayah: data.wilayah || null,
                }));
                locationCache.set(key, request);
                reverseLookupQueue = request.catch(() => {});
                request.catch(() => locationCache.delete(key));

                return request;
            };

            const locationSummary = (location) => [
                location.kelurahan ? `Kelurahan ${location.kelurahan}` : null,
                location.wilayah,
            ].filter(Boolean).join(' · ');

            const bindLocationTooltip = (marker, label) => {
                marker.bindTooltip(esc(label), {
                    direction: 'top',
                    offset: [0, -30],
                    className: 'salur-location-tooltip',
                    permanent: true,
                }).openTooltip();
            };

            const showLocationTooltip = (marker, location) => {
                bindLocationTooltip(marker, locationSummary(location) || 'Kelurahan belum teridentifikasi');
            };

            const showLocation = async (lat, lng) => {
                const lookupId = ++locationLookupId;
                const status = document.getElementById('map-location-status');
                if (status) status.textContent = `Mencari wilayah di sekitar ${Number(lat).toFixed(4)}, ${Number(lng).toFixed(4)}...`;

                try {
                    const location = await lookupLocation(lat, lng);
                    if (lookupId !== locationLookupId) return location;
                    if (status) {
                        const summary = locationSummary(location);
                        status.textContent = summary
                            ? `${summary} · ${Number(lat).toFixed(4)}, ${Number(lng).toFixed(4)}`
                            : `Kelurahan belum teridentifikasi · ${Number(lat).toFixed(4)}, ${Number(lng).toFixed(4)}`;
                    }
                    return location;
                } catch {
                    if (lookupId === locationLookupId && status) status.textContent = 'Wilayah belum dapat dimuat. Coba pilih titik lagi.';
                    return { kelurahan: null, wilayah: null };
                }
            };

            const renderFallbackList = () => {
                const listEl = document.getElementById('posko-fallback-list');
                if (!listEl) return;
                listEl.innerHTML = poskos.map((p) => {
                    const eff = effectiveStatus(p);
                    const sm = statusMeta(eff);
                    return `
                        <li>
                            <button type="button" data-select-posko="${p.id}" class="w-full text-left px-5 py-4 hover:bg-[#F7F8F7] transition-colors flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="font-semibold text-sm text-[#111816]">${esc(p.name)}</p>
                                    <p class="text-xs text-[#5F6E69]">${esc(p.address_label)} (${p.headcount_kk} KK)</p>
                                </div>
                                <span class="inline-flex items-center px-2.5 py-1 rounded-[6px] border text-xs font-semibold" style="background:${sm.bg};border-color:${sm.border};color:${sm.text}">${esc(eff)}</span>
                            </button>
                        </li>
                    `;
                }).join('');
                listEl.querySelectorAll('[data-select-posko]').forEach((btn) => {
                    btn.addEventListener('click', () => renderInspector(btn.getAttribute('data-select-posko')));
                });
            };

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
                const locationEl = document.getElementById('insp-location');
                if (!isDonor && document.getElementById('insp-vuln')) {
                    document.getElementById('insp-vuln').textContent = p.vulnerable_groups || 'Tidak tercatat';
                }
                const hasCoords = p.latitude !== null && p.longitude !== null;
                if (hasCoords) {
                    if (locationEl) locationEl.textContent = 'Mencari...';
                    lookupLocation(p.latitude, p.longitude).then((location) => {
                        if (locationEl && Number(selectedPoskoId) === Number(p.id)) {
                            locationEl.textContent = locationSummary(location) || 'Tidak teridentifikasi';
                        }
                    }).catch(() => {
                        if (locationEl && Number(selectedPoskoId) === Number(p.id)) {
                            locationEl.textContent = 'Gagal memuat kelurahan';
                        }
                    });
                } else if (locationEl) {
                    locationEl.textContent = 'Belum ada koordinat';
                }
                document.getElementById('insp-coords').textContent =
                    hasCoords ? `${Number(p.latitude).toFixed(4)}, ${Number(p.longitude).toFixed(4)}` : 'Belum ada koordinat';
                const osmLink = document.getElementById('insp-osm-link');
                if (osmLink) {
                    if (hasCoords) {
                        osmLink.href = `https://www.openstreetmap.org/?mlat=${p.latitude}&mlon=${p.longitude}#map=16/${p.latitude}/${p.longitude}`;
                        osmLink.classList.remove('hidden');
                    } else {
                        osmLink.classList.add('hidden');
                    }
                }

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

            const renderMarkers = (fitBounds = false) => {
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
                    lookupLocation(p.latitude, p.longitude).then((location) => {
                        if (markerLayer.hasLayer(marker)) {
                            showLocationTooltip(marker, location);
                        }
                    }).catch(() => {
                        if (markerLayer.hasLayer(marker)) {
                            bindLocationTooltip(marker, 'Kelurahan gagal dimuat');
                        }
                    });
                    marker.on('click', async () => {
                        markerLayer.eachLayer((otherMarker) => {
                            if (otherMarker !== marker) otherMarker.closeTooltip();
                        });
                        if (pickedLocationMarker) {
                            pickedLocationMarker.remove();
                            pickedLocationMarker = null;
                        }
                        renderInspector(p.id);
                        const location = await showLocation(p.latitude, p.longitude);
                        showLocationTooltip(marker, location);
                    });
                    bounds.push([p.latitude, p.longitude]);
                });

                const filteredTransfers = selectedItemFilter === 'ALL'
                    ? transfers
                    : transfers.filter((t) => String(t.catalog_item_id) === String(selectedItemFilter));

                filteredTransfers.forEach((t) => {
                    const line = L.polyline([[t.from_lat, t.from_lng], [t.to_lat, t.to_lng]], {
                        color: t.decision === 'EXECUTED' ? '#047857' : '#0F4C45',
                        weight: 2.5,
                        dashArray: '6, 8',
                        opacity: 0.85,
                    }).addTo(transferLayer);
                    const distText = t.distance_km !== null && t.distance_km !== undefined
                        ? ` (${String(t.distance_km).replace('.', ',')} km)`
                        : '';
                    line.bindTooltip(
                        `${t.item}: ${t.qty} ${t.unit} (${t.from_name} ke ${t.to_name}${distText}) · Relasi logistik, bukan rute jalan aman`,
                        { sticky: true }
                    );
                });

                if (fitBounds && bounds.length > 0 && !hasFittedOnce) {
                    mapInstance.fitBounds(bounds, { padding: [55, 55], maxZoom: 14 });
                    hasFittedOnce = true;
                }
            };

            const setSyncStatus = (text, ok = true) => {
                const wrap = document.getElementById('map-live-status');
                const label = document.getElementById('map-sync-text');
                if (!wrap || !label) return;
                label.textContent = text;
                wrap.classList.toggle('text-[#047857]', ok);
                wrap.classList.toggle('text-[#B45309]', !ok);
                const dot = wrap.querySelector('span:first-child');
                if (dot) {
                    dot.classList.toggle('bg-[#10B981]', ok);
                    dot.classList.toggle('bg-[#F59E0B]', !ok);
                }
            };

            const fetchLiveData = async (manual = false) => {
                if (isRefreshing) return;
                isRefreshing = true;
                const refreshBtn = document.getElementById('btn-refresh-map');
                if (manual && refreshBtn) refreshBtn.disabled = true;

                try {
                    const data = await window.SalurApp.apiFetch('/api/map/live');
                    poskos = data.poskos || [];
                    transfers = data.transfers || [];
                    renderMarkers(false);
                    renderFallbackList();
                    if (selectedPoskoId && poskos.some((p) => Number(p.id) === Number(selectedPoskoId))) {
                        renderInspector(selectedPoskoId);
                    } else if (poskos.length > 0) {
                        renderInspector(poskos[0].id);
                    }
                    setSyncStatus(`Sinkron otomatis 15 dtk · ${data.updated_at_wib || ''}`, true);
                    if (manual) window.SalurApp.showToast('Data peta berhasil disegarkan.', 'success');
                } catch {
                    setSyncStatus('Gagal sinkronisasi otomatis (periksa koneksi / server)', false);
                    if (manual) window.SalurApp.showToast('Gagal mengambil data peta terbaru.', 'error');
                } finally {
                    isRefreshing = false;
                    if (manual && refreshBtn) refreshBtn.disabled = false;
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
            document.getElementById('btn-refresh-map')?.addEventListener('click', () => fetchLiveData(true));
            document.getElementById('btn-focus-posko')?.addEventListener('click', () => {
                const p = poskos.find((x) => Number(x.id) === Number(selectedPoskoId));
                if (!p || p.latitude === null || p.longitude === null) return;
                setMode('map');
                window.setTimeout(() => mapInstance?.setView([p.latitude, p.longitude], 15), 140);
            });

            renderFallbackList();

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
                    renderMarkers(false);
                    renderFallbackList();
                    if (selectedPoskoId) renderInspector(selectedPoskoId);
                });
            });

            // Init Leaflet centered on Kota Cilegon, Banten with safe fallback
            if (typeof L !== 'undefined') {
                try {
                    mapInstance = L.map('salur-map', { zoomControl: true }).setView([-6.0101, 106.0399], 13);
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
                    mapInstance.on('click', async (event) => {
                        const point = event.latlng;
                        markerLayer.eachLayer((marker) => marker.closeTooltip());
                        if (!pickedLocationMarker) {
                            pickedLocationMarker = L.marker(point, {
                                icon: L.divIcon({
                                    className: 'salur-pin-wrapper',
                                    html: `<svg class="salur-map-picked-pin" viewBox="0 0 40 48" role="img" aria-label="Pin lokasi pilihan"><path d="M20 46s16-15.7 16-28A16 16 0 1 0 4 18c0 12.3 16 28 16 28Z" fill="#0F766E" stroke="#FFFFFF" stroke-width="3"/><circle cx="20" cy="18" r="6" fill="#FFFFFF"/></svg>`,
                                    iconSize: [40, 48],
                                    iconAnchor: [20, 46],
                                }),
                                title: 'Titik pilihan',
                            }).addTo(mapInstance);
                        } else {
                            pickedLocationMarker.setLatLng(point);
                        }

                        const location = await showLocation(point.lat, point.lng);
                        if (pickedLocationMarker?.getLatLng().equals(point)) {
                            showLocationTooltip(pickedLocationMarker, location);
                        }
                    });
                    renderMarkers(true);
                } catch {
                    document.getElementById('leaflet-map-fallback').classList.remove('hidden');
                    setMode('list');
                }
            } else {
                document.getElementById('leaflet-map-fallback').classList.remove('hidden');
                setMode('list');
            }

            if (selectedPoskoId) renderInspector(selectedPoskoId);

            // Real-time polling every 15 seconds while tab is visible
            window.setInterval(() => {
                if (!document.hidden) fetchLiveData(false);
            }, 15000);
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) fetchLiveData(false);
            });
        })();
    </script>
@endpush
