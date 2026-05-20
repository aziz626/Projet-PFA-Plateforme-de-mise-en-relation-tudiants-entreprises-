"""
indexer.py — Inverted Index Builder & Persistence
===================================================
The Indexer is responsible for:

  1. Accepting document objects (OfferDocument, StudentDocument, etc.)
  2. Tokenising their text and building an in-memory inverted index
  3. Storing document metadata for fast retrieval
  4. Persisting the index to disk (JSON) and reloading it
  5. Providing a factory function `build_index_from_db` that connects to
     the NextGen MySQL/MariaDB database via mysql-connector-python and
     populates the index automatically.

Inverted index structure
------------------------
    {
        "token": {
            "doc_type:doc_id": <term_frequency>,   # int
            ...
        },
        ...
    }

Document store structure
------------------------
    {
        "doc_type:doc_id": {<document dict>},
        ...
    }

Usage
-----
    from search_engine.indexer import Indexer, build_index_from_db

    # Build from the live database
    idx = build_index_from_db(host="127.0.0.1", user="root", password="", db="nextgen")

    # Or build manually from Python objects
    idx = Indexer()
    idx.add_document(offer_doc)
    idx.save("index.json")

    # Later
    idx2 = Indexer.load("index.json")
"""

from __future__ import annotations

import json
import logging
import time
from collections import defaultdict
from pathlib import Path
from typing import Any, Dict, List, Optional, Tuple

from .models import (
    BaseDocument,
    CompanyDocument,
    CourseDocument,
    OfferDocument,
    StudentDocument,
)
from .tokenizer import tokenize

logger = logging.getLogger(__name__)

# ------------------------------------------------------------------
# Type aliases
# ------------------------------------------------------------------

# "offer:42" or "student:7" — unique composite key
DocKey = str
# token → {doc_key: tf}
InvertedIndex = Dict[str, Dict[DocKey, int]]
# doc_key → serialised document dict
DocumentStore = Dict[DocKey, Dict[str, Any]]


def _make_key(doc: BaseDocument) -> DocKey:
    return f"{doc.doc_type}:{doc.doc_id}"


# ===========================================================================
# Indexer class
# ===========================================================================

