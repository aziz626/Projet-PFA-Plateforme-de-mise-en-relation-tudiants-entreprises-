<?php session_start(); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NextGen - Boostez Votre Carrière</title>
    <!-- CDN Links -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link href="css/styles.css" rel="stylesheet">
    <style>
        :root {
            --shadow: 0 10px 30px rgba(0,0,0,0.05);
            --shadow-md: 0 15px 35px rgba(0,0,0,0.08);
            --shadow-xl: 0 20px 40px rgba(0,0,0,0.1);
            --transition: all 0.3s ease;
            --transition-slow: all 0.6s ease;
            --gray-200: #e2e8f0;
            --gray-600: #475569;
            --gray-700: #334155;
            --gradient-1: linear-gradient(135deg, #0ea5e9, #06b6d4);
        }

        /* Services Cards */
        .service-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: var(--shadow);
            transition: var(--transition);
            height: 100%;
            border: 1px solid var(--gray-200);
        }
        .service-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-xl);
            border-color: var(--primary);
        }
        .service-icon {
            width: 70px; height: 70px;
            border-radius: 18px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.75rem; color: white;
            margin-bottom: 1.5rem;
            transition: transform 0.6s cubic-bezier(0.4,0,0.2,1);
        }
        .service-card:hover .service-icon { transform: rotate(360deg) scale(1.1); }
        .service-tags { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 1rem; }
        .service-tag {
            font-size: 11px; font-weight: 600;
            padding: 3px 10px; border-radius: 20px;
            background: var(--gray-100); color: var(--primary);
            display: flex; align-items: center; gap: 4px;
        }

        /* Ranking System */
        .rank-row {
            display: flex; align-items: center; gap: 1rem;
            padding: 1rem 1.5rem; border-radius: 14px;
            border-left: 4px solid;
            background: white; box-shadow: var(--shadow-sm);
            margin-bottom: 0.75rem;
            transition: var(--transition);
        }
        .rank-row:hover { transform: translateX(8px); box-shadow: var(--shadow-md); }
        .rank-bronze { border-color: #CD7F32; }
        .rank-silver { border-color: #94a3b8; }
        .rank-gold   { border-color: #f59e0b; }
        .rank-plat   { border-color: #06b6d4; }

        /* Offer Cards */
        .offer-card {
            background: white; border-radius: 20px; padding: 1.5rem;
            box-shadow: var(--shadow); border: 1px solid var(--gray-200);
            transition: var(--transition); height: 100%;
        }
        .offer-card:hover { transform: translateY(-6px); box-shadow: var(--shadow-xl); border-color: var(--primary); }
        .offer-type { font-size: 11px; font-weight: 700; padding: 4px 12px; border-radius: 20px; }
        .type-internship { background: #dbeafe; color: #1d4ed8; }
        .type-alternance  { background: #cffafe; color: #0e7490; }
        .type-freelance   { background: #ede9fe; color: #7c3aed; }
        .type-job         { background: #dcfce7; color: #15803d; }
        .skill-tag { font-size: 11px; padding: 3px 10px; background: var(--gray-100); border-radius: 20px; color: var(--gray-700); }
        .match-badge { font-size: 12px; font-weight: 700; padding: 4px 12px; border-radius: 20px; background: #dcfce7; color: #15803d; }

        /* Course Cards */
        .course-card { background: white; border-radius: 20px; overflow: hidden; box-shadow: var(--shadow); transition: var(--transition); height: 100%; }
        .course-card:hover { transform: translateY(-8px); box-shadow: var(--shadow-xl); }
        .course-thumb { height: 200px; overflow: hidden; position: relative; }
        .course-thumb img { width: 100%; height: 100%; object-fit: cover; transition: var(--transition-slow); }
        .course-card:hover .course-thumb img { transform: scale(1.08); }
        .course-body { padding: 1.5rem; }
        .rank-badge { font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 20px; display: inline-flex; align-items: center; gap: 4px; }
        .rank-bronze-badge { background: #fef3c7; color: #92400e; }
        .rank-silver-badge { background: #f1f5f9; color: #475569; }
        .rank-gold-badge   { background: #fef9c3; color: #854d0e; }

        /* Team Cards */
        .team-card {
            background: white; border-radius: 20px; padding: 2rem 1.5rem;
            text-align: center; box-shadow: var(--shadow);
            transition: var(--transition); flex: 1; min-width: 180px; max-width: 220px;
        }
        .team-card:hover { transform: translateY(-8px); box-shadow: var(--shadow-xl); }
        .team-avatar {
            width: 90px; height: 90px; border-radius: 50%;
            border: 3px solid transparent;
            background: linear-gradient(white, white) padding-box,
                        var(--gradient-1) border-box;
            margin: 0 auto 1rem;
            overflow: hidden;
        }
        .team-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .team-name { font-size: 15px; font-weight: 700; color: var(--dark-bg); margin-bottom: 4px; }
        .team-role { font-size: 12px; color: var(--gray-600); margin-bottom: 1rem; }
        .team-socials { display: flex; justify-content: center; gap: 8px; }
        .team-socials a {
            width: 32px; height: 32px; border-radius: 50%;
            background: var(--gray-100); color: var(--gray-700);
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; transition: var(--transition); text-decoration: none;
        }
        .team-socials a:hover { background: var(--primary); color: white; }

        /* Testimonial Cards */
        .testimonial-card {
            background: white; border-radius: 20px; padding: 2rem;
            box-shadow: var(--shadow); border: 1px solid var(--gray-200);
            transition: var(--transition); height: 100%; position: relative;
            z-index: 1;
        }
        .testimonial-card::before {
            content: '\201C';
            font-size: 5rem; color: var(--gray-200);
            position: absolute; top: -10px; left: 20px;
            font-family: Georgia, serif; line-height: 1;
            z-index: -1;
        }
        .testimonial-card:hover { transform: translateY(-6px); box-shadow: var(--shadow-xl); }
        .testi-avatar { width: 56px; height: 56px; border-radius: 50%; border: 2px solid var(--primary); }
    </style>
</head>
<body>

    <?php include('components/navbar.php'); ?>

    <!-- SECTION 1: HERO -->
    <section class="hero-section" id="hero">
        <div class="hero-orb hero-orb-1"></div>
        <div class="hero-orb hero-orb-2"></div>
        <div class="hero-orb hero-orb-3"></div>
        
        <div class="container hero-content">
            <div class="row align-items-center min-vh-100 pt-5">
                <!-- LEFT column -->
                <div class="col-lg-6 mb-5 mb-lg-0" data-aos="fade-right">
                    <div class="badge-pill mb-4">
                        <i class="bi bi-stars"></i> Plateforme IA #1 en Tunisie
                    </div>
                    <h1 class="display-3 mb-4 lh-sm">
                        Boostez Votre Carrière avec <span class="gradient-text">NextGen</span>
                    </h1>
                    <p class="lead mb-5 opacity-75" style="max-width: 500px;">
                        Offres de stage, cours certifiants, système XP et matching IA — tout ce qu'il vous faut pour connecter étudiants et entreprises.
                    </p>
                    <div class="d-flex flex-wrap gap-3 mb-5">
                        <a href="../student/offers.php" class="btn btn-primary btn-lg shadow-lg">
                            <i class="bi bi-briefcase-fill me-2"></i> Trouver un Stage
                        </a>
                        <a href="../student/courses.php" class="btn btn-outline-primary btn-lg bg-white">
                            <i class="bi bi-play-circle-fill me-2"></i> Explorer les Cours
                        </a>
                    </div>
                    
                    <div class="d-flex flex-column gap-3 mt-4">
                        <div class="d-flex align-items-center gap-2 font-weight-bold text-dark">
                            <i class="bi bi-check-circle-fill text-success fs-5"></i> 2,500+ Étudiants actifs
                        </div>
                        <div class="d-flex align-items-center gap-2 font-weight-bold text-dark">
                            <i class="bi bi-check-circle-fill text-success fs-5"></i> 800+ Offres publiées
                        </div>
                        <div class="d-flex align-items-center gap-2 font-weight-bold text-dark">
                            <i class="bi bi-check-circle-fill text-success fs-5"></i> Score IA jusqu'à 100%
                        </div>
                    </div>
                </div>
                
                <!-- RIGHT column -->
                <div class="col-lg-6 position-relative" style="min-height: 500px;">
                    <div class="float-card position-absolute" style="top: 0; right: 10%; z-index: 3;" data-aos="fade-up" data-aos-delay="100">
                        <div class="img-card" style="width: 350px; height: 250px;">
                            <img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?w=700&q=80" alt="Offres">
                            <div class="img-card-overlay">
                                <i class="bi bi-briefcase-fill text-primary"></i> Offres de Stage & Emploi
                            </div>
                        </div>
                    </div>
                    
                    <div class="float-card position-absolute" style="top: 200px; left: 0; z-index: 2; animation-delay: 2s;" data-aos="fade-up" data-aos-delay="200">
                        <div class="img-card" style="width: 300px; height: 220px;">
                            <img src="https://images.unsplash.com/photo-1571260899304-425eee4c7efc?w=600&q=80" alt="Cours">
                            <div class="img-card-overlay">
                                <i class="bi bi-mortarboard-fill text-primary"></i> Cours & Certificats
                            </div>
                        </div>
                    </div>
                    
                    <div class="float-card position-absolute" style="bottom: -20px; right: 0; z-index: 4; animation-delay: 1s;" data-aos="fade-up" data-aos-delay="300">
                        <div class="img-card" style="width: 280px; height: 200px;">
                            <img src="https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=600&q=80" alt="XP">
                            <div class="img-card-overlay">
                                <i class="bi bi-graph-up-arrow text-primary"></i> XP & Rankings
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="position-absolute bottom-0 start-50 translate-middle-x mb-4 float-anim text-primary" style="font-size: 2rem;">
            <i class="bi bi-chevron-down"></i>
        </div>
    </section>

    <!-- SECTION 2: STATS TICKER -->
    <section class="ticker-wrap" id="stats">
        <div class="ticker">
            <div class="ticker-item"><i class="bi bi-people-fill"></i> 2,500+ Étudiants</div>
            <div class="ticker-item"><i class="bi bi-building"></i> 150+ Entreprises</div>
            <div class="ticker-item"><i class="bi bi-briefcase"></i> 800+ Offres actives</div>
            <div class="ticker-item"><i class="bi bi-book-fill"></i> Cours certifiants</div>
            <div class="ticker-item"><i class="bi bi-trophy-fill"></i> Système de Ranking XP</div>
            <div class="ticker-item"><i class="bi bi-robot"></i> Matching IA jusqu'à 100%</div>
            
            <div class="ticker-item"><i class="bi bi-people-fill"></i> 2,500+ Étudiants</div>
            <div class="ticker-item"><i class="bi bi-building"></i> 150+ Entreprises</div>
            <div class="ticker-item"><i class="bi bi-briefcase"></i> 800+ Offres actives</div>
            <div class="ticker-item"><i class="bi bi-book-fill"></i> Cours certifiants</div>
            <div class="ticker-item"><i class="bi bi-trophy-fill"></i> Système de Ranking XP</div>
            <div class="ticker-item"><i class="bi bi-robot"></i> Matching IA jusqu'à 100%</div>
        </div>
    </section>

    <!-- SECTION 3: NOS SERVICES -->
    <section class="section-padding bg-white" id="services">
        <div class="container text-center mb-5" data-aos="fade-up">
            <div class="badge-pill mx-auto">
                <i class="bi bi-grid-3x3-gap"></i> Tout en Un
            </div>
            <h2 class="display-5 mb-4">Une Plateforme, <span class="gradient-text">Tous Vos Besoins</span></h2>
            <p class="lead opacity-75 max-w-700 mx-auto">NextGen centralise stages, formations et croissance professionnelle en un seul endroit.</p>
        </div>

        <div class="container">
            <div class="row g-4">
                <!-- Card 1 -->
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="0">
                    <div class="service-card">
                        <div class="service-icon" style="background: linear-gradient(135deg, #0ea5e9, #06b6d4);">
                            <i class="bi bi-briefcase-fill"></i>
                        </div>
                        <h4 class="mb-3">Offres de Stage & Emploi</h4>
                        <p class="text-muted fs-6 mb-3">Internship, job, alternance, freelance — filtrez par compétences, budget, remote/présentiel. Matching IA avec score de compatibilité.</p>
                        <div class="service-tags">
                            <span class="service-tag"><i class="bi bi-tag-fill"></i> Internship</span>
                            <span class="service-tag"><i class="bi bi-tag-fill"></i> Alternance</span>
                            <span class="service-tag"><i class="bi bi-tag-fill"></i> Remote</span>
                        </div>
                    </div>
                </div>
                <!-- Card 2 -->
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="service-card">
                        <div class="service-icon" style="background: linear-gradient(135deg, #06b6d4, #14b8a6);">
                            <i class="bi bi-play-btn-fill"></i>
                        </div>
                        <h4 class="mb-3">Cours & Formations</h4>
                        <p class="text-muted fs-6 mb-3">Vidéos, quiz et modules texte. Progressez à votre rythme, débloquez des niveaux selon votre rang XP (Bronze → Platinum).</p>
                        <div class="service-tags">
                            <span class="service-tag"><i class="bi bi-tag-fill"></i> Vidéo</span>
                            <span class="service-tag"><i class="bi bi-tag-fill"></i> Quiz</span>
                            <span class="service-tag"><i class="bi bi-tag-fill"></i> Certificat</span>
                        </div>
                    </div>
                </div>
                <!-- Card 3 -->
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="service-card">
                        <div class="service-icon" style="background: linear-gradient(135deg, #14b8a6, #22c55e);">
                            <i class="bi bi-trophy-fill"></i>
                        </div>
                        <h4 class="mb-3">Système XP & Rankings</h4>
                        <p class="text-muted fs-6 mb-3">Gagnez de l'XP chaque jour, montez de rang et accédez à des cours exclusifs. Audit IA anti-fraude intégré.</p>
                        <div class="service-tags">
                            <span class="service-tag"><i class="bi bi-tag-fill"></i> Bronze→Platinum</span>
                            <span class="service-tag"><i class="bi bi-tag-fill"></i> Daily XP</span>
                        </div>
                    </div>
                </div>
                <!-- Card 4 -->
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="service-card">
                        <div class="service-icon" style="background: linear-gradient(135deg, #22c55e, #eab308);">
                            <i class="bi bi-robot"></i>
                        </div>
                        <h4 class="mb-3">Matching IA</h4>
                        <p class="text-muted fs-6 mb-3">Notre IA analyse votre profil et calcule un score de compatibilité (0-100%) pour chaque offre. Candidatez intelligemment.</p>
                        <div class="service-tags">
                            <span class="service-tag"><i class="bi bi-tag-fill"></i> Score IA</span>
                            <span class="service-tag"><i class="bi bi-tag-fill"></i> Match</span>
                            <span class="service-tag"><i class="bi bi-tag-fill"></i> Auto</span>
                        </div>
                    </div>
                </div>
                <!-- Card 5 -->
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="400">
                    <div class="service-card">
                        <div class="service-icon" style="background: linear-gradient(135deg, #0ea5e9, #06b6d4);">
                            <i class="bi bi-patch-check-fill"></i>
                        </div>
                        <h4 class="mb-3">Certificats Vérifiés</h4>
                        <p class="text-muted fs-6 mb-3">Terminez un cours, obtenez un certificat horodaté avec votre score. Partageable sur LinkedIn et votre portfolio.</p>
                        <div class="service-tags">
                            <span class="service-tag"><i class="bi bi-tag-fill"></i> Score</span>
                            <span class="service-tag"><i class="bi bi-tag-fill"></i> PDF</span>
                            <span class="service-tag"><i class="bi bi-tag-fill"></i> Officiel</span>
                        </div>
                    </div>
                </div>
                <!-- Card 6 -->
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="500">
                    <div class="service-card">
                        <div class="service-icon" style="background: linear-gradient(135deg, #06b6d4, #14b8a6);">
                            <i class="bi bi-chat-dots-fill"></i>
                        </div>
                        <h4 class="mb-3">Réseau & Invitations</h4>
                        <p class="text-muted fs-6 mb-3">Construisez votre réseau pro : contacts, invitations d'entreprises, messagerie directe étudiant↔recruteur.</p>
                        <div class="service-tags">
                            <span class="service-tag"><i class="bi bi-tag-fill"></i> Contacts</span>
                            <span class="service-tag"><i class="bi bi-tag-fill"></i> Invitations</span>
                            <span class="service-tag"><i class="bi bi-tag-fill"></i> Chat</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 4: COMMENT ÇA MARCHE -->
    <section class="section-padding bg-gray" id="how-it-works">
        <div class="container text-center mb-5" data-aos="fade-up">
            <div class="badge-pill mx-auto">
                <i class="bi bi-gear-fill"></i> Processus Simple
            </div>
            <h2 class="display-5 mb-4">Démarrez en <span class="gradient-text">3 Étapes</span></h2>
        </div>

        <div class="container">
            <div class="role-tabs d-flex justify-content-center gap-3 mb-5" data-aos="fade-up">
                <button class="btn btn-primary rounded-pill px-4 role-tab active" data-role="student">
                    <i class="bi bi-mortarboard-fill me-2"></i>Je suis Étudiant
                </button>
                <button class="btn btn-outline-primary rounded-pill px-4 role-tab" data-role="company">
                    <i class="bi bi-building me-2"></i>Je suis une Entreprise
                </button>
            </div>

            <!-- Student Steps -->
            <div class="row g-5 steps-content" id="steps-student">
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="0">
                    <div class="step-card">
                        <div class="step-number">01</div>
                        <div class="icon-box cyan"><i class="bi bi-person-plus-fill"></i></div>
                        <h4 class="mb-3">Créez Votre Profil</h4>
                        <p class="text-muted">Inscrivez-vous, ajoutez vos compétences, université, spécialité et CV.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="step-card">
                        <div class="step-number">02</div>
                        <div class="icon-box cyan"><i class="bi bi-search"></i></div>
                        <h4 class="mb-3">Explorez & Postulez</h4>
                        <p class="text-muted">Parcourez les offres filtrées. L'IA calcule votre score de matching pour chaque offre.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="step-card">
                        <div class="step-number">03</div>
                        <div class="icon-box cyan"><i class="bi bi-trophy-fill"></i></div>
                        <h4 class="mb-3">Gagnez de l'XP</h4>
                        <p class="text-muted">Chaque candidature, cours terminé et connexion quotidienne vous rapporte de l'XP.</p>
                    </div>
                </div>
            </div>

            <!-- Company Steps -->
            <div class="row g-5 steps-content" id="steps-company" style="display: none;">
                <div class="col-md-4">
                    <div class="step-card">
                        <div class="step-number">01</div>
                        <div class="icon-box yellow"><i class="bi bi-building-add"></i></div>
                        <h4 class="mb-3">Créez Votre Fiche</h4>
                        <p class="text-muted">Inscrivez votre entreprise, secteur, taille et description.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="step-card">
                        <div class="step-number">02</div>
                        <div class="icon-box yellow"><i class="bi bi-megaphone-fill"></i></div>
                        <h4 class="mb-3">Publiez une Offre</h4>
                        <p class="text-muted">Internship, alternance, job ou freelance — définissez budget, skills et deadline.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="step-card">
                        <div class="step-number">03</div>
                        <div class="icon-box yellow"><i class="bi bi-people-fill"></i></div>
                        <h4 class="mb-3">Recevez des Candidatures</h4>
                        <p class="text-muted">Consultez les candidatures avec leur score IA. Shortlistez, acceptez ou invitez.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 5: XP & RANKING SYSTEM -->
    <section class="section-padding bg-white" id="xp-system">
        <div class="container text-center mb-5" data-aos="fade-up">
            <div class="badge-pill mx-auto">
                <i class="bi bi-trophy-fill"></i> Système de Progression
            </div>
            <h2 class="display-5 mb-4">Montez en <span class="gradient-text">Rang</span>, Débloquez Plus</h2>
        </div>

        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6" data-aos="fade-right">
                    <div class="rank-row rank-bronze">
                        <i class="bi bi-trophy-fill fs-4" style="color: #CD7F32;"></i>
                        <div class="flex-grow-1">
                            <h5 class="mb-1">Bronze</h5>
                            <div class="small text-muted">0 - 999 XP</div>
                        </div>
                        <div class="text-end small fw-medium">Accès cours de base</div>
                    </div>
                    <div class="rank-row rank-silver">
                        <i class="bi bi-trophy-fill fs-4" style="color: #94a3b8;"></i>
                        <div class="flex-grow-1">
                            <h5 class="mb-1">Silver</h5>
                            <div class="small text-muted">1000 - 2999 XP</div>
                        </div>
                        <div class="text-end small fw-medium">Cours intermédiaires</div>
                    </div>
                    <div class="rank-row rank-gold">
                        <i class="bi bi-trophy-fill fs-4" style="color: #f59e0b;"></i>
                        <div class="flex-grow-1">
                            <h5 class="mb-1">Gold</h5>
                            <div class="small text-muted">3000 - 7999 XP</div>
                        </div>
                        <div class="text-end small fw-medium">Cours avancés + priorité</div>
                    </div>
                    <div class="rank-row rank-plat">
                        <i class="bi bi-trophy-fill fs-4" style="color: #06b6d4;"></i>
                        <div class="flex-grow-1">
                            <h5 class="mb-1">Platinum</h5>
                            <div class="small text-muted">8000+ XP</div>
                        </div>
                        <div class="text-end small fw-medium">Accès total + badge vérifié</div>
                    </div>
                </div>

                <div class="col-lg-6" data-aos="fade-left">
                    <div class="card-custom position-relative float-anim" style="max-width: 450px; margin: 0 auto; background: #0f172a; color: white;">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="d-flex justify-content-center align-items-center" style="width: 80px; height: 80px; border-radius: 50%; background: linear-gradient(135deg, #0ea5e9, #06b6d4);">
                                <i class="bi bi-person-circle fs-1 text-white"></i>
                            </div>
                            <div>
                                <h4 class="mb-1 text-white">Ahmed Ben Ali</h4>
                                <div class="text-white-50">Informatique - L3</div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="fw-bold" style="color: #f59e0b;"><i class="bi bi-trophy-fill me-1"></i> Silver</span>
                                <span class="text-white-50 small">2,340 / 3,000 XP → Gold</span>
                            </div>
                            <div class="progress" style="height: 10px; background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 78%; background: linear-gradient(90deg, #94a3b8, #f59e0b);"></div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between pt-3 border-top border-secondary">
                            <div class="text-center">
                                <div class="fs-4 fw-bold text-white">3</div>
                                <div class="text-white-50 small"><i class="bi bi-briefcase"></i> candids</div>
                            </div>
                            <div class="text-center">
                                <div class="fs-4 fw-bold text-white">2</div>
                                <div class="text-white-50 small"><i class="bi bi-book"></i> cours</div>
                            </div>
                            <div class="text-center">
                                <div class="fs-4 fw-bold text-warning">4.7</div>
                                <div class="text-white-50 small"><i class="bi bi-star-fill text-warning"></i> rating</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 6: APERÇU DES OFFRES -->
    <section class="section-padding bg-gray" id="offers">
        <div class="container text-center mb-5" data-aos="fade-up">
            <div class="badge-pill mx-auto">
                <i class="bi bi-briefcase"></i> Offres Récentes
            </div>
            <h2 class="display-5 mb-4">Découvrez les <span class="gradient-text">Dernières Offres</span></h2>
        </div>

        <div class="container">
            <div class="row g-4">
                <!-- Offer 1 -->
                <div class="col-lg-4" data-aos="fade-up" data-aos-delay="0">
                    <div class="offer-card d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="d-flex align-items-center justify-content-center bg-info bg-opacity-10 rounded-circle text-info" style="width: 50px; height: 50px;">
                                    <i class="bi bi-building-fill fs-4"></i>
                                </div>
                                <div>
                                    <div class="fw-bold">Vermeg</div>
                                    <div class="small text-muted"><i class="bi bi-geo-alt-fill"></i> Tunis <span class="ms-2"><i class="bi bi-wifi"></i> Remote</span></div>
                                </div>
                            </div>
                        </div>
                        <h5 class="mb-2">Développeur Web Full-Stack</h5>
                        <div class="mb-3">
                            <span class="offer-type type-alternance">Alternance</span>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <span class="skill-tag">PHP</span>
                            <span class="skill-tag">React</span>
                            <span class="skill-tag">MySQL</span>
                        </div>
                        <div class="mt-auto">
                            <div class="d-flex justify-content-between mb-3 small text-muted">
                                <span><i class="bi bi-cash"></i> 800 TND/mois</span>
                                <span><i class="bi bi-calendar3"></i> 30 Mai 2025</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="match-badge"><i class="bi bi-robot"></i> Match IA: 92%</span>
                                <a href="../student/offers.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">Voir l'offre</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Offer 2 -->
                <div class="col-lg-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="offer-card d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="d-flex align-items-center justify-content-center bg-primary bg-opacity-10 rounded-circle text-primary" style="width: 50px; height: 50px;">
                                    <i class="bi bi-building-fill fs-4"></i>
                                </div>
                                <div>
                                    <div class="fw-bold">Telnet Consulting</div>
                                    <div class="small text-muted"><i class="bi bi-geo-alt-fill"></i> Sfax <span class="ms-2"><i class="bi bi-building"></i> Présentiel</span></div>
                                </div>
                            </div>
                        </div>
                        <h5 class="mb-2">Stage PFE - Data Science</h5>
                        <div class="mb-3">
                            <span class="offer-type type-internship">Internship</span>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <span class="skill-tag">Python</span>
                            <span class="skill-tag">TensorFlow</span>
                            <span class="skill-tag">SQL</span>
                        </div>
                        <div class="mt-auto">
                            <div class="d-flex justify-content-between mb-3 small text-muted">
                                <span><i class="bi bi-cash"></i> 500 TND/mois</span>
                                <span><i class="bi bi-calendar3"></i> 15 Juin 2025</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="match-badge" style="background:#fef3c7; color:#b45309;"><i class="bi bi-robot"></i> Match IA: 78%</span>
                                <a href="../student/offers.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">Voir l'offre</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Offer 3 -->
                <div class="col-lg-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="offer-card d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="d-flex align-items-center justify-content-center bg-purple bg-opacity-10 rounded-circle" style="width: 50px; height: 50px; color: #7c3aed; background: #ede9fe;">
                                    <i class="bi bi-building-fill fs-4"></i>
                                </div>
                                <div>
                                    <div class="fw-bold">PixelCraft Studios</div>
                                    <div class="small text-muted"><i class="bi bi-geo-alt-fill"></i> Tunis <span class="ms-2"><i class="bi bi-wifi"></i> Remote</span></div>
                                </div>
                            </div>
                        </div>
                        <h5 class="mb-2">Développeur Mobile Flutter</h5>
                        <div class="mb-3">
                            <span class="offer-type type-freelance">Freelance</span>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <span class="skill-tag">Flutter</span>
                            <span class="skill-tag">Dart</span>
                            <span class="skill-tag">Firebase</span>
                        </div>
                        <div class="mt-auto">
                            <div class="d-flex justify-content-between mb-3 small text-muted">
                                <span><i class="bi bi-cash"></i> 1,200 TND/mois</span>
                                <span><i class="bi bi-calendar3"></i> 10 Mai 2025</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="match-badge" style="background:#dcfce7; color:#15803d;"><i class="bi bi-robot"></i> Match IA: 85%</span>
                                <a href="../student/offers.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">Voir l'offre</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-center mt-5" data-aos="fade-up">
                <a href="../student/offers.php" class="btn btn-primary rounded-pill px-4">Voir toutes les offres <i class="bi bi-arrow-right ms-2"></i></a>
            </div>
        </div>
    </section>

    <!-- SECTION 7: APERÇU DES COURS -->
    <section class="section-padding bg-white" id="courses">
        <div class="container text-center mb-5" data-aos="fade-up">
            <div class="badge-pill mx-auto">
                <i class="bi bi-book-fill"></i> Formations
            </div>
            <h2 class="display-5 mb-4">Apprenez & <span class="gradient-text">Certifiez-vous</span></h2>
        </div>

        <div class="container">
            <div class="row g-4">
                <!-- Course 1 -->
                <div class="col-lg-4" data-aos="fade-up" data-aos-delay="0">
                    <div class="course-card d-flex flex-column">
                        <div class="course-thumb">
                            <img src="https://images.unsplash.com/photo-1547658719-da2b51169166?w=600&q=80" alt="Web Basics">
                            <div class="position-absolute top-0 end-0 m-3">
                                <span class="badge bg-success rounded-pill px-3 py-2 shadow-sm">Gratuit</span>
                            </div>
                        </div>
                        <div class="course-body flex-grow-1 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-primary small fw-bold text-uppercase">Web Development</span>
                                <span class="text-muted small"><i class="bi bi-bar-chart-fill text-success"></i> Beginner</span>
                            </div>
                            <h5 class="mb-3">Web Basics — HTML, CSS & JavaScript</h5>
                            <p class="text-muted small mb-4">Maîtrisez les fondamentaux du web et créez vos premières pages interactives.</p>
                            
                            <div class="d-flex gap-3 small text-muted mb-4 pb-3 border-bottom border-light">
                                <span><i class="bi bi-book"></i> 5 leçons</span>
                                <span><i class="bi bi-clock"></i> 10h</span>
                                <span><i class="bi bi-people"></i> 124 inscrits</span>
                            </div>
                            
                            <div class="mt-auto d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="small text-muted mb-1" style="font-size: 10px;">Rang minimum</div>
                                    <span class="rank-badge rank-bronze-badge"><i class="bi bi-trophy-fill"></i> Bronze</span>
                                </div>
                                <a href="../student/courses.php" class="btn btn-primary btn-sm rounded-pill px-4">Commencer</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Course 2 -->
                <div class="col-lg-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="course-card d-flex flex-column">
                        <div class="course-thumb">
                            <img src="https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=600&q=80" alt="Backend">
                            <div class="position-absolute top-0 end-0 m-3">
                                <span class="badge bg-dark rounded-pill px-3 py-2 shadow-sm"><i class="bi bi-lock-fill"></i> Payant</span>
                            </div>
                        </div>
                        <div class="course-body flex-grow-1 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-primary small fw-bold text-uppercase">Backend</span>
                                <span class="text-muted small"><i class="bi bi-bar-chart-fill text-warning"></i> Intermediate</span>
                            </div>
                            <h5 class="mb-3">API REST avec PHP & MySQL</h5>
                            <p class="text-muted small mb-4">Développez des services backend performants et sécurisés en PHP pur.</p>
                            
                            <div class="d-flex gap-3 small text-muted mb-4 pb-3 border-bottom border-light">
                                <span><i class="bi bi-book"></i> 8 leçons</span>
                                <span><i class="bi bi-clock"></i> 15h</span>
                                <span><i class="bi bi-people"></i> 85 inscrits</span>
                            </div>
                            
                            <div class="mt-auto d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="small text-muted mb-1" style="font-size: 10px;">Rang minimum</div>
                                    <span class="rank-badge rank-silver-badge"><i class="bi bi-trophy-fill"></i> Silver</span>
                                </div>
                                <a href="../student/courses.php" class="btn btn-outline-primary btn-sm rounded-pill px-4">Voir détail</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Course 3 -->
                <div class="col-lg-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="course-card d-flex flex-column">
                        <div class="course-thumb">
                            <img src="https://images.unsplash.com/photo-1555949963-aa79dcee981c?w=600&q=80" alt="Machine Learning">
                            <div class="position-absolute top-0 end-0 m-3">
                                <span class="badge bg-dark rounded-pill px-3 py-2 shadow-sm"><i class="bi bi-lock-fill"></i> Payant</span>
                            </div>
                        </div>
                        <div class="course-body flex-grow-1 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-primary small fw-bold text-uppercase">Data Science</span>
                                <span class="text-muted small"><i class="bi bi-bar-chart-fill text-danger"></i> Advanced</span>
                            </div>
                            <h5 class="mb-3">Machine Learning avec Python</h5>
                            <p class="text-muted small mb-4">Plongez dans l'IA et construisez vos modèles prédictifs de A à Z.</p>
                            
                            <div class="d-flex gap-3 small text-muted mb-4 pb-3 border-bottom border-light">
                                <span><i class="bi bi-book"></i> 12 leçons</span>
                                <span><i class="bi bi-clock"></i> 25h</span>
                                <span><i class="bi bi-people"></i> 40 inscrits</span>
                            </div>
                            
                            <div class="mt-auto d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="small text-muted mb-1" style="font-size: 10px;">Rang minimum</div>
                                    <span class="rank-badge rank-gold-badge"><i class="bi bi-trophy-fill"></i> Gold</span>
                                </div>
                                <a href="../student/courses.php" class="btn btn-outline-primary btn-sm rounded-pill px-4">Voir détail</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-center mt-5" data-aos="fade-up">
                <a href="../student/courses.php" class="btn btn-outline-primary rounded-pill px-4">Voir tous les cours <i class="bi bi-arrow-right ms-2"></i></a>
            </div>
        </div>
    </section>

    <!-- SECTION 8: NOTRE ÉQUIPE -->
    <section class="section-padding bg-gray" id="team">
        <div class="container text-center mb-5" data-aos="fade-up">
            <div class="badge-pill mx-auto">
                <i class="bi bi-people-fill"></i> Les Créateurs
            </div>
            <h2 class="display-5 mb-4">L'Équipe <span class="gradient-text">NextGen</span></h2>
            <p class="lead opacity-75 max-w-700 mx-auto">Des étudiants passionnés qui ont construit cette plateforme de A à Z.</p>
        </div>

        <div class="container">
            <div class="d-flex flex-wrap justify-content-center gap-4">
                
                <!-- Member 1: Kacem -->
                <div class="team-card" data-aos="fade-up" data-aos-delay="0">
                    <div class="team-avatar">
                        <img src="assets/team/kacem.jpg" alt="Kacem Amin Oueslati">
                    </div>
                    <div class="team-name" style="font-size: 14px;">Kacem Amin Oueslati</div>
                    <div class="team-role"><i class="bi bi-server me-1"></i> Backend Dev</div>
                    <div class="team-socials">
                        <a href="#"><i class="bi bi-linkedin"></i></a>
                        <a href="#"><i class="bi bi-github"></i></a>
                    </div>
                </div>

                <!-- Member 2: Adem -->
                <div class="team-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="team-avatar">
                        <img src="assets/team/adem.jpg" alt="Adem Brahem">
                    </div>
                    <div class="team-name">Adem Brahem</div>
                    <div class="team-role"><i class="bi bi-code-slash me-1"></i> Full-Stack Dev</div>
                    <div class="team-socials">
                        <a href="#"><i class="bi bi-linkedin"></i></a>
                        <a href="#"><i class="bi bi-github"></i></a>
                    </div>
                </div>

                <!-- Member 3: Rihem -->
                <div class="team-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="team-avatar">
                        <img src="assets/team/rihem.png" alt="Rihem Mazigh">
                    </div>
                    <div class="team-name">Rihem Mazigh</div>
                    <div class="team-role"><i class="bi bi-palette-fill me-1"></i> UI/UX Designer</div>
                    <div class="team-socials">
                        <a href="#"><i class="bi bi-linkedin"></i></a>
                        <a href="#"><i class="bi bi-dribbble"></i></a>
                    </div>
                </div>

                <!-- Member 4: Wejdan -->
                <div class="team-card" data-aos="fade-up" data-aos-delay="300">
                    <div class="team-avatar">
                        <img src="assets/team/wejdan.png" alt="Wejdan Atoui">
                    </div>
                    <div class="team-name">Wejdan Atoui</div>
                    <div class="team-role"><i class="bi bi-kanban-fill me-1"></i> Project Manager</div>
                    <div class="team-socials">
                        <a href="#"><i class="bi bi-linkedin"></i></a>
                        <a href="#"><i class="bi bi-twitter-x"></i></a>
                    </div>
                </div>

                <!-- Member 5: Aziz -->
                <div class="team-card" data-aos="fade-up" data-aos-delay="400">
                    <div class="team-avatar">
                        <img src="assets/team/aziz.png" alt="Aziz Achouri">
                    </div>
                    <div class="team-name">Aziz Achouri</div>
                    <div class="team-role"><i class="bi bi-layout-text-window me-1"></i> Frontend Dev</div>
                    <div class="team-socials">
                        <a href="#"><i class="bi bi-linkedin"></i></a>
                        <a href="#"><i class="bi bi-github"></i></a>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- SECTION 9: TESTIMONIALS -->
    <section class="section-padding bg-white" id="testimonials">
        <div class="container text-center mb-5" data-aos="fade-up">
            <div class="badge-pill mx-auto">
                <i class="bi bi-chat-quote-fill"></i> Témoignages
            </div>
            <h2 class="display-5 mb-4">Ce que Disent <span class="gradient-text">Nos Utilisateurs</span></h2>
        </div>

        <div class="container">
            <div class="row g-4">
                
                <div class="col-lg-4" data-aos="fade-up" data-aos-delay="0">
                    <div class="testimonial-card">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <img src="https://ui-avatars.com/api/?name=Sara+Ben+Salah&background=0ea5e9&color=fff&size=80" alt="Sara" class="testi-avatar">
                            <div>
                                <h6 class="mb-0 fw-bold">Sara Ben Salah</h6>
                                <div class="small text-muted">Étudiante en Informatique</div>
                            </div>
                        </div>
                        <div class="text-warning mb-3">
                            <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                        </div>
                        <p class="fst-italic text-muted">"J'ai trouvé mon stage PFE en moins d'une semaine grâce au matching IA. Mon score de compatibilité était de 94% — j'ai été prise immédiatement !"</p>
                    </div>
                </div>

                <div class="col-lg-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="testimonial-card">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <img src="https://ui-avatars.com/api/?name=Mehdi+Chaabane&background=14b8a6&color=fff&size=80" alt="Mehdi" class="testi-avatar">
                            <div>
                                <h6 class="mb-0 fw-bold">Mehdi Chaabane</h6>
                                <div class="small text-muted">RH Manager, Vermeg</div>
                            </div>
                        </div>
                        <div class="text-warning mb-3">
                            <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                        </div>
                        <p class="fst-italic text-muted">"NextGen nous a fait gagner un temps fou. En 48h, on avait 12 candidatures qualifiées avec des scores IA au-dessus de 80%."</p>
                    </div>
                </div>

                <div class="col-lg-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="testimonial-card">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <img src="https://ui-avatars.com/api/?name=Fatma+Riahi&background=8b5cf6&color=fff&size=80" alt="Fatma" class="testi-avatar">
                            <div>
                                <h6 class="mb-0 fw-bold">Fatma Riahi</h6>
                                <div class="small text-muted">Gold Rank — 4,200 XP</div>
                            </div>
                        </div>
                        <div class="text-warning mb-3">
                            <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                        </div>
                        <p class="fst-italic text-muted">"Le système XP m'a motivée à terminer 3 cours en un mois. Mon certificat Gold m'a ouvert des portes que je n'imaginais pas."</p>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- SECTION 10: CTA FINAL -->
    <section class="bg-dark-section section-padding text-center">
        <div class="hero-orb hero-orb-1" style="opacity: 0.3; top: 0; left: -10%;"></div>
        <div class="hero-orb hero-orb-2" style="opacity: 0.3; bottom: 0; right: -10%;"></div>
        
        <div class="container position-relative z-3" data-aos="zoom-in">
            <div class="d-inline-flex align-items-center justify-content-center mb-4" style="width: 80px; height: 80px; background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); border-radius: 50%;">
                <i class="bi bi-rocket-takeoff-fill fs-1 text-white"></i>
            </div>
            <h2 class="display-4 mb-4 font-weight-bold">Rejoignez NextGen Aujourd'hui</h2>
            <p class="lead mb-5 opacity-75 mx-auto" style="max-width: 600px;">Gratuit pour les étudiants. Puissant pour les entreprises.</p>
            
            <div class="d-flex justify-content-center gap-3 mb-5">
                <a href="register.php" class="btn btn-light btn-lg">
                    <i class="bi bi-person-plus-fill me-2"></i>Créer un Compte Gratuit
                </a>
                <a href="login.php" class="btn btn-outline-light btn-lg">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Se Connecter
                </a>
            </div>
            
            <div class="d-flex flex-wrap justify-content-center gap-4 opacity-75">
                <span><i class="bi bi-shield-fill-check me-2"></i>100% Gratuit pour étudiants</span>
                <span><i class="bi bi-robot me-2"></i>Matching IA intégré</span>
                <span><i class="bi bi-trophy-fill me-2"></i>Système XP & Ranking</span>
            </div>
        </div>
    </section>

    <?php include('components/footer.php'); ?>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="js/script.js"></script>
    <script>
        document.querySelectorAll('.role-tab').forEach(tab => {
            tab.addEventListener('click', function() {
                document.querySelectorAll('.role-tab').forEach(t => {
                    t.classList.remove('btn-primary');
                    t.classList.add('btn-outline-primary');
                });
                this.classList.remove('btn-outline-primary');
                this.classList.add('btn-primary');
                const role = this.dataset.role;
                document.querySelectorAll('.steps-content').forEach(c => c.style.display = 'none');
                document.getElementById('steps-' + role).style.display = 'flex';
            });
        });
    </script>
</body>
</html>
