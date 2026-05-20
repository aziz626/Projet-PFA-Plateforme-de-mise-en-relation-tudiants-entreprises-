"""
engine.py — Core Search Engine
================================
The SearchEngine wraps an Indexer and provides:

  • Full-text search with TF-IDF-like scoring
  • Structured filters (type, location, level, verified, etc.)
  • Multi-type search (search across offers + students + courses at once)
  • Pagination
  • Autocomplete / suggestion generation
  • Result highlighting

Usage
-----
    from search_engine import SearchEngine, build_index_from_db

    idx = build_index_from_db(save_path="search_engine/index.json")
    engine = SearchEngine(idx)

    # Simple search
    results = engine.search("python developer paris")

    # Filtered search on offers only
    results = engine.search(
        "machine learning",
        doc_types=["offer"],
        filters={"offer_type": "internship", "location": "Paris"},
        page=1, page_size=10,
    )

    # Autocomplete
    suggestions = engine.suggest("devel", doc_types=["offer"], limit=5)
"""

from __future__ import annotations

import math
import re
from typing import Any, Dict, List, Optional, Tuple

from .indexer import Indexer
from .tokenizer import tokenize, tokenize_query

# ---------------------------------------------------------------------------
# Type aliases
# ---------------------------------------------------------------------------

SearchResult = Dict[str, Any]    # document dict + score + highlights
SearchResponse = Dict[str, Any]  # results list + metadata


# ===========================================================================
# SearchEngine
# ===========================================================================

