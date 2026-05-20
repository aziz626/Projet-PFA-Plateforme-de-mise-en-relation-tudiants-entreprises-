"""
models.py — Document dataclasses
=================================
Each class mirrors the corresponding PHP model and represents one
searchable "document" stored inside the index.

Fields marked as `searchable` are the ones included in the full-text
inverted index; `filterable` fields are used for structured filtering
(type, location, level, etc.).
"""

from __future__ import annotations
from dataclasses import dataclass, field
from typing import Optional


# ---------------------------------------------------------------------------
# Base document
# ---------------------------------------------------------------------------

@dataclass
class BaseDocument:
    """Common interface shared by every indexable document type."""

    doc_id: int                  # Primary key from the database
    doc_type: str = field(init=False)   # Set by each subclass

    def to_index_text(self) -> str:
        """Return the raw concatenated text that will be tokenised and indexed."""
        raise NotImplementedError

    def to_dict(self) -> dict:
        """Serialise the document to a plain dict (for JSON storage / API responses)."""
        raise NotImplementedError


# ---------------------------------------------------------------------------
# Offer (job / internship / freelance / alternance)
# ---------------------------------------------------------------------------

@dataclass
class OfferDocument(BaseDocument):
    """
    Represents a job offer from the `offers` table.

    Searchable fields  : title, description, skills, company_name, location
    Filterable fields  : type, location, status, remote
    """

    title: str = ""
    description: str = ""
    skills: str = ""           # Comma-separated: "Python, Django, REST"
    company_name: str = ""
    location: str = ""
    offer_type: str = ""       # internship | job | freelance | alternance
    status: str = "open"
    remote: bool = False
    budget: Optional[float] = None
    deadline: Optional[str] = None
    created_at: str = ""
    required_level: str = ""

    def __post_init__(self):
        self.doc_type = "offer"

    def to_index_text(self) -> str:
        """Concatenate every searchable field into one string for tokenisation."""
        parts = [
            self.title,
            self.description,
            self.skills,
            self.company_name,
            self.location,
            self.required_level,
        ]
        return " ".join(p for p in parts if p)

    def to_dict(self) -> dict:
        return {
            "doc_id": self.doc_id,
            "doc_type": self.doc_type,
            "title": self.title,
            "description": self.description,
            "skills": self.skills,
            "company_name": self.company_name,
            "location": self.location,
            "offer_type": self.offer_type,
            "status": self.status,
            "remote": self.remote,
            "budget": self.budget,
            "deadline": self.deadline,
            "created_at": self.created_at,
            "required_level": self.required_level,
        }


# ---------------------------------------------------------------------------
# Student
# ---------------------------------------------------------------------------

@dataclass
class StudentDocument(BaseDocument):
    """
    Represents a student profile from the `students` + `users` tables.

    Searchable fields  : name, email, specialty, bio, skills, university
    Filterable fields  : university, specialty, xp (level), location
    """

    name: str = ""
    email: str = ""
    specialty: str = ""
    bio: str = ""
    skills: str = ""           # Free-text skills
    university: str = ""
    location: str = ""
    xp: int = 0
    rating: float = 0.0
    avatar_path: str = ""
    portfolio_link: str = ""

    def __post_init__(self):
        self.doc_type = "student"

    @property
    def xp_level(self) -> str:
        """Map raw XP to the platform tier label."""
        if self.xp < 200:
            return "Bronze"
        if self.xp < 700:
            return "Silver"
        if self.xp < 1500:
            return "Gold"
        if self.xp < 2500:
            return "Platinum"
        return "Diamond"

    def to_index_text(self) -> str:
        parts = [
            self.name,
            self.email,
            self.specialty,
            self.bio,
            self.skills,
            self.university,
            self.location,
        ]
        return " ".join(p for p in parts if p)

    def to_dict(self) -> dict:
        return {
            "doc_id": self.doc_id,
            "doc_type": self.doc_type,
            "name": self.name,
            "email": self.email,
            "specialty": self.specialty,
            "bio": self.bio,
            "skills": self.skills,
            "university": self.university,
            "location": self.location,
            "xp": self.xp,
            "xp_level": self.xp_level,
            "rating": self.rating,
            "avatar_path": self.avatar_path,
            "portfolio_link": self.portfolio_link,
        }


# ---------------------------------------------------------------------------
# Course
# ---------------------------------------------------------------------------

@dataclass
class CourseDocument(BaseDocument):
    """
    Represents a course from the `courses` table.

    Searchable fields  : title, description, category, creator_name
    Filterable fields  : category, level, is_paid, status
    """

    title: str = ""
    description: str = ""
    category: str = ""
    level: str = ""
    creator_name: str = ""
    creator_id: int = 0
    thumbnail: str = ""
    is_paid: bool = False
    price: float = 0.0
    status: str = "pending"    # pending | approved | rejected
    lessons_count: int = 0
    created_at: str = ""

    def __post_init__(self):
        self.doc_type = "course"

    def to_index_text(self) -> str:
        parts = [
            self.title,
            self.description,
            self.category,
            self.level,
            self.creator_name,
        ]
        return " ".join(p for p in parts if p)

    def to_dict(self) -> dict:
        return {
            "doc_id": self.doc_id,
            "doc_type": self.doc_type,
            "title": self.title,
            "description": self.description,
            "category": self.category,
            "level": self.level,
            "creator_name": self.creator_name,
            "creator_id": self.creator_id,
            "thumbnail": self.thumbnail,
            "is_paid": self.is_paid,
            "price": self.price,
            "status": self.status,
            "lessons_count": self.lessons_count,
            "created_at": self.created_at,
        }


# ---------------------------------------------------------------------------
# Company
# ---------------------------------------------------------------------------

@dataclass
class CompanyDocument(BaseDocument):
    """
    Represents a company profile from the `companies` + `users` tables.

    Searchable fields  : company_name, sector, description, location
    Filterable fields  : sector, location, is_verified, size
    """

    company_name: str = ""
    sector: str = ""
    description: str = ""
    location: str = ""
    website: str = ""
    is_verified: bool = False
    xp: int = 0
    rating: float = 0.0
    size: str = ""
    founded_year: Optional[int] = None
    logo: str = ""

    def __post_init__(self):
        self.doc_type = "company"

    def to_index_text(self) -> str:
        parts = [
            self.company_name,
            self.sector,
            self.description,
            self.location,
            self.size,
        ]
        return " ".join(p for p in parts if p)

    def to_dict(self) -> dict:
        return {
            "doc_id": self.doc_id,
            "doc_type": self.doc_type,
            "company_name": self.company_name,
            "sector": self.sector,
            "description": self.description,
            "location": self.location,
            "website": self.website,
            "is_verified": self.is_verified,
            "xp": self.xp,
            "rating": self.rating,
            "size": self.size,
            "founded_year": self.founded_year,
            "logo": self.logo,
        }
