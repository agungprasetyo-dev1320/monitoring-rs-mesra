/**
 * Kebersihan RS Mesra — SPA Frontend
 * Tiga tema berbeda: petugas (teal), supervisor (biru), manajemen (ungu)
 */

/* =====================================================
   HELPERS
   ===================================================== */
const BASE_URL = document.querySelector('meta[name="base-url"]')?.content ?? '';
const API = `${BASE_URL}/api`;

/** Ambil token dari localStorage */
const getToken = () => localStorage.getItem('rsm_token');
/** Ambil user dari localStorage */
const getUser  = () => JSON.parse(localStorage.getItem('rsm_user') ?? 'null');

/** Panggil API dengan auth header */
async function apiFetch(path, options = {}) {
    const token = getToken();
    const res = await fetch(`${API}${path}`, {
        ...options,
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            ...(token ? { Authorization: `Bearer ${token}` } : {}),
            ...(options.headers ?? {}),
        },
        body: options.body ? JSON.stringify(options.body) : undefined,
    });

    // Jika tidak ada content, return null
    if (res.status === 204) return null;

    const data = await res.json().catch(() => ({}));

    if (!res.ok) {
        const err = new Error(data.message ?? 'Terjadi kesalahan.');
        err.status  = res.status;
        err.data    = data;
        throw err;
    }

    return data;
}

/** Tampilkan toast notifikasi */
function showToast(message, type = 'info') {
    const container = document.getElementById('toast-container');
    const icons = {
        success: '<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>',
        error:   '<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>',
        info:    '<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
    };

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `${icons[type] ?? icons.info}<span>${message}</span>`;
    container.appendChild(toast);

    setTimeout(() => {
        toast.style.animation = 'slideIn 0.3s ease reverse';
        setTimeout(() => toast.remove(), 300);
    }, 3500);
}

/** Format tanggal Indonesia */
function formatTanggal(dateStr) {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: '2-digit', month: 'short', year: 'numeric',
    });
}

/** Format waktu Indonesia */
function formatWaktu(dateStr) {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleTimeString('id-ID', {
        hour: '2-digit', minute: '2-digit',
    });
}

/** Inisial nama untuk avatar */
function getInisial(nama) {
    if (!nama) return '?';
    return nama.split(' ').slice(0, 2).map(w => w[0]).join('').toUpperCase();
}

/** Status pill HTML */
function statusPill(status, mapping) {
    const cfg = mapping[status] ?? { label: status, cls: 'bg-gray-100 text-gray-600' };
    return `<span class="status-pill ${cfg.cls}">${cfg.label}</span>`;
}

/** Skeleton row */
function skeletonRows(cols, rows = 5) {
    return Array.from({ length: rows }, () =>
        `<tr>${Array.from({ length: cols }, () =>
            `<td class="px-4 py-3"><div class="skeleton h-4 w-full"></div></td>`
        ).join('')}</tr>`
    ).join('');
}

/* =====================================================
   MODAL
   ===================================================== */
function openModal(title, bodyHtml) {
    document.getElementById('modal-title').textContent = title;
    document.getElementById('modal-body').innerHTML = bodyHtml;
    const backdrop = document.getElementById('modal-backdrop');
    backdrop.classList.remove('hidden');
    backdrop.classList.add('flex');
}

function closeModal() {
    const backdrop = document.getElementById('modal-backdrop');
    backdrop.classList.add('hidden');
    backdrop.classList.remove('flex');
}

document.getElementById('modal-close').addEventListener('click', closeModal);
document.getElementById('modal-backdrop').addEventListener('click', (e) => {
    if (e.target === e.currentTarget) closeModal();
});

/* =====================================================
   SIDEBAR TOGGLE (mobile)
   ===================================================== */
document.getElementById('sidebar-toggle').addEventListener('click', () => {
    const sidebar  = document.getElementById('sidebar');
    const overlay  = document.getElementById('sidebar-overlay');
    sidebar.classList.toggle('-translate-x-full');
    overlay.classList.toggle('hidden');
});

document.getElementById('sidebar-overlay').addEventListener('click', () => {
    document.getElementById('sidebar').classList.add('-translate-x-full');
    document.getElementById('sidebar-overlay').classList.add('hidden');
});

/* =====================================================
   LOGIN
   ===================================================== */
function showLoginPage() {
    document.getElementById('page-login').classList.remove('hidden');
    document.getElementById('app-shell').classList.add('hidden');
}

function showAppShell() {
    document.getElementById('page-login').classList.add('hidden');
    document.getElementById('app-shell').classList.remove('hidden');
}

// Toggle password visibility
document.getElementById('toggle-password').addEventListener('click', () => {
    const input = document.getElementById('login-password');
    input.type = input.type === 'password' ? 'text' : 'password';
});

document.getElementById('login-form').addEventListener('submit', async (e) => {
    e.preventDefault();

    const email    = document.getElementById('login-email').value.trim();
    const password = document.getElementById('login-password').value;
    const errorEl  = document.getElementById('login-error');
    const errorTxt = document.getElementById('login-error-text');
    const btn      = document.getElementById('login-btn');
    const spinner  = document.getElementById('login-spinner');
    const btnText  = document.getElementById('login-btn-text');

    // Reset error
    errorEl.classList.add('hidden');

    if (!email || !password) {
        errorTxt.textContent = 'Email dan password wajib diisi.';
        errorEl.classList.remove('hidden');
        return;
    }

    btn.disabled = true;
    spinner.classList.remove('hidden');
    btnText.textContent = 'Memproses…';

    try {
        const data = await apiFetch('/login', {
            method: 'POST',
            body: { email, password },
        });

        localStorage.setItem('rsm_token', data.token);
        localStorage.setItem('rsm_user', JSON.stringify(data.user));

        initApp(data.user);
    } catch (err) {
        errorTxt.textContent = err.message;
        errorEl.classList.remove('hidden');
    } finally {
        btn.disabled = false;
        spinner.classList.add('hidden');
        btnText.textContent = 'Masuk';
    }
});

/* =====================================================
   LOGOUT
   ===================================================== */
document.getElementById('logout-btn').addEventListener('click', async () => {
    try {
        await apiFetch('/logout', { method: 'POST' });
    } catch (_) {}

    localStorage.removeItem('rsm_token');
    localStorage.removeItem('rsm_user');

    // Reset theme
    document.body.className = 'bg-gray-50 antialiased';

    showLoginPage();
    showToast('Berhasil keluar.', 'info');
});

/* =====================================================
   INISIALISASI APLIKASI
   ===================================================== */
function initApp(user) {
    const peran = user.peran; // 'petugas' | 'supervisor' | 'manajemen'

    // Terapkan tema pada body
    document.body.className = `bg-gray-50 antialiased theme-${peran}`;

    // Isi info user di sidebar
    document.getElementById('user-name').textContent = user.nama_lengkap;
    document.getElementById('user-email').textContent = user.email;
    document.getElementById('user-avatar').textContent = getInisial(user.nama_lengkap);

    // Role label & badge
    const roleLabels = { petugas: 'Petugas Kebersihan', supervisor: 'Supervisor', manajemen: 'Manajemen' };
    const roleLabel = roleLabels[peran] ?? peran;
    document.getElementById('sidebar-role-label').textContent = roleLabel;

    const badge = document.getElementById('topbar-role-badge');
    badge.textContent = roleLabel;
    badge.className = `hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium badge-role`;
    badge.classList.remove('hidden');

    // Render nav sesuai peran
    renderNav(peran);

    showAppShell();

    // Navigasi ke halaman default
    if (peran === 'petugas') {
        navigateTo('tugas-saya');
    } else if (peran === 'supervisor') {
        navigateTo('dashboard');
    } else if (peran === 'manajemen') {
        navigateTo('rekap-ringkasan');
    }
}

