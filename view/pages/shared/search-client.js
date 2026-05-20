/**
 * search-client.js — Universal Search Client
 * ============================================
 * Drop this script into any page that has a search bar and call
 * `SearchClient.connect(inputId, resultsId, options)`.
 *
 * It handles:
 *   - Debounced live search as the user types
 *   - Autocomplete dropdown suggestions
 *   - Result rendering (basic, overridable)
 *   - Loading and error states
 *   - Fallback to "" (empty state) when the API is unreachable
 *
 * Usage examples
 * --------------
 * <!-- Student offers page -->
 * <script>
 *   SearchClient.connect('offerSearchInput', 'offersGrid', {
 *     type: 'offer',
 *     renderResult: (r) => document.querySelector(`[data-id="${r.doc_id}"]`),
 *     onResults: (results, total) => {
 *       document.getElementById('offersCount').textContent = total;
 *       // show / hide existing PHP-rendered cards
 *       document.querySelectorAll('.offer-card').forEach(card => {
 *         const hit = results.find(r => String(r.doc_id) === card.dataset.id);
 *         card.style.display = hit ? '' : 'none';
 *       });
 *     },
 *   });
 * </script>
 *
 * <!-- Admin users page -->
 * <script>
 *   SearchClient.connect('search', null, {
 *     type: 'student,company',
 *     debounce: 400,
 *     onResults: (results, total) => {
 *       document.querySelector('.user-count').textContent = total + ' users found';
 *     },
 *   });
 * </script>
 *
 * <!-- Autocomplete only -->
 * <script>
 *   SearchClient.autocomplete('courseSearch', {
 *     type: 'course',
 *     onSelect: (suggestion) => { ... },
 *   });
 * </script>
 */

