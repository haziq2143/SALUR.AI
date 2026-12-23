@extends('layouts.app')

@section('title', $activeRole === 'DONOR' ? 'Portal Donatur' : 'Input & Parsing')
@section('page_title', $activeRole === 'DONOR' ? 'Portal Donatur' : 'Input Logistik & Smart Parsing')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endpush

@section('header_actions')
    @if ($activeRole !== 'DONOR')
        <button type="button" id="btn-open-catalog-modal" class="btn-secondary">
            <x-icon name="plus" class="w-4 h-4" />
            <span>Tambah ke Katalog</span>
        </button>
    @endif
@endsection

@section('content')
    @if ($activeRole === 'DONOR')
        <section class="surface-card p-8 text-center space-y-3">
            <x-icon name="lock" class="w-8 h-8 mx-auto text-[#5F6E69]" />
            <h2 class="text-base font-bold text-[#111816]">Input Logistik tidak tersedia untuk peran Donatur.</h2>
            <p class="text-sm text-[#5F6E69]">Gunakan Portal Donatur, Peta Posko, atau Laporan Publik.</p>
            <a href="{{ route('portal') }}" class="btn-primary">Buka Portal Donatur</a>
        </section>
    @else

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Free-text Smart Intake --}}
        <section class="lg:col-span-5 surface-card p-5 space-y-4">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-[#111816]">Ekstrak Teks Bebas</h2>
                    <p class="text-xs text-[#5F6E69]">Tempel laporan singkat posko atau pesan donatur. Bila kunci Gemini kosong atau timeout &gt; 4 detik, sistem otomatis memakai parser regex deterministik.</p>
                </div>
                <span id="parser-mode-badge" class="hidden px-2 py-1 rounded-[6px] border border-[#FCD34D] bg-[#FFFBEB] text-[#B45309] text-[11px] font-semibold whitespace-nowrap">MODE FALLBACK</span>
            </div>

            <div>
                <label for="raw-intake-text" class="block text-xs font-semibold text-[#111816] mb-1.5">Teks Laporan</label>
                <textarea id="raw-intake-text" rows="5" class="field-input resize-y" placeholder="Contoh: Posko Sukamaju terima tambahan 10 galon air bersih dan 5 pak popok bayi M dari donatur Ibu Sari, plus donasi tunai Rp 500.000."></textarea>
            </div>

            <div class="flex flex-wrap gap-2">
                <button type="button" id="btn-parse-text" class="btn-primary">
                    <x-icon name="cpu" class="w-4 h-4" />
                    <span>Ekstrak ke Form</span>
                </button>
            </div>

            <div class="pt-1 border-t border-[#E2E7E5] space-y-2">
                <p class="text-[11px] font-semibold text-[#5F6E69]">Skenario Demo Cepat</p>
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" data-sample="masuk" class="px-2.5 py-1.5 rounded-[6px] border border-[#C9D2CF] bg-[#F7F8F7] hover:bg-[#ECF6F4] text-[11px] font-semibold text-[#111816]">Donasi + Kas</button>
                    <button type="button" data-sample="posko" class="px-2.5 py-1.5 rounded-[6px] border border-[#C9D2CF] bg-[#F7F8F7] hover:bg-[#ECF6F4] text-[11px] font-semibold text-[#111816]">Posko Baru</button>
                    <button type="button" data-sample="opname" class="px-2.5 py-1.5 rounded-[6px] border border-[#C9D2CF] bg-[#F7F8F7] hover:bg-[#ECF6F4] text-[11px] font-semibold text-[#111816]">Koreksi Stok &amp; Target</button>
                </div>
            </div>

            <div id="uncertain-notes-box" class="hidden rounded-[8px] border border-[#FCD34D] bg-[#FFFBEB] p-3 text-xs text-[#B45309] space-y-1">
                <p class="font-bold">Catatan Ketidakpastian (Periksa Sebelum Simpan)</p>
                <ul id="uncertain-notes-list" class="list-disc list-inside space-y-0.5"></ul>
            </div>
        </section>

        {{-- Structured Commit Form --}}
        <section class="lg:col-span-7 surface-card p-5 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-[8px] border border-[#C9D2CF] bg-[#F7F8F7] p-3">
                <div class="flex min-w-0 items-start gap-2.5">
                    <span id="intake-network-dot" class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full bg-[#9CA3AF]" aria-hidden="true"></span>
                    <div class="min-w-0">
                        <p id="intake-network-status" class="text-xs font-bold text-[#111816]">Memeriksa koneksi...</p>
                        <p id="intake-queue-status" class="text-[11px] text-[#5F6E69]">Form terstruktur dapat disimpan di perangkat saat offline.</p>
                        <p class="mt-1 text-[10px] text-[#5F6E69]">Antrean menyimpan data pada browser perangkat ini. Ekstraksi teks AI memerlukan koneksi internet.</p>
                    </div>
                </div>
                <button type="button" id="btn-sync-offline-intakes" class="btn-secondary text-xs" disabled>
                    Sinkronkan antrean
                </button>
            </div>
            <div>
                <h2 class="text-base font-bold text-[#111816]">Form Konfirmasi Logistik</h2>
                <p class="text-xs text-[#5F6E69]">Pilih mode operasi per item dengan teliti: <strong>ADD_DELTA</strong> menambah stok, <strong>SET_TOTAL</strong> menimpa total terverifikasi, <strong>SET_TARGET</strong> mengubah kebutuhan.</p>
            </div>

            <form id="intake-commit-form" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="posko-select" class="block text-xs font-semibold text-[#111816] mb-1">Posko Tujuan</label>
                        <select id="posko-select" class="field-input">
                            <option value="">-- Buat Posko Baru / Donasi Kas --</option>
                            @foreach ($poskos as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="donor-name" class="block text-xs font-semibold text-[#111816] mb-1">Nama Donatur (Opsional, Privat)</label>
                        <input id="donor-name" type="text" class="field-input" placeholder="Disembunyikan dari laporan publik">
                    </div>
                </div>

                {{-- Destination map: always visible for new and existing posko --}}
                <div class="rounded-[8px] border border-[#E2E7E5] bg-[#F7F8F7] p-4 space-y-3">
                    <div id="new-posko-fields" class="hidden space-y-3">
                        <p class="text-xs font-bold text-[#111816]">Pendaftaran Posko Baru (Klik peta Cilegon atau pilih preset kecamatan)</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <input id="new-posko-name" type="text" class="field-input" placeholder="Nama Posko Baru">
                            <select id="new-posko-preset" class="field-input">
                                <option value="">Pilih preset kecamatan Kota Cilegon...</option>
                                @foreach ($presetLocations as $loc)
                                    <option value="{{ $loc['latitude'] }},{{ $loc['longitude'] }}" data-label="{{ $loc['label'] }}">{{ $loc['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div id="selected-posko-preview" class="hidden space-y-1">
                        <p class="text-xs font-bold text-[#111816]">Pratinjau Lokasi Posko Tujuan</p>
                        <p id="selected-posko-summary" class="text-[11px] text-[#5F6E69]"></p>
                    </div>

                    <div id="intake-pin-map" class="w-full h-44 rounded-[8px] border border-[#C9D2CF] bg-[#EEF1F0]" aria-label="Peta mini lokasi posko"></div>

                    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#5F6E69]">
                        <span><span id="picked-coords-prefix">Koordinat dipilih:</span> <strong id="picked-coords-label" class="font-mono text-[#111816]">Belum ditentukan</strong></span>
                        <div id="new-posko-coord-inputs" class="flex gap-2">
                            <input id="new-posko-lat" type="number" step="0.0001" placeholder="Lat" class="w-24 px-2 py-1 rounded border border-[#C9D2CF] bg-white font-mono text-[11px] tabular-nums" aria-label="Latitude posko baru">
                            <input id="new-posko-lng" type="number" step="0.0001" placeholder="Lng" class="w-24 px-2 py-1 rounded border border-[#C9D2CF] bg-white font-mono text-[11px] tabular-nums" aria-label="Longitude posko baru">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="cash-in" class="block text-xs font-semibold text-[#111816] mb-1">Donasi Tunai (Rp)</label>
                        <input id="cash-in" type="number" min="0" step="1000" value="0" class="field-input tabular-nums">
                    </div>
                    <div>
                        <label for="headcount-kk" class="block text-xs font-semibold text-[#111816] mb-1">Jumlah KK (Opsional)</label>
                        <input id="headcount-kk" type="number" min="0" class="field-input tabular-nums" placeholder="Biarkan kosong jika tetap">
                    </div>
                    <div>
                        <label for="vulnerable-groups" class="block text-xs font-semibold text-[#111816] mb-1">Kelompok Rentan</label>
                        <input id="vulnerable-groups" type="text" class="field-input" placeholder="Balita, lansia, dll">
                    </div>
                </div>

                <label class="flex items-center gap-2.5 text-xs font-medium text-[#111816] bg-[#F7F8F7] border border-[#E2E7E5] rounded-[8px] px-3 py-2.5">
                    <input id="physical-checked" type="checkbox" checked class="w-4 h-4 accent-[#0F4C45]">
                    <span><strong>Sudah Cek Fisik</strong> (jika tidak dicentang, ADD_DELTA masuk ke antrean <em>pending_verify_qty</em> di Verifikasi &amp; Opname)</span>
                </label>

                {{-- Item rows --}}
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-bold text-[#5F6E69]">Daftar Item Barang</h3>
                        <button type="button" id="btn-add-row" class="text-xs font-semibold text-[#0F4C45] hover:underline inline-flex items-center gap-1">
                            <x-icon name="plus" class="w-3.5 h-3.5" />
                            Tambah Baris
                        </button>
                    </div>
                    <div id="intake-items-container" class="space-y-2"></div>
                </div>

                <div class="pt-2 flex flex-wrap items-center justify-end gap-3 border-t border-[#E2E7E5]">
                    <button type="submit" id="btn-commit-intake" class="btn-primary">
                        <x-icon name="check" class="w-4 h-4" />
                        <span>Simpan ke Database</span>
                    </button>
                </div>
            </form>
        </section>
    </div>

    {{-- Inline Add Catalog Modal --}}
    <div id="catalog-modal" data-modal class="hidden fixed inset-0 z-[1300] flex items-center justify-center bg-[#111816]/45 backdrop-blur-[2px] p-4" role="dialog" aria-modal="true" aria-labelledby="catalog-modal-title">
        <div class="bg-white rounded-[16px] border border-[#E2E7E5] w-full max-w-md p-5 space-y-4 shadow-[0_24px_64px_-20px_rgba(17,24,22,0.35)]">
            <div class="flex items-center justify-between">
                <h2 id="catalog-modal-title" class="text-base font-bold text-[#111816]">Tambah Item ke Katalog</h2>
                <button type="button" data-close-modal="catalog-modal" aria-label="Tutup modal" class="w-9 h-9 inline-flex items-center justify-center rounded-[8px] hover:bg-[#EEF1F0]">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>
            <form id="catalog-create-form" class="space-y-3">
                <div>
                    <label for="cat-name" class="block text-xs font-semibold mb-1">Nama Barang</label>
                    <input id="cat-name" required class="field-input" placeholder="Contoh: Susu Formula Bayi">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="cat-category" class="block text-xs font-semibold mb-1">Kategori</label>
                        <input id="cat-category" required class="field-input" value="Kebutuhan Dasar">
                    </div>
                    <div>
                        <label for="cat-unit" class="block text-xs font-semibold mb-1">Satuan Dasar</label>
                        <input id="cat-unit" required class="field-input" placeholder="kotak, pak, pcs">
                    </div>
                </div>
                <div>
                    <label for="cat-price" class="block text-xs font-semibold mb-1">Estimasi Harga Satuan (Rp, opsional)</label>
                    <input id="cat-price" type="number" min="0" class="field-input tabular-nums" placeholder="Kosongkan jika belum diketahui">
                </div>
                <div>
                    <label for="cat-aliases" class="block text-xs font-semibold mb-1">Sinonim / Alias (pisahkan koma)</label>
                    <input id="cat-aliases" class="field-input" placeholder="susu bayi, susu formula">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" data-close-modal="catalog-modal" class="btn-secondary">Batal</button>
                    <button type="submit" class="btn-primary">Simpan Katalog</button>
                </div>
            </form>
        </div>
    </div>
    @endif
@endsection

@if ($activeRole !== 'DONOR')
@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        (() => {
            const catalog = @json($catalog);
            const offlineSessionId = @json($campaign->demo_session_id);
            @php
                $existingPoskoMap = $poskos->map(fn ($p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'address_label' => $p->address_label,
                    'latitude' => $p->latitude,
                    'longitude' => $p->longitude,
                ])->values();
            @endphp
            const existingPoskos = @json($existingPoskoMap);
            const container = document.getElementById('intake-items-container');
            const poskoSelect = document.getElementById('posko-select');
            const newPoskoFields = document.getElementById('new-posko-fields');
            const newPoskoCoordInputs = document.getElementById('new-posko-coord-inputs');
            const selectedPoskoPreview = document.getElementById('selected-posko-preview');
            const selectedPoskoSummary = document.getElementById('selected-posko-summary');
            const pickedLabel = document.getElementById('picked-coords-label');
            const pickedPrefix = document.getElementById('picked-coords-prefix');
            const presetEl = document.getElementById('new-posko-preset');
            const miniMapEl = document.getElementById('intake-pin-map');
            const latInput = document.getElementById('new-posko-lat');
            const lngInput = document.getElementById('new-posko-lng');
            const networkDot = document.getElementById('intake-network-dot');
            const networkStatus = document.getElementById('intake-network-status');
            const queueStatus = document.getElementById('intake-queue-status');
            const syncOfflineButton = document.getElementById('btn-sync-offline-intakes');
            const DEFAULT_MAP_CENTER = [-6.0101, 106.0399];
            const DEFAULT_MAP_ZOOM = 12;
            let rowIdx = 0;
            let miniMap = null;
            let pinMarker = null;
            let offlineSyncing = false;

            const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));

            const refreshOfflineStatus = async () => {
                const records = await window.SalurApp.getOfflineIntakes();
                const sessionRecords = records.filter((record) => record.campaign_session_id === offlineSessionId);
                const otherSessionRecords = records.length - sessionRecords.length;
                const isOnline = navigator.onLine;

                networkDot.className = `mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full ${isOnline ? 'bg-[#047857]' : 'bg-[#C2410C]'}`;
                networkStatus.textContent = isOnline ? 'Online' : 'Offline — input tetap bisa disimpan';
                queueStatus.textContent = sessionRecords.length
                    ? `${sessionRecords.length} catatan menunggu sinkronisasi.`
                    : otherSessionRecords
                        ? `${otherSessionRecords} catatan dari sesi demo lain tidak akan dikirim di sini.`
                        : 'Semua catatan sudah tersinkron.';
                syncOfflineButton.disabled = !isOnline || sessionRecords.length === 0 || offlineSyncing;
            };

            const syncOfflineIntakes = async () => {
                if (offlineSyncing || !navigator.onLine) {
                    await refreshOfflineStatus();
                    return;
                }

                const pending = (await window.SalurApp.getOfflineIntakes())
                    .filter((record) => record.campaign_session_id === offlineSessionId)
                    .sort((a, b) => a.queued_at.localeCompare(b.queued_at));
                if (pending.length === 0) {
                    await refreshOfflineStatus();
                    return;
                }

                offlineSyncing = true;
                let syncedCount = 0;
                let syncError = null;

                try {
                    await refreshOfflineStatus();
                    for (const record of pending) {
                        try {
                            await window.SalurApp.apiFetch('/api/intake/commit', {
                                method: 'POST',
                                body: JSON.stringify(record.payload),
                            });
                            await window.SalurApp.removeOfflineIntake(record.request_id);
                            syncedCount++;
                        } catch (error) {
                            syncError = error;
                            break;
                        }
                    }
                } finally {
                    offlineSyncing = false;
                }

                await refreshOfflineStatus();
                if (syncedCount > 0) {
                    window.SalurApp.showToast(`${syncedCount} catatan offline berhasil disinkronkan.`, 'success');
                }
                if (syncError) {
                    window.SalurApp.showToast(`Sinkronisasi tertunda: ${syncError.message}`, 'warning');
                }
            };

            const setMiniPin = (lat, lng, center = false) => {
                if (!miniMap || typeof L === 'undefined') return;
                if (!pinMarker) {
                    pinMarker = L.circleMarker([lat, lng], {
                        radius: 9,
                        color: '#FFFFFF',
                        weight: 3,
                        fillColor: '#0F4C45',
                        fillOpacity: 1,
                    }).addTo(miniMap);
                } else {
                    pinMarker.setLatLng([lat, lng]);
                }
                if (center) miniMap.setView([lat, lng], 14);
            };

            const clearMiniPin = () => {
                if (pinMarker) {
                    pinMarker.remove();
                    pinMarker = null;
                }
            };

            const updatePickedMarker = (lat, lng, center = false) => {
                if (poskoSelect.value) return;
                if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
                latInput.value = lat.toFixed(4);
                lngInput.value = lng.toFixed(4);
                pickedLabel.textContent = `${lat.toFixed(4)}, ${lng.toFixed(4)}`;
                setMiniPin(lat, lng, center);
            };

            const initMiniMap = () => {
                if (miniMap || typeof L === 'undefined') return;
                if (!miniMapEl) return;
                try {
                    miniMap = L.map(miniMapEl).setView(DEFAULT_MAP_CENTER, DEFAULT_MAP_ZOOM);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 18,
                        attribution: '&copy; OSM',
                    }).addTo(miniMap);
                    miniMap.on('click', (ev) => {
                        if (poskoSelect.value) return;
                        updatePickedMarker(ev.latlng.lat, ev.latlng.lng, false);
                    });
                } catch {
                    miniMapEl.innerHTML = '<p class="p-3 text-xs text-[#5F6E69]">Peta mini offline. Gunakan dropdown preset kecamatan di atas.</p>';
                    miniMap = null;
                }
            };

            const syncPoskoSelection = () => {
                const isNewPosko = !poskoSelect.value;
                newPoskoFields.classList.toggle('hidden', !isNewPosko);
                newPoskoCoordInputs.classList.toggle('hidden', !isNewPosko);
                selectedPoskoPreview.classList.toggle('hidden', isNewPosko);
                initMiniMap();

                if (isNewPosko) {
                    pickedPrefix.textContent = 'Koordinat dipilih:';
                    miniMapEl?.setAttribute('aria-label', 'Peta mini untuk menentukan titik posko baru');
                    const lat = Number(latInput.value);
                    const lng = Number(lngInput.value);
                    const hasCoords = latInput.value !== '' && lngInput.value !== ''
                        && Number.isFinite(lat) && Number.isFinite(lng);

                    if (hasCoords) {
                        pickedLabel.textContent = `${lat.toFixed(4)}, ${lng.toFixed(4)}`;
                        setMiniPin(lat, lng, true);
                    } else {
                        pickedLabel.textContent = 'Belum ditentukan';
                        clearMiniPin();
                        miniMap?.setView(DEFAULT_MAP_CENTER, DEFAULT_MAP_ZOOM);
                    }
                } else {
                    const selected = existingPoskos.find((p) => String(p.id) === String(poskoSelect.value));
                    pickedPrefix.textContent = 'Koordinat posko:';
                    miniMapEl?.setAttribute('aria-label', 'Peta mini pratinjau lokasi posko tujuan');
                    selectedPoskoSummary.textContent = selected
                        ? `${selected.name}${selected.address_label ? ` · ${selected.address_label}` : ''}`
                        : '';
                    const hasCoords = selected
                        && selected.latitude !== null && selected.latitude !== undefined
                        && selected.longitude !== null && selected.longitude !== undefined;

                    if (hasCoords) {
                        const lat = Number(selected.latitude);
                        const lng = Number(selected.longitude);
                        pickedLabel.textContent = `${lat.toFixed(4)}, ${lng.toFixed(4)}`;
                        setMiniPin(lat, lng, true);
                    } else {
                        pickedLabel.textContent = 'Belum ada koordinat';
                        clearMiniPin();
                        miniMap?.setView(DEFAULT_MAP_CENTER, DEFAULT_MAP_ZOOM);
                    }
                }

                window.setTimeout(() => miniMap?.invalidateSize(), 80);
            };

            presetEl.addEventListener('change', () => {
                if (!presetEl.value) return;
                const [lat, lng] = presetEl.value.split(',').map(Number);
                updatePickedMarker(lat, lng, true);
            });
            latInput.addEventListener('change', () => updatePickedMarker(Number(latInput.value), Number(lngInput.value), true));
            lngInput.addEventListener('change', () => updatePickedMarker(Number(latInput.value), Number(lngInput.value), true));

            poskoSelect.addEventListener('change', syncPoskoSelection);
            syncPoskoSelection();
            window.addEventListener('salur:sidebar-toggled', () => {
                miniMap?.invalidateSize();
            });

            const addRow = (preset = {}) => {
                rowIdx++;
                const isWarn = preset.unit_matched === false || preset.catalog_item_id === null;
                const div = document.createElement('div');
                div.className = `intake-row grid grid-cols-12 gap-2 items-center rounded-[8px] p-2.5 border ${isWarn ? 'bg-[#FFFBEB] border-[#FCD34D]' : 'bg-[#F7F8F7] border-[#E2E7E5]'}`;
                const options = catalog.map((c) =>
                    `<option value="${c.id}" ${Number(preset.catalog_item_id) === Number(c.id) ? 'selected' : ''}>${esc(c.name)} (${esc(c.base_unit)})</option>`
                ).join('');
                const op = preset.operation || 'ADD_DELTA';
                div.innerHTML = `
                    <select class="row-cat field-input col-span-12 sm:col-span-5 text-xs">${options}</select>
                    <select class="row-op field-input col-span-6 sm:col-span-3 text-xs">
                        <option value="ADD_DELTA" ${op === 'ADD_DELTA' ? 'selected' : ''}>Tambah (+) · ADD_DELTA</option>
                        <option value="SET_TOTAL" ${op === 'SET_TOTAL' ? 'selected' : ''}>Timpa (=) · SET_TOTAL</option>
                        <option value="SET_TARGET" ${op === 'SET_TARGET' ? 'selected' : ''}>Target (T) · SET_TARGET</option>
                    </select>
                    <input type="number" min="0" value="${preset.qty ?? 1}" class="row-qty field-input col-span-4 sm:col-span-3 text-xs tabular-nums" aria-label="Jumlah barang">
                    <button type="button" class="row-del col-span-2 sm:col-span-1 h-10 inline-flex items-center justify-center rounded-[6px] border border-[#E2E7E5] bg-white hover:bg-[#FEF2F2] text-[#B91C1C]" aria-label="Hapus baris">&times;</button>
                    ${isWarn ? `<p class="col-span-12 text-[11px] font-medium text-[#B45309]">Periksa baris ini: satuan atau nama barang (${esc(preset.raw_name || 'baru')}) berbeda dari katalog baku.</p>` : ''}
                `;
                div.querySelector('.row-del').addEventListener('click', () => div.remove());
                container.appendChild(div);
            };

            const resetIntakeForm = () => {
                document.getElementById('intake-commit-form').reset();
                poskoSelect.value = '';
                document.getElementById('new-posko-name').value = '';
                presetEl.value = '';
                latInput.value = '';
                lngInput.value = '';
                document.getElementById('raw-intake-text').value = '';
                document.getElementById('uncertain-notes-box').classList.add('hidden');
                document.getElementById('parser-mode-badge').classList.add('hidden');
                container.innerHTML = '';
                rowIdx = 0;
                addRow();
                syncPoskoSelection();
            };

            const queueOfflineIntake = async (payload, restoreButton) => {
                await window.SalurApp.enqueueOfflineIntake(offlineSessionId, payload);
                restoreButton();
                resetIntakeForm();
                window.SalurApp.showToast('Catatan disimpan di perangkat dan akan dikirim saat online.', 'warning');
                refreshOfflineStatus().catch((error) => {
                    window.SalurApp.showToast(`Catatan tersimpan, tetapi status antrean gagal diperbarui: ${error.message}`, 'error');
                });
            };

            addRow();
            document.getElementById('btn-add-row').addEventListener('click', () => addRow());

            const samples = {
                masuk: 'Posko Sukamaju terima tambahan 10 dus air mineral dan 5 pak popok bayi M dari donatur Ibu Sari, plus donasi dana Rp 500.000.',
                posko: 'Posko Cibodas baru dibuka untuk 35 KK, 8 balita, 5 lansia. Butuh 20 dus air mineral dan 15 pcs selimut.',
                opname: 'Posko Harapan stok selimut tersisa 30 pcs, target selimut 20 pcs.',
            };
            document.querySelectorAll('[data-sample]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    document.getElementById('raw-intake-text').value = samples[btn.dataset.sample] || samples.masuk;
                });
            });

            document.getElementById('btn-parse-text').addEventListener('click', async () => {
                const text = document.getElementById('raw-intake-text').value.trim();
                if (!text) {
                    window.SalurApp.showToast('Masukkan teks laporan terlebih dahulu.', 'warning');
                    return;
                }
                const btn = document.getElementById('btn-parse-text');
                const restore = window.SalurApp.setButtonProgress(btn, 'Mengekstrak...');
                try {
                    const res = await window.SalurApp.apiFetch('/api/intake/parse', {
                        method: 'POST',
                        body: JSON.stringify({ raw_text: text }),
                    });

                    const badge = document.getElementById('parser-mode-badge');
                    badge.classList.remove('hidden');
                    badge.textContent = res.mode === 'LLM_GEMINI' ? 'GEMINI PARSER' : 'MODE FALLBACK';

                    if (res.posko_name) {
                        const matchOpt = Array.from(poskoSelect.options).find(
                            (opt) => opt.textContent.trim().toLowerCase() === res.posko_name.trim().toLowerCase()
                        );
                        if (matchOpt) {
                            poskoSelect.value = matchOpt.value;
                        } else {
                            poskoSelect.value = '';
                            document.getElementById('new-posko-name').value = res.posko_name;
                        }
                        syncPoskoSelection();
                    }
                    if (res.cash_in > 0) document.getElementById('cash-in').value = res.cash_in;
                    if (res.beneficiary_profile?.headcount_kk !== null && res.beneficiary_profile?.headcount_kk !== undefined) {
                        document.getElementById('headcount-kk').value = res.beneficiary_profile.headcount_kk;
                    }
                    if (res.beneficiary_profile?.vulnerable_groups) {
                        document.getElementById('vulnerable-groups').value = res.beneficiary_profile.vulnerable_groups;
                    }

                    if (Array.isArray(res.items) && res.items.length > 0) {
                        container.innerHTML = '';
                        res.items.forEach((it) => addRow(it));
                    }

                    const notesBox = document.getElementById('uncertain-notes-box');
                    const notesList = document.getElementById('uncertain-notes-list');
                    if (Array.isArray(res.uncertain_notes) && res.uncertain_notes.length > 0) {
                        notesBox.classList.remove('hidden');
                        notesList.innerHTML = res.uncertain_notes.map((n) => `<li>${esc(n)}</li>`).join('');
                    } else {
                        notesBox.classList.add('hidden');
                    }
                    restore();
                    window.SalurApp.setButtonSuccess(btn, 'Terekstrak', 1500);
                    window.SalurApp.showToast('Teks berhasil diekstrak ke form. Periksa sebelum menyimpan.', 'success');
                } catch (err) {
                    window.SalurApp.showToast(err.message, 'error');
                    restore();
                }
            });

            document.getElementById('intake-commit-form').addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = document.getElementById('btn-commit-intake');
                const restore = window.SalurApp.setButtonProgress(btn, 'Menyimpan...');

                const items = Array.from(document.querySelectorAll('.intake-row')).map((r) => ({
                    catalog_item_id: Number(r.querySelector('.row-cat').value),
                    operation: r.querySelector('.row-op').value,
                    qty: Number(r.querySelector('.row-qty').value || 0),
                })).filter((i) => i.catalog_item_id > 0);

                const isNewPosko = !poskoSelect.value;
                const latVal = isNewPosko && latInput.value !== '' ? Number(latInput.value) : null;
                const lngVal = isNewPosko && lngInput.value !== '' ? Number(lngInput.value) : null;

                const payload = {
                    request_id: null,
                    posko_id: poskoSelect.value ? Number(poskoSelect.value) : null,
                    new_posko_name: isNewPosko ? document.getElementById('new-posko-name').value.trim() || null : null,
                    new_posko_address: isNewPosko
                        ? (presetEl.value && presetEl.selectedOptions[0] ? presetEl.selectedOptions[0].dataset.label : 'Kota Cilegon (Titik Peta)')
                        : null,
                    new_posko_lat: latVal,
                    new_posko_lng: lngVal,
                    donor_name: document.getElementById('donor-name').value.trim() || null,
                    cash_in: Number(document.getElementById('cash-in').value || 0),
                    headcount_kk: document.getElementById('headcount-kk').value !== '' ? Number(document.getElementById('headcount-kk').value) : null,
                    vulnerable_groups: document.getElementById('vulnerable-groups').value.trim() || null,
                    physical_checked: document.getElementById('physical-checked').checked,
                    source_text: document.getElementById('raw-intake-text').value.trim() || null,
                    items,
                };
                let localQueueAttempted = false;

                try {
                    payload.request_id = window.SalurApp.createRequestId();
                    if (navigator.onLine === false) {
                        localQueueAttempted = true;
                        await queueOfflineIntake(payload, restore);
                        return;
                    }
                    await window.SalurApp.apiFetch('/api/intake/commit', {
                        method: 'POST',
                        body: JSON.stringify(payload),
                    });
                    window.SalurApp.setButtonSuccess(btn, 'Tersimpan');
                    window.SalurApp.showToast('Logistik berhasil dicatat ke database.', 'success');
                    window.setTimeout(() => window.location.reload(), 700);
                } catch (err) {
                    if (localQueueAttempted) {
                        window.SalurApp.showToast(`Catatan belum tersimpan offline: ${err.message}`, 'error');
                        restore();
                        return;
                    }
                    const canQueue = payload.request_id
                        && (navigator.onLine === false || !err.status || err.status >= 500);
                    if (canQueue) {
                        try {
                            await queueOfflineIntake(payload, restore);
                            return;
                        } catch (queueError) {
                            window.SalurApp.showToast(`Catatan belum tersimpan offline: ${queueError.message}`, 'error');
                            restore();
                            return;
                        }
                    }
                    window.SalurApp.showToast(err.message, 'error');
                    restore();
                }
            });

            syncOfflineButton.addEventListener('click', () => {
                syncOfflineIntakes().catch((error) => {
                    window.SalurApp.showToast(`Antrean offline gagal dibaca: ${error.message}`, 'error');
                });
            });
            window.addEventListener('online', () => {
                syncOfflineIntakes().catch((error) => {
                    window.SalurApp.showToast(`Sinkronisasi offline gagal: ${error.message}`, 'error');
                });
            });
            window.addEventListener('offline', () => {
                refreshOfflineStatus().catch((error) => {
                    window.SalurApp.showToast(`Status offline gagal diperbarui: ${error.message}`, 'error');
                });
            });
            refreshOfflineStatus().catch((error) => {
                networkStatus.textContent = 'Antrean offline tidak tersedia';
                queueStatus.textContent = error.message;
                syncOfflineButton.disabled = true;
                window.SalurApp.showToast(`Mode offline tidak tersedia: ${error.message}`, 'error');
            });
            if (navigator.onLine) {
                syncOfflineIntakes().catch((error) => {
                    window.SalurApp.showToast(`Sinkronisasi offline gagal: ${error.message}`, 'error');
                });
            }

            // Modal Catalog
            const modal = document.getElementById('catalog-modal');
            document.getElementById('btn-open-catalog-modal').addEventListener('click', () => modal.classList.remove('hidden'));
            document.querySelectorAll('[data-close-modal="catalog-modal"]').forEach((b) =>
                b.addEventListener('click', () => modal.classList.add('hidden'))
            );

            document.getElementById('catalog-create-form').addEventListener('submit', async (e) => {
                e.preventDefault();
                try {
                    await window.SalurApp.apiFetch('/api/catalog', {
                        method: 'POST',
                        body: JSON.stringify({
                            name: document.getElementById('cat-name').value.trim(),
                            category: document.getElementById('cat-category').value.trim(),
                            base_unit: document.getElementById('cat-unit').value.trim(),
                            default_est_price: document.getElementById('cat-price').value !== '' ? Number(document.getElementById('cat-price').value) : null,
                            aliases: document.getElementById('cat-aliases').value.trim() || null,
                        }),
                    });
                    window.SalurApp.showToast('Item baru berhasil ditambahkan ke katalog.', 'success');
                    window.location.reload();
                } catch (err) {
                    window.SalurApp.showToast(err.message, 'error');
                }
            });
        })();
    </script>
@endpush
    @endif
