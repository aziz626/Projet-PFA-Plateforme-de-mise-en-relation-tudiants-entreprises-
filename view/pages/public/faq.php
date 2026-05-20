<?php session_start(); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ - NextGen</title>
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
        <div class="hero-orb hero-orb-3" style="top: 20%; left: 30%;"></div>
        
        <div class="container hero-content text-center" data-aos="zoom-in">
            <div class="badge-pill mx-auto mb-4">
                <i class="bi bi-question-circle"></i> FAQ
            </div>
            <h1 class="display-3 mb-4">
                Questions <span class="gradient-text">Fréquentes</span>
            </h1>
            <p class="lead opacity-75 mx-auto mb-5" style="max-width: 600px;">
                Trouvez rapidement les réponses à vos questions.
            </p>
            <div class="mx-auto" style="max-width: 500px;">
                <form class="d-flex position-relative">
                    <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
                    <input class="form-control form-control-lg rounded-pill ps-5" type="search" placeholder="Rechercher une question..." style="border: 2px solid var(--primary); box-shadow: 0 10px 30px rgba(14,165,233,0.1);">
                </form>
            </div>
        </div>
    </section>

    <!-- SECTION: FAQ ACCORDÉON -->
    <section class="section-padding bg-white">
        <div class="container">
            
            <div class="d-flex flex-wrap justify-content-center gap-2 mb-5" data-aos="fade-up">
                <button class="btn btn-primary faq-tab rounded-pill px-4" data-filter="all">Tous</button>
                <button class="btn btn-outline-primary faq-tab rounded-pill px-4" data-filter="student">Étudiants</button>
                <button class="btn btn-outline-primary faq-tab rounded-pill px-4" data-filter="company">Entreprises</button>
                <button class="btn btn-outline-primary faq-tab rounded-pill px-4" data-filter="tech">Technique</button>
            </div>

            <div class="row" id="faqAccordion">
                
                <!-- COL 1 -->
                <div class="col-lg-6">
                    <div class="accordion accordion-flush" id="accordionCol1">
                        
                        <!-- Student Questions -->
                        <div class="faq-item-wrap" data-category="student" data-aos="fade-up" data-aos-delay="0">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#s1">
                                        Comment créer un compte étudiant ?
                                    </button>
                                </h2>
                                <div id="s1" class="accordion-collapse collapse" data-bs-parent="#accordionCol1">
                                    <div class="accordion-body text-muted">
                                        Cliquez sur "S'inscrire" en haut à droite, choisissez "Étudiant", remplissez vos informations de base et validez. Vous pourrez ensuite compléter votre profil avec votre CV.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="faq-item-wrap" data-category="student" data-aos="fade-up" data-aos-delay="50">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#s2">
                                        La plateforme est-elle gratuite pour les étudiants ?
                                    </button>
                                </h2>
                                <div id="s2" class="accordion-collapse collapse" data-bs-parent="#accordionCol1">
                                    <div class="accordion-body text-muted">
                                        Oui, NextGen est 100% gratuite pour tous les étudiants. Vous avez un accès illimité à toutes les offres sans aucun frais caché.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="faq-item-wrap" data-category="student" data-aos="fade-up" data-aos-delay="100">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#s3">
                                        Quels types de stages sont disponibles ?
                                    </button>
                                </h2>
                                <div id="s3" class="accordion-collapse collapse" data-bs-parent="#accordionCol1">
                                    <div class="accordion-body text-muted">
                                        Vous trouverez des stages PFE, des stages d'été, des stages d'initiation, des alternances et des premiers emplois pour les jeunes diplômés.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="faq-item-wrap" data-category="student" data-aos="fade-up" data-aos-delay="150">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#s4">
                                        Comment postuler à une offre ?
                                    </button>
                                </h2>
                                <div id="s4" class="accordion-collapse collapse" data-bs-parent="#accordionCol1">
                                    <div class="accordion-body text-muted">
                                        Une fois connecté, allez sur la page "Offres", cliquez sur celle qui vous intéresse et appuyez sur le bouton "Postuler". Votre profil complet et votre CV seront envoyés à l'entreprise.
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="faq-item-wrap" data-category="student" data-aos="fade-up" data-aos-delay="200">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#s5">
                                        Puis-je postuler à plusieurs offres ?
                                    </button>
                                </h2>
                                <div id="s5" class="accordion-collapse collapse" data-bs-parent="#accordionCol1">
                                    <div class="accordion-body text-muted">
                                        Absolument. Il n'y a aucune limite au nombre de candidatures que vous pouvez envoyer.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Company Questions -->
                        <div class="faq-item-wrap" data-category="company" data-aos="fade-up" data-aos-delay="250">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#c1">
                                        Comment publier une offre de stage ?
                                    </button>
                                </h2>
                                <div id="c1" class="accordion-collapse collapse" data-bs-parent="#accordionCol1">
                                    <div class="accordion-body text-muted">
                                        Depuis votre tableau de bord entreprise, cliquez sur "Créer une offre", remplissez les détails de la mission, les compétences requises, et publiez.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="faq-item-wrap" data-category="company" data-aos="fade-up" data-aos-delay="300">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#c2">
                                        Combien coûte un compte entreprise ?
                                    </button>
                                </h2>
                                <div id="c2" class="accordion-collapse collapse" data-bs-parent="#accordionCol1">
                                    <div class="accordion-body text-muted">
                                        Pour le moment, l'accès standard permettant de publier des offres et de recevoir des candidatures est gratuit pendant notre phase de lancement.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="faq-item-wrap" data-category="company" data-aos="fade-up" data-aos-delay="350">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#c3">
                                        Comment accéder aux profils des étudiants ?
                                    </button>
                                </h2>
                                <div id="c3" class="accordion-collapse collapse" data-bs-parent="#accordionCol1">
                                    <div class="accordion-body text-muted">
                                        Vous pouvez rechercher des talents via notre CVthèque avec un compte premium, ou simplement consulter les profils des étudiants qui postulent à vos offres.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tech Questions -->
                        <div class="faq-item-wrap" data-category="tech" data-aos="fade-up" data-aos-delay="400">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#t1">
                                        Le site fonctionne-t-il sur mobile ?
                                    </button>
                                </h2>
                                <div id="t1" class="accordion-collapse collapse" data-bs-parent="#accordionCol1">
                                    <div class="accordion-body text-muted">
                                        Oui, la plateforme NextGen est entièrement responsive et optimisée pour tous les appareils (smartphones, tablettes, PC).
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="faq-item-wrap" data-category="tech" data-aos="fade-up" data-aos-delay="450">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#t2">
                                        Mes données sont-elles sécurisées ?
                                    </button>
                                </h2>
                                <div id="t2" class="accordion-collapse collapse" data-bs-parent="#accordionCol1">
                                    <div class="accordion-body text-muted">
                                        Vos données sont chiffrées (mots de passe hachés, connexions sécurisées SSL) et ne sont jamais revendues à des tiers.
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- COL 2 -->
                <div class="col-lg-6">
                    <div class="accordion accordion-flush" id="accordionCol2">
                        
                        <!-- Student Questions (Suite) -->
                        <div class="faq-item-wrap" data-category="student" data-aos="fade-up" data-aos-delay="50">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#s6">
                                        Comment améliorer mon profil pour être vu ?
                                    </button>
                                </h2>
                                <div id="s6" class="accordion-collapse collapse" data-bs-parent="#accordionCol2">
                                    <div class="accordion-body text-muted">
                                        Ajoutez une photo professionnelle, remplissez toutes vos compétences (tags), téléversez votre CV le plus récent, et écrivez une bio captivante.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="faq-item-wrap" data-category="student" data-aos="fade-up" data-aos-delay="100">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#s7">
                                        Puis-je voir les entreprises qui ont consulté mon profil ?
                                    </button>
                                </h2>
                                <div id="s7" class="accordion-collapse collapse" data-bs-parent="#accordionCol2">
                                    <div class="accordion-body text-muted">
                                        Oui, cette fonctionnalité est disponible directement sur votre tableau de bord étudiant (section Statistiques de visibilité).
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="faq-item-wrap" data-category="student" data-aos="fade-up" data-aos-delay="150">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#s8">
                                        Comment fonctionne le système de matching ?
                                    </button>
                                </h2>
                                <div id="s8" class="accordion-collapse collapse" data-bs-parent="#accordionCol2">
                                    <div class="accordion-body text-muted">
                                        Notre IA analyse vos compétences déclarées, votre domaine d'étude et vos centres d'intérêt, puis les compare aux exigences des offres pour vous proposer les plus pertinentes.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="faq-item-wrap" data-category="student" data-aos="fade-up" data-aos-delay="200">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#s9">
                                        Que faire si une entreprise ne répond pas ?
                                    </button>
                                </h2>
                                <div id="s9" class="accordion-collapse collapse" data-bs-parent="#accordionCol2">
                                    <div class="accordion-body text-muted">
                                        Ne désespérez pas ! NextGen envoie automatiquement une relance aux recruteurs après 7 jours d'inactivité sur une candidature.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="faq-item-wrap" data-category="student" data-aos="fade-up" data-aos-delay="250">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#s10">
                                        Puis-je supprimer mon compte ?
                                    </button>
                                </h2>
                                <div id="s10" class="accordion-collapse collapse" data-bs-parent="#accordionCol2">
                                    <div class="accordion-body text-muted">
                                        Oui, vous pouvez supprimer définitivement votre compte et toutes vos données depuis la page Paramètres > Sécurité.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Company Questions (Suite) -->
                        <div class="faq-item-wrap" data-category="company" data-aos="fade-up" data-aos-delay="300">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#c4">
                                        Puis-je filtrer les candidatures ?
                                    </button>
                                </h2>
                                <div id="c4" class="accordion-collapse collapse" data-bs-parent="#accordionCol2">
                                    <div class="accordion-body text-muted">
                                        Oui, vous disposez d'un tableau Kanban (Nouveau, En attente, Accepté, Refusé) et de filtres par compétences pour organiser vos candidats.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="faq-item-wrap" data-category="company" data-aos="fade-up" data-aos-delay="350">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#c5">
                                        Comment contacter un candidat ?
                                    </button>
                                </h2>
                                <div id="c5" class="accordion-collapse collapse" data-bs-parent="#accordionCol2">
                                    <div class="accordion-body text-muted">
                                        Dès qu'un étudiant postule, vous avez accès à son adresse email et numéro de téléphone, et pouvez le contacter directement via la plateforme.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="faq-item-wrap" data-category="company" data-aos="fade-up" data-aos-delay="400">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#c7">
                                        Comment vérifier l'authenticité des profils ?
                                    </button>
                                </h2>
                                <div id="c7" class="accordion-collapse collapse" data-bs-parent="#accordionCol2">
                                    <div class="accordion-body text-muted">
                                        NextGen travaille en collaboration avec les universités tunisiennes pour s'assurer que les étudiants inscrits sont bel et bien scolarisés.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tech Questions (Suite) -->
                        <div class="faq-item-wrap" data-category="tech" data-aos="fade-up" data-aos-delay="450">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#t3">
                                        Quels navigateurs sont supportés ?
                                    </button>
                                </h2>
                                <div id="t3" class="accordion-collapse collapse" data-bs-parent="#accordionCol2">
                                    <div class="accordion-body text-muted">
                                        Nous supportons toutes les versions récentes de Chrome, Firefox, Safari et Edge.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="faq-item-wrap" data-category="tech" data-aos="fade-up" data-aos-delay="500">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#t4">
                                        Comment réinitialiser mon mot de passe ?
                                    </button>
                                </h2>
                                <div id="t4" class="accordion-collapse collapse" data-bs-parent="#accordionCol2">
                                    <div class="accordion-body text-muted">
                                        Sur la page de connexion, cliquez sur "Mot de passe oublié ?". Un lien sécurisé vous sera envoyé par email pour choisir un nouveau mot de passe.
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- SECTION: CONTACT RAPIDE -->
    <section class="section-padding bg-gray">
        <div class="container text-center mb-5" data-aos="fade-up">
            <h2 class="display-6 mb-4">Vous ne trouvez pas votre réponse ?</h2>
        </div>
        
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="0">
                    <div class="card-custom text-center">
                        <div class="icon-box cyan mx-auto"><i class="bi bi-chat-dots-fill"></i></div>
                        <h4 class="mb-2">Chat en direct</h4>
                        <p class="text-muted small mb-4">Réponse en < 5 min</p>
                        <a href="contact.php" class="btn btn-outline-primary w-100">Ouvrir le chat</a>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-custom text-center">
                        <div class="icon-box green mx-auto"><i class="bi bi-envelope-fill"></i></div>
                        <h4 class="mb-2">Email</h4>
                        <p class="text-muted small mb-4">contact@nextgen.tn</p>
                        <a href="mailto:contact@nextgen.tn" class="btn btn-outline-primary w-100">Envoyer un email</a>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="card-custom text-center">
                        <div class="icon-box blue mx-auto"><i class="bi bi-telephone-fill"></i></div>
                        <h4 class="mb-2">Téléphone</h4>
                        <p class="text-muted small mb-4">+216 22 123 456</p>
                        <a href="tel:+21622123456" class="btn btn-outline-primary w-100">Appeler</a>
                    </div>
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
