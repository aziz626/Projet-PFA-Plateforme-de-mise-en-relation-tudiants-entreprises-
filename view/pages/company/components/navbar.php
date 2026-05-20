<?php
/**
 * view/pages/company/components/navbar.php
 * Horizontal top navbar — same design as student navbar.
 * Expected vars: $company (array), $userId (int), $cnx (PDO)
 */
$navUnreadCount = getUnreadNotificationsCount($cnx, $userId) + getUnreadMessageCount($cnx, $userId);
$currentNavPage = basename($_SERVER['PHP_SELF']);
?>

<header class="top-navbar">
    <div class="navbar-left">
        <a href="dashboard.php" class="navbar-logo">
            <div class="logo-mark">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width:24px;height:24px;">
                    <path d="M22 10v6M2 10l10-5 10 5-10 5L2 10z"/>
                    <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                </svg>
            </div>
            <span class="logo-text">NextGen</span>
        </a>
    </div>



    <!-- Mobile toggle -->
    <button class="mobile-toggle" id="mobileMenuToggle" aria-label="Toggle Menu">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="3" y1="12" x2="21" y2="12"/>
            <line x1="3" y1="6"  x2="21" y2="6"/>
            <line x1="3" y1="18" x2="21" y2="18"/>
        </svg>
    </button>

    <!-- Nav links -->
    <nav class="navbar-nav">
        <a href="dashboard.php"    class="nav-link <?= $currentNavPage==='dashboard.php'    ? 'active' : '' ?>">Dashboard</a>
        <a href="ai_students.php"  class="nav-link <?= $currentNavPage==='ai_students.php'  ? 'active' : '' ?>"><i class="bi bi-stars"></i> IA Match</a>
        <a href="offers.php"       class="nav-link <?= $currentNavPage==='offers.php'       ? 'active' : '' ?>">Offres</a>
        <a href="applications.php" class="nav-link <?= $currentNavPage==='applications.php' ? 'active' : '' ?>">Candidatures</a>
        <a href="students_search.php" class="nav-link <?= $currentNavPage=='students_search.php'?'active':'' ?>">Étudiants</a>
        <a href="messages.php"     class="nav-link <?= $currentNavPage==='messages.php'     ? 'active' : '' ?>">Messages</a>
    </nav>

    <!-- Right section -->
    <div class="navbar-right">

        <?php
        $companyXp = $company['xp'] ?? 0;
        $rankInfo = getCompanyRankInfo($companyXp);
        $badgeName = $rankInfo['badge'];
        $nextMilestone = $rankInfo['prochain_palier'];
        $xpRatio = $rankInfo['ratio_pourcentage'];
        
        $rankIcons = [
            'Bronze' => '<i class="bi bi-shield"></i>',
            'Silver' => '<i class="bi bi-shield-fill"></i>',
            'Gold' => '<i class="bi bi-award"></i>',
            'Platinum' => '<i class="bi bi-award-fill"></i>',
            'Diamond' => '<i class="bi bi-gem"></i>'
        ];
        $rIcon = $rankIcons[$badgeName] ?? '';
        ?>
        <div class="global-xp-container" title="Votre rang actuel et progression">
            <div class="rank-badge <?= strtolower($badgeName) ?>"><?= $rIcon ?> <?= $badgeName ?></div>
            <div class="xp-progress-wrapper">
                <div class="xp-values">
                    <span><?= $companyXp ?></span>
                    <span class="xp-max">/ <?= $nextMilestone ?> XP</span>
                </div>
                <div class="xp-progress-bar">
                    <div class="xp-progress-fill" style="width: <?= $xpRatio ?>%;"></div>
                </div>
            </div>
        </div>

        <div class="navbar-icons">
            <!-- Theme toggle -->
            <button class="nav-icon-btn" id="themeToggleBtn" title="Changer le thème">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                </svg>
            </button>
            <!-- Notifications -->
            <div class="notif-wrapper" style="position:relative;">
                <a href="notifications.php" class="nav-icon-btn" title="Notifications" style="position:relative;display:inline-flex;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                    </svg>
                    <?php if ($navUnreadCount > 0): ?>
                        <span class="notif-badge"><?= $navUnreadCount > 99 ? '99+' : $navUnreadCount ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </div>

        <div class="navbar-divider"></div>

        <!-- User pill <i class="bi bi-arrow-right"></i> links to profile -->
        <a href="profile.php" class="navbar-user-pill">
            <?php
            $logo     = $company['logo'] ?? '';
            $initials = htmlspecialchars($company['initials'] ?? 'CO');
            $cName    = htmlspecialchars($company['company_name'] ?? ($company['name'] ?? 'Entreprise'));
            $logoPath = __DIR__ . '/../../../../uploads/logos/' . $logo;
            if ($logo && file_exists($logoPath)):
            ?>
                <img src="../../../uploads/logos/<?= htmlspecialchars($logo) ?>"
                     class="nav-avatar-img"
                     alt="Logo"
                     onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                <div class="user-avatar-sm" style="display:none"><?= $initials ?></div>
            <?php else: ?>
                <div class="user-avatar-sm"><?= $initials ?></div>
            <?php endif; ?>
            <div class="user-info-sm">
                <span class="user-name-sm"><?= $cName ?></span>
                <span class="user-role-sm">Entreprise</span>
            </div>
        </a>

        <!-- Logout -->
        <a href="../public/logout.php" class="nav-logout-btn" title="Déconnexion">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:20px;height:20px;">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" y1="12" x2="9" y2="12"/>
            </svg>
        </a>

    </div><!-- /.navbar-right -->
</header>