/* =====================================================
   NAVIGASI
   ===================================================== */
let currentPage = null;

const navConfigs = {
    petugas: [
        {
            id: 'tugas-saya',
            label: 'Tugas Saya',
            icon: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>`,
        },
        {
            id: 'laporan-saya',
            label: 'Laporan Saya',
            icon: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>`,
        },
        {
            id: 'area-kotor-saya',
            label: 'Laporan Area Kotor',
            icon: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>`,
        },
    ],
    supervisor: [
        {
            id: 'dashboard',
            label: 'Dashboard',
            icon: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v5a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v2a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10-3a1 1 0 011-1h4a1 1 0 011 1v7a1 1 0 01-1 1h-4a1 1 0 01-1-1v-7z"/></svg>`,
        },
        {
            id: 'penugasan',
            label: 'Penugasan',
            icon: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>`,
        },
        {
            id: 'verifikasi',
            label: 'Verifikasi Laporan',
            icon: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`,
        },
        {
            id: 'area-kotor',
            label: 'Area Kotor',
            icon: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>`,
        },
        {
            id: 'kelola-area',
            label: 'Kelola Area',
            icon: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>`,
        },
        {
            id: 'kelola-petugas',
            label: 'Kelola Petugas',
            icon: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>`,
        },
    ],
    manajemen: [
        {
            id: 'rekap-ringkasan',
            label: 'Ringkasan',
            icon: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>`,
        },
        {
            id: 'rekap-per-area',
            label: 'Per Area',
            icon: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>`,
        },
        {
            id: 'rekap-riwayat',
            label: 'Riwayat Pekerjaan',
            icon: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`,
        },
    ],
};