class Indexer:
    """
    In-memory inverted-index with optional JSON persistence.

    Attributes:
        _index      : token → {doc_key: term_frequency}
        _store      : doc_key → document dict
        _doc_count  : total number of indexed documents
        _last_built : Unix timestamp of the last full rebuild
    """

    def __init__(self) -> None:
        self._index: InvertedIndex = defaultdict(dict)
        self._store: DocumentStore = {}
        self._doc_count: int = 0
        self._last_built: float = 0.0

    # ------------------------------------------------------------------
    # Public API
    # ------------------------------------------------------------------

    def add_document(self, doc: BaseDocument) -> None:
        """
        Index a single document.

        Steps:
            1. Tokenise the document's full text.
            2. Count token frequencies (TF).
            3. Add each token → doc_key mapping to the inverted index.
            4. Store the serialised document in the document store.

        Args:
            doc: Any subclass of BaseDocument.
        """
        key = _make_key(doc)

        # Remove any previous version of this document before re-indexing
        self._remove_document(key)

        # --- Tokenise ---------------------------------------------------
        raw_text = doc.to_index_text()
        tokens = tokenize(raw_text)

        # Compute term frequencies for this document
        tf: Dict[str, int] = defaultdict(int)
        for tok in tokens:
            tf[tok] += 1

        # --- Update inverted index --------------------------------------
        for tok, freq in tf.items():
            self._index[tok][key] = freq

        # --- Update document store -------------------------------------
        self._store[key] = doc.to_dict()
        self._doc_count += 1
        logger.debug("Indexed %s (%d tokens)", key, len(tf))

    def add_documents(self, docs: List[BaseDocument]) -> None:
        """Batch-index a list of documents."""
        for doc in docs:
            self.add_document(doc)
        logger.info("Batch indexed %d documents. Total: %d", len(docs), self._doc_count)

    def remove_document(self, doc: BaseDocument) -> None:
        """Remove a document from the index by its composite key."""
        self._remove_document(_make_key(doc))

    def get_document(self, doc_type: str, doc_id: int) -> Optional[Dict[str, Any]]:
        """
        Retrieve a stored document by type and ID.

        Args:
            doc_type: "offer" | "student" | "course" | "company"
            doc_id:   Integer primary key.

        Returns:
            Document dict or None if not found.
        """
        return self._store.get(f"{doc_type}:{doc_id}")

    def clear(self) -> None:
        """Wipe the entire index and document store."""
        self._index.clear()
        self._store.clear()
        self._doc_count = 0
        logger.info("Index cleared.")

    @property
    def doc_count(self) -> int:
        return self._doc_count

    @property
    def token_count(self) -> int:
        return len(self._index)

    def stats(self) -> Dict[str, Any]:
        """Return a summary of the current index state."""
        type_counts: Dict[str, int] = defaultdict(int)
        for key in self._store:
            doc_type = key.split(":")[0]
            type_counts[doc_type] += 1
        return {
            "total_documents": self._doc_count,
            "unique_tokens": self.token_count,
            "by_type": dict(type_counts),
            "last_built": self._last_built,
        }

    # ------------------------------------------------------------------
    # Persistence
    # ------------------------------------------------------------------

    def save(self, path: str | Path) -> None:
        """
        Persist the index to a JSON file.

        The file contains two top-level keys:
            "index"  : the inverted index
            "store"  : the document store
            "meta"   : statistics / build timestamp

        Args:
            path: Target file path (created / overwritten).
        """
        path = Path(path)
        path.parent.mkdir(parents=True, exist_ok=True)
        payload = {
            "meta": {
                "doc_count": self._doc_count,
                "token_count": self.token_count,
                "saved_at": time.time(),
            },
            "index": {tok: dict(postings) for tok, postings in self._index.items()},
            "store": self._store,
        }
        with path.open("w", encoding="utf-8") as fh:
            json.dump(payload, fh, ensure_ascii=False, indent=2)
        logger.info("Index saved to %s (%d docs, %d tokens)", path, self._doc_count, self.token_count)

    @classmethod
    def load(cls, path: str | Path) -> "Indexer":
        """
        Load a previously saved index from a JSON file.

        Args:
            path: Path to the JSON file created by :meth:`save`.

        Returns:
            A fully populated Indexer instance.

        Raises:
            FileNotFoundError: If the file does not exist.
        """
        path = Path(path)
        if not path.exists():
            raise FileNotFoundError(f"Index file not found: {path}")

        with path.open("r", encoding="utf-8") as fh:
            payload = json.load(fh)

        idx = cls()
        # Restore inverted index (convert dicts back to defaultdict)
        for tok, postings in payload.get("index", {}).items():
            idx._index[tok] = postings
        # Restore document store
        idx._store = payload.get("store", {})
        # Restore meta
        meta = payload.get("meta", {})
        idx._doc_count = meta.get("doc_count", len(idx._store))
        idx._last_built = meta.get("saved_at", 0.0)

        logger.info("Index loaded from %s (%d docs, %d tokens)", path, idx._doc_count, idx.token_count)
        return idx

    # ------------------------------------------------------------------
    # Internal helpers
    # ------------------------------------------------------------------

    def _remove_document(self, key: DocKey) -> None:
        """Remove all postings for a document key from the inverted index."""
        if key not in self._store:
            return
        # Walk every token that mentions this key and delete it
        empty_tokens = []
        for tok, postings in self._index.items():
            if key in postings:
                del postings[key]
            if not postings:
                empty_tokens.append(tok)
        # Prune tokens with no remaining postings
        for tok in empty_tokens:
            del self._index[tok]
        del self._store[key]
        self._doc_count -= 1

    # ------------------------------------------------------------------
    # Internal: raw posting lookup (used by SearchEngine)
    # ------------------------------------------------------------------

    def postings_for(self, token: str) -> Dict[DocKey, int]:
        """Return the posting dict for a token (empty dict if not found)."""
        return self._index.get(token, {})

    def all_keys_of_type(self, doc_type: str) -> List[DocKey]:
        """Return all document keys belonging to a given type."""
        return [k for k in self._store if k.startswith(f"{doc_type}:")]


# ===========================================================================
# Database factory  —  build_index_from_db
# ===========================================================================

