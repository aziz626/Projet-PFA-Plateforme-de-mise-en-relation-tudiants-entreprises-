<?php session_start(); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>À Propos - NextGen</title>
    <!-- CDN Links -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link href="css/styles.css" rel="stylesheet">
</head>
<body>

    <?php include('components/navbar.php'); ?>

    <!-- HERO -->
    <section class="hero-section hero-short">
        <div class="hero-orb hero-orb-1"></div>
        <div class="hero-orb hero-orb-2"></div>
        
        <div class="container hero-content text-center" data-aos="zoom-in">
            <div class="badge-pill mx-auto mb-4">
                <i class="bi bi-info-circle"></i> À Propos de Nous
            </div>
            <h1 class="display-3 mb-4">
                Nous Sommes <span class="gradient-text">NextGen</span>
            </h1>
            <p class="lead opacity-75 mx-auto" style="max-width: 600px;">
                Une startup tunisienne née d'une conviction : chaque étudiant mérite sa chance.
            </p>
        </div>
    </section>

    <!-- SECTION: NOTRE HISTOIRE -->
    <section class="section-padding bg-white">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6" data-aos="fade-right">
                    <h2 class="display-6 mb-5">Notre Histoire</h2>
                    <div class="timeline">
                        <div class="timeline-item">
                            <div class="timeline-year">2022</div>
                            <h5><i class="bi bi-lightbulb-fill text-warning me-2"></i>L'idée naît</h5>
                            <p class="text-muted">L'idée naît lors d'un hackathon à ESPRIT en constatant les difficultés des étudiants à trouver un stage.</p>
                        </div>
                        <div class="timeline-item">
                            <div class="timeline-year">2023</div>
                            <h5><i class="bi bi-code-slash text-primary me-2"></i>Développement</h5>
                            <p class="text-muted">Développement de la plateforme MVP par une équipe de passionnés de la tech.</p>
                        </div>
                        <div class="timeline-item">
                            <div class="timeline-year">2023</div>
                            <h5><i class="bi bi-rocket-takeoff-fill text-danger me-2"></i>Lancement Beta</h5>
                            <p class="text-muted">Lancement beta avec 50 entreprises partenaires qui croient en notre vision.</p>
                        </div>
                        <div class="timeline-item">
                            <div class="timeline-year">2024</div>
                            <h5><i class="bi bi-trophy-fill text-warning me-2"></i>Croissance</h5>
                            <p class="text-muted">2,500 étudiants et 150 entreprises — en croissance continue sur tout le territoire.</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6" data-aos="fade-left">
                    <div class="position-relative">
                        <img src="https://picsum.photos/600/500?random=20" alt="Notre Histoire" class="img-fluid rounded-4 shadow-lg w-100 object-fit-cover" style="height: 600px;">
                        <div class="img-card-overlay shadow-lg float-anim" style="top: 30px; left: -30px; bottom: auto; background: white;">
                            <i class="bi bi-graph-up-arrow text-success fs-4"></i>
                            <div>
                                <div class="fw-bold fs-5 text-dark">+300%</div>
                                <div class="text-muted small">Croissance Annuelle</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION: NOS VALEURS -->
    <section class="section-padding bg-gray">
        <div class="container text-center mb-5" data-aos="fade-up">
            <h2 class="display-5 mb-4">Nos Valeurs</h2>
            <p class="lead opacity-75 max-w-700 mx-auto">Ce qui nous guide au quotidien pour accomplir notre mission.</p>
        </div>
        
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4 col-sm-6" data-aos="fade-up" data-aos-delay="0">
                    <div class="card-custom text-center">
                        <div class="icon-box red mx-auto"><i class="bi bi-heart-fill"></i></div>
                        <h4 class="mb-3">Passion</h4>
                        <p class="text-muted mb-0">Nous aimons ce que nous faisons</p>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-custom text-center">
                        <div class="icon-box cyan mx-auto"><i class="bi bi-shield-fill-check"></i></div>
                        <h4 class="mb-3">Intégrité</h4>
                        <p class="text-muted mb-0">Transparence totale avec nos utilisateurs</p>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6" data-aos="fade-up" data-aos-delay="200">
                    <div class="card-custom text-center">
                        <div class="icon-box yellow mx-auto"><i class="bi bi-lightning-charge-fill"></i></div>
                        <h4 class="mb-3">Innovation</h4>
                        <p class="text-muted mb-0">Toujours une longueur d'avance</p>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6" data-aos="fade-up" data-aos-delay="300">
                    <div class="card-custom text-center">
                        <div class="icon-box green mx-auto"><i class="bi bi-people-fill"></i></div>
                        <h4 class="mb-3">Communauté</h4>
                        <p class="text-muted mb-0">Ensemble on va plus loin</p>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6" data-aos="fade-up" data-aos-delay="400">
                    <div class="card-custom text-center">
                        <div class="icon-box blue mx-auto"><i class="bi bi-globe"></i></div>
                        <h4 class="mb-3">Impact</h4>
                        <p class="text-muted mb-0">Changer l'écosystème emploi tunisien</p>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6" data-aos="fade-up" data-aos-delay="500">
                    <div class="card-custom text-center">
                        <div class="icon-box purple mx-auto"><i class="bi bi-star-fill"></i></div>
                        <h4 class="mb-3">Excellence</h4>
                        <p class="text-muted mb-0">La qualité n'est pas optionnelle</p>
                    </div>
                </div>
            </div>
        </div>
    </section>



    <!-- SECTION: NOS CHIFFRES -->
    <section class="bg-dark-section section-padding text-center">
        <div class="hero-orb hero-orb-3" style="opacity: 0.2; top: -100px; left: -100px;"></div>
        
        <div class="container position-relative z-3">
            <h2 class="display-5 mb-5 text-white">NextGen en Chiffres</h2>
            <div class="row g-4">
                <div class="col-md-3 col-sm-6">
                    <h2 class="display-3 font-weight-bold gradient-text"><span data-count="2500">0</span>+</h2>
                    <p class="fs-5 mt-2">Étudiants inscrits</p>
                </div>
                <div class="col-md-3 col-sm-6">
                    <h2 class="display-3 font-weight-bold gradient-text"><span data-count="150">0</span>+</h2>
                    <p class="fs-5 mt-2">Entreprises</p>
                </div>
                <div class="col-md-3 col-sm-6">
                    <h2 class="display-3 font-weight-bold gradient-text"><span data-count="800">0</span>+</h2>
                    <p class="fs-5 mt-2">Offres publiées</p>
                </div>
                <div class="col-md-3 col-sm-6">
                    <h2 class="display-3 font-weight-bold gradient-text"><span data-count="89">0</span>%</h2>
                    <p class="fs-5 mt-2">Satisfaction</p>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION: CTA -->
    <section class="bg-dark-section section-padding text-center border-top border-secondary">
        <div class="container position-relative z-3" data-aos="zoom-in">
            <div class="d-inline-flex align-items-center justify-content-center mb-4" style="width: 80px; height: 80px; background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); border-radius: 50%;">
                <i class="bi bi-lightning-charge-fill fs-1 text-white"></i>
            </div>
            <h2 class="display-4 mb-4 font-weight-bold">Prêt à Lancer Votre Carrière ?</h2>
            <p class="lead mb-5 opacity-75 mx-auto" style="max-width: 600px;">Rejoignez la communauté NextGen aujourd'hui et trouvez le stage qui propulsera votre avenir professionnel.</p>
            
            <div class="d-flex justify-content-center gap-3 mb-5">
                <a href="role-select.php" class="btn btn-light btn-lg">S'inscrire Gratuitement</a>
                <a href="about.php" class="btn btn-outline-light btn-lg">En savoir plus</a>
            </div>
            
            <div class="d-flex flex-wrap justify-content-center gap-4 opacity-75">
                <span><i class="bi bi-shield-fill-check me-2"></i>100% Gratuit</span>
                <span><i class="bi bi-lock-fill me-2"></i>Données sécurisées</span>
                <span><i class="bi bi-clock-fill me-2"></i>Inscription en 2 min</span>
            </div>
        </div>
    </section>

    <?php include('components/footer.php'); ?>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="js/script.js"></script>
</body>
</html>