function renderNav(peran) {
    const nav = document.getElementById('sidebar-nav');
    const items = navConfigs[peran] ?? [];

    nav.innerHTML = items.map(item => `
        <a class="nav-item" data-page="${item.id}" href="#${item.id}">
            ${item.icon}
            <span>${item.label}</span>
        </a>
    `).join('');

    nav.querySelectorAll('.nav-item').forEach(el => {
        el.addEventListener('click', (e) => {
            e.preventDefault();
            navigateTo(el.dataset.page);

            // Tutup sidebar di mobile
            document.getElementById('sidebar').classList.add('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.add('hidden');
        });
    });
}

function setActiveNav(pageId) {
    document.querySelectorAll('#sidebar-nav .nav-item').forEach(el => {
        el.classList.toggle('active', el.dataset.page === pageId);
    });
}

function setPageTitle(title) {
    document.getElementById('page-title').textContent = title;
}

async function navigateTo(pageId) {
    if (currentPage === pageId) return;
    currentPage = pageId;

    setActiveNav(pageId);

    const user = getUser();
    if (!user) return;

    const handlers = {
        // ---- PETUGAS ----
        'tugas-saya':       pageTugasSaya,
        'laporan-saya':     pageLaporanSaya,
        'area-kotor-saya':  pageAreaKotorSaya,
        // ---- SUPERVISOR ----
        'dashboard':        pageDashboard,
        'penugasan':        pagePenugasan,
        'verifikasi':       pageVerifikasi,
        'area-kotor':       pageAreaKotor,
        'kelola-area':      pageKelolaArea,
        'kelola-petugas':   pageKelolaPetugas,
        // ---- MANAJEMEN ----
        'rekap-ringkasan':  pageRekapRingkasan,
        'rekap-per-area':   pageRekapPerArea,
        'rekap-riwayat':    pageRekapRiwayat,
    };

    const handler = handlers[pageId];
    if (handler) {
        await handler();
    }
}

/* =====================================================
   ██████╗ ███████╗████████╗██╗   ██╗ ██████╗  █████╗ ███████╗
   ██╔══██╗██╔════╝╚══██╔══╝██║   ██║██╔════╝ ██╔══██╗██╔════╝
   ██████╔╝█████╗     ██║   ██║   ██║██║  ███╗███████║███████╗
   ██╔═══╝ ██╔══╝     ██║   ██║   ██║██║   ██║██╔══██║╚════██║
   ██║     ███████╗   ██║   ╚██████╔╝╚██████╔╝██║  ██║███████║
   ╚═╝     ╚══════╝   ╚═╝    ╚═════╝  ╚═════╝ ╚═╝  ╚═╝╚══════╝
   ===================================================== */

/** ---- Tugas Saya (Petugas) ---- */
async function pageTugasSaya() {
    setPageTitle('Tugas Saya');

    const content = document.getElementById('main-content');
    content.innerHTML = `
        <div class="section-card">
            <div class="section-card-header">
                <h2 class="section-card-title">Daftar Penugasan</h2>
                <span class="text-sm text-gray-500">Semua penugasan Anda</span>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Area</th>
                            <th>Tanggal</th>
                            <th>Jam Rencana</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tugas-tbody">${skeletonRows(5)}</tbody>
                </table>
            </div>
        </div>
    `;

    const statusMap = {
        dijadwalkan: { label: 'Dijadwalkan', cls: 'status-pill-dijadwalkan' },
        dikerjakan:  { label: 'Dikerjakan',  cls: 'status-pill-dikerjakan'  },
        selesai:     { label: 'Selesai',      cls: 'status-pill-selesai'     },
    };

    try {
        const data = await apiFetch('/penugasan/saya');
        const rows = data.data;
        const tbody = document.getElementById('tugas-tbody');

        if (!rows.length) {
            tbody.innerHTML = `<tr><td colspan="5"><div class="empty-state"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg><p>Belum ada penugasan</p></div></td></tr>`;
            return;
        }

        tbody.innerHTML = rows.map(r => `
            <tr>
                <td>
                    <div class="font-medium text-gray-800">${r.area?.nama_area ?? '-'}</div>
                    <div class="text-xs text-gray-400">${r.area?.kode_area ?? ''}</div>
                </td>
                <td>${formatTanggal(r.tanggal_tugas)}</td>
                <td class="text-sm text-gray-600">${r.jam_mulai_rencana?.slice(0,5) ?? '-'} – ${r.jam_selesai_rencana?.slice(0,5) ?? '-'}</td>
                <td>${statusPill(r.status_penugasan, statusMap)}</td>
                <td>
                    <button onclick="detailPenugasan(${r.id})"
                        class="btn btn-sm btn-secondary">Detail</button>
                </td>
            </tr>
        `).join('');
    } catch (err) {
        showToast(err.message, 'error');
    }
}

window.detailPenugasan = async (id) => {
    openModal('Detail Penugasan', '<div class="skeleton h-32 w-full"></div>');
    try {
        const data = await apiFetch(`/penugasan/${id}`);
        const p = data.data;
        const statusMap = {
            dijadwalkan: { label: 'Dijadwalkan', cls: 'status-pill-dijadwalkan' },
            dikerjakan:  { label: 'Dikerjakan',  cls: 'status-pill-dikerjakan'  },
            selesai:     { label: 'Selesai',      cls: 'status-pill-selesai'     },
        };

        document.getElementById('modal-body').innerHTML = `
            <div class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-xs text-gray-500 mb-0.5">Area</p>
                        <p class="font-medium text-gray-800">${p.area?.nama_area ?? '-'}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 mb-0.5">Status</p>
                        ${statusPill(p.status_penugasan, statusMap)}
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 mb-0.5">Tanggal</p>
                        <p class="font-medium text-gray-800">${formatTanggal(p.tanggal_tugas)}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 mb-0.5">Jam Rencana</p>
                        <p class="font-medium text-gray-800">${p.jam_mulai_rencana?.slice(0,5)} – ${p.jam_selesai_rencana?.slice(0,5)}</p>
                    </div>
                </div>
                ${p.instruksi ? `
                <div>
                    <p class="text-xs text-gray-500 mb-0.5">Instruksi</p>
                    <p class="text-sm text-gray-700 bg-gray-50 rounded-lg p-3">${p.instruksi}</p>
                </div>` : ''}
                ${p.area?.lokasi ? `
                <div>
                    <p class="text-xs text-gray-500 mb-0.5">Lokasi</p>
                    <p class="text-sm text-gray-700">${p.area.lokasi}</p>
                </div>` : ''}
            </div>
        `;
    } catch (err) {
        document.getElementById('modal-body').innerHTML = `<p class="text-red-600 text-sm">${err.message}</p>`;
    }
};

/** ---- Laporan Saya (Petugas) ---- */
async function pageLaporanSaya() {
    setPageTitle('Laporan Pekerjaan');

    const content = document.getElementById('main-content');
    content.innerHTML = `
        <div class="section-card">
            <div class="section-card-header">
                <h2 class="section-card-title">Laporan Pekerjaan Saya</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead><tr>
                        <th>Waktu Lapor</th>
                        <th>Penugasan</th>
                        <th>Status</th>
                        <th>Catatan</th>
                    </tr></thead>
                    <tbody id="laporan-tbody">${skeletonRows(4)}</tbody>
                </table>
            </div>
        </div>
    `;

    const statusMap = {
        menunggu:  { label: 'Menunggu',   cls: 'bg-yellow-100 text-yellow-800' },
        disetujui: { label: 'Disetujui',  cls: 'bg-green-100 text-green-800'   },
        ditolak:   { label: 'Ditolak',    cls: 'bg-red-100 text-red-800'        },
    };

    try {
        const data = await apiFetch('/laporan-pekerjaan/saya');
        const rows = data.data;
        const tbody = document.getElementById('laporan-tbody');

        if (!rows.length) {
            tbody.innerHTML = `<tr><td colspan="4"><div class="empty-state"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg><p>Belum ada laporan</p></div></td></tr>`;
            return;
        }

        tbody.innerHTML = rows.map(r => `
            <tr>
                <td>
                    <div class="font-medium">${formatTanggal(r.waktu_lapor)}</div>
                    <div class="text-xs text-gray-400">${formatWaktu(r.waktu_lapor)}</div>
                </td>
                <td class="text-sm text-gray-600">ID #${r.id_penugasan ?? '-'}</td>
                <td>${statusPill(r.status_laporan, statusMap)}</td>
                <td class="text-sm text-gray-600 max-w-xs truncate">${r.catatan_pekerjaan ?? '-'}</td>
            </tr>
        `).join('');
    } catch (err) {
        showToast(err.message, 'error');
    }
}

/** ---- Laporan Area Kotor (Petugas) ---- */
async function pageAreaKotorSaya() {
    setPageTitle('Laporan Area Kotor');

    const content = document.getElementById('main-content');
    content.innerHTML = `
        <div class="flex justify-end mb-2">
            <button onclick="formLaporAreaKotor()" class="btn btn-primary">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Laporkan Area Kotor
            </button>
        </div>
        <div class="section-card">
            <div class="section-card-header">
                <h2 class="section-card-title">Area Kotor Yang Saya Laporkan</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead><tr>
                        <th>Waktu</th>
                        <th>Area</th>
                        <th>Deskripsi</th>
                        <th>Status</th>
                    </tr></thead>
                    <tbody id="akotor-tbody">${skeletonRows(4)}</tbody>
                </table>
            </div>
        </div>
    `;

    await loadAreaKotorSaya();
}

async function loadAreaKotorSaya() {
    const statusMap = {
        baru:      { label: 'Baru',      cls: 'bg-orange-100 text-orange-800' },
        diproses:  { label: 'Diproses',  cls: 'bg-blue-100 text-blue-800'     },
        selesai:   { label: 'Selesai',   cls: 'bg-green-100 text-green-800'   },
    };
    try {
        const data = await apiFetch('/laporan-area-kotor/saya');
        const rows = data.data;
        const tbody = document.getElementById('akotor-tbody');
        if (!tbody) return;

        if (!rows.length) {
            tbody.innerHTML = `<tr><td colspan="4"><div class="empty-state"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg><p>Belum ada laporan</p></div></td></tr>`;
            return;
        }

        tbody.innerHTML = rows.map(r => `
            <tr>
                <td>
                    <div class="font-medium">${formatTanggal(r.waktu_lapor)}</div>
                    <div class="text-xs text-gray-400">${formatWaktu(r.waktu_lapor)}</div>
                </td>
                <td class="font-medium text-gray-800">${r.area?.nama_area ?? '-'}</td>
                <td class="text-sm text-gray-600 max-w-xs truncate">${r.deskripsi ?? '-'}</td>
                <td>${statusPill(r.status_tindak_lanjut, statusMap)}</td>
            </tr>
        `).join('');
    } catch (err) {
        showToast(err.message, 'error');
    }
}

window.formLaporAreaKotor = async () => {
    // Load daftar area aktif
    let areaOptions = '<option value="">Memuat…</option>';
    try {
        const data = await apiFetch('/areas/list/aktif');
        areaOptions = data.data.map(a => `<option value="${a.id}">${a.nama_area}</option>`).join('');
    } catch (_) {}

    openModal('Laporkan Area Kotor', `
        <form id="form-akotor" class="space-y-4">
            <div>
                <label class="form-label">Area</label>
                <select id="fc-id-area" class="form-select" required>
                    <option value="">Pilih area...</option>
                    ${areaOptions}
                </select>
            </div>
            <div>
                <label class="form-label">Deskripsi Kondisi</label>
                <textarea id="fc-deskripsi" rows="3" class="form-input" placeholder="Jelaskan kondisi area..."></textarea>
            </div>
            <div class="flex gap-3 justify-end">
                <button type="button" onclick="closeModal()" class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-primary">Kirim Laporan</button>
            </div>
        </form>
    `);

    document.getElementById('form-akotor').addEventListener('submit', async (e) => {
        e.preventDefault();
        const id_area  = document.getElementById('fc-id-area').value;
        const deskripsi = document.getElementById('fc-deskripsi').value;
        if (!id_area) { showToast('Pilih area terlebih dahulu.', 'error'); return; }
        try {
            await apiFetch('/laporan-area-kotor', { method: 'POST', body: { id_area: Number(id_area), deskripsi } });
            closeModal();
            showToast('Laporan berhasil dikirim.', 'success');
            await loadAreaKotorSaya();
        } catch (err) {
            showToast(err.message, 'error');
        }
    });
};

/* =====================================================
   ███████╗██╗   ██╗██████╗ ███████╗██████╗ ██╗   ██╗██╗███████╗ ██████╗ ██████╗
   ██╔════╝██║   ██║██╔══██╗██╔════╝██╔══██╗██║   ██║██║██╔════╝██╔═══██╗██╔══██╗
   ███████╗██║   ██║██████╔╝█████╗  ██████╔╝██║   ██║██║███████╗██║   ██║██████╔╝
   ╚════██║██║   ██║██╔═══╝ ██╔══╝  ██╔══██╗╚██╗ ██╔╝██║╚════██║██║   ██║██╔══██╗
   ███████║╚██████╔╝██║     ███████╗██║  ██║ ╚████╔╝ ██║███████║╚██████╔╝██║  ██║
   ╚══════╝ ╚═════╝ ╚═╝     ╚══════╝╚═╝  ╚═╝  ╚═══╝  ╚═╝╚══════╝ ╚═════╝ ╚═╝  ╚═╝
   ===================================================== */

/** ---- Dashboard (Supervisor) ---- */
async function pageDashboard() {
    setPageTitle('Dashboard Hari Ini');

    const content = document.getElementById('main-content');
    content.innerHTML = `
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="stat-card-gradient stat-card-accent col-span-2 lg:col-span-1" id="sc-total">
                <div class="skeleton h-8 w-16 mb-1" style="background:rgba(255,255,255,0.3);"></div>
                <p class="text-sm text-white/75">Total Penugasan</p>
            </div>
            <div class="stat-card" id="sc-dijadwalkan">
                <div class="skeleton h-8 w-12 mb-1"></div>
                <p class="text-sm text-gray-500">Dijadwalkan</p>
            </div>
            <div class="stat-card" id="sc-dikerjakan">
                <div class="skeleton h-8 w-12 mb-1"></div>
                <p class="text-sm text-gray-500">Dikerjakan</p>
            </div>
            <div class="stat-card" id="sc-selesai">
                <div class="skeleton h-8 w-12 mb-1"></div>
                <p class="text-sm text-gray-500">Selesai</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mt-2">
            <div class="section-card">
                <div class="section-card-header">
                    <h2 class="section-card-title">Status Area Kotor</h2>
                </div>
                <div id="akotor-stats" class="p-5 space-y-3">
                    ${skeletonRows(1, 3)}
                </div>
            </div>
            <div class="section-card">
                <div class="section-card-header">
                    <h2 class="section-card-title">Verifikasi Menunggu</h2>
                    <a href="#verifikasi" onclick="navigateTo('verifikasi')" class="text-sm font-medium accent-color hover:underline">Lihat semua →</a>
                </div>
                <div id="verif-preview" class="p-5">
                    <div class="skeleton h-24 w-full rounded-xl"></div>
                </div>
            </div>
        </div>
    `;

    // Load data parallel
    try {
        const [tugasData, akotorData] = await Promise.all([
            apiFetch('/dashboard/penugasan-hari-ini'),
            apiFetch('/dashboard/laporan-area-kotor'),
        ]);

        const t = tugasData.data;
        const pct = t.total > 0 ? Math.round((t.selesai / t.total) * 100) : 0;

        document.getElementById('sc-total').innerHTML = `
            <p class="text-3xl font-bold text-white">${t.total}</p>
            <p class="text-sm text-white/75 mt-0.5">Total Penugasan</p>
            <div class="mt-3 bg-white/20 rounded-full h-1.5">
                <div class="bg-white rounded-full h-1.5" style="width:${pct}%"></div>
            </div>
            <p class="text-xs text-white/60 mt-1">${pct}% selesai</p>
        `;

        document.getElementById('sc-dijadwalkan').innerHTML = `
            <p class="text-2xl font-bold text-yellow-600">${t.dijadwalkan}</p>
            <p class="text-sm text-gray-500">Dijadwalkan</p>
        `;
        document.getElementById('sc-dikerjakan').innerHTML = `
            <p class="text-2xl font-bold text-blue-600">${t.dikerjakan}</p>
            <p class="text-sm text-gray-500">Dikerjakan</p>
        `;
        document.getElementById('sc-selesai').innerHTML = `
            <p class="text-2xl font-bold text-green-600">${t.selesai}</p>
            <p class="text-sm text-gray-500">Selesai</p>
        `;

        const a = akotorData.data;
        document.getElementById('akotor-stats').innerHTML = `
            <div class="flex items-center justify-between p-3 bg-orange-50 rounded-xl">
                <span class="text-sm font-medium text-orange-800">Baru</span>
                <span class="text-lg font-bold text-orange-700">${a.baru}</span>
            </div>
            <div class="flex items-center justify-between p-3 bg-blue-50 rounded-xl">
                <span class="text-sm font-medium text-blue-800">Diproses</span>
                <span class="text-lg font-bold text-blue-700">${a.diproses}</span>
            </div>
            <div class="flex items-center justify-between p-3 bg-green-50 rounded-xl">
                <span class="text-sm font-medium text-green-800">Selesai</span>
                <span class="text-lg font-bold text-green-700">${a.selesai}</span>
            </div>
        `;
    } catch (err) {
        showToast(err.message, 'error');
    }

    // Preview verifikasi menunggu
    try {
        const data = await apiFetch('/verifikasi');
        const rows = (data.data ?? []).slice(0, 3);
        const el = document.getElementById('verif-preview');
        if (!rows.length) {
            el.innerHTML = `<div class="empty-state py-8"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg><p>Tidak ada yang menunggu</p></div>`;
        } else {
            el.innerHTML = rows.map(r => `
                <div class="flex items-center justify-between py-2.5 border-b border-gray-50 last:border-0">
                    <div>
                        <p class="text-sm font-medium text-gray-800">${r.petugas?.nama_lengkap ?? '-'}</p>
                        <p class="text-xs text-gray-400">${formatTanggal(r.waktu_lapor)}</p>
                    </div>
                    <button onclick="aksiVerifikasi(${r.id})" class="btn btn-sm btn-primary">Verifikasi</button>
                </div>
            `).join('');
        }
    } catch (_) {}
}

/** ---- Penugasan (Supervisor) ---- */
async function pagePenugasan() {
    setPageTitle('Kelola Penugasan');

    const content = document.getElementById('main-content');
    content.innerHTML = `
        <div class="flex flex-wrap items-center gap-3 mb-2">
            <input type="date" id="filter-tanggal" class="form-input" style="width:auto"
                value="${new Date().toISOString().slice(0,10)}">
            <select id="filter-status" class="form-select" style="width:auto">
                <option value="">Semua Status</option>
                <option value="dijadwalkan">Dijadwalkan</option>
                <option value="dikerjakan">Dikerjakan</option>
                <option value="selesai">Selesai</option>
            </select>
            <button onclick="loadPenugasanSupervisor()" class="btn btn-secondary">Filter</button>
            <button onclick="formTambahPenugasan()" class="btn btn-primary ml-auto">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Penugasan
            </button>
        </div>
        <div class="section-card">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead><tr>
                        <th>Petugas</th>
                        <th>Area</th>
                        <th>Tanggal</th>
                        <th>Jam</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr></thead>
                    <tbody id="penugasan-tbody">${skeletonRows(6)}</tbody>
                </table>
            </div>
        </div>
    `;

    document.getElementById('filter-tanggal').addEventListener('change', loadPenugasanSupervisor);
    document.getElementById('filter-status').addEventListener('change', loadPenugasanSupervisor);
    await loadPenugasanSupervisor();
}

async function loadPenugasanSupervisor() {
    const tanggal = document.getElementById('filter-tanggal')?.value ?? '';
    const status  = document.getElementById('filter-status')?.value  ?? '';
    const params  = new URLSearchParams();
    if (tanggal) params.set('tanggal', tanggal);
    if (status)  params.set('status',  status);

    const statusMap = {
        dijadwalkan: { label: 'Dijadwalkan', cls: 'status-pill-dijadwalkan' },
        dikerjakan:  { label: 'Dikerjakan',  cls: 'status-pill-dikerjakan'  },
        selesai:     { label: 'Selesai',      cls: 'status-pill-selesai'     },
    };

    const tbody = document.getElementById('penugasan-tbody');
    if (!tbody) return;
    tbody.innerHTML = skeletonRows(6);

    try {
        const data = await apiFetch(`/penugasan?${params}`);
        const rows = data.data;

        if (!rows.length) {
            tbody.innerHTML = `<tr><td colspan="6"><div class="empty-state"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg><p>Tidak ada penugasan</p></div></td></tr>`;
            return;
        }

        tbody.innerHTML = rows.map(r => `
            <tr>
                <td class="font-medium text-gray-800">${r.petugas?.nama_lengkap ?? '-'}</td>
                <td>
                    <div>${r.area?.nama_area ?? '-'}</div>
                    <div class="text-xs text-gray-400">${r.area?.kode_area ?? ''}</div>
                </td>
                <td>${formatTanggal(r.tanggal_tugas)}</td>
                <td class="text-sm text-gray-600">${r.jam_mulai_rencana?.slice(0,5) ?? '-'} – ${r.jam_selesai_rencana?.slice(0,5) ?? '-'}</td>
                <td>${statusPill(r.status_penugasan, statusMap)}</td>
                <td>
                    <div class="flex gap-1.5">
                        ${r.status_penugasan === 'dijadwalkan' ? `
                            <button onclick="formEditPenugasan(${r.id})" class="btn btn-sm btn-secondary">Edit</button>
                            <button onclick="hapusPenugasan(${r.id})" class="btn btn-sm btn-danger">Hapus</button>
                        ` : `<span class="text-xs text-gray-400">-</span>`}
                    </div>
                </td>
            </tr>
        `).join('');
    } catch (err) {
        showToast(err.message, 'error');
    }
}

window.formTambahPenugasan = async () => {
    let petugasOptions = '';
    let areaOptions = '';
    try {
        const [petugasData, areaData] = await Promise.all([
            apiFetch('/petugas'),
            apiFetch('/areas'),
        ]);
        petugasOptions = petugasData.data.map(p => `<option value="${p.id}">${p.nama_lengkap}</option>`).join('');
        areaOptions    = areaData.data.map(a => `<option value="${a.id}">${a.nama_area}</option>`).join('');
    } catch (_) {}

    const today = new Date().toISOString().slice(0,10);
    openModal('Tambah Penugasan', `
        <form id="form-penugasan" class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <label class="form-label">Petugas</label>
                    <select id="fp-petugas" class="form-select" required>
                        <option value="">Pilih petugas...</option>${petugasOptions}
                    </select>
                </div>
                <div class="col-span-2">
                    <label class="form-label">Area</label>
                    <select id="fp-area" class="form-select" required>
                        <option value="">Pilih area...</option>${areaOptions}
                    </select>
                </div>
                <div class="col-span-2">
                    <label class="form-label">Tanggal</label>
                    <input id="fp-tanggal" type="date" class="form-input" value="${today}" required>
                </div>
                <div>
                    <label class="form-label">Jam Mulai</label>
                    <input id="fp-jam-mulai" type="time" class="form-input" required>
                </div>
                <div>
                    <label class="form-label">Jam Selesai</label>
                    <input id="fp-jam-selesai" type="time" class="form-input" required>
                </div>
                <div class="col-span-2">
                    <label class="form-label">Instruksi (opsional)</label>
                    <textarea id="fp-instruksi" rows="2" class="form-input" placeholder="Instruksi khusus..."></textarea>
                </div>
            </div>
            <div class="flex gap-3 justify-end">
                <button type="button" onclick="closeModal()" class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    `);

    document.getElementById('form-penugasan').addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await apiFetch('/penugasan', {
                method: 'POST',
                body: {
                    id_petugas: Number(document.getElementById('fp-petugas').value),
                    id_area: Number(document.getElementById('fp-area').value),
                    tanggal_tugas: document.getElementById('fp-tanggal').value,
                    jam_mulai_rencana: document.getElementById('fp-jam-mulai').value,
                    jam_selesai_rencana: document.getElementById('fp-jam-selesai').value,
                    instruksi: document.getElementById('fp-instruksi').value || undefined,
                },
            });
            closeModal();
            showToast('Penugasan berhasil ditambahkan.', 'success');
            await loadPenugasanSupervisor();
        } catch (err) {
            showToast(err.message, 'error');
        }
    });
};

