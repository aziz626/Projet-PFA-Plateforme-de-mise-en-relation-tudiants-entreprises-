/**
 * NextGen — Applications Filter Engine
 * Gère : filtrage par statut (chips) et recherche texte
 */
'use strict';

(function () {
    const state = {
        status: 'all',
        search: '',
        view: 'cards' // 'cards' | 'table'
    };

    const grid = document.getElementById('appsGrid');
    const tableRows = document.querySelectorAll('.app-row');
    const statusChips = document.querySelectorAll('#statusFilters .chip');
    const searchInput = document.getElementById('appSearchInput');
    const totalBadge = document.getElementById('appsTotalBadge');
    
    // View Toggles
    const btnViewCards = document.getElementById('viewCards');
    const btnViewTable = document.getElementById('viewTable');
    const cardView = document.getElementById('cardView');
    const tableView = document.getElementById('tableView');

    if (!grid && !tableRows.length) return;

    function applyFilters() {
        let visibleCount = 0;
        const searchTerm = state.search.toLowerCase();

        // Filter Cards
        const cards = grid.querySelectorAll('.app-card');
        cards.forEach(card => {
            const cardStatus = card.dataset.status;
            const cardText = card.innerText.toLowerCase();

            const statusOk = state.status === 'all' || cardStatus === state.status;
            const searchOk = state.search === '' || cardText.includes(searchTerm);

            const show = statusOk && searchOk;
            card.style.display = show ? '' : 'none';
            if (show) visibleCount++;
        });

        // Filter Table Rows
        tableRows.forEach(row => {
            const rowStatus = row.dataset.status;
            const rowText = row.innerText.toLowerCase();

            const statusOk = state.status === 'all' || rowStatus === state.status;
            const searchOk = state.search === '' || rowText.includes(searchTerm);

            row.style.display = statusOk && searchOk ? '' : 'none';
        });

        // Update Counter
        if (totalBadge) totalBadge.textContent = visibleCount;

        // Toggle Empty State
        updateEmptyState(visibleCount);
    }

    function updateEmptyState(count) {
        let emptyEl = document.querySelector('.empty-state-wrap');
        if (count === 0) {
            if (!emptyEl) {
                const wrap = document.createElement('div');
                wrap.className = 'empty-state-wrap';
                wrap.innerHTML = `
                    <div class="empty-state-icon"><i class="bi bi-search"></i></div>
                    <div class="empty-state-title">No applications found</div>
                    <p class="empty-state-sub">Try adjusting your filters or search terms.</p>
                `;
                grid.appendChild(wrap);
            } else {
                emptyEl.style.display = '';
            }
        } else {
            if (emptyEl) emptyEl.style.display = 'none';
        }
    }

    // Status Chips Events
    statusChips.forEach(chip => {
        chip.addEventListener('click', function () {
            statusChips.forEach(c => c.classList.remove('active'));
            this.classList.add('active');
            state.status = this.dataset.status;
            applyFilters();
        });
    });

    // Search Input Events
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            state.search = this.value.trim();
            applyFilters();
        });
    }

    // View Toggle Events
    if (btnViewCards && btnViewTable) {
        btnViewCards.addEventListener('click', () => {
            btnViewCards.classList.add('active');
            btnViewTable.classList.remove('active');
            cardView.style.display = '';
            tableView.style.display = 'none';
            state.view = 'cards';
        });

        btnViewTable.addEventListener('click', () => {
            btnViewTable.classList.add('active');
            btnViewCards.classList.remove('active');
            cardView.style.display = 'none';
            tableView.style.display = '';
            state.view = 'table';
        });
    }

    // Initialize
    applyFilters();
})();