class SearchEngine:
    """
    Full-text search engine backed by an Indexer.

    Scoring model (simplified TF-IDF):
        score(doc, query) = Σ tf(t, doc) × idf(t)

    where:
        tf(t, doc)  = term frequency of token t in document doc
        idf(t)      = log(N / df(t) + 1)   — N = total docs, df = doc freq

    Attributes:
        _indexer: The underlying Indexer instance.
    """

    def __init__(self, indexer: Indexer) -> None:
        self._indexer = indexer

    # ------------------------------------------------------------------
    # Main search method
    # ------------------------------------------------------------------

    def search(
        self,
        query: str,
        doc_types: Optional[List[str]] = None,
        filters: Optional[Dict[str, Any]] = None,
        page: int = 1,
        page_size: int = 20,
        highlight: bool = True,
    ) -> SearchResponse:
        """
        Execute a full-text search and return ranked, paginated results.

        Args:
            query:      User query string (may be empty → returns all docs of
                        the requested types after filtering).
            doc_types:  List of document types to search in.
                        Defaults to all types: ["offer","student","course","company"].
            filters:    Structured filter dict. Keys are document fields,
                        values are the expected value (exact match or range).

                        Supported filter keys:
                          offer     → offer_type, location, status, remote, required_level
                          student   → specialty, university, xp_level
                          course    → category, level, is_paid, status
                          company   → sector, location, is_verified
            page:       1-based page number (default 1).
            page_size:  Number of results per page (default 20, max 100).
            highlight:  Whether to add a ``_highlights`` key to each result
                        showing matched fragments (default True).

        Returns:
            {
                "query": "...",
                "total": 42,
                "page": 1,
                "page_size": 20,
                "total_pages": 3,
                "took_ms": 4,
                "results": [ {<doc dict>, "_score": 3.7, "_highlights": {...}}, ... ]
            }
        """
        import time
        start = time.perf_counter()

        doc_types = doc_types or ["offer", "student", "course", "company"]
        filters = filters or {}
        page_size = min(page_size, 100)

        # Step 1: Score documents against the query
        scored = self._score_documents(query, doc_types)

        # Step 2: Apply structured filters
        filtered = self._apply_filters(scored, filters)

        # Step 3: Sort by score descending
        filtered.sort(key=lambda x: x[1], reverse=True)

        # Step 4: Paginate
        total = len(filtered)
        start_idx = (page - 1) * page_size
        page_results = filtered[start_idx: start_idx + page_size]

        # Step 5: Build result dicts
        results: List[SearchResult] = []
        for key, score, doc in page_results:
            entry = dict(doc)
            entry["_score"] = round(score, 4)
            if highlight and query.strip():
                entry["_highlights"] = self._highlight(doc, query)
            results.append(entry)

        elapsed_ms = round((time.perf_counter() - start) * 1000, 2)

        return {
            "query": query,
            "doc_types": doc_types,
            "filters": filters,
            "total": total,
            "page": page,
            "page_size": page_size,
            "total_pages": math.ceil(total / page_size) if page_size else 1,
            "took_ms": elapsed_ms,
            "results": results,
        }

    # ------------------------------------------------------------------
    # Type-specific convenience methods
    # ------------------------------------------------------------------

    def search_offers(
        self,
        query: str,
        offer_type: str = "",
        location: str = "",
        required_level: str = "",
        remote_only: bool = False,
        page: int = 1,
        page_size: int = 20,
    ) -> SearchResponse:
        """
        Search job/internship offers.

        Convenience wrapper around :meth:`search` for the student Offers page.

        Args:
            query:          Free-text search query.
            offer_type:     "internship" | "job" | "freelance" | "alternance" | ""
            location:       City / location filter string.
            required_level: Required experience level filter.
            remote_only:    If True, only remote offers are returned.
            page:           Page number (1-based).
            page_size:      Results per page.

        Returns:
            Standard SearchResponse dict.
        """
        filters: Dict[str, Any] = {}
        if offer_type:
            filters["offer_type"] = offer_type.lower()
        if location:
            filters["location"] = location
        if required_level:
            filters["required_level"] = required_level
        if remote_only:
            filters["remote"] = True

        return self.search(query, doc_types=["offer"], filters=filters,
                           page=page, page_size=page_size)

    def search_students(
        self,
        query: str,
        specialty: str = "",
        university: str = "",
        xp_level: str = "",
        page: int = 1,
        page_size: int = 50,
    ) -> SearchResponse:
        """
        Search student profiles.

        Mirrors the company students_search.php logic in Python.

        Args:
            query:      Full-text query (name, specialty, bio, etc.).
            specialty:  Exact specialty filter.
            university: Exact university filter.
            xp_level:   "Bronze" | "Silver" | "Gold" | "Platinum" | "Diamond"
            page:       Page number.
            page_size:  Results per page.

        Returns:
            Standard SearchResponse dict.
        """
        filters: Dict[str, Any] = {}
        if specialty:
            filters["specialty"] = specialty
        if university:
            filters["university"] = university
        if xp_level:
            filters["xp_level"] = xp_level

        return self.search(query, doc_types=["student"], filters=filters,
                           page=page, page_size=page_size)

    def search_courses(
        self,
        query: str,
        category: str = "",
        level: str = "",
        free_only: bool = False,
        page: int = 1,
        page_size: int = 20,
    ) -> SearchResponse:
        """
        Search approved courses.

        Args:
            query:     Free-text query.
            category:  Course category filter.
            level:     Difficulty level filter.
            free_only: If True, only free courses are returned.
            page:      Page number.
            page_size: Results per page.

        Returns:
            Standard SearchResponse dict.
        """
        filters: Dict[str, Any] = {"status": "approved"}
        if category:
            filters["category"] = category
        if level:
            filters["level"] = level
        if free_only:
            filters["is_paid"] = False

        return self.search(query, doc_types=["course"], filters=filters,
                           page=page, page_size=page_size)

    def search_users(
        self,
        query: str,
        role: str = "all",
        page: int = 1,
        page_size: int = 50,
    ) -> SearchResponse:
        """
        Admin-facing search across students AND companies (all users).

        Mirrors admin/users.php search_query + role_filter logic.

        Args:
            query:     Free-text query (name, email, etc.).
            role:      "student" | "company" | "all"
            page:      Page number.
            page_size: Results per page.

        Returns:
            Standard SearchResponse dict.
        """
        if role == "student":
            types = ["student"]
        elif role == "company":
            types = ["company"]
        else:
            types = ["student", "company"]

        return self.search(query, doc_types=types, page=page, page_size=page_size)

    # ------------------------------------------------------------------
    # Autocomplete / suggestions
    # ------------------------------------------------------------------

    def suggest(
        self,
        prefix: str,
        doc_types: Optional[List[str]] = None,
        limit: int = 8,
    ) -> List[str]:
        """
        Return autocomplete suggestions based on a prefix string.

        Searches the index token vocabulary for tokens starting with the
        normalised prefix, then returns the most frequent ones.

        Args:
            prefix:    Characters typed so far by the user.
            doc_types: Restrict suggestions to these document types.
            limit:     Maximum number of suggestions returned.

        Returns:
            List of suggestion strings (already de-normalised best-effort).

        Example:
            >>> engine.suggest("pyth", doc_types=["offer"])
            ["python", "pytorch"]
        """
        from .tokenizer import normalize

        norm = normalize(prefix)
        if len(norm) < 2:
            return []

        # Find tokens in the vocabulary that start with the prefix
        candidates: List[Tuple[str, int]] = []
        doc_types = doc_types or ["offer", "student", "course", "company"]

        for token, postings in self._indexer._index.items():
            if not token.startswith(norm):
                continue
            # Filter by doc type if required
            if doc_types:
                relevant = sum(
                    freq for key, freq in postings.items()
                    if key.split(":")[0] in doc_types
                )
                if relevant == 0:
                    continue
            else:
                relevant = sum(postings.values())

            candidates.append((token, relevant))

        # Sort by total frequency descending
        candidates.sort(key=lambda x: x[1], reverse=True)
        return [tok for tok, _ in candidates[:limit]]

    # ------------------------------------------------------------------
    # Index management helpers
    # ------------------------------------------------------------------

    def update_document(self, doc: "BaseDocument") -> None:
        """Re-index a single document (e.g. after a DB update)."""
        self._indexer.add_document(doc)

    def delete_document(self, doc: "BaseDocument") -> None:
        """Remove a document from the index."""
        self._indexer.remove_document(doc)

    def stats(self) -> Dict[str, Any]:
        """Proxy to indexer.stats()."""
        return self._indexer.stats()

    # ------------------------------------------------------------------
    # Internal scoring
    # ------------------------------------------------------------------

    def _score_documents(
        self,
        query: str,
        doc_types: List[str],
    ) -> List[Tuple[str, float, Dict[str, Any]]]:
        """
        Score all candidate documents against query tokens using TF-IDF.

        Returns:
            List of (doc_key, score, doc_dict) tuples.
        """
        # When the query is empty → return all documents of the requested types
        # with a neutral score of 1.0 (so filters still apply)
        if not query.strip():
            results = []
            for dt in doc_types:
                for key in self._indexer.all_keys_of_type(dt):
                    doc = self._indexer._store.get(key)
                    if doc is not None:
                        results.append((key, 1.0, doc))
            return results

        query_tokens = tokenize_query(query)
        N = max(self._indexer.doc_count, 1)

        # Accumulate scores
        score_map: Dict[str, float] = {}
        for token in query_tokens:
            postings = self._indexer.postings_for(token)
            if not postings:
                continue

            # IDF: how rare is this token across the corpus?
            df = len(postings)
            idf = math.log((N / (df + 1)) + 1)

            for key, tf in postings.items():
                dt = key.split(":")[0]
                if dt not in doc_types:
                    continue
                score_map[key] = score_map.get(key, 0.0) + tf * idf

        # Build result list
        results = []
        for key, score in score_map.items():
            doc = self._indexer._store.get(key)
            if doc is None:
                continue
            results.append((key, score, doc))

        return results

    # ------------------------------------------------------------------
    # Internal filtering
    # ------------------------------------------------------------------

    def _apply_filters(
        self,
        scored: List[Tuple[str, float, Dict[str, Any]]],
        filters: Dict[str, Any],
    ) -> List[Tuple[str, float, Dict[str, Any]]]:
        """
        Apply structured key=value filters to the scored result list.

        String comparisons are case-insensitive.
        Boolean / numeric comparisons are exact.

        Args:
            scored:  Output of :meth:`_score_documents`.
            filters: Dict of field → expected value.

        Returns:
            Filtered subset of the input list.
        """
        if not filters:
            return scored

        filtered = []
        for key, score, doc in scored:
            if self._matches_filters(doc, filters):
                filtered.append((key, score, doc))
        return filtered

    @staticmethod
    def _matches_filters(doc: Dict[str, Any], filters: Dict[str, Any]) -> bool:
        """Return True if the document satisfies all filter conditions."""
        for field, expected in filters.items():
            actual = doc.get(field)
            if actual is None:
                return False
            # Boolean filter
            if isinstance(expected, bool):
                if bool(actual) != expected:
                    return False
            # Numeric exact match
            elif isinstance(expected, (int, float)):
                if actual != expected:
                    return False
            # String: case-insensitive contains OR exact match
            else:
                expected_str = str(expected).lower()
                actual_str = str(actual).lower()
                if expected_str not in actual_str:
                    return False
        return True

    # ------------------------------------------------------------------
    # Highlight generation
    # ------------------------------------------------------------------

    def _highlight(
        self,
        doc: Dict[str, Any],
        query: str,
        context_chars: int = 80,
    ) -> Dict[str, List[str]]:
        """
        Generate text excerpts with matched query terms.

        For each searchable text field in the document, returns a list of
        fragments (up to 2 per field) where the query term appears,
        surrounded by up to `context_chars` characters of context.

        Args:
            doc:           The raw document dict.
            query:         The original query string.
            context_chars: Characters of context around each match.

        Returns:
            Dict mapping field name → list of highlighted fragments.
            The matched terms are wrapped in ``<mark>…</mark>`` tags.
        """
        from .tokenizer import normalize

        tokens = tokenize_query(query)
        if not tokens:
            return {}

        # Build a regex that matches any of the query tokens (word-boundary aware)
        pattern = re.compile(
            r"(" + "|".join(re.escape(t) for t in tokens) + r")",
            re.IGNORECASE,
        )

        highlights: Dict[str, List[str]] = {}
        text_fields = ["title", "description", "bio", "skills",
                       "company_name", "name", "specialty", "category"]

        for field in text_fields:
            value = doc.get(field)
            if not value or not isinstance(value, str):
                continue
            if not pattern.search(normalize(value)):
                continue

            # Find all match positions
            fragments: List[str] = []
            for m in pattern.finditer(value, re.IGNORECASE):
                start = max(0, m.start() - context_chars)
                end = min(len(value), m.end() + context_chars)
                snippet = ("…" if start > 0 else "") + value[start:end] + ("…" if end < len(value) else "")
                # Wrap matched term in <mark>
                snippet = pattern.sub(r"<mark>\1</mark>", snippet)
                fragments.append(snippet)
                if len(fragments) >= 2:
                    break

            if fragments:
                highlights[field] = fragments

        return highlights
