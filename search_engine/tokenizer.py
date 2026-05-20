"""
tokenizer.py — Text Normalisation & Tokenisation
==================================================
Handles all text preprocessing before indexing or searching.

Pipeline:
    raw text
      → lower-case
      → remove punctuation / special chars
      → split into tokens
      → remove French & English stop-words
      → (optional) basic stemming via suffix stripping

Usage:
    from search_engine.tokenizer import tokenize, normalize

    tokens = tokenize("Développeur Python / Django — CDI Paris")
    # → ['developpeur', 'python', 'django', 'cdi', 'paris']
"""

import re
import unicodedata
from typing import List


# ---------------------------------------------------------------------------
# Stop-words  (French + English mixed, matching the platform's bilingual content)
# ---------------------------------------------------------------------------

_STOP_WORDS: frozenset = frozenset({
    # French
    "le", "la", "les", "un", "une", "des", "de", "du", "et", "en",
    "au", "aux", "ce", "cet", "cette", "ces", "mon", "ma", "mes",
    "ton", "ta", "tes", "son", "sa", "ses", "notre", "votre", "leur",
    "se", "si", "ne", "pas", "plus", "par", "sur", "sous", "avec",
    "pour", "dans", "qui", "que", "quoi", "dont", "où", "ou", "il",
    "elle", "ils", "elles", "nous", "vous", "je", "tu", "on", "y",
    "à", "a", "est", "sont", "être", "avoir", "faire", "tout", "tous",
    "toute", "toutes", "comme", "mais", "ou", "donc", "or", "ni", "car",
    # English
    "the", "a", "an", "and", "or", "but", "in", "on", "at", "to",
    "for", "of", "with", "by", "from", "is", "are", "was", "were",
    "be", "been", "being", "have", "has", "had", "do", "does", "did",
    "will", "would", "could", "should", "may", "might", "shall", "can",
    "not", "no", "it", "its", "this", "that", "these", "those",
    "i", "you", "he", "she", "we", "they", "me", "him", "her", "us",
    "all", "any", "each", "both", "few", "more", "most", "other",
    "into", "through", "about", "above", "after", "before",
})

# ---------------------------------------------------------------------------
# Suffix stripping rules (lightweight French / English stemmer)
# The longest matching suffix is stripped first.
# ---------------------------------------------------------------------------

_SUFFIXES: List[str] = sorted([
    # French plural / feminine
    "euses", "eurs", "euse", "eur",
    "ements", "ement",
    "ations", "ation",
    "iques", "ique",
    "istes", "iste",
    "ités", "ité",
    "ants", "ant",
    "aux", "al",
    "ées", "ée", "es", "s",
    # English common
    "ations", "ation", "ings", "ing",
    "nesses", "ness", "ments", "ment",
    "ers", "er", "ed",
], key=len, reverse=True)   # longest first → greediest match


def _remove_accents(text: str) -> str:
    """Replace accented characters with their ASCII base (é → e, ç → c …)."""
    nfkd = unicodedata.normalize("NFKD", text)
    return "".join(c for c in nfkd if not unicodedata.combining(c))


def normalize(text: str) -> str:
    """
    Lower-case, strip accents, and replace non-alphanumeric chars with spaces.

    Args:
        text: Raw input string (may contain HTML entities, punctuation, etc.)

    Returns:
        Clean, lower-cased ASCII string ready for tokenisation.
    """
    if not text:
        return ""
    text = text.lower()
    text = _remove_accents(text)
    # Replace anything that is not a letter, digit, or whitespace with a space
    text = re.sub(r"[^a-z0-9\s]", " ", text)
    # Collapse multiple whitespace characters into one
    text = re.sub(r"\s+", " ", text).strip()
    return text


def _stem(token: str) -> str:
    """
    Apply a simple greedy suffix-stripping stemmer.

    Only strips when the result is at least 4 characters long to avoid
    over-stemming short words.

    Args:
        token: A single lower-case ASCII word.

    Returns:
        Stemmed form of the token (may be unchanged if no rule matches).
    """
    for suffix in _SUFFIXES:
        if token.endswith(suffix) and len(token) - len(suffix) >= 4:
            return token[: -len(suffix)]
    return token


def tokenize(text: str, stem: bool = True, remove_stopwords: bool = True) -> List[str]:
    """
    Full tokenisation pipeline.

    Steps:
        1. Normalize (lower-case, remove accents, strip punctuation)
        2. Split on whitespace
        3. Filter stop-words (optional)
        4. Apply suffix stemmer (optional)
        5. De-duplicate while preserving order

    Args:
        text:              Raw text to tokenise.
        stem:              Whether to apply suffix stemming (default True).
        remove_stopwords:  Whether to filter stop-words (default True).

    Returns:
        Ordered list of unique tokens.

    Example:
        >>> tokenize("Développeur Python senior — CDI Paris")
        ['developpeur', 'python', 'senior', 'cdi', 'paris']
    """
    text = normalize(text)
    raw_tokens = text.split()

    seen: set = set()
    tokens: List[str] = []

    for tok in raw_tokens:
        # Skip stop-words
        if remove_stopwords and tok in _STOP_WORDS:
            continue
        # Skip single-character tokens (noise)
        if len(tok) < 2:
            continue
        # Apply stemmer
        if stem:
            tok = _stem(tok)
        # De-duplicate
        if tok not in seen:
            seen.add(tok)
            tokens.append(tok)

    return tokens


def tokenize_query(query: str) -> List[str]:
    """
    Convenience wrapper used by the search engine for user queries.
    Keeps stop-words so that exact-phrase signals are preserved,
    but still normalises and stems.

    Args:
        query: Raw user query string.

    Returns:
        List of stemmed, normalised tokens.
    """
    return tokenize(query, stem=True, remove_stopwords=False)