window.formEditPenugasan = async (id) => {
    openModal('Edit Penugasan', '<div class="skeleton h-32 w-full"></div>');
    try {
        const data = await apiFetch(`/penugasan/${id}`);
        const p = data.data;
        document.getElementById('modal-body').innerHTML = `
            <form id="form-edit-penugasan" class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Jam Mulai</label>
                        <input id="ep-jam-mulai" type="time" class="form-input" value="${p.jam_mulai_rencana?.slice(0,5)}" required>
                    </div>
                    <div>
                        <label class="form-label">Jam Selesai</label>
                        <input id="ep-jam-selesai" type="time" class="form-input" value="${p.jam_selesai_rencana?.slice(0,5)}" required>
                    </div>
                </div>
                <div class="flex gap-3 justify-end">
                    <button type="button" onclick="closeModal()" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        `;
        document.getElementById('form-edit-penugasan').addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                await apiFetch(`/penugasan/${id}`, {
                    method: 'PUT',
                    body: {
                        jam_mulai_rencana: document.getElementById('ep-jam-mulai').value,
                        jam_selesai_rencana: document.getElementById('ep-jam-selesai').value,
                    },
                });
                closeModal();
                showToast('Penugasan berhasil diperbarui.', 'success');
                await loadPenugasanSupervisor();
            } catch (err) {
                showToast(err.message, 'error');
            }
        });
    } catch (err) {
        document.getElementById('modal-body').innerHTML = `<p class="text-red-600 text-sm">${err.message}</p>`;
    }
};

