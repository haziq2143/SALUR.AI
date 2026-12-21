import QRCode from 'qrcode';

const csrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

const OFFLINE_DB_NAME = 'salur-offline';
const OFFLINE_DB_VERSION = 1;
const INTAKE_OUTBOX_STORE = 'intake-outbox';

function openOfflineDatabase() {
    return new Promise((resolve, reject) => {
        if (!window.indexedDB) {
            reject(new Error('Penyimpanan offline tidak tersedia di browser ini.'));
            return;
        }

        const request = window.indexedDB.open(OFFLINE_DB_NAME, OFFLINE_DB_VERSION);
        request.onupgradeneeded = () => {
            const database = request.result;
            if (!database.objectStoreNames.contains(INTAKE_OUTBOX_STORE)) {
                database.createObjectStore(INTAKE_OUTBOX_STORE, { keyPath: 'request_id' });
            }
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error || new Error('Gagal membuka penyimpanan offline.'));
    });
}

function withIntakeOutbox(mode, operation) {
    return openOfflineDatabase().then((database) => new Promise((resolve, reject) => {
        const transaction = database.transaction(INTAKE_OUTBOX_STORE, mode);
        const request = operation(transaction.objectStore(INTAKE_OUTBOX_STORE));
        let result;

        if (request) {
            request.onsuccess = () => {
                result = request.result;
            };
            request.onerror = () => {
                database.close();
                reject(request.error || new Error('Gagal mengakses antrean offline.'));
            };
        }

        transaction.oncomplete = () => {
            database.close();
            resolve(result);
        };
        transaction.onerror = () => {
            database.close();
            reject(transaction.error || new Error('Perubahan antrean offline gagal.'));
        };
        transaction.onabort = () => {
            database.close();
            reject(transaction.error || new Error('Transaksi antrean offline dibatalkan.'));
        };
    }));
}

function createRequestId() {
    if (window.crypto?.randomUUID) return window.crypto.randomUUID();
    if (!window.crypto?.getRandomValues) {
        throw new Error('Browser ini tidak mendukung pembuatan ID permintaan yang aman.');
    }

    const bytes = window.crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');

    return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}

function enqueueOfflineIntake(campaignSessionId, payload) {
    const record = {
        request_id: payload.request_id,
        campaign_session_id: campaignSessionId,
        payload,
        queued_at: new Date().toISOString(),
    };

    return withIntakeOutbox('readwrite', (store) => store.put(record)).then(() => record);
}

function getOfflineIntakes() {
    return withIntakeOutbox('readonly', (store) => store.getAll());
}

function removeOfflineIntake(requestId) {
    return withIntakeOutbox('readwrite', (store) => store.delete(requestId));
}

async function apiFetch(url, options = {}) {
    const method = (options.method || 'GET').toUpperCase();
    const headers = {
        Accept: 'application/json',
        'X-CSRF-TOKEN': csrfToken(),
        ...(options.body ? { 'Content-Type': 'application/json' } : {}),
        ...(options.headers || {}),
    };

    const res = await fetch(url, {
        credentials: 'same-origin',
        ...options,
        method,
        headers,
    });

    const contentType = res.headers.get('content-type') || '';
    const payload = contentType.includes('application/json') ? await res.json() : await res.text();

    if (!res.ok) {
        const message =
            (payload && typeof payload === 'object' && (payload.error || payload.message)) ||
            (typeof payload === 'string' && payload.length < 300 ? payload : `Permintaan gagal (HTTP ${res.status}).`);
        const err = new Error(message);
        err.status = res.status;
        err.payload = payload;
        throw err;
    }

    return payload;
}

function showToast(message, type = 'info') {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const palette = {
        success: 'bg-[#ECFDF5] border-[#6EE7B7] text-[#047857]',
        error: 'bg-[#FEF2F2] border-[#FCA5A5] text-[#B91C1C]',
        warning: 'bg-[#FFFBEB] border-[#FCD34D] text-[#B45309]',
        info: 'bg-[#FFFFFF] border-[#C9D2CF] text-[#111816]',
    };

    const el = document.createElement('div');
    el.setAttribute('role', type === 'error' ? 'alert' : 'status');
    el.className = `pointer-events-auto border rounded-[10px] px-4 py-3 text-sm font-medium shadow-sm flex items-start justify-between gap-3 max-w-md ${palette[type] || palette.info}`;
    el.innerHTML = `<span></span><button type="button" aria-label="Tutup notifikasi" class="text-current opacity-70 hover:opacity-100 shrink-0 font-bold leading-none px-1">&times;</button>`;
    el.querySelector('span').textContent = message;
    el.querySelector('button').addEventListener('click', () => el.remove());

    container.appendChild(el);
    window.setTimeout(() => {
        if (el.isConnected) el.remove();
    }, type === 'error' ? 7000 : 4200);
}

