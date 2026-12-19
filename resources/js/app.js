const csrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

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

window.SalurApp = {
    apiFetch,
    showToast,
    formatRupiah,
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

    // Reset Demo button
    const resetButtons = document.querySelectorAll('[data-reset-demo]');
    resetButtons.forEach((btn) => {
        btn.addEventListener('click', async () => {
            const confirmed = window.confirm(
                'Reset seluruh data simulasi sesi ini ke kondisi awal demo PADECO 2026? Perubahan di sesi Anda akan hilang.'
            );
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

    // Mobile drawer toggle
    const drawerBtn = document.getElementById('mobile-menu-toggle');
    const drawer = document.getElementById('mobile-nav-drawer');
    const drawerClose = document.getElementById('mobile-menu-close');
    const backdrop = document.getElementById('mobile-drawer-backdrop');

    const closeDrawer = () => {
        if (!drawer || !backdrop) return;
        drawer.classList.add('hidden');
        backdrop.classList.add('hidden');
        drawerBtn?.setAttribute('aria-expanded', 'false');
    };

    const openDrawer = () => {
        if (!drawer || !backdrop) return;
        drawer.classList.remove('hidden');
        backdrop.classList.remove('hidden');
        drawerBtn?.setAttribute('aria-expanded', 'true');
        drawerClose?.focus();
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

    // Copy buttons (e.g. SHA-256 hash)
    document.querySelectorAll('[data-copy-text]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const text = btn.getAttribute('data-copy-text') || '';
            try {
                await navigator.clipboard.writeText(text);
                showToast('Teks berhasil disalin ke clipboard.', 'success');
            } catch {
                showToast('Tidak dapat menyalin otomatis. Silakan salin manual.', 'warning');
            }
        });
    });
});
