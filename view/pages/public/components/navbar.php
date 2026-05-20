<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar navbar-expand-lg fixed-top" id="mainNav">
    <div class="container">
        <!-- Brand -->
        <a class="navbar-brand" href="index.php">
            <div class="brand-icon">
                <i class="bi bi-lightning-charge-fill"></i>
            </div>
            <span class="gradient-text">NextGen</span>
        </a>

        <!-- Mobile Toggle -->
        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent" aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
            <i class="bi bi-list fs-1 text-dark"></i>
        </button>

        <!-- Navbar Links -->
        <div class="collapse navbar-collapse" id="navbarContent">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= ($currentPage == 'index.php') ? 'active' : '' ?>" href="index.php">Accueil</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= ($currentPage == 'about.php') ? 'active' : '' ?>" href="about.php">À Propos</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($currentPage == 'faq.php') ? 'active' : '' ?>" href="faq.php">FAQ</a>
                </li>
            </ul>

            <!-- Auth Buttons -->
            <div class="d-flex gap-2 mt-3 mt-lg-0">
                <a href="login.php" class="btn btn-outline-primary btn-nav">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Connexion
                </a>
                <a href="register.php" class="btn btn-primary btn-nav">
                    <i class="bi bi-person-plus-fill me-1"></i> S'inscrire
                </a>
            </div>
        </div>
    </div>
</nav>
