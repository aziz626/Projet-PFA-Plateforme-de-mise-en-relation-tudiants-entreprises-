"""
NextGen Search Engine — Package Init
=====================================
Exposes the public API so callers can simply do:

    from search_engine import SearchEngine, build_index_from_db
"""

from .engine import SearchEngine
from .indexer import Indexer, build_index_from_db
from .models import OfferDocument, StudentDocument, CourseDocument, CompanyDocument
from .tokenizer import tokenize, normalize

__all__ = [
    "SearchEngine",
    "Indexer",
    "build_index_from_db",
    "OfferDocument",
    "StudentDocument",
    "CourseDocument",
    "CompanyDocument",
    "tokenize",
    "normalize",
]
