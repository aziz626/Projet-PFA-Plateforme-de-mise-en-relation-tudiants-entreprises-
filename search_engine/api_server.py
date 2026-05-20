"""
api_server.py — Lightweight HTTP Search API
=============================================
Exposes the SearchEngine over HTTP so that every PHP search bar in the
NextGen project can query it via a simple fetch/XHR call.

Endpoints
---------
GET /search?q=<query>&type=<type>&page=<n>&size=<n>[&<filter>=<value>]
    Full-text search. Returns JSON SearchResponse.

GET /suggest?q=<prefix>&type=<type>
    Autocomplete suggestions. Returns JSON list of strings.

GET /stats
    Index statistics. Returns JSON.

POST /rebuild
    Rebuilds the index from the live database (admin-protected).

Running
-------
    python api_server.py
    # or with a custom port:
    python api_server.py --port 5001

The server binds to 127.0.0.1:5000 by default (localhost-only — safe
behind XAMPP's Apache).

Connecting from PHP / JavaScript
---------------------------------
In any PHP page or JS file, call:

    fetch("http://127.0.0.1:5000/search?q=python&type=offer")
        .then(r => r.json())
        .then(data => console.log(data.results));

Or from PHP (cURL):

    $response = file_get_contents(
        "http://127.0.0.1:5000/search?q=" . urlencode($query) . "&type=offer"
    );
    $data = json_decode($response, true);
"""

from __future__ import annotations

import argparse
import json
import logging
import os
import sys
import time
from http.server import BaseHTTPRequestHandler, HTTPServer
from pathlib import Path
from typing import Any, Dict
from urllib.parse import parse_qs, urlparse

# ---------------------------------------------------------------------------
# Make sure the package is importable when running this file directly
# ---------------------------------------------------------------------------
sys.path.insert(0, str(Path(__file__).parent.parent))

from search_engine import SearchEngine, build_index_from_db
from search_engine.indexer import Indexer

# ---------------------------------------------------------------------------
# Logging configuration
# ---------------------------------------------------------------------------
logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [%(levelname)s] %(name)s — %(message)s",
    datefmt="%H:%M:%S",
)
logger = logging.getLogger("nextgen.api")

# ---------------------------------------------------------------------------
# Global engine (loaded once at startup)
# ---------------------------------------------------------------------------
INDEX_PATH = Path(__file__).parent / "index.json"
_engine: SearchEngine | None = None

# ---------------------------------------------------------------------------
# Admin token for the /rebuild endpoint (change this before deploying!)
# ---------------------------------------------------------------------------
ADMIN_TOKEN = os.environ.get("SEARCH_ADMIN_TOKEN", "nextgen-secret-2024")


def get_engine() -> SearchEngine:
    """Return the global engine, loading the index from disk if needed."""
    global _engine
    if _engine is None:
        if INDEX_PATH.exists():
            logger.info("Loading index from %s …", INDEX_PATH)
            idx = Indexer.load(INDEX_PATH)
        else:
            logger.warning("No saved index found — building from database …")
            idx = build_index_from_db(save_path=str(INDEX_PATH))
        _engine = SearchEngine(idx)
        logger.info("Engine ready. %s", _engine.stats())
    return _engine


# ===========================================================================
# Request handler
# ===========================================================================

