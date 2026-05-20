"""
demo.py — Offline Demo & Self-Test
====================================
Run this file to verify the entire search engine works correctly
**without** a database connection, using hard-coded sample data
that mirrors the structure of the NextGen platform.

Usage:
    python search_engine/demo.py

Expected output shows scored search results, filter results, and
autocomplete suggestions for each document type.
"""

from __future__ import annotations

import json
import sys
from pathlib import Path

# Make the package importable when running directly
sys.path.insert(0, str(Path(__file__).parent.parent))

from search_engine import (
    SearchEngine,
    Indexer,
    OfferDocument,
    StudentDocument,
    CourseDocument,
    CompanyDocument,
)


# ---------------------------------------------------------------------------
# 1. Sample data  (mirrors real NextGen DB rows)
# ---------------------------------------------------------------------------

SAMPLE_OFFERS = [
    OfferDocument(doc_id=1,  title="Développeur Python / Django",
                  description="Rejoignez notre équipe pour développer des APIs REST en Python et Django. Bonne maîtrise de PostgreSQL requise.",
                  skills="Python, Django, REST API, PostgreSQL", company_name="TechCorp",
                  location="Paris", offer_type="internship", status="open"),
    OfferDocument(doc_id=2,  title="Data Scientist – Machine Learning",
                  description="Analyse de données massives, modèles ML avec TensorFlow et Scikit-learn. Poste en CDI.",
                  skills="Python, TensorFlow, Scikit-learn, pandas, SQL", company_name="DataWave",
                  location="Lyon", offer_type="job", status="open"),
    OfferDocument(doc_id=3,  title="Développeur React / Node.js",
                  description="Full-stack developer pour notre SaaS B2B. TypeScript, React 18, Express.",
                  skills="React, Node.js, TypeScript, MongoDB", company_name="SaaSBuilders",
                  location="Bordeaux", offer_type="job", status="open", remote=True),
    OfferDocument(doc_id=4,  title="Ingénieur DevOps",
                  description="Mise en place CI/CD, Kubernetes, Terraform, AWS. Expérience Linux requise.",
                  skills="Docker, Kubernetes, Terraform, AWS, Linux", company_name="CloudOps",
                  location="Paris", offer_type="job", status="open"),
    OfferDocument(doc_id=5,  title="Stage Cybersécurité",
                  description="Audit de sécurité, pentesting, analyse de vulnérabilités. Stage de 6 mois.",
                  skills="Pentest, Nmap, Burp Suite, Python, Réseau", company_name="SecureIT",
                  location="Toulouse", offer_type="internship", status="open"),
    OfferDocument(doc_id=6,  title="Freelance – Designer UI/UX",
                  description="Création de maquettes Figma, design system, expérience utilisateur pour app mobile.",
                  skills="Figma, Adobe XD, Design System, Prototypage", company_name="DesignHub",
                  location="Remote", offer_type="freelance", status="open", remote=True),
]

SAMPLE_STUDENTS = [
    StudentDocument(doc_id=1, name="Kacem Belhaj",   email="kacem@nextgen.io",
                    specialty="Computer Science", university="ESPRIT",
                    bio="Passionné par Python, ML et le développement backend.",
                    skills="Python, Django, TensorFlow, SQL", xp=1200, location="Tunis"),
    StudentDocument(doc_id=2, name="Amira Mansour",  email="amira@nextgen.io",
                    specialty="Data Science",     university="INSAT",
                    bio="Data scientist avec expérience en NLP et visualisation de données.",
                    skills="Python, R, Tableau, Power BI, pandas", xp=850, location="Tunis"),
    StudentDocument(doc_id=3, name="Rami Khelifa",   email="rami@nextgen.io",
                    specialty="Web Development",  university="FST",
                    bio="Full-stack developer React / Node.js, fan de clean code.",
                    skills="React, Node.js, MongoDB, TypeScript", xp=450, location="Sfax"),
    StudentDocument(doc_id=4, name="Salma Trabelsi", email="salma@nextgen.io",
                    specialty="Cybersecurity",    university="ENICarthage",
                    bio="Étudiante en cybersécurité, passionnée par le pentest et la cryptographie.",
                    skills="Linux, Python, Wireshark, Metasploit", xp=2800, location="Carthage"),
]

SAMPLE_COURSES = [
    CourseDocument(doc_id=1, title="Python pour débutants",
                   description="Apprenez les bases de Python : variables, fonctions, boucles, fichiers.",
                   category="Programming", level="Beginner", creator_name="Dr. Ahmed",
                   is_paid=False, price=0.0, status="approved", lessons_count=24),
    CourseDocument(doc_id=2, title="Machine Learning avec Scikit-learn",
                   description="Régression, classification, clustering — construisez vos premiers modèles ML.",
                   category="Data Science", level="Intermediate", creator_name="Prof. Leila",
                   is_paid=True, price=29.99, status="approved", lessons_count=18),
    CourseDocument(doc_id=3, title="React 18 — Maîtrisez les hooks",
                   description="useState, useEffect, useContext, React Query et patterns avancés.",
                   category="Web Development", level="Intermediate", creator_name="Sami Dev",
                   is_paid=True, price=19.99, status="approved", lessons_count=32),
    CourseDocument(doc_id=4, title="Docker & Kubernetes en production",
                   description="Déployez vos applications avec Docker Compose, Helm charts et Kubernetes.",
                   category="DevOps", level="Advanced", creator_name="OpsGuru",
                   is_paid=True, price=39.99, status="approved", lessons_count=28),
]