window.hapusPenugasan = async (id) => {
    if (!confirm('Hapus penugasan ini?')) return;
    try {
        await apiFetch(`/penugasan/${id}`, { method: 'DELETE' });
        showToast('Penugasan dihapus.', 'success');
        await loadPenugasanSupervisor();
    } catch (err) {
        showToast(err.message, 'error');
    }
};

/** ---- Verifikasi (Supervisor) ---- */
async function pageVerifikasi() {
    setPageTitle('Verifikasi Laporan Pekerjaan');

    const content = document.getElementById('main-content');
    content.innerHTML = `
        <div class="section-card">
            <div class="section-card-header">
                <h2 class="section-card-title">Menunggu Verifikasi</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead><tr>
                        <th>Petugas</th>
                        <th>Waktu Lapor</th>
                        <th>Catatan</th>
                        <th>Aksi</th>
                    </tr></thead>
                    <tbody id="verif-tbody">${skeletonRows(4)}</tbody>
                </table>
            </div>
        </div>
    `;
    await loadVerifikasi();
}

async function loadVerifikasi() {
    const tbody = document.getElementById('verif-tbody');
    if (!tbody) return;
    try {
        const data = await apiFetch('/verifikasi');
        const rows = data.data ?? [];

        if (!rows.length) {
            tbody.innerHTML = `<tr><td colspan="4"><div class="empty-state"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg><p>Semua laporan sudah diverifikasi</p></div></td></tr>`;
            return;
        }

        tbody.innerHTML = rows.map(r => `
            <tr>
                <td class="font-medium text-gray-800">${r.petugas?.nama_lengkap ?? '-'}</td>
                <td>
                    <div>${formatTanggal(r.waktu_lapor)}</div>
                    <div class="text-xs text-gray-400">${formatWaktu(r.waktu_lapor)}</div>
                </td>
                <td class="text-sm text-gray-600 max-w-xs truncate">${r.catatan_pekerjaan ?? '-'}</td>
                <td>
                    <button onclick="aksiVerifikasi(${r.id})" class="btn btn-sm btn-primary">Verifikasi</button>
                </td>
            </tr>
        `).join('');
    } catch (err) {
        showToast(err.message, 'error');
    }
}

window.aksiVerifikasi = async (idLaporan) => {
    openModal('Verifikasi Laporan', `
        <form id="form-verif" class="space-y-4">
            <div>
                <label class="form-label">Keputusan</label>
                <select id="vf-status" class="form-select" required>
                    <option value="disetujui">✅ Setujui</option>
                    <option value="ditolak">❌ Tolak</option>
                </select>
            </div>
            <div>
                <label class="form-label">Catatan (opsional)</label>
                <textarea id="vf-catatan" rows="3" class="form-input" placeholder="Catatan verifikasi..."></textarea>
            </div>
            <div class="flex gap-3 justify-end">
                <button type="button" onclick="closeModal()" class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-primary">Kirim Verifikasi</button>
            </div>
        </form>
    `);

    document.getElementById('form-verif').addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await apiFetch(`/verifikasi/${idLaporan}`, {
                method: 'POST',
                body: {
                    status_verifikasi: document.getElementById('vf-status').value,
                    catatan: document.getElementById('vf-catatan').value || undefined,
                },
            });
            closeModal();
            showToast('Verifikasi berhasil disimpan.', 'success');
            await loadVerifikasi();
        } catch (err) {
            showToast(err.message, 'error');
        }
    });
};

