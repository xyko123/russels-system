/**
 * Global JavaScript Helpers
 * Russel's Glass, Wood and Metals Management System
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Sidebar Toggle Button + Mobile Backdrop
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');

    if (sidebarToggle && sidebar) {
        let backdrop = document.getElementById('sidebarBackdrop');
        if (!backdrop) {
            backdrop = document.createElement('div');
            backdrop.id = 'sidebarBackdrop';
            document.body.appendChild(backdrop);
        }

        const closeMobileSidebar = () => {
            sidebar.classList.remove('toggled');
            backdrop.classList.remove('show');
        };

        sidebarToggle.addEventListener('click', function (e) {
            e.preventDefault();
            const isOpen = sidebar.classList.toggle('toggled');
            if (window.innerWidth < 992) {
                backdrop.classList.toggle('show', isOpen);
            }
        });

        backdrop.addEventListener('click', closeMobileSidebar);
        window.addEventListener('resize', function () {
            if (window.innerWidth >= 992) {
                backdrop.classList.remove('show');
            }
        });
    }

    // 2. Initialize DataTables automatically if loaded
    if (typeof $.fn.dataTable !== 'undefined') {
        $('.datatable').DataTable({
            responsive: true,
            pageLength: 10,
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search records...",
                lengthMenu: "Show _MENU_ entries"
            },
            order: [] // Preserve default server-side order
        });
    }

    // 3. Auto-dismiss alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) {
                bsAlert.close();
            }
        }, 5000);
    });

    // 4. Dark / Light Theme Mode Handling
    const themeKey = 'russels_theme';

    function applyTheme(theme) {
        const isDark = (theme === 'dark');
        if (isDark) {
            document.body.classList.add('dark-mode');
            document.documentElement.classList.add('dark-mode');
        } else {
            document.body.classList.remove('dark-mode');
            document.documentElement.classList.remove('dark-mode');
        }

        const icon = document.getElementById('themeToggleIcon');
        const text = document.getElementById('themeToggleText');
        if (icon) {
            if (isDark) {
                icon.className = 'fa-solid fa-sun text-warning';
                if (text) text.textContent = 'Light';
            } else {
                icon.className = 'fa-solid fa-moon text-secondary';
                if (text) text.textContent = 'Dark';
            }
        }
    }

    // Apply active theme immediately on DOM load
    const activeTheme = localStorage.getItem(themeKey) || 'light';
    applyTheme(activeTheme);

    const themeToggleBtn = document.getElementById('themeToggleBtn');
    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', function (e) {
            e.preventDefault();
            const currentTheme = localStorage.getItem(themeKey) || 'light';
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            localStorage.setItem(themeKey, newTheme);
            applyTheme(newTheme);
        });
    }
});

/**
 * Confirm dangerous action (like delete or cancel)
 */
function confirmAction(message) {
    return confirm(message || 'Are you sure you want to proceed with this action?');
}

/**
 * Calculate Square Feet from Width and Height in inches
 * Standard glass and board formula: (W x H) / 144
 */
function calculateSqFt(widthInches, heightInches) {
    const w = parseFloat(widthInches) || 0;
    const h = parseFloat(heightInches) || 0;
    return (w * h) / 144;
}

/**
 * Format number to Philippine currency string
 */
function formatPeso(amount) {
    return '₱ ' + parseFloat(amount || 0).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}
