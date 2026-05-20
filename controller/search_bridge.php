<?php
/**
 * search_bridge.php — PHP ↔ Python Search Engine Bridge
 * =======================================================
 * Drop this file in /controller/ and include it from any PHP page that
 * has a search bar.  It makes cURL requests to the Python API server
 * running on 127.0.0.1:5000.
 *
 * Usage (from any PHP view):
 * ------------------------------------------------------------------
 *   require_once __DIR__ . '/search_bridge.php';
 *
 *   // Full-text search (returns assoc array)
 *   $results = search_engine_query('python developer', type: 'offer');
 *
 *   // Offer-specific search with filters
 *   $results = search_engine_query('machine learning', type: 'offer', filters: [
 *       'offer_type' => 'internship',
 *       'location'   => 'Paris',
 *   ]);
 *
 *   // Student search (company side)
 *   $results = search_engine_query('data science', type: 'student', filters: [
 *       'specialty'  => 'Computer Science',
 *       'university' => 'ESPRIT',
 *   ]);
 *
 *   // Admin user search
 *   $results = search_engine_query($_GET['search'] ?? '', type: 'student,company');
 *
 *   // Autocomplete suggestions (returns plain string array)
 *   $suggestions = search_engine_suggest('pyt', type: 'offer');
 *
 *   // Check if the API server is running
 *   $running = search_engine_is_available();
 * ------------------------------------------------------------------
 *
 * Fallback behaviour:
 *   If the Python API server is not running, every function returns
 *   an empty result set so the PHP pages degrade gracefully to their
 *   existing SQL-based search without throwing errors.
 */

/** Base URL of the Python search API server */
define('SEARCH_API_BASE', 'http://127.0.0.1:5000');

/** cURL timeout in seconds (keep low — fast fail preferred over hang) */
define('SEARCH_API_TIMEOUT', 3);


// ──────────────────────────────────────────────────────────────────────────
// Core HTTP helper
// ──────────────────────────────────────────────────────────────────────────

/**
 * Perform a GET request to the search API and decode the JSON response.
 *
 * @param string $endpoint  Path such as "/search" or "/suggest".
 * @param array  $params    Query parameters as an associative array.
 * @return array|null       Decoded JSON as PHP array, or null on failure.
 */
function search_api_get(string $endpoint, array $params = []): ?array
{
    $url = SEARCH_API_BASE . $endpoint;
    if (!empty($params)) {
        $url .= '?' . http_build_query($params);
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => SEARCH_API_TIMEOUT,
        CURLOPT_CONNECTTIMEOUT => 1,
        CURLOPT_HTTPHEADER     => ['Accept: application/json'],
    ]);
    $raw      = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false || $httpCode !== 200) {
        return null;
    }
    return json_decode($raw, true) ?? null;
}


// ──────────────────────────────────────────────────────────────────────────
// Public API
// ──────────────────────────────────────────────────────────────────────────

/**
 * Run a full-text search against the Python engine.
 *
 * @param string $query   User query string.
 * @param string $type    Comma-separated document types: "offer", "student",
 *                        "course", "company", or any combination.
 *                        Leave empty to search all types.
 * @param array  $filters Structured filters as field => value pairs.
 *                        These are appended as additional query parameters.
 * @param int    $page    1-based page number.
 * @param int    $size    Results per page (max 100).
 *
 * @return array  SearchResponse array with keys:
 *                  - results (array of document dicts + _score + _highlights)
 *                  - total   (int)
 *                  - page, page_size, total_pages
 *                  - took_ms
 *                  - error (string, only set when the API is unavailable)
 */
function search_engine_query(
    string $query,
    string $type    = '',
    array  $filters = [],
    int    $page    = 1,
    int    $size    = 20
): array {
    $params = ['q' => $query, 'page' => $page, 'size' => $size];
    if ($type !== '') {
        $params['type'] = $type;
    }
    // Merge structured filters into query params
    foreach ($filters as $field => $value) {
        $params[$field] = $value;
    }

    $response = search_api_get('/search', $params);

    if ($response === null) {
        // API not available — return an empty-but-valid structure
        return [
            'results'     => [],
            'total'       => 0,
            'page'        => $page,
            'page_size'   => $size,
            'total_pages' => 0,
            'took_ms'     => 0,
            'error'       => 'search_api_unavailable',
        ];
    }
    return $response;
}