function formatRupiah(amount) {
    const n = Number(amount || 0);
    return 'Rp ' + Math.round(n).toLocaleString('id-ID');
}

function confirmDialog({
    title = 'Konfirmasi Tindakan',
    message = 'Apakah Anda yakin ingin melanjutkan?',
    confirmText = 'Lanjutkan',
    cancelText = 'Batal',
    variant = 'primary',
    showInput = false,
    inputLabel = 'Alasan / Catatan',
    inputPlaceholder = 'Tulis alasan singkat...',
    inputDefault = '',
} = {}) {
    return new Promise((resolve) => {
        const modal = document.getElementById('salur-confirm-modal');
        if (!modal) {
            resolve({ confirmed: window.confirm(message), value: inputDefault });
            return;
        }

        const titleEl = document.getElementById('scm-title');
        const msgEl = document.getElementById('scm-message');
        const inputWrap = document.getElementById('scm-input-wrap');
        const inputLabelEl = document.getElementById('scm-input-label');
        const inputEl = document.getElementById('scm-input');
        const okBtn = document.getElementById('scm-confirm-btn');
        const cancelBtn = document.getElementById('scm-cancel-btn');
        const closeBtn = document.getElementById('scm-close-btn');

        titleEl.textContent = title;
        msgEl.textContent = message;
        okBtn.textContent = confirmText;
        cancelBtn.textContent = cancelText;

        okBtn.className = variant === 'danger'
            ? 'inline-flex items-center justify-center rounded-[6px] px-4 py-2 text-xs font-semibold text-white bg-[#B91C1C] hover:bg-[#991B1B] min-h-[38px]'
            : (variant === 'hitl' ? 'btn-hitl text-xs min-h-[38px]' : 'btn-primary text-xs min-h-[38px]');

        if (showInput) {
            inputWrap.classList.remove('hidden');
            inputLabelEl.textContent = inputLabel;
            inputEl.placeholder = inputPlaceholder;
            inputEl.value = inputDefault;
        } else {
            inputWrap.classList.add('hidden');
            inputEl.value = '';
        }

        const cleanup = (result) => {
            modal.classList.add('hidden');
            okBtn.removeEventListener('click', onOk);
            cancelBtn.removeEventListener('click', onCancel);
            closeBtn.removeEventListener('click', onCancel);
            document.removeEventListener('keydown', onKey);
            resolve(result);
        };

        const onOk = () => cleanup({ confirmed: true, value: inputEl.value.trim() });
        const onCancel = () => cleanup({ confirmed: false, value: null });
        const onKey = (e) => {
            if (e.key === 'Escape') onCancel();
        };

        okBtn.addEventListener('click', onOk);
        cancelBtn.addEventListener('click', onCancel);
        closeBtn.addEventListener('click', onCancel);
        document.addEventListener('keydown', onKey);

        modal.classList.remove('hidden');
        window.setTimeout(() => (showInput ? inputEl.focus() : okBtn.focus()), 20);
    });
}

function setButtonProgress(btn, label = 'Memproses...') {
    if (!btn) return () => {};
    const prevHtml = btn.innerHTML;
    const prevDisabled = btn.disabled;
    btn.disabled = true;
    btn.classList.add('btn-progress-active');
    btn.innerHTML = `<span class="relative z-[2]">${label}</span>`;

    return () => {
        btn.classList.remove('btn-progress-active');
        btn.innerHTML = prevHtml;
        btn.disabled = prevDisabled;
    };
}

function setButtonSuccess(btn, label = 'Selesai', resetAfterMs = 0) {
    if (!btn) return;
    const prevHtml = btn.innerHTML;
    const prevDisabled = btn.disabled;
    btn.classList.remove('btn-progress-active');
    btn.classList.add('btn-success-state');
    btn.disabled = true;
    btn.innerHTML = `<svg class="salur-check-pop w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg><span>${label}</span>`;

    if (resetAfterMs > 0) {
        window.setTimeout(() => {
            btn.classList.remove('btn-success-state');
            btn.innerHTML = prevHtml;
            btn.disabled = prevDisabled;
        }, resetAfterMs);
    }
}