class SearchHandler(BaseHTTPRequestHandler):
    """HTTP request handler for the NextGen Search API."""

    # Suppress default request log noise (we have our own logger)
    def log_message(self, format, *args):  # noqa: A002
        pass

    # ------------------------------------------------------------------
    # GET
    # ------------------------------------------------------------------

    def do_GET(self):  # noqa: N802
        parsed = urlparse(self.path)
        params = parse_qs(parsed.query, keep_blank_values=False)

        def get(key: str, default: str = "") -> str:
            return params.get(key, [default])[0]

        try:
            if parsed.path == "/search":
                self._handle_search(get)
            elif parsed.path == "/suggest":
                self._handle_suggest(get)
            elif parsed.path == "/stats":
                self._handle_stats()
            elif parsed.path in ("/", "/health"):
                self._json({"status": "ok", "service": "NextGen Search API"})
            else:
                self._error(404, "Endpoint not found")
        except Exception as exc:
            logger.exception("Unhandled error: %s", exc)
            self._error(500, str(exc))

    # ------------------------------------------------------------------
    # POST
    # ------------------------------------------------------------------

    def do_POST(self):  # noqa: N802
        parsed = urlparse(self.path)

        if parsed.path == "/rebuild":
            token = self.headers.get("X-Admin-Token", "")
            if token != ADMIN_TOKEN:
                self._error(403, "Invalid admin token. Set X-Admin-Token header.")
                return
            self._handle_rebuild()
        else:
            self._error(404, "Endpoint not found")

    # ------------------------------------------------------------------
    # Handlers
    # ------------------------------------------------------------------

    def _handle_search(self, get) -> None:
        """
        GET /search?q=<query>&type=<type>&page=<n>&size=<n>[&filters…]

        Query parameters:
            q       : search query (required)
            type    : comma-separated doc types, e.g. "offer,student"
                      defaults to all types
            page    : page number (default 1)
            size    : page size (default 20, max 100)
            <field> : any document field for structured filtering
                      e.g. offer_type=internship&location=Paris
        """
        engine = get_engine()
        query = get("q")
        raw_types = get("type")
        page = int(get("page", "1") or "1")
        size = int(get("size", "20") or "20")

        doc_types = [t.strip() for t in raw_types.split(",")] if raw_types else None

        # Extract filters: any param that is not a reserved key
        reserved = {"q", "type", "page", "size"}
        filters: Dict[str, Any] = {}
        # Re-parse to get raw params dict
        from urllib.parse import parse_qs, urlparse
        raw_params = parse_qs(urlparse(self.path).query)
        for key, vals in raw_params.items():
            if key in reserved:
                continue
            val = vals[0]
            # Try to coerce booleans
            if val.lower() == "true":
                filters[key] = True
            elif val.lower() == "false":
                filters[key] = False
            else:
                filters[key] = val

        result = engine.search(
            query=query,
            doc_types=doc_types,
            filters=filters,
            page=page,
            page_size=size,
        )
        logger.info("SEARCH q=%r types=%s → %d hits in %sms",
                    query, doc_types, result["total"], result["took_ms"])
        self._json(result)

    def _handle_suggest(self, get) -> None:
        """
        GET /suggest?q=<prefix>&type=<type>&limit=<n>

        Returns a JSON array of autocomplete suggestions.
        """
        engine = get_engine()
        prefix = get("q")
        raw_types = get("type")
        limit = int(get("limit", "8") or "8")

        doc_types = [t.strip() for t in raw_types.split(",")] if raw_types else None
        suggestions = engine.suggest(prefix, doc_types=doc_types, limit=limit)
        self._json({"suggestions": suggestions, "query": prefix})

    def _handle_stats(self) -> None:
        """GET /stats — returns index statistics."""
        engine = get_engine()
        self._json(engine.stats())

    def _handle_rebuild(self) -> None:
        """
        POST /rebuild (requires X-Admin-Token header)
        Drops and rebuilds the index from the live database.
        """
        global _engine
        logger.info("Index rebuild triggered via API …")
        t0 = time.perf_counter()
        try:
            idx = build_index_from_db(save_path=str(INDEX_PATH))
            _engine = SearchEngine(idx)
            elapsed = round((time.perf_counter() - t0) * 1000)
            logger.info("Rebuild complete in %dms. %s", elapsed, _engine.stats())
            self._json({
                "status": "ok",
                "message": f"Index rebuilt in {elapsed}ms",
                "stats": _engine.stats(),
            })
        except Exception as exc:
            logger.exception("Rebuild failed: %s", exc)
            self._error(500, f"Rebuild failed: {exc}")

    # ------------------------------------------------------------------
    # Response helpers
    # ------------------------------------------------------------------

    def _json(self, data: Any, status: int = 200) -> None:
        body = json.dumps(data, ensure_ascii=False, default=str).encode("utf-8")
        self.send_response(status)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(body)))
        # Allow cross-origin calls from the same machine (PHP → Python)
        self.send_header("Access-Control-Allow-Origin", "http://localhost")
        self.end_headers()
        self.wfile.write(body)

    def _error(self, status: int, message: str) -> None:
        self._json({"error": message, "status": status}, status=status)


# ===========================================================================
# Entry point
# ===========================================================================

def main() -> None:
    parser = argparse.ArgumentParser(description="NextGen Search API Server")
    parser.add_argument("--host", default="127.0.0.1", help="Bind host (default 127.0.0.1)")
    parser.add_argument("--port", type=int, default=5000, help="Bind port (default 5000)")
    parser.add_argument("--rebuild", action="store_true",
                        help="Force rebuild the index from the database before starting")
    args = parser.parse_args()

    if args.rebuild:
        logger.info("Forcing index rebuild from database …")
        idx = build_index_from_db(save_path=str(INDEX_PATH))
        global _engine
        _engine = SearchEngine(idx)

    # Pre-warm the engine so the first real request is fast
    get_engine()

    server = HTTPServer((args.host, args.port), SearchHandler)
    logger.info("NextGen Search API listening on http://%s:%d", args.host, args.port)
    logger.info("Endpoints: /search  /suggest  /stats  /rebuild (POST)")
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        logger.info("Shutting down …")
        server.shutdown()


if __name__ == "__main__":
    main()
