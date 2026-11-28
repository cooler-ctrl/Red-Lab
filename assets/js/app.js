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

    if (!sidebar || !toggle) return;

    // Desktop: collapse/expand
    toggle.addEventListener('click', function () {
        if (window.innerWidth > 768) {
            sidebar.classList.toggle('collapsed');
            // Ruaj preferencën
            localStorage.setItem('sidebar-collapsed', sidebar.classList.contains('collapsed'));
        } else {
            // Mobile: open/close
            sidebar.classList.toggle('mobile-open');
        }
    });

    // Close sidebar on overlay click (mobile)
    if (overlay) {
        overlay.addEventListener('click', function () {
            sidebar.classList.remove('mobile-open');
        });
    }

    // Mobile hamburger from topbar
    const topbar = document.querySelector('.topbar-left');
    if (topbar && window.innerWidth <= 768) {
        topbar.addEventListener('click', function (e) {
            // Check if clicked on the ::before pseudo-element area
            if (e.offsetX < 30) {
                sidebar.classList.toggle('mobile-open');
            }
        });
    }

    // Restore sidebar state
    const isCollapsed = localStorage.getItem('sidebar-collapsed') === 'true';
    if (isCollapsed && window.innerWidth > 768) {
        sidebar.classList.add('collapsed');
    }
}

/* =============================================
   UTILITY FUNCTIONS
   ============================================= */

/**
 * Shfaq një njoftim toast
 */
function showToast(message, type = 'info') {
    // Krijo elementin
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'times-circle' : 'info-circle'}"></i>
        <span>${message}</span>
    `;

    // Stili inline për toast (pasi nuk kemi CSS të veçantë)
    Object.assign(toast.style, {
        position: 'fixed',
        bottom: '1.5rem',
        right: '1.5rem',
        background: type === 'success' ? '#2ecc71' : type === 'error' ? '#e74c3c' : '#3498db',
        color: 'white',
        padding: '0.75rem 1.2rem',
        borderRadius: '8px',
        display: 'flex',
        alignItems: 'center',
        gap: '0.5rem',
        fontSize: '0.85rem',
        fontWeight: '500',
        zIndex: '10000',
        boxShadow: '0 4px 12px rgba(0,0,0,0.3)',
        animation: 'slideInRight 0.3s ease',
    });

    document.body.appendChild(toast);

    // Hiqe pas 3 sekondave
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

/**
 * Konfirmo veprimin
 */
function confirmAction(message) {
    return confirm(message);
}

/**
 * Gjenero ID unik
 */
function generateId() {
    return 'dev_' + Date.now() + '_' + Math.random().toString(36).substr(2, 5);
}