SAMPLE_COMPANIES = [
    CompanyDocument(doc_id=1, company_name="TechCorp",   sector="Software",
                    description="Éditeur de solutions SaaS pour le secteur bancaire.",
                    location="Paris", is_verified=True, xp=3200, size="50-200"),
    CompanyDocument(doc_id=2, company_name="DataWave",   sector="Data & AI",
                    description="Startup spécialisée en intelligence artificielle et big data.",
                    location="Lyon", is_verified=True, xp=1800, size="10-50"),
    CompanyDocument(doc_id=3, company_name="CloudOps",   sector="Cloud",
                    description="Intégrateur cloud AWS / GCP, expert DevOps et infrastructure.",
                    location="Paris", is_verified=True, xp=2400, size="50-200"),
    CompanyDocument(doc_id=4, company_name="DesignHub",  sector="Design",
                    description="Agence de design UI/UX et branding pour startups tech.",
                    location="Remote", is_verified=False, xp=600, size="<10"),
]


# ---------------------------------------------------------------------------
# 2. Build index from sample data
# ---------------------------------------------------------------------------

def build_demo_index() -> SearchEngine:
    """Build and return a SearchEngine loaded with demo data."""
    idx = Indexer()
    idx.add_documents(SAMPLE_OFFERS)
    idx.add_documents(SAMPLE_STUDENTS)
    idx.add_documents(SAMPLE_COURSES)
    idx.add_documents(SAMPLE_COMPANIES)
    return SearchEngine(idx)


# ---------------------------------------------------------------------------
# 3. Demo scenarios
# ---------------------------------------------------------------------------

def _print_results(response: dict) -> None:
    """Pretty-print a SearchResponse."""
    print(f"  → {response['total']} result(s) in {response['took_ms']}ms")
    for r in response["results"]:
        doc_type = r.get("doc_type", "?")
        title = (
            r.get("title") or r.get("name") or r.get("company_name") or "—"
        )
        score = r.get("_score", 0)
        print(f"     [{doc_type:8s}] score={score:.3f}  →  {title}")
        if r.get("_highlights"):
            for field, frags in r["_highlights"].items():
                snippet = frags[0][:100].replace("\n", " ")
                print(f"                highlight [{field}]: {snippet}")
    print()


def run_demo() -> None:
    print("=" * 68)
    print("  NextGen Search Engine — Demo")
    print("=" * 68)

    engine = build_demo_index()
    s = engine.stats()
    print(f"\nIndex stats: {s['total_documents']} docs, {s['unique_tokens']} tokens")
    print(f"By type: {s['by_type']}\n")

    # ── Demo 1: global search across all types ──────────────────────
    print("── 1. Global search: 'python'")
    _print_results(engine.search("python"))

    # ── Demo 2: offer-only search ───────────────────────────────────
    print("── 2. Offers only: 'machine learning'")
    _print_results(engine.search_offers("machine learning"))

    # ── Demo 3: filter by offer_type ────────────────────────────────
    print("── 3. Internship offers only:")
    _print_results(engine.search_offers("", offer_type="internship"))

    # ── Demo 4: remote offers ───────────────────────────────────────
    print("── 4. Remote offers:")
    _print_results(engine.search_offers("", remote_only=True))

    # ── Demo 5: student search ──────────────────────────────────────
    print("── 5. Students: 'cybersécurité'")
    _print_results(engine.search_students("cybersécurité"))

    # ── Demo 6: student filter by specialty ─────────────────────────
    print("── 6. Students: specialty = 'Data Science'")
    _print_results(engine.search_students("", specialty="Data Science"))

    # ── Demo 7: course search ───────────────────────────────────────
    print("── 7. Courses: 'machine learning'")
    _print_results(engine.search_courses("machine learning"))

    # ── Demo 8: free courses ────────────────────────────────────────
    print("── 8. Free courses only:")
    _print_results(engine.search_courses("", free_only=True))

    # ── Demo 9: admin user search ───────────────────────────────────
    print("── 9. Admin: search all users 'data'")
    _print_results(engine.search_users("data"))

    # ── Demo 10: admin: companies only ─────────────────────────────
    print("── 10. Admin: companies only")
    _print_results(engine.search_users("", role="company"))

    # ── Demo 11: autocomplete ────────────────────────────────────────
    print("── 11. Autocomplete: prefix='pyt' (offers)")
    suggestions = engine.suggest("pyt", doc_types=["offer"])
    print(f"  → {suggestions}\n")

    print("── 12. Autocomplete: prefix='devel' (all types)")
    suggestions = engine.suggest("devel")
    print(f"  → {suggestions}\n")

    # ── Demo 13: persistence round-trip ────────────────────────────
    print("── 13. Persistence round-trip (save → load)")
    save_path = Path(__file__).parent / "demo_index.json"
    engine._indexer.save(save_path)
    idx2 = Indexer.load(save_path)
    engine2 = SearchEngine(idx2)
    r = engine2.search("react node")
    _print_results(r)
    save_path.unlink(missing_ok=True)   # clean up demo file

    print("✅  All demo scenarios completed successfully.")
    print("=" * 68)


if __name__ == "__main__":
    run_demo()