(function (global) {
  'use strict';

  /** Base URL of the Python search API */
  const API_BASE = 'http://127.0.0.1:5000';

  // ─── Utility ────────────────────────────────────────────────────────────

  /**
   * Debounce a function call.
   * @param {Function} fn  - Function to debounce.
   * @param {number}   ms  - Wait time in milliseconds.
   * @returns {Function}
   */
  function debounce(fn, ms) {
    let timer;
    return function (...args) {
      clearTimeout(timer);
      timer = setTimeout(() => fn.apply(this, args), ms);
    };
  }

  /**
   * Build a URL with query parameters.
   * @param {string} endpoint
   * @param {Object} params
   * @returns {string}
   */
  function buildUrl(endpoint, params) {
    const url = new URL(API_BASE + endpoint);
    Object.entries(params).forEach(([k, v]) => {
      if (v !== undefined && v !== null && v !== '') {
        url.searchParams.set(k, v);
      }
    });
    return url.toString();
  }

  /**
   * Perform a fetch request with a fast timeout.
   * Resolves to null on network error (API unavailable).
   */
  async function apiGet(endpoint, params = {}) {
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 3000);
    try {
      const res = await fetch(buildUrl(endpoint, params), {
        signal: controller.signal,
        headers: { Accept: 'application/json' },
      });
      clearTimeout(timeout);
      if (!res.ok) return null;
      return await res.json();
    } catch {
      clearTimeout(timeout);
      return null;
    }
  }

  // ─── Core search function ───────────────────────────────────────────────

  /**
   * Execute a search query against the Python API.
   *
   * @param {string} query   - User query.
   * @param {Object} options - { type, filters, page, size }
   * @returns {Promise<Object|null>}  SearchResponse or null.
   */
  async function search(query, options = {}) {
    const params = {
      q:    query,
      type: options.type    || '',
      page: options.page    || 1,
      size: options.size    || 20,
      ...options.filters,
    };
    return apiGet('/search', params);
  }

  /**
   * Fetch autocomplete suggestions.
   *
   * @param {string} prefix  - Typed prefix.
   * @param {Object} options - { type, limit }
   * @returns {Promise<string[]>}
   */
  async function suggest(prefix, options = {}) {
    if (!prefix || prefix.length < 2) return [];
    const data = await apiGet('/suggest', {
      q:     prefix,
      type:  options.type  || '',
      limit: options.limit || 8,
    });
    return data?.suggestions ?? [];
  }

  // ─── Autocomplete dropdown ─────────────────────────────────────────────

  /**
   * Attach a live autocomplete dropdown to an input element.
   *
   * @param {string|HTMLElement} inputEl  - Input element or its ID.
   * @param {Object}             options
   *   @param {string}   options.type     - Document type filter.
   *   @param {number}   options.debounce - Debounce ms (default 200).
   *   @param {number}   options.limit    - Max suggestions (default 8).
   *   @param {Function} options.onSelect - Called with the selected suggestion string.
   */
  function autocomplete(inputEl, options = {}) {
    if (typeof inputEl === 'string') {
      inputEl = document.getElementById(inputEl);
    }
    if (!inputEl) return;

    const debounceMs = options.debounce ?? 200;
    const limit = options.limit ?? 8;

    // Create dropdown container
    const dropdown = document.createElement('ul');
    dropdown.className = 'ng-search-suggestions';
    Object.assign(dropdown.style, {
      position:        'absolute',
      top:             '100%',
      left:            '0',
      right:           '0',
      background:      'var(--surface, #1a1a2e)',
      border:          '1px solid var(--border, #2d2d4e)',
      borderTop:       'none',
      borderRadius:    '0 0 12px 12px',
      listStyle:       'none',
      margin:          '0',
      padding:         '4px 0',
      zIndex:          '9999',
      display:         'none',
      maxHeight:       '260px',
      overflowY:       'auto',
      boxShadow:       '0 8px 32px rgba(0,0,0,.3)',
    });

    // Wrap input in a relative container (if not already)
    const wrapper = inputEl.parentElement;
    if (getComputedStyle(wrapper).position === 'static') {
      wrapper.style.position = 'relative';
    }
    wrapper.appendChild(dropdown);

    function showSuggestions(items) {
      dropdown.innerHTML = '';
      if (!items.length) { dropdown.style.display = 'none'; return; }
      items.forEach((text) => {
        const li = document.createElement('li');
        li.textContent = text;
        Object.assign(li.style, {
          padding:    '10px 16px',
          cursor:     'pointer',
          fontSize:   '14px',
          color:      'var(--text, #e2e8f0)',
          transition: 'background 0.15s',
        });
        li.addEventListener('mouseenter', () => li.style.background = 'var(--surface2, #2d2d4e)');
        li.addEventListener('mouseleave', () => li.style.background = '');
        li.addEventListener('mousedown', (e) => {
          e.preventDefault();
          inputEl.value = text;
          dropdown.style.display = 'none';
          if (options.onSelect) options.onSelect(text);
          inputEl.dispatchEvent(new Event('input'));
        });
        dropdown.appendChild(li);
      });
      dropdown.style.display = 'block';
    }

    const doSuggest = debounce(async (val) => {
      const items = await suggest(val, { type: options.type, limit });
      showSuggestions(items);
    }, debounceMs);

    inputEl.addEventListener('input', () => doSuggest(inputEl.value));
    inputEl.addEventListener('blur', () => setTimeout(() => { dropdown.style.display = 'none'; }, 150));
    inputEl.addEventListener('focus', () => { if (inputEl.value.length >= 2) doSuggest(inputEl.value); });
  }

  // ─── Full connect helper ────────────────────────────────────────────────

  /**
   * Connect an input element to the search engine.
   *
   * This is the main entry point for wiring up a search bar.
   * It handles debouncing, the API call, and delegates rendering
   * to the `onResults` callback (which you override per page).
   *
   * @param {string|HTMLElement} inputEl   - Search input element or its ID.
   * @param {string|HTMLElement|null} _     - (unused, kept for back-compat)
   * @param {Object}             options
   *   @param {string}   options.type           - Document type(s).
   *   @param {Object}   options.filters        - Static structured filters.
   *   @param {number}   options.debounce       - Debounce ms (default 300).
   *   @param {number}   options.page           - Page number (default 1).
   *   @param {number}   options.size           - Page size (default 20).
   *   @param {boolean}  options.enableSuggest  - Enable autocomplete (default true).
   *   @param {Function} options.onResults      - Called with (results[], total).
   *   @param {Function} options.onError        - Called when API unreachable.
   *   @param {Function} options.onLoading      - Called with (true/false) on load state.
   */
  function connect(inputEl, _, options = {}) {
    if (typeof inputEl === 'string') {
      inputEl = document.getElementById(inputEl);
    }
    if (!inputEl) return;

    const debounceMs     = options.debounce      ?? 300;
    const enableSuggest  = options.enableSuggest ?? true;
    const onResults      = options.onResults     ?? (() => {});
    const onError        = options.onError       ?? (() => {});
    const onLoading      = options.onLoading     ?? (() => {});

    if (enableSuggest) {
      autocomplete(inputEl, {
        type:     options.type,
        onSelect: (val) => onResults([], 0, val),
      });
    }

    const doSearch = debounce(async (query) => {
      onLoading(true);
      const response = await search(query, {
        type:    options.type,
        filters: options.filters || {},
        page:    options.page    || 1,
        size:    options.size    || 20,
      });
      onLoading(false);

      if (!response) {
        onError('Search API unavailable — showing all results');
        return;
      }
      onResults(response.results, response.total, query);
    }, debounceMs);

    inputEl.addEventListener('input', () => doSearch(inputEl.value.trim()));
  }

  // ─── Public surface ─────────────────────────────────────────────────────

  global.SearchClient = { search, suggest, connect, autocomplete, apiGet };

})(window);
