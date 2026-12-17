// web.js — toggle sidebar, delete confirm dialogs, auto-hide toast

/* =====================================================
   SIDEBAR TOGGLE (mobile < 1024px)
   ===================================================== */
const sidebarToggle = document.getElementById('sidebar-toggle');
const sidebarOverlay = document.getElementById('sidebar-overlay');
const sidebar = document.getElementById('sidebar');

if (sidebarToggle && sidebar) {
    sidebarToggle.addEventListener('click', () => {
        sidebar.classList.toggle('-translate-x-full');
        sidebarOverlay?.classList.toggle('hidden');
    });
}

if (sidebarOverlay && sidebar) {
    sidebarOverlay.addEventListener('click', () => {
        sidebar.classList.add('-translate-x-full');
        sidebarOverlay.classList.add('hidden');
    });
}

/* =====================================================
   AUTO-HIDE TOAST (after 4 s)
   ===================================================== */
document.querySelectorAll('.toast').forEach((toast) => {
    setTimeout(() => {
        toast.style.animation = 'slideIn 0.3s ease reverse';
        setTimeout(() => toast.remove(), 300);
    }, 4000);
});

/* =====================================================
   CONFIRM DELETE — forms with data-confirm attribute
   ===================================================== */
document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (e) => {
        const message = form.dataset.confirm || 'Yakin ingin menghapus data ini?';
        if (!window.confirm(message)) {
            e.preventDefault();
        }
    });
});

/* =====================================================
   PRINT QR — buttons with data-print-target attribute
   ===================================================== */
document.querySelectorAll('[data-print]').forEach((btn) => {
    btn.addEventListener('click', () => window.print());
});