/** ---- Area Kotor (Supervisor) ---- */
async function pageAreaKotor() {
    setPageTitle('Laporan Area Kotor');

    const content = document.getElementById('main-content');
    content.innerHTML = `
        <div class="section-card">
            <div class="section-card-header">
                <h2 class="section-card-title">Semua Laporan Area Kotor</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead><tr>
                        <th>Waktu</th>
                        <th>Area</th>
                        <th>Pelapor</th>
                        <th>Deskripsi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr></thead>
                    <tbody id="akotor-sv-tbody">${skeletonRows(6)}</tbody>
                </table>
            </div>
        </div>
    `;
    await loadAreaKotorSupervisor();
}

async function loadAreaKotorSupervisor() {
    const tbody = document.getElementById('akotor-sv-tbody');
    if (!tbody) return;

    const statusMap = {
        baru:     { label: 'Baru',     cls: 'bg-orange-100 text-orange-800' },
        diproses: { label: 'Diproses', cls: 'bg-blue-100 text-blue-800'     },
        selesai:  { label: 'Selesai',  cls: 'bg-green-100 text-green-800'   },
    };

    try {
        const data = await apiFetch('/laporan-area-kotor');
        const rows = data.data ?? [];

        if (!rows.length) {
            tbody.innerHTML = `<tr><td colspan="6"><div class="empty-state"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg><p>Tidak ada laporan</p></div></td></tr>`;
            return;
        }

        tbody.innerHTML = rows.map(r => `
            <tr>
                <td>
                    <div>${formatTanggal(r.waktu_lapor)}</div>
                    <div class="text-xs text-gray-400">${formatWaktu(r.waktu_lapor)}</div>
                </td>
                <td class="font-medium text-gray-800">${r.area?.nama_area ?? '-'}</td>
                <td class="text-sm text-gray-600">${r.pelapor?.nama_lengkap ?? '-'}</td>
                <td class="text-sm text-gray-600 max-w-xs truncate">${r.deskripsi ?? '-'}</td>
                <td>${statusPill(r.status_tindak_lanjut, statusMap)}</td>
                <td>
                    <button onclick="updateStatusAreaKotor(${r.id}, '${r.status_tindak_lanjut}')" class="btn btn-sm btn-secondary">Update</button>
                </td>
            </tr>
        `).join('');
    } catch (err) {
        showToast(err.message, 'error');
    }
}

window.updateStatusAreaKotor = (id, currentStatus) => {
    const nextStatus = {
        baru: 'diproses',
        diproses: 'selesai',
        selesai: 'selesai',
    };
    const next = nextStatus[currentStatus] ?? 'diproses';
    const labels = { diproses: 'Tandai Diproses', selesai: 'Tandai Selesai' };

    openModal('Update Status Area Kotor', `
        <div class="space-y-4">
            <p class="text-sm text-gray-600">Status saat ini: <strong>${currentStatus}</strong></p>
            <div class="flex gap-3 justify-end">
                <button type="button" onclick="closeModal()" class="btn btn-secondary">Batal</button>
                <button onclick="konfirmasiUpdateAkotor(${id}, '${next}')" class="btn btn-primary">${labels[next]}</button>
            </div>
        </div>
    `);
};

window.konfirmasiUpdateAkotor = async (id, status) => {
    try {
        await apiFetch(`/laporan-area-kotor/${id}/status`, { method: 'PATCH', body: { status_tindak_lanjut: status } });
        closeModal();
        showToast('Status berhasil diperbarui.', 'success');
        await loadAreaKotorSupervisor();
    } catch (err) {
        showToast(err.message, 'error');
    }
};

/** ---- Kelola Area (Supervisor) ---- */
async function pageKelolaArea() {
    setPageTitle('Kelola Area');

    document.getElementById('main-content').innerHTML = `
        <div class="flex justify-end mb-2">
            <button onclick="formTambahArea()" class="btn btn-primary">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Area
            </button>
        </div>
        <div class="section-card">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead><tr><th>Nama Area</th><th>Kode</th><th>Lokasi</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody id="area-tbody">${skeletonRows(5)}</tbody>
                </table>
            </div>
        </div>
    `;
    await loadArea();
}