/**
 * Fetch autocomplete suggestions from the Python engine.
 *
 * @param string $prefix User-typed prefix (min 2 chars for useful results).
 * @param string $type   Document type(s) to restrict suggestions to.
 * @param int    $limit  Maximum number of suggestions (default 8).
 *
 * @return string[]  Array of suggestion strings, empty on failure.
 */
function search_engine_suggest(string $prefix, string $type = '', int $limit = 8): array
{
    if (strlen(trim($prefix)) < 2) {
        return [];
    }
    $params = ['q' => $prefix, 'limit' => $limit];
    if ($type !== '') {
        $params['type'] = $type;
    }
    $response = search_api_get('/suggest', $params);
    return $response['suggestions'] ?? [];
}


/**
 * Check whether the Python search API server is reachable.
 *
 * @return bool  True if the /health endpoint responds with HTTP 200.
 */
function search_engine_is_available(): bool
{
    return search_api_get('/health') !== null;
}


/**
 * Retrieve index statistics from the running API server.
 *
 * @return array|null  Stats dict or null if server is down.
 */
function search_engine_stats(): ?array
{
    return search_api_get('/stats');
}


// ──────────────────────────────────────────────────────────────────────────
// Convenience wrappers — one per search bar context
// ──────────────────────────────────────────────────────────────────────────

/**
 * Search offers (student offers.php search bar).
 *
 * @param string $query      Free-text query.
 * @param string $offerType  "internship" | "job" | "freelance" | "alternance" | ""
 * @param string $location   City filter.
 * @param bool   $remoteOnly Only return remote offers.
 * @param int    $page       Page number.
 *
 * @return array SearchResponse.
 */
function search_offers(
    string $query      = '',
    string $offerType  = '',
    string $location   = '',
    bool   $remoteOnly = false,
    int    $page       = 1
): array {
    $filters = [];
    if ($offerType  !== '') $filters['offer_type'] = $offerType;
    if ($location   !== '') $filters['location']   = $location;
    if ($remoteOnly)        $filters['remote']     = 'true';

    return search_engine_query($query, type: 'offer', filters: $filters, page: $page);
}


/**
 * Search students (company students_search.php search bar).
 *
 * @param string $query      Free-text query (name, bio, skills).
 * @param string $specialty  Exact specialty filter.
 * @param string $university Exact university filter.
 * @param string $xpLevel    "Bronze" | "Silver" | "Gold" | "Platinum" | "Diamond" | ""
 * @param int    $page       Page number.
 *
 * @return array SearchResponse.
 */
function search_students(
    string $query      = '',
    string $specialty  = '',
    string $university = '',
    string $xpLevel    = '',
    int    $page       = 1
): array {
    $filters = [];
    if ($specialty  !== '') $filters['specialty']  = $specialty;
    if ($university !== '') $filters['university'] = $university;
    if ($xpLevel    !== '') $filters['xp_level']  = $xpLevel;

    return search_engine_query($query, type: 'student', filters: $filters, page: $page);
}


/**
 * Search courses (student courses.php search bar).
 *
 * @param string $query    Free-text query (title, description, category).
 * @param string $category Course category filter.
 * @param string $level    Difficulty level filter.
 * @param bool   $freeOnly Only free courses.
 * @param int    $page     Page number.
 *
 * @return array SearchResponse.
 */
function search_courses(
    string $query    = '',
    string $category = '',
    string $level    = '',
    bool   $freeOnly = false,
    int    $page     = 1
): array {
    $filters = ['status' => 'approved'];
    if ($category !== '') $filters['category'] = $category;
    if ($level    !== '') $filters['level']    = $level;
    if ($freeOnly)        $filters['is_paid']  = 'false';

    return search_engine_query($query, type: 'course', filters: $filters, page: $page);
}


/**
 * Search users (admin users.php search bar).
 *
 * @param string $query      Free-text query (name, email).
 * @param string $role       "student" | "company" | "all"
 * @param int    $page       Page number.
 *
 * @return array SearchResponse.
 */
function search_admin_users(
    string $query = '',
    string $role  = 'all',
    int    $page  = 1
): array {
    $type = match ($role) {
        'student' => 'student',
        'company' => 'company',
        default   => 'student,company',
    };
    return search_engine_query($query, type: $type, page: $page, size: 50);
}
