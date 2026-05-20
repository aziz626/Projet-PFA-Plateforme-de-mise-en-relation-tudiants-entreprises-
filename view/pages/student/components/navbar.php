<?php
/**
 * Server-side Navbar included on every student page.
 * Replaces the old AJAX/JS-injected modern-navbar.
 */

// We assume $student (array) and $userId are available from the parent page 
// because every student page calls getStudentDetails() and session_start().

// Fetch dynamic info (no AJAX required, we just call the DB directly)
$navUnreadNotifs = getUnreadMessageCount($cnx, $userId) + getUnreadNotificationsCount($cnx, $userId); 
$navAvatarPath = $student['avatar'] ? "../../../uploads/avatars/" . $student['avatar'] : null;
$navInitials = strtoupper(substr($student['name'], 0, 2));

// Calculate XP and milestones
$navXp = $student['xp'] ?? 0;
$navNextMilestone = 200;
if ($navXp >= 2500) $navNextMilestone = 5000;
else if ($navXp >= 1500) $navNextMilestone = 2500;
else if ($navXp >= 700) $navNextMilestone = 1500;
else if ($navXp >= 200) $navNextMilestone = 700;

$navXpRatio = min(100, floor(($navXp / $navNextMilestone) * 100));

// Determine badge
if (!function_exists('getNavBadge')) {
    function getNavBadge($xp) {
        if ($xp >= 2500) return "Diamond";
        if ($xp >= 1500) return "Platinum";
        if ($xp >= 700)  return "Gold";
        if ($xp >= 200)  return "Silver";
        return "Bronze";
    }
}
$navBadge = getNavBadge($navXp);

// Determine active page
$currentNavPage = basename($_SERVER['PHP_SELF']);
?>

<header class="top-navbar">
    <div class="navbar-left">
        <a href="dashboard.php" class="navbar-logo">
            <div class="logo-mark">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width:24px;height:24px;"><path d="M22 10v6M2 10l10-5 10 5-10 5L2 10z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
            </div>
            <span class="logo-text">NextGen</span>
        </a>
    </div>
    <button class="mobile-toggle" id="mobileMenuToggle" aria-label="Toggle Menu">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>
    <nav class="navbar-nav">
        <a href="dashboard.php"   class="nav-link <?= $currentNavPage == 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>
        <a href="ai_recommendations.php" class="nav-link <?= $currentNavPage == 'ai_recommendations.php' ? 'active' : '' ?>"><i class="bi bi-stars"></i> IA Match</a>
        <a href="offers.php"      class="nav-link <?= $currentNavPage == 'offers.php' ? 'active' : '' ?>">Offers</a>
        <a href="applications.php"class="nav-link <?= $currentNavPage == 'applications.php' ? 'active' : '' ?>">Apps</a>
        <a href="courses.php"     class="nav-link <?= $currentNavPage == 'courses.php' || $currentNavPage == 'course_detail.php' || $currentNavPage == 'lesson.php' ? 'active' : '' ?>">Courses</a>
        <a href="leaderboard.php" class="nav-link <?= $currentNavPage == 'leaderboard.php' ? 'active' : '' ?>">Leaderboard</a>
        <a href="messages.php"    class="nav-link <?= $currentNavPage == 'messages.php' ? 'active' : '' ?>">Messages</a>
    </nav>
    <div class="navbar-right">
        <div class="global-xp-container" title="Votre rang actuel et progression">
            <div class="rank-badge <?= strtolower($navBadge) ?>"><?= $navBadge ?></div>
            <div class="xp-progress-wrapper">
                <div class="xp-values"><span><?= $navXp ?></span><span class="xp-max">/ <?= $navNextMilestone ?> XP</span></div>
                <div class="xp-progress-bar">
                    <div class="xp-progress-fill" style="width: <?= $navXpRatio ?>%;"></div>
                </div>
            </div>
        </div>
        <div class="navbar-icons">
            <button class="nav-icon-btn" id="themeToggleBtn" title="Toggle Theme">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
            </button>
            <div class="notif-wrapper" style="position: relative;">
                <a href="notifications.php" class="nav-icon-btn" id="notifBtn" title="Notifications">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    <?php if ($navUnreadNotifs > 0): ?>
                        <span class="notif-badge"><?= $navUnreadNotifs > 99 ? '99+' : $navUnreadNotifs ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
        <div class="navbar-divider"></div>
        <a href="profile.php" class="navbar-user-pill">
            <?php if ($navAvatarPath): ?>
                <img src="<?= $navAvatarPath ?>" class="nav-avatar-img" onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'user-avatar-sm\'><?= $navInitials ?></div>';">
            <?php else: ?>
                <div class="user-avatar-sm"><?= $navInitials ?></div>
            <?php endif; ?>
            <div class="user-info-sm">
                <span class="user-name-sm"><?= htmlspecialchars($student['name']) ?></span>
                <span class="user-role-sm">Étudiant</span>
            </div>
        </a>
        <a href="../public/logout.php" class="nav-logout-btn" title="Déconnexion">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:20px;height:20px;"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        </a>
    </div>
</header>