async function loadArea() {
    const tbody = document.getElementById('area-tbody');
    if (!tbody) return;
    try {
        const data = await apiFetch('/areas');
        const rows = data.data ?? [];
        if (!rows.length) {
            tbody.innerHTML = `<tr><td colspan="5"><div class="empty-state"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg><p>Belum ada area</p></div></td></tr>`;
            return;
        }
        tbody.innerHTML = rows.map(r => `
            <tr>
                <td class="font-medium text-gray-800">${r.nama_area}</td>
                <td><code class="text-xs bg-gray-100 px-2 py-0.5 rounded">${r.kode_area}</code></td>
                <td class="text-sm text-gray-600">${r.lokasi ?? '-'}</td>
                <td>
                    <span class="status-pill ${r.status_aktif ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-500'}">
                        ${r.status_aktif ? 'Aktif' : 'Nonaktif'}
                    </span>
                </td>
                <td>
                    <div class="flex gap-1.5">
                        <button onclick="formEditArea(${r.id})" class="btn btn-sm btn-secondary">Edit</button>
                        <button onclick="toggleStatusArea(${r.id})" class="btn btn-sm ${r.status_aktif ? 'btn-danger' : 'btn-secondary'}">
                            ${r.status_aktif ? 'Nonaktifkan' : 'Aktifkan'}
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
    } catch (err) {
        showToast(err.message, 'error');
    }
}

window.formTambahArea = () => {
    openModal('Tambah Area', `
        <form id="form-area" class="space-y-4">
            <div>
                <label class="form-label">Nama Area</label>
                <input id="fa-nama" type="text" class="form-input" placeholder="Ruang ICU" required>
            </div>
            <div>
                <label class="form-label">Kode Area</label>
                <input id="fa-kode" type="text" class="form-input" placeholder="ICU-01" required>
            </div>
            <div>
                <label class="form-label">Lokasi</label>
                <input id="fa-lokasi" type="text" class="form-input" placeholder="Lantai 2 Gedung A">
            </div>
            <div class="flex gap-3 justify-end">
                <button type="button" onclick="closeModal()" class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    `);
    document.getElementById('form-area').addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await apiFetch('/areas', {
                method: 'POST',
                body: {
                    nama_area: document.getElementById('fa-nama').value,
                    kode_area: document.getElementById('fa-kode').value,
                    lokasi: document.getElementById('fa-lokasi').value || undefined,
                },
            });
            closeModal();
            showToast('Area berhasil ditambahkan.', 'success');
            await loadArea();
        } catch (err) {
            showToast(err.message, 'error');
        }
    });
};

window.formEditArea = async (id) => {
    openModal('Edit Area', '<div class="skeleton h-32 w-full"></div>');
    try {
        const data = await apiFetch(`/areas/${id}`);
        const a = data.data;
        document.getElementById('modal-body').innerHTML = `
            <form id="form-edit-area" class="space-y-4">
                <div>
                    <label class="form-label">Nama Area</label>
                    <input id="ea-nama" type="text" class="form-input" value="${a.nama_area}" required>
                </div>
                <div>
                    <label class="form-label">Lokasi</label>
                    <input id="ea-lokasi" type="text" class="form-input" value="${a.lokasi ?? ''}">
                </div>
                <div class="flex gap-3 justify-end">
                    <button type="button" onclick="closeModal()" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        `;
        document.getElementById('form-edit-area').addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                await apiFetch(`/areas/${id}`, {
                    method: 'PUT',
                    body: {
                        nama_area: document.getElementById('ea-nama').value,
                        kode_area: a.kode_area,
                        lokasi: document.getElementById('ea-lokasi').value || undefined,
                    },
                });
                closeModal();
                showToast('Area berhasil diperbarui.', 'success');
                await loadArea();
            } catch (err) {
                showToast(err.message, 'error');
            }
        });
    } catch (err) {
        document.getElementById('modal-body').innerHTML = `<p class="text-red-600 text-sm">${err.message}</p>`;
    }
};

window.toggleStatusArea = async (id) => {
    try {
        await apiFetch(`/areas/${id}/status`, { method: 'PATCH' });
        showToast('Status area diperbarui.', 'success');
        await loadArea();
    } catch (err) {
        showToast(err.message, 'error');
    }
};

/** ---- Kelola Petugas (Supervisor) ---- */
async function pageKelolaPetugas() {
    setPageTitle('Kelola Petugas');

    document.getElementById('main-content').innerHTML = `
        <div class="flex justify-end mb-2">
            <button onclick="formTambahPetugas()" class="btn btn-primary">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                Tambah Petugas
            </button>
        </div>
        <div class="section-card">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead><tr><th>Nama</th><th>Email</th><th>No. HP</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody id="petugas-tbody">${skeletonRows(5)}</tbody>
                </table>
            </div>
        </div>
    `;
    await loadPetugas();
}

async function loadPetugas() {
    const tbody = document.getElementById('petugas-tbody');
    if (!tbody) return;
    try {
        const data = await apiFetch('/petugas');
        const rows = data.data ?? [];
        if (!rows.length) {
            tbody.innerHTML = `<tr><td colspan="5"><div class="empty-state"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg><p>Belum ada petugas</p></div></td></tr>`;
            return;
        }
        tbody.innerHTML = rows.map(r => `
            <tr>
                <td>
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full accent-bg flex items-center justify-center text-xs font-bold accent-color">${getInisial(r.nama_lengkap)}</div>
                        <span class="font-medium text-gray-800">${r.nama_lengkap}</span>
                    </div>
                </td>
                <td class="text-sm text-gray-600">${r.email}</td>
                <td class="text-sm text-gray-600">${r.nomor_telepon ?? '-'}</td>
                <td>
                    <span class="status-pill ${r.status_aktif ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-500'}">
                        ${r.status_aktif ? 'Aktif' : 'Nonaktif'}
                    </span>
                </td>
                <td>
                    <div class="flex gap-1.5">
                        <button onclick="formEditPetugas(${r.id})" class="btn btn-sm btn-secondary">Edit</button>
                        <button onclick="toggleStatusPetugas(${r.id})" class="btn btn-sm ${r.status_aktif ? 'btn-danger' : 'btn-secondary'}">
                            ${r.status_aktif ? 'Nonaktifkan' : 'Aktifkan'}
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
    } catch (err) {
        showToast(err.message, 'error');
    }
}

window.formTambahPetugas = () => {
    openModal('Tambah Petugas', `
        <form id="form-petugas" class="space-y-4">
            <div>
                <label class="form-label">Nama Lengkap</label>
                <input id="pp-nama" type="text" class="form-input" placeholder="Ahmad Budi" required>
            </div>
            <div>
                <label class="form-label">Email</label>
                <input id="pp-email" type="email" class="form-input" placeholder="budi@rsmesra.com" required>
            </div>
            <div>
                <label class="form-label">Password</label>
                <input id="pp-password" type="password" class="form-input" placeholder="••••••••" required>
            </div>
            <div>
                <label class="form-label">No. Telepon</label>
                <input id="pp-telp" type="text" class="form-input" placeholder="08xx-xxxx-xxxx">
            </div>
            <div class="flex gap-3 justify-end">
                <button type="button" onclick="closeModal()" class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    `);
    document.getElementById('form-petugas').addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await apiFetch('/petugas', {
                method: 'POST',
                body: {
                    nama_lengkap: document.getElementById('pp-nama').value,
                    email: document.getElementById('pp-email').value,
                    password: document.getElementById('pp-password').value,
                    nomor_telepon: document.getElementById('pp-telp').value || undefined,
                },
            });
            closeModal();
            showToast('Petugas berhasil ditambahkan.', 'success');
            await loadPetugas();
        } catch (err) {
            showToast(err.message, 'error');
        }
    });
};

window.formEditPetugas = async (id) => {
    openModal('Edit Petugas', '<div class="skeleton h-32 w-full"></div>');
    try {
        const data = await apiFetch(`/petugas/${id}`);
        const p = data.data;
        document.getElementById('modal-body').innerHTML = `
            <form id="form-edit-petugas" class="space-y-4">
                <div>
                    <label class="form-label">Nama Lengkap</label>
                    <input id="ep-nama" type="text" class="form-input" value="${p.nama_lengkap}" required>
                </div>
                <div>
                    <label class="form-label">No. Telepon</label>
                    <input id="ep-telp" type="text" class="form-input" value="${p.nomor_telepon ?? ''}">
                </div>
                <div class="flex gap-3 justify-end">
                    <button type="button" onclick="closeModal()" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        `;
        document.getElementById('form-edit-petugas').addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                await apiFetch(`/petugas/${id}`, {
                    method: 'PUT',
                    body: {
                        nama_lengkap: document.getElementById('ep-nama').value,
                        nomor_telepon: document.getElementById('ep-telp').value || undefined,
                    },
                });
                closeModal();
                showToast('Petugas berhasil diperbarui.', 'success');
                await loadPetugas();
            } catch (err) {
                showToast(err.message, 'error');
            }
        });
    } catch (err) {
        document.getElementById('modal-body').innerHTML = `<p class="text-red-600 text-sm">${err.message}</p>`;
    }
};

window.toggleStatusPetugas = async (id) => {
    try {
        await apiFetch(`/petugas/${id}/status`, { method: 'PATCH' });
        showToast('Status petugas diperbarui.', 'success');
        await loadPetugas();
    } catch (err) {
        showToast(err.message, 'error');
    }
};

/* =====================================================
   ███╗   ███╗ █████╗ ███╗   ██╗ █████╗      ██╗███████╗███╗   ███╗███████╗███╗   ██╗
   ████╗ ████║██╔══██╗████╗  ██║██╔══██╗     ██║██╔════╝████╗ ████║██╔════╝████╗  ██║
   ██╔████╔██║███████║██╔██╗ ██║███████║     ██║█████╗  ██╔████╔██║█████╗  ██╔██╗ ██║
   ██║╚██╔╝██║██╔══██║██║╚██╗██║██╔══██║██   ██║██╔══╝  ██║╚██╔╝██║██╔══╝  ██║╚██╗██║
   ██║ ╚═╝ ██║██║  ██║██║ ╚████║██║  ██║╚█████╔╝███████╗██║ ╚═╝ ██║███████╗██║ ╚████║
   ╚═╝     ╚═╝╚═╝  ╚═╝╚═╝  ╚═══╝╚═╝  ╚═╝ ╚════╝ ╚══════╝╚═╝     ╚═╝╚══════╝╚═╝  ╚═══╝
   ===================================================== */

function defaultPeriode() {
    const today = new Date();
    const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
    return {
        dari: firstDay.toISOString().slice(0,10),
        sampai: today.toISOString().slice(0,10),
    };
}

function periodeForm(onLoad) {
    const { dari, sampai } = defaultPeriode();
    return `
        <div class="flex flex-wrap items-center gap-3 mb-4">
            <div class="flex items-center gap-2">
                <label class="text-sm text-gray-600">Dari</label>
                <input id="rekap-dari" type="date" class="form-input" style="width:auto" value="${dari}">
            </div>
            <div class="flex items-center gap-2">
                <label class="text-sm text-gray-600">Sampai</label>
                <input id="rekap-sampai" type="date" class="form-input" style="width:auto" value="${sampai}">
            </div>
            <button onclick="${onLoad}()" class="btn btn-primary">Tampilkan</button>
        </div>
    `;
}