def build_index_from_db(
    host: str = "127.0.0.1",
    port: int = 3306,
    user: str = "root",
    password: str = "",
    db: str = "nextgen",
    save_path: Optional[str] = None,
) -> Indexer:
    """
    Connect to the NextGen MySQL/MariaDB database and populate a fresh Indexer.

    Indexed collections:
        - offers      (status = 'open')
        - students    (status = 'active')
        - courses     (status = 'approved')
        - companies   (status = 'active', is_verified = 1)

    Args:
        host:       Database host (default "127.0.0.1").
        port:       Database port — tries 3306, 3307, 3308 automatically.
        user:       MySQL username (default "root").
        password:   MySQL password (default "" for XAMPP default).
        db:         Database name (default "nextgen").
        save_path:  If provided, persist the built index to this JSON path.

    Returns:
        A fully populated Indexer ready for searching.

    Raises:
        RuntimeError: If the database cannot be reached on any port.

    Example:
        >>> idx = build_index_from_db(save_path="search_engine/index.json")
        >>> idx.stats()
        {'total_documents': 142, 'unique_tokens': 1854, ...}
    """
    try:
        import mysql.connector  # type: ignore
    except ImportError:
        raise ImportError(
            "mysql-connector-python is required.\n"
            "Install it with:  pip install mysql-connector-python"
        )

    # Try multiple ports (matching database.php behaviour)
    cnx = None
    for p in [port, 3306, 3307, 3308]:
        try:
            cnx = mysql.connector.connect(
                host=host, port=p, user=user, password=password,
                database=db, connection_timeout=3, charset="utf8mb4",
            )
            logger.info("Connected to %s:%d/%s", host, p, db)
            break
        except Exception:
            continue

    if cnx is None:
        raise RuntimeError(
            f"Cannot connect to MySQL at {host} on ports 3306/3307/3308. "
            "Make sure XAMPP is running and the database name is correct."
        )

    idx = Indexer()
    cursor = cnx.cursor(dictionary=True)

    try:
        # ---- Offers ----------------------------------------------------
        cursor.execute("""
            SELECT o.id, o.title, o.description, o.skills, o.type,
                   o.location, o.status, o.remote, o.budget, o.deadline,
                   o.created_at, o.required_level,
                   c.company_name
            FROM offers o
            JOIN companies c ON o.company_id = c.id
            WHERE o.status = 'open'
        """)
        offers: List[BaseDocument] = []
        for row in cursor.fetchall():
            offers.append(OfferDocument(
                doc_id=row["id"],
                title=row["title"] or "",
                description=row["description"] or "",
                skills=row["skills"] or "",
                company_name=row["company_name"] or "",
                location=row["location"] or "",
                offer_type=row["type"] or "",
                status=row["status"] or "open",
                remote=bool(row["remote"]),
                budget=float(row["budget"]) if row["budget"] else None,
                deadline=str(row["deadline"]) if row["deadline"] else None,
                created_at=str(row["created_at"]) if row["created_at"] else "",
                required_level=row["required_level"] or "",
            ))
        idx.add_documents(offers)
        logger.info("Indexed %d offers.", len(offers))

        # ---- Students --------------------------------------------------
        cursor.execute("""
            SELECT u.id as user_id, u.name, u.email, u.avatar,
                   s.id as student_id, s.university, s.level,
                   s.specialty, s.location, s.skills, s.bio,
                   s.portfolio_link, s.xp, s.rating
            FROM users u
            JOIN students s ON u.id = s.user_id
            WHERE u.status = 'active'
        """)
        students: List[BaseDocument] = []
        for row in cursor.fetchall():
            students.append(StudentDocument(
                doc_id=row["student_id"],
                name=row["name"] or "",
                email=row["email"] or "",
                specialty=row["specialty"] or "",
                bio=row["bio"] or "",
                skills=row["skills"] or "",
                university=row["university"] or "",
                location=row["location"] or "",
                xp=int(row["xp"] or 0),
                rating=float(row["rating"] or 0),
                avatar_path=row["avatar"] or "",
                portfolio_link=row["portfolio_link"] or "",
            ))
        idx.add_documents(students)
        logger.info("Indexed %d students.", len(students))

        # ---- Courses ---------------------------------------------------
        cursor.execute("""
            SELECT c.id, c.title, c.description, c.category, c.level,
                   c.thumbnail, c.is_paid, c.price, c.status,
                   c.lessons_count, c.created_at, c.creator_id,
                   u.name as creator_name
            FROM courses c
            JOIN users u ON c.creator_id = u.id
            WHERE c.status = 'approved'
        """)
        courses: List[BaseDocument] = []
        for row in cursor.fetchall():
            courses.append(CourseDocument(
                doc_id=row["id"],
                title=row["title"] or "",
                description=row["description"] or "",
                category=row["category"] or "",
                level=row["level"] or "",
                creator_name=row["creator_name"] or "",
                creator_id=int(row["creator_id"] or 0),
                thumbnail=row["thumbnail"] or "",
                is_paid=bool(row["is_paid"]),
                price=float(row["price"] or 0),
                status=row["status"] or "approved",
                lessons_count=int(row["lessons_count"] or 0),
                created_at=str(row["created_at"]) if row["created_at"] else "",
            ))
        idx.add_documents(courses)
        logger.info("Indexed %d courses.", len(courses))

        # ---- Companies -------------------------------------------------
        cursor.execute("""
            SELECT c.id, c.company_name, c.sector, c.description,
                   c.location, c.website, c.is_verified,
                   c.xp, c.rating, c.size, c.founded_year, c.logo
            FROM companies c
            JOIN users u ON c.user_id = u.id
            WHERE u.status = 'active'
        """)
        companies: List[BaseDocument] = []
        for row in cursor.fetchall():
            companies.append(CompanyDocument(
                doc_id=row["id"],
                company_name=row["company_name"] or "",
                sector=row["sector"] or "",
                description=row["description"] or "",
                location=row["location"] or "",
                website=row["website"] or "",
                is_verified=bool(row["is_verified"]),
                xp=int(row["xp"] or 0),
                rating=float(row["rating"] or 0),
                size=row["size"] or "",
                founded_year=int(row["founded_year"]) if row["founded_year"] else None,
                logo=row["logo"] or "",
            ))
        idx.add_documents(companies)
        logger.info("Indexed %d companies.", len(companies))

    finally:
        cursor.close()
        cnx.close()

    idx._last_built = time.time()

    if save_path:
        idx.save(save_path)

    logger.info("Index build complete. %s", idx.stats())
    return idx
