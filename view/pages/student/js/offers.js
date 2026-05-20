/**
 * NextGen — Offers Filter Engine
 * Gère : filtres par type, ville, texte, tabs (all/favorites/applied), reset
 */
'use strict';

(function () {

    /* ── État courant des filtres ───────────────────── */
    const state = {
        tab:    'all',       // 'all' | 'favorites' | 'applied'
        type:   'all',       // 'all' | 'Internship' | 'Job' | 'Freelance' | 'Alternance'
        city:   'all',       // 'all' | ville exacte
        search: ''           // texte libre
    };

    /* ── Sélecteurs DOM ─────────────────────────────── */
    const grid       = document.getElementById('offersGrid');
    const countBadge = document.getElementById('offersCount');
    const typeChips  = document.querySelectorAll('#typeFilters .chip');
    const citySelect = document.getElementById('cityFilter');
    const resetBtn   = document.getElementById('resetFilters');
    const searchInput= document.getElementById('offerSearchInput'); // nouveau champ
    const tabAll     = document.getElementById('tabAll');
    const tabFav     = document.getElementById('tabFav');
    const tabApplied = document.getElementById('tabApplied');

    if (!grid) return; // page non concernée

    /* ── Fonction principale de filtrage ────────────── */
    function applyFilters() {
        const cards = grid.querySelectorAll('.offer-card');
        let visible = 0;

        cards.forEach(card => {
            const cardType    = (card.dataset.type    || '').trim();
            const cardCity    = (card.dataset.city    || '').trim().toLowerCase();
            const isFav       = card.classList.contains('is-favorited');
            const isApplied   = card.classList.contains('is-applied');

            // Texte de la card pour la recherche
            const cardText    = card.innerText.toLowerCase();

            /* ── Test tab ── */
            let tabOk = true;
            if (state.tab === 'favorites') tabOk = isFav;
            if (state.tab === 'applied')   tabOk = isApplied;

            /* ── Test type ── */
            const typeOk = state.type === 'all' || cardType === state.type;

            /* ── Test ville ── */
            const cityOk = state.city === 'all' ||
                           cardCity.includes(state.city.toLowerCase());

            /* ── Test recherche texte ── */
            const searchOk = state.search === '' ||
                             cardText.includes(state.search.toLowerCase());

            /* ── Résultat ── */
            const show = tabOk && typeOk && cityOk && searchOk;
            card.style.display = show ? '' : 'none';

            // Animation d'entrée
            if (show) {
                card.style.animation = 'none';
                requestAnimationFrame(() => {
                    card.style.animation = '';
                });
                visible++;
            }
        });

        // Mettre à jour le compteur
        if (countBadge) countBadge.textContent = visible;

        // Afficher message "aucun résultat"
        updateEmptyState(visible);
    }

    /* ── Message aucun résultat ─────────────────────── */
    function updateEmptyState(count) {
        let emptyEl = document.getElementById('offersEmpty');

        if (count === 0) {
            if (!emptyEl) {
                emptyEl = document.createElement('div');
                emptyEl.id = 'offersEmpty';
                emptyEl.innerHTML = `
                    <div style="
                        grid-column: 1/-1;
                        text-align: center;
                        padding: 60px 20px;
                        color: var(--text-muted, #888);
                    ">
                        <div style="font-size:48px; margin-bottom:12px;">🔍</div>
                        <div style="font-size:18px; font-weight:700; margin-bottom:6px;">Aucune offre trouvée</div>
                        <div style="font-size:14px;">Essayez de modifier vos filtres ou votre recherche</div>
                        <button onclick="resetAllFilters()" style="
                            margin-top:16px;
                            padding:10px 20px;
                            border-radius:12px;
                            background:var(--accent, #00d2ff);
                            color:#fff;
                            border:none;
                            font-weight:700;
                            cursor:pointer;
                        ">Réinitialiser les filtres</button>
                    </div>
                `;
                grid.appendChild(emptyEl);
            }
            emptyEl.style.display = '';
        } else {
            if (emptyEl) emptyEl.style.display = 'none';
        }
    }

    /* ── Boutons TYPE chips ─────────────────────────── */
    typeChips.forEach(chip => {
        chip.addEventListener('click', function () {
            // Retirer la classe active de tous
            typeChips.forEach(c => c.classList.remove('active'));
            // Ajouter active sur celui cliqué
            this.classList.add('active');
            // Mettre à jour l'état
            state.type = this.dataset.type || 'all';
            applyFilters();
        });
    });

    /* ── Select VILLE ───────────────────────────────── */
    if (citySelect) {
        // Remplir dynamiquement les villes depuis les cards
        populateCityDropdown();

        citySelect.addEventListener('change', function () {
            state.city = this.value;
            applyFilters();
        });
    }

    /* ── Remplissage dynamique du dropdown ville ─────── */
    function populateCityDropdown() {
        if (!citySelect) return;
        const cards = grid.querySelectorAll('.offer-card');
        const cities = new Set();

        cards.forEach(card => {
            const city = (card.dataset.city || '').trim();
            if (city && city !== '') cities.add(city);
        });

        // Vider les options existantes (garder "Toutes les villes")
        while (citySelect.options.length > 1) citySelect.remove(1);

        // Ajouter les villes trouvées
        [...cities].sort().forEach(city => {
            const opt = document.createElement('option');
            opt.value = city;
            opt.textContent = city;
            citySelect.appendChild(opt);
        });
    }

    /* ── Input RECHERCHE texte ──────────────────────── */
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            state.search = this.value.trim();
            applyFilters();
        });

        // Touche Escape vide la recherche
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                this.value = '';
                state.search = '';
                applyFilters();
            }
        });
    }

    /* ── Tabs (All / Favoris / Postulées) ───────────── */
    function setActiveTab(tab) {
        state.tab = tab;
        // Reset styles tabs
        [tabAll, tabFav, tabApplied].forEach(t => t && t.classList.remove('active'));
        if (tab === 'all'       && tabAll)     tabAll.classList.add('active');
        if (tab === 'favorites' && tabFav)     tabFav.classList.add('active');
        if (tab === 'applied'   && tabApplied) tabApplied.classList.add('active');
        applyFilters();
    }

    if (tabAll)     tabAll.addEventListener('click',     () => setActiveTab('all'));
    if (tabFav)     tabFav.addEventListener('click',     () => setActiveTab('favorites'));
    if (tabApplied) tabApplied.addEventListener('click', () => setActiveTab('applied'));

    // Remplacer les onclick="switchTab(...)" existants dans le HTML par les event listeners ci-dessus
    // (les onclick en HTML seront supprimés dans offers.php — voir FIX 2)

    /* ── Bouton RESET ───────────────────────────────── */
    window.resetAllFilters = function () {
        state.tab    = 'all';
        state.type   = 'all';
        state.city   = 'all';
        state.search = '';

        typeChips.forEach(c => c.classList.remove('active'));
        const allChip = document.querySelector('#typeFilters .chip[data-type="all"]');
        if (allChip) allChip.classList.add('active');

        if (citySelect)  citySelect.value  = 'all';
        if (searchInput) searchInput.value = '';

        [tabAll, tabFav, tabApplied].forEach(t => t && t.classList.remove('active'));
        if (tabAll) tabAll.classList.add('active');

        applyFilters();
    };

    if (resetBtn) resetBtn.addEventListener('click', window.resetAllFilters);

    /* ── Init au chargement ─────────────────────────── */
    applyFilters();

    // Lire le paramètre GET ?search= venant de la navbar (si encore présent)
    const urlSearch = new URLSearchParams(window.location.search).get('search');
    if (urlSearch && searchInput) {
        searchInput.value = urlSearch;
        state.search = urlSearch.trim().toLowerCase();
        applyFilters();
    }

})();
