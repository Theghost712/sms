/**
 * Mobile Gesture Handler
 * Provides touch interactions and mobile-specific functionality
 */

class MobileApp {
    constructor() {
        this.touchStartX = 0;
        this.touchStartY = 0;
        this.init();
    }
    
    init() {
        this.setupSidebar();
        this.setupSwipeActions();
        this.setupPullToRefresh();
        this.setupFormValidation();
        this.setupToastNotifications();
        this.detectOrientation();
    }
    
    // Sidebar Toggle
    setupSidebar() {
        window.toggleSidebar = () => {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            
            if (sidebar && overlay) {
                sidebar.classList.toggle('open');
                overlay.classList.toggle('active');
                document.body.style.overflow = sidebar.classList.contains('open') ? 'hidden' : '';
            }
        };
        
        // Close sidebar on swipe right
        document.addEventListener('touchstart', (e) => {
            this.touchStartX = e.touches[0].clientX;
            this.touchStartY = e.touches[0].clientY;
        });
        
        document.addEventListener('touchend', (e) => {
            const touchEndX = e.changedTouches[0].clientX;
            const touchEndY = e.changedTouches[0].clientY;
            const deltaX = touchEndX - this.touchStartX;
            const deltaY = touchEndY - this.touchStartY;
            
            // Detect left swipe (close sidebar)
            if (Math.abs(deltaX) > Math.abs(deltaY) && deltaX < -50) {
                const sidebar = document.getElementById('sidebar');
                if (sidebar && sidebar.classList.contains('open')) {
                    this.toggleSidebar();
                }
            }
        });
    }
    
    // Swipe Actions for List Items
    setupSwipeActions() {
        document.querySelectorAll('.swipe-container').forEach(container => {
            let startX = 0;
            let currentX = 0;
            let isSwiping = false;
            
            container.addEventListener('touchstart', (e) => {
                startX = e.touches[0].clientX;
                isSwiping = true;
            });
            
            container.addEventListener('touchmove', (e) => {
                if (!isSwiping) return;
                
                currentX = e.touches[0].clientX;
                const deltaX = currentX - startX;
                
                // Only allow left swipe
                if (deltaX < 0) {
                    const translateX = Math.max(deltaX, -140);
                    container.querySelector('.swipe-content').style.transform = 
                        `translateX(${translateX}px)`;
                }
            });
            
            container.addEventListener('touchend', () => {
                isSwiping = false;
                const deltaX = currentX - startX;
                
                if (deltaX < -70) {
                    container.classList.add('swiped');
                    container.querySelector('.swipe-content').style.transform = 
                        'translateX(-140px)';
                } else {
                    container.classList.remove('swiped');
                    container.querySelector('.swipe-content').style.transform = '';
                }
                
                currentX = 0;
            });
        });
    }
    
    // Pull to Refresh
    setupPullToRefresh() {
        let pullStart = 0;
        let pulling = false;
        const indicator = document.querySelector('.pull-indicator');
        
        if (!indicator) return;
        
        document.addEventListener('touchstart', (e) => {
            if (window.scrollY === 0) {
                pullStart = e.touches[0].clientY;
                pulling = true;
            }
        });
        
        document.addEventListener('touchmove', (e) => {
            if (!pulling) return;
            
            const pullDistance = e.touches[0].clientY - pullStart;
            
            if (pullDistance > 50) {
                indicator.classList.add('visible');
                indicator.textContent = 'Release to refresh';
            }
        });
        
        document.addEventListener('touchend', (e) => {
            if (!pulling) return;
            
            const pullDistance = e.changedTouches[0].clientY - pullStart;
            
            if (pullDistance > 80) {
                indicator.textContent = 'Refreshing...';
                setTimeout(() => {
                    location.reload();
                }, 500);
            }
            
            pulling = false;
            indicator.classList.remove('visible');
        });
    }
    
    // Form Validation
    setupFormValidation() {
        document.querySelectorAll('.mobile-form').forEach(form => {
            form.addEventListener('submit', (e) => {
                const inputs = form.querySelectorAll('.form-input');
                let isValid = true;
                
                inputs.forEach(input => {
                    if (input.hasAttribute('required') && !input.value.trim()) {
                        this.showError(input, 'This field is required');
                        isValid = false;
                    }
                    
                    if (input.type === 'email' && input.value) {
                        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                        if (!emailRegex.test(input.value)) {
                            this.showError(input, 'Invalid email format');
                            isValid = false;
                        }
                    }
                });
                
                if (!isValid) {
                    e.preventDefault();
                }
            });
        });
    }
    
    // Show Error on Input
    showError(input, message) {
        input.style.borderColor = 'var(--danger)';
        
        const existingError = input.parentElement.querySelector('.error-message');
        if (existingError) {
            existingError.remove();
        }
        
        const errorDiv = document.createElement('div');
        errorDiv.className = 'error-message';
        errorDiv.style.cssText = `
            color: var(--danger);
            font-size: var(--font-size-xs);
            margin-top: var(--spacing-xs);
        `;
        errorDiv.textContent = message;
        input.parentElement.appendChild(errorDiv);
        
        input.addEventListener('input', () => {
            input.style.borderColor = '';
            if (errorDiv) errorDiv.remove();
        }, { once: true });
    }
    
    // Toast Notifications
    setupToastNotifications() {
        window.showToast = (message, duration = 3000) => {
            const toast = document.createElement('div');
            toast.className = 'toast';
            toast.textContent = message;
            document.body.appendChild(toast);
            
            setTimeout(() => toast.classList.add('show'), 10);
            
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            }, duration);
        };
    }
    
    // Orientation Detection
    detectOrientation() {
        window.addEventListener('orientationchange', () => {
            setTimeout(() => {
                // Adjust layout for orientation change
                const header = document.querySelector('.app-header');
                const nav = document.querySelector('.mobile-nav');
                
                if (window.orientation === 90 || window.orientation === -90) {
                    header.style.height = '48px';
                    nav.style.height = '48px';
                } else {
                    header.style.height = '';
                    nav.style.height = '';
                }
            }, 100);
        });
    }
    
    // User Menu Toggle
    window.toggleUserMenu = () => {
        const menu = document.getElementById('userMenu');
        if (menu) {
            menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
        }
    };
}

// Initialize app when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    new MobileApp();
});

// Service Worker Registration for PWA
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // Silent fail - app works without service worker
        });
    });
}
