/**
 * modern-navbar.js (Non-AJAX version)
 * Handles simple UI interactions for the PHP-rendered navbar.
 */
document.addEventListener('DOMContentLoaded', () => {
    // --- Theme Logic ---
    const themeBtn = document.getElementById('themeToggleBtn');
    if (themeBtn) {
        let currentTheme = localStorage.getItem('nextgen_theme') || 'original';
        const applyTheme = (theme) => {
            document.documentElement.setAttribute('data-theme', theme);
            themeBtn.innerHTML = theme === 'dark'
                ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/></svg>'
                : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>';
        };
        applyTheme(currentTheme);

        themeBtn.addEventListener('click', () => {
            currentTheme = currentTheme === 'original' ? 'dark' : 'original';
            applyTheme(currentTheme);
            localStorage.setItem('nextgen_theme', currentTheme);
            themeBtn.style.transform = 'scale(1.2) rotate(15deg)';
            setTimeout(() => themeBtn.style.transform = 'scale(1) rotate(0deg)', 200);
        });
    }

    // --- Mobile Menu ---
    const mobileToggle = document.getElementById('mobileMenuToggle');
    const navContent = document.querySelector('.navbar-nav');
    const navRight = document.querySelector('.navbar-right');
    if (mobileToggle) {
        mobileToggle.addEventListener('click', () => {
            navContent.classList.toggle('active-mobile');
            navRight.classList.toggle('active-mobile');
            const svg = mobileToggle.querySelector('svg');
            if (navContent.classList.contains('active-mobile')) {
                svg.innerHTML = '<path d="M18 6L6 18M6 6l12 12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>';
            } else {
                svg.innerHTML = '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>';
            }
        });
    }

    // --- Magnetic Nav ---
    const navList = document.querySelector('.navbar-nav');
    if (navList) {
        let indicator = document.createElement('div');
        indicator.className = 'nav-indicator';
        navList.appendChild(indicator);

        const links = navList.querySelectorAll('.nav-link');
        const activeLink = navList.querySelector('.nav-link.active');

        const updateIndicator = (el) => {
            if (!el) {
                if (activeLink) updateIndicator(activeLink);
                else indicator.style.opacity = '0';
                return;
            }
            indicator.style.opacity = '1';
            indicator.style.width   = `${el.offsetWidth}px`;
            indicator.style.left    = `${el.offsetLeft}px`;
            indicator.style.top     = `${el.offsetTop + el.offsetHeight - 3}px`;
        };

        if (activeLink) setTimeout(() => updateIndicator(activeLink), 100);

        links.forEach(link => {
            link.addEventListener('mouseenter', () => updateIndicator(link));
            link.addEventListener('mouseleave', () => updateIndicator(activeLink));
        });
    }

    // --- Search Animation ---
    const searchWrapper = document.getElementById('searchWrapper');
    const searchInput = document.getElementById('globalSearchInput');
    const searchClose = document.getElementById('searchClose');

    if (searchWrapper && searchInput) {
        // Expand on click
        searchWrapper.addEventListener('click', (e) => {
            if (e.target.closest('#searchClose')) return;
            searchWrapper.classList.add('expanded');
            searchInput.focus();
        });

        // Close on close icon click
        if (searchClose) {
            searchClose.addEventListener('click', (e) => {
                e.stopPropagation();
                searchWrapper.classList.remove('expanded');
                searchInput.value = '';
            });
        }

        // Close on blur if empty
        searchInput.addEventListener('blur', () => {
            if (searchInput.value.trim() === '') {
                searchWrapper.classList.remove('expanded');
            }
        });

        // Handle Escape key
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                searchWrapper.classList.remove('expanded');
                searchInput.blur();
            }
        });
    }

    // --- Dynamic Notifications (REMOVED AJAX per request) ---
    // The notification count is now rendered directly by PHP in the navbar.

    // --- Scroll State ---
    window.addEventListener('scroll', () => {
        const nav = document.querySelector('.top-navbar');
        if (window.scrollY > 20) nav?.classList.add('scrolled');
        else nav?.classList.remove('scrolled');
    });
});
