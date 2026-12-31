/**
 * RedLab - Main Application JavaScript
 * Funksionalitete të përgjithshme
 */

document.addEventListener('DOMContentLoaded', function () {
    initSidebar();
});

/* =============================================
   SIDEBAR TOGGLE
   ============================================= */

function initSidebar() {
    const sidebar = document.getElementById('sidebar');
    const toggle = document.getElementById('sidebarToggle');
    const overlay = document.getElementById('sidebarOverlay');
    const mobileBtn = document.getElementById('mobileMenuBtn');

    if (!sidebar) return;

    if (toggle) {
        toggle.addEventListener('click', function () {
            if (window.innerWidth > 768) {
                sidebar.classList.toggle('collapsed');
                localStorage.setItem('sidebar-collapsed', sidebar.classList.contains('collapsed'));
            } else {
                sidebar.classList.toggle('mobile-open');
            }
        });
    }

    if (mobileBtn) {
        mobileBtn.addEventListener('click', function () {
            sidebar.classList.toggle('mobile-open');
        });
    }

    if (overlay) {
        overlay.addEventListener('click', function () {
            sidebar.classList.remove('mobile-open');
        });
    }

    const isCollapsed = localStorage.getItem('sidebar-collapsed') === 'true';
    if (isCollapsed && window.innerWidth > 768) {
        sidebar.classList.add('collapsed');
    }
}

/* =============================================
   UTILITY FUNCTIONS
   ============================================= */

/**
 * Shfaq një njoftim toast minimal
 */
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;

    const iconColor = type === 'success' ? '#30d158' : type === 'error' ? '#ff3b30' : '#0a84ff';
    const iconName  = type === 'success' ? 'check-circle' : type === 'error' ? 'times-circle' : 'info-circle';

    toast.innerHTML = `
        <i class="fas fa-${iconName}" style="color: ${iconColor};"></i>
        <span></span>
    `;

    toast.querySelector('span').textContent = String(window.redlabT?.(message) ?? message);

    Object.assign(toast.style, {
        position: 'fixed',
        bottom: '20px',
        right: '20px',
        backgroundColor: '#1d1d1f',
        color: '#ffffff',
        border: '1px solid rgba(255,255,255,0.12)',
        padding: '10px 16px',
        borderRadius: '10px',
        display: 'flex',
        alignItems: 'center',
        gap: '8px',
        fontSize: '13px',
        fontWeight: '500',
        zIndex: '10000',
        boxShadow: '0 4px 16px rgba(0, 0, 0, 0.18)',
        transition: 'opacity 0.25s ease',
    });

    document.body.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 250);
    }, 2800);
}

/**
 * Konfirmo veprimin
 */
function confirmAction(message) {
    return confirm(window.redlabT?.(message) ?? message);
}

/**
 * Gjenero ID unik
 */
function generateId() {
    return 'dev_' + Date.now() + '_' + Math.random().toString(36).substring(2, 7);
}
