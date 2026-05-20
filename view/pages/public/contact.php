<?php session_start(); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - NextGen</title>
    <!-- CDN Links -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link href="css/styles.css" rel="stylesheet">
</head>
<body>

    <?php include('components/navbar.php'); ?>

    <!-- HERO -->
    <section class="hero-section hero-shortest">
        <div class="hero-orb hero-orb-2" style="top: -10%; right: 10%;"></div>
        
        <div class="container hero-content text-center" data-aos="zoom-in">
            <h1 class="display-3 mb-4">
                Contactez-<span class="gradient-text">Nous</span>
            </h1>
            <p class="lead opacity-75 mx-auto" style="max-width: 600px;">
                Notre équipe est à votre disposition pour répondre à toutes vos questions.
            </p>
        </div>
    </section>

    <!-- SECTION: CONTACT FORM + INFO -->
    <section class="section-padding bg-white" style="margin-top: -100px; position: relative; z-index: 10;">
        <div class="container">
            <div class="row g-5">
                
                <!-- Left: Form -->
                <div class="col-lg-7" data-aos="fade-right">
                    <div class="glass-form">
                        <h3 class="mb-4 text-white">Envoyez-nous un message</h3>
                        <form>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Nom complet</label>
                                    <input type="text" class="form-control" placeholder="Jean Dupont" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" placeholder="jean@example.com" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Sujet</label>
                                    <select class="form-select" required>
                                        <option value="" disabled selected>Choisissez un sujet...</option>
                                        <option value="Stage">Recherche de stage</option>
                                        <option value="Partenariat">Devenir entreprise partenaire</option>
                                        <option value="Support">Support technique</option>
                                        <option value="Autre">Autre demande</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Message</label>
                                    <textarea class="form-control" rows="5" placeholder="Comment pouvons-nous vous aider ?" required></textarea>
                                </div>
                                <div class="col-12 mt-4">
                                    <button type="submit" class="btn btn-primary w-100 py-3 fs-5">
                                        Envoyer le message <i class="bi bi-send-fill ms-2"></i>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Right: Info -->
                <div class="col-lg-5" data-aos="fade-left" data-aos-delay="100">
                    <div class="d-flex flex-column h-100 justify-content-center gap-4 ps-lg-4">
                        
                        <div class="d-flex align-items-start gap-4">
                            <div class="icon-box cyan mb-0 flex-shrink-0" style="width: 50px; height: 50px; font-size: 1.4rem;">
                                <i class="bi bi-geo-alt-fill"></i>
                            </div>
                            <div>
                                <h5 class="mb-1">Adresse</h5>
                                <p class="text-muted mb-0">Technopark El Ghazala<br>Ariana 2088, Tunis, Tunisie</p>
                            </div>
                        </div>

                        <div class="d-flex align-items-start gap-4">
                            <div class="icon-box yellow mb-0 flex-shrink-0" style="width: 50px; height: 50px; font-size: 1.4rem;">
                                <i class="bi bi-clock-fill"></i>
                            </div>
                            <div>
                                <h5 class="mb-1">Horaires</h5>
                                <p class="text-muted mb-0">Lundi - Vendredi<br>09:00 - 18:00</p>
                            </div>
                        </div>

                        <div class="d-flex align-items-start gap-4">
                            <div class="icon-box green mb-0 flex-shrink-0" style="width: 50px; height: 50px; font-size: 1.4rem;">
                                <i class="bi bi-envelope-fill"></i>
                            </div>
                            <div>
                                <h5 class="mb-1">Email</h5>
                                <p class="text-muted mb-0">contact@nextgen.tn<br>support@nextgen.tn</p>
                            </div>
                        </div>

                        <hr class="my-4 text-muted">
                        
                        <div>
                            <h5 class="mb-3">Suivez-nous</h5>
                            <div class="d-flex gap-3">
                                <a href="#" class="btn btn-outline-primary rounded-circle" style="width: 45px; height: 45px; padding: 0; display: inline-flex; align-items: center; justify-content: center;"><i class="bi bi-linkedin fs-5"></i></a>
                                <a href="#" class="btn btn-outline-primary rounded-circle" style="width: 45px; height: 45px; padding: 0; display: inline-flex; align-items: center; justify-content: center;"><i class="bi bi-twitter-x fs-5"></i></a>
                                <a href="#" class="btn btn-outline-primary rounded-circle" style="width: 45px; height: 45px; padding: 0; display: inline-flex; align-items: center; justify-content: center;"><i class="bi bi-instagram fs-5"></i></a>
                                <a href="#" class="btn btn-outline-primary rounded-circle" style="width: 45px; height: 45px; padding: 0; display: inline-flex; align-items: center; justify-content: center;"><i class="bi bi-facebook fs-5"></i></a>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- SECTION: EMBEDDED MAP -->
    <section class="pb-0" data-aos="fade-up">
        <div class="container-fluid px-0">
            <!-- Placeholder for map -->
            <div class="bg-light d-flex align-items-center justify-content-center" style="height: 400px; width: 100%; border-top: 1px solid #e2e8f0;">
                <div class="text-center text-muted">
                    <i class="bi bi-map display-1 mb-3 opacity-25"></i>
                    <h4>Carte Interactive (Google Maps)</h4>
                    <p>L'intégration de la carte se fera ici.</p>
                </div>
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