/** ---- Rekap Ringkasan (Manajemen) ---- */
async function pageRekapRingkasan() {
    setPageTitle('Rekap Ringkasan');

    document.getElementById('main-content').innerHTML = `
        ${periodeForm('loadRekapRingkasan')}
        <div id="rekap-ringkasan-content">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4" id="rs-cards">
                ${Array(4).fill('<div class="stat-card"><div class="skeleton h-8 w-16 mb-2"></div><div class="skeleton h-4 w-24"></div></div>').join('')}
            </div>
        </div>
    `;
    await loadRekapRingkasan();
}

window.loadRekapRingkasan = async () => {
    const dari   = document.getElementById('rekap-dari')?.value;
    const sampai = document.getElementById('rekap-sampai')?.value;
    if (!dari || !sampai) return;

    const el = document.getElementById('rs-cards');
    if (el) el.innerHTML = Array(4).fill('<div class="stat-card"><div class="skeleton h-8 w-16 mb-2"></div><div class="skeleton h-4 w-24"></div></div>').join('');

    try {
        const data = await apiFetch(`/rekap/ringkasan?dari=${dari}&sampai=${sampai}`);
        const d = data.data;
        const pct = d.total > 0 ? Math.round((d.selesai / d.total) * 100) : 0;

        document.getElementById('rs-cards').innerHTML = `
            <div class="stat-card-gradient stat-card-accent col-span-2 lg:col-span-1">
                <p class="text-3xl font-bold text-white">${d.total}</p>
                <p class="text-sm text-white/75 mt-1">Total Penugasan</p>
                <div class="mt-3 bg-white/20 rounded-full h-1.5">
                    <div class="bg-white rounded-full h-1.5" style="width:${pct}%"></div>
                </div>
                <p class="text-xs text-white/60 mt-1">${pct}% selesai</p>
            </div>
            <div class="stat-card">
                <p class="text-2xl font-bold text-yellow-600">${d.dijadwalkan}</p>
                <p class="text-sm text-gray-500 mt-1">Dijadwalkan</p>
            </div>
            <div class="stat-card">
                <p class="text-2xl font-bold text-blue-600">${d.dikerjakan}</p>
                <p class="text-sm text-gray-500 mt-1">Dikerjakan</p>
            </div>
            <div class="stat-card">
                <p class="text-2xl font-bold text-green-600">${d.selesai}</p>
                <p class="text-sm text-gray-500 mt-1">Selesai</p>
            </div>
        `;
    } catch (err) {
        showToast(err.message, 'error');
    }
};

/** ---- Rekap Per Area (Manajemen) ---- */
async function pageRekapPerArea() {
    setPageTitle('Rekap Per Area');

    document.getElementById('main-content').innerHTML = `
        ${periodeForm('loadRekapPerArea')}
        <div class="section-card">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead><tr>
                        <th>Area</th>
                        <th>Total Penugasan</th>
                        <th>Selesai</th>
                        <th>Tingkat Selesai</th>
                        <th>Laporan Kotor</th>
                    </tr></thead>
                    <tbody id="per-area-tbody">${skeletonRows(5)}</tbody>
                </table>
            </div>
        </div>
    `;
    await loadRekapPerArea();
}

window.loadRekapPerArea = async () => {
    const dari   = document.getElementById('rekap-dari')?.value;
    const sampai = document.getElementById('rekap-sampai')?.value;
    if (!dari || !sampai) return;

    const tbody = document.getElementById('per-area-tbody');
    if (!tbody) return;
    tbody.innerHTML = skeletonRows(5);

    try {
        const data = await apiFetch(`/rekap/per-area?dari=${dari}&sampai=${sampai}`);
        const rows = data.data?.areas ?? [];

        if (!rows.length) {
            tbody.innerHTML = `<tr><td colspan="5"><div class="empty-state"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg><p>Tidak ada data pada periode ini</p></div></td></tr>`;
            return;
        }

        tbody.innerHTML = rows.map(r => {
            const pct = r.total_penugasan > 0 ? Math.round((r.penugasan_selesai / r.total_penugasan) * 100) : 0;
            return `
                <tr>
                    <td class="font-medium text-gray-800">${r.nama_area}</td>
                    <td>${r.total_penugasan}</td>
                    <td>${r.penugasan_selesai}</td>
                    <td>
                        <div class="flex items-center gap-2">
                            <div class="flex-1 bg-gray-100 rounded-full h-1.5">
                                <div class="rounded-full h-1.5 ${pct >= 80 ? 'bg-green-500' : pct >= 50 ? 'bg-yellow-500' : 'bg-red-400'}" style="width:${pct}%"></div>
                            </div>
                            <span class="text-xs font-medium text-gray-600 w-9 text-right">${pct}%</span>
                        </div>
                    </td>
                    <td>
                        <span class="status-pill ${r.laporan_area_kotor > 0 ? 'bg-orange-100 text-orange-800' : 'bg-gray-100 text-gray-500'}">
                            ${r.laporan_area_kotor}
                        </span>
                    </td>
                </tr>
            `;
        }).join('');
    } catch (err) {
        showToast(err.message, 'error');
    }
};

/** ---- Rekap Riwayat (Manajemen) ---- */
async function pageRekapRiwayat() {
    setPageTitle('Riwayat Pekerjaan Disetujui');

    document.getElementById('main-content').innerHTML = `
        ${periodeForm('loadRekapRiwayat')}
        <div class="section-card">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead><tr>
                        <th>Waktu</th>
                        <th>Petugas</th>
                        <th>Area</th>
                        <th>Catatan</th>
                    </tr></thead>
                    <tbody id="riwayat-tbody">${skeletonRows(4)}</tbody>
                </table>
            </div>
        </div>
    `;
    await loadRekapRiwayat();
}

window.loadRekapRiwayat = async () => {
    const dari   = document.getElementById('rekap-dari')?.value;
    const sampai = document.getElementById('rekap-sampai')?.value;
    if (!dari || !sampai) return;

    const tbody = document.getElementById('riwayat-tbody');
    if (!tbody) return;
    tbody.innerHTML = skeletonRows(4);

    try {
        const data = await apiFetch(`/rekap/riwayat?dari=${dari}&sampai=${sampai}`);
        const rows = data.data?.riwayat ?? [];

        if (!rows.length) {
            tbody.innerHTML = `<tr><td colspan="4"><div class="empty-state"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg><p>Tidak ada riwayat pada periode ini</p></div></td></tr>`;
            return;
        }

        tbody.innerHTML = rows.map(r => `
            <tr>
                <td>
                    <div class="font-medium">${formatTanggal(r.waktu_lapor)}</div>
                    <div class="text-xs text-gray-400">${formatWaktu(r.waktu_lapor)}</div>
                </td>
                <td class="font-medium text-gray-800">${r.petugas ?? '-'}</td>
                <td class="text-sm text-gray-600">${r.area ?? '-'}</td>
                <td class="text-sm text-gray-600 max-w-xs truncate">${r.catatan ?? '-'}</td>
            </tr>
        `).join('');
    } catch (err) {
        showToast(err.message, 'error');
    }
};

/* =====================================================
   BOOT — Cek session saat halaman dimuat
   ===================================================== */
(async () => {
    const token = getToken();
    const user  = getUser();

    if (!token || !user) {
        showLoginPage();
        return;
    }

    // Validasi token masih valid
    try {
        await apiFetch('/me');
        initApp(user);
    } catch (err) {
        localStorage.removeItem('rsm_token');
        localStorage.removeItem('rsm_user');
        showLoginPage();
    }
})();