window.SalurApp = {
    apiFetch,
    showToast,
    formatRupiah,
    confirmDialog,
    setButtonProgress,
    setButtonSuccess,
    createRequestId,
    enqueueOfflineIntake,
    getOfflineIntakes,
    removeOfflineIntake,
    renderQrCode: (canvas, value) => QRCode.toCanvas(canvas, value, {
        width: 240,
        margin: 2,
        errorCorrectionLevel: 'M',
    }),
};

document.addEventListener('DOMContentLoaded', () => {
    // Role Switcher
    const roleSelect = document.getElementById('salur-role-switcher');
    if (roleSelect) {
        roleSelect.addEventListener('change', async (e) => {
            const role = e.target.value;
            roleSelect.disabled = true;
            try {
                await apiFetch('/api/demo/role', {
                    method: 'POST',
                    body: JSON.stringify({ role }),
                });
                showToast(`Peran demo diganti ke ${role}. Memuat ulang tampilan.`, 'success');
                window.location.reload();
            } catch (err) {
                showToast(err.message, 'error');
                roleSelect.disabled = false;
            }
        });
    }

    // Reset Demo button (uses custom confirm dialog)
    const resetButtons = document.querySelectorAll('[data-reset-demo]');
    resetButtons.forEach((btn) => {
        btn.addEventListener('click', async () => {
            const { confirmed } = await confirmDialog({
                title: 'Reset Data Demo?',
                message: 'Seluruh data simulasi pada sesi browser ini akan dikembalikan ke kondisi awal PADECO 2026 (termasuk titik posko Kota Cilegon dan saldo Rp 2.000.000).',
                confirmText: 'Ya, Reset Sekarang',
                variant: 'danger',
            });
            if (!confirmed) return;

            btn.disabled = true;
            try {
                await apiFetch('/api/demo/reset', { method: 'POST' });
                showToast('Data demo berhasil dikembalikan ke kondisi awal.', 'success');
                window.location.reload();
            } catch (err) {
                showToast(err.message, 'error');
                btn.disabled = false;
            }
        });
    });

    // Desktop Icon Rail Sidebar Toggle (default: slim 68px rail, expands smoothly to 248px)
    const railToggle = document.getElementById('sidebar-rail-toggle');
    if (railToggle) {
        const syncRailAria = () => {
            const expanded = document.documentElement.getAttribute('data-sidebar-expanded') === 'true';
            railToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            railToggle.setAttribute('aria-label', expanded ? 'Perkecil navigasi samping ke mode ikon' : 'Lebarkan navigasi samping');
        };
        syncRailAria();

        railToggle.addEventListener('click', () => {
            const isExpanded = document.documentElement.getAttribute('data-sidebar-expanded') === 'true';
            if (isExpanded) {
                document.documentElement.removeAttribute('data-sidebar-expanded');
                try { window.localStorage.setItem('salur_sidebar_expanded', '0'); } catch {}
            } else {
                document.documentElement.setAttribute('data-sidebar-expanded', 'true');
                try { window.localStorage.setItem('salur_sidebar_expanded', '1'); } catch {}
            }
            syncRailAria();
            window.setTimeout(() => {
                window.dispatchEvent(new CustomEvent('salur:sidebar-toggled'));
            }, 300);
        });
    }

    // Mobile Bottom Nav: liquid glass capsule, transform-only motion
    const mobNav = document.getElementById('mobile-expand-nav');
    const glassPill = document.getElementById('mobile-glass-pill');

    if (mobNav && glassPill) {
        const allTabs = Array.from(mobNav.querySelectorAll('.salur-mob-tab[data-tab-id]'));
        const linkTabs = allTabs.filter((el) => el.tagName === 'A');
        const activeTab = allTabs.find((tab) => tab.classList.contains('is-active')) ?? linkTabs[0] ?? null;

        const positionGlass = (targetTab, animate = true) => {
            if (!targetTab) return;
            const navRect = mobNav.getBoundingClientRect();
            const tabRect = targetTab.getBoundingClientRect();
            if (navRect.width === 0 || tabRect.width === 0) return;

            glassPill.classList.toggle('is-instant', !animate);
            glassPill.style.width = `${tabRect.width}px`;
            glassPill.style.transform = `translate3d(${tabRect.left - navRect.left - mobNav.clientLeft}px, 0, 0)`;
            glassPill.classList.add('is-ready');
            mobNav.classList.add('has-glass-pill');

            if (!animate) {
                glassPill.getBoundingClientRect();
                glassPill.classList.remove('is-instant');
            }
        };

        const setVisualActive = (targetTab, animate = true) => {
            allTabs.forEach((tab) => tab.classList.toggle('is-active', tab === targetTab));
            positionGlass(targetTab, animate);
        };

        positionGlass(activeTab, false);

        // Move immediately on tap; the next page load places the capsule without replaying.
        linkTabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                if (!tab.classList.contains('is-active')) setVisualActive(tab);
            });
        });

        const realignGlass = () => {
            const current = allTabs.find((tab) => tab.classList.contains('is-active')) ?? activeTab;
            if (current) positionGlass(current, false);
        };

        window.addEventListener('resize', realignGlass);
        if ('ResizeObserver' in window) {
            new ResizeObserver(realignGlass).observe(mobNav);
        }
    }

    // Mobile drawer smooth slide toggle
    const drawerBtn = document.getElementById('mobile-menu-toggle');
    const drawer = document.getElementById('mobile-nav-drawer');
    const drawerClose = document.getElementById('mobile-menu-close');
    const backdrop = document.getElementById('mobile-drawer-backdrop');
    let drawerHideTimer = null;

    const closeDrawer = () => {
        if (!drawer || !backdrop) return;
        const wasOpen = !drawer.classList.contains('hidden');
        drawer.classList.remove('is-open');
        backdrop.classList.remove('is-open');
        drawer.setAttribute('aria-hidden', 'true');
        drawerBtn?.setAttribute('aria-expanded', 'false');
        if (wasOpen && drawer.contains(document.activeElement)) {
            drawerBtn?.focus({ preventScroll: true });
        }
        window.clearTimeout(drawerHideTimer);
        drawerHideTimer = window.setTimeout(() => {
            drawer.classList.add('hidden');
            backdrop.classList.add('hidden');
        }, 230);
    };

    const openDrawer = () => {
        if (!drawer || !backdrop) return;
        window.clearTimeout(drawerHideTimer);
        drawer.classList.remove('hidden');
        backdrop.classList.remove('hidden');
        drawer.setAttribute('aria-hidden', 'false');
        drawerBtn?.setAttribute('aria-expanded', 'true');
        window.requestAnimationFrame(() => {
            drawer.classList.add('is-open');
            backdrop.classList.add('is-open');
        });
        window.setTimeout(() => drawerClose?.focus(), 40);
    };

    drawerBtn?.addEventListener('click', openDrawer);
    drawerClose?.addEventListener('click', closeDrawer);
    backdrop?.addEventListener('click', closeDrawer);

    // Close modals & drawer on Escape
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeDrawer();
            document.querySelectorAll('[data-modal]').forEach((m) => {
                if (!m.classList.contains('hidden')) {
                    m.classList.add('hidden');
                }
            });
        }
    });

    // Global tactile ripple on action buttons (respects prefers-reduced-motion)
    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!prefersReducedMotion) {
        document.addEventListener('pointerdown', (e) => {
            const btn = e.target.closest('.btn-primary, .btn-hitl, .btn-secondary, .btn-danger-outline');
            if (!btn || btn.disabled) return;
            const rect = btn.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height) * 1.9;
            const ripple = document.createElement('span');
            ripple.className = 'salur-ripple';
            ripple.style.width = `${size}px`;
            ripple.style.height = `${size}px`;
            ripple.style.left = `${e.clientX - rect.left - size / 2}px`;
            ripple.style.top = `${e.clientY - rect.top - size / 2}px`;
            btn.appendChild(ripple);
            window.setTimeout(() => ripple.remove(), 560);
        });
    }

    // Copy buttons (e.g. SHA-256 hash) with Success Transition
    document.querySelectorAll('[data-copy-text]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const text = btn.getAttribute('data-copy-text') || '';
            try {
                await navigator.clipboard.writeText(text);
                setButtonSuccess(btn, 'Tersalin', 1800);
                showToast('Teks berhasil disalin ke clipboard.', 'success');
            } catch {
                showToast('Tidak dapat menyalin otomatis. Silakan salin manual.', 'warning');
            }
        });
    });
});
