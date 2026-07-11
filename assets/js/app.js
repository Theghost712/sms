/**
 * Main Application Script
 */
document.addEventListener('DOMContentLoaded', () => {
    // Close dropdown when clicking outside
    document.addEventListener('click', (e) => {
        const userMenu = document.getElementById('userMenu');
        if (userMenu && !e.target.closest('.user-avatar') && !e.target.closest('#userMenu')) {
            userMenu.style.display = 'none';
        }
    });

    // Auto-dismiss toasts
    document.querySelectorAll('.toast.show').forEach(toast => {
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    });

    // Confirm dialogs for delete links
    document.querySelectorAll('a[onclick*="confirm"]').forEach(link => {
        link.addEventListener('click', (e) => {
            if (!confirm(link.getAttribute('onclick').match(/'([^']+)'/)?.[1] || 'Are you sure?')) {
                e.preventDefault();
            }
        });
    });
});

window.toggleSidebar = () => {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (sidebar && overlay) {
        sidebar.classList.toggle('open');
        overlay.classList.toggle('active');
        document.body.style.overflow = sidebar.classList.contains('open') ? 'hidden' : '';
    }
};

window.toggleUserMenu = () => {
    const menu = document.getElementById('userMenu');
    if (menu) {
        menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
    }
};
