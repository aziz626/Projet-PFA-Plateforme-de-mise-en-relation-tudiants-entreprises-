<?php
require_once __DIR__ . "/../../../config/database.php";
require_once __DIR__ . "/../../../controller/traitement.php";

session_start();

// Redirect if not logged in or not a student
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header("Location: ../public/login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$student = getStudentDetails($cnx, $userId);
$studentId = $student['student_id'];

// Fetch all necessary data
$stats = getStudentStats($cnx, $studentId);

require_once __DIR__ . "/../../../controller/ai_recommendation.php";
$aiRecommendations = getAIRecommendedOffersForStudent($cnx, $studentId);
$isAIRecommendation = !empty($aiRecommendations);
$recommendedOffers = $isAIRecommendation ? $aiRecommendations : getRecommendedOffers($cnx, $studentId);
$applications = getStudentApplications($cnx, $studentId);
$enrollments = getStudentEnrollments($cnx, $studentId);
$notifications = getUserNotifications($cnx, $userId);

// ── Calculate profile completion ──────────────────────────────
$profileCompletion = 70;
if (!empty($student['university'])) $profileCompletion += 10;
if (!empty($student['specialty']))  $profileCompletion += 10;
if (!empty($student['bio']))        $profileCompletion += 10;
$profileCompletion = min($profileCompletion, 100); // cap à 100%

// ── XP Level ──────────────────────────────────────────────────
function getLevelName($xp) {
    if ($xp >= 2500) return "Diamond";
    if ($xp >= 1200) return "Platinum";
    if ($xp >= 600)  return "Gold";
    if ($xp >= 200)  return "Silver";
    return "Bronze";
}

$levelName = getLevelName($student['xp'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NextGen — <?php echo htmlspecialchars($student['name']); ?></title>
    <meta name="description" content="NextGen student dashboard — track your applications, courses, reputation and job recommendations.">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Outfit:wght@300;400;500;600;700;800&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/modern-navbar.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>

<!-- ── NAVBAR ──────────────────────────────────────────────────────────── -->
<?php require_once "components/navbar.php"; ?>

<!-- ── MAIN ─────────────────────────────────────────────────────────────────── -->
<main class="main-content">

    <!-- Welcome Banner -->
    <section class="welcome-banner">
        <div class="welcome-text">
            <h1>Bonjour, <?php echo htmlspecialchars($student['name']); ?>! <i class="bi bi-hand-wave"></i></h1>
            <p>Voici vos opportunités recommandées pour aujourd'hui</p>
        </div>
        <div class="welcome-actions">
            <div class="profile-completion-wrap">
                <span class="profile-pct"><?php echo $profileCompletion; ?>%</span>
                <span class="profile-hint">Complété</span>
            </div>
            <a href="profile.php" class="btn-complete">Profil →</a>
        </div>
    </section>

    <!-- Stats Cards -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-icon stat-icon-blue">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
            </div>
            <div class="stat-body">
                <div class="stat-num"><?php echo $stats['recommended_count']; ?></div>
                <div class="stat-label">Offres recommandées</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon-teal">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
            </div>
            <div class="stat-body">
                <div class="stat-num"><?php echo $stats['applications_sent']; ?></div>
                <div class="stat-label">Candidatures envoyées</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon-pink">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
            </div>
            <div class="stat-body">
                <div class="stat-num"><?php echo $stats['applications_accepted']; ?></div>
                <div class="stat-label">Offres acceptées</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon-purple">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </div>
            <div class="stat-body">
                <div class="stat-num"><?php echo $stats['unread_notifs']; ?></div>
                <div class="stat-label">Nouvelles notifications</div>
            </div>
        </div>
    </div>

    <!-- AI Recommended Jobs -->
    <section class="section-block">
        <div class="section-header">
            <div class="section-title">
                <span class="section-icon"><i class="bi bi-star-fill"></i></span> AI Recommended Jobs
            </div>
            <div class="job-type-tabs">
                <button class="tab-btn active" data-filter="all">All</button>
                <button class="tab-btn" data-filter="Internship">Internship</button>
                <button class="tab-btn" data-filter="Job">Job</button>
                <button class="tab-btn" data-filter="Freelance">Freelance</button>
                <button class="tab-btn" data-filter="Alternance">Alternance</button>
            </div>
        </div>
        <div class="jobs-grid" id="jobsGrid">
            <?php foreach($recommendedOffers as $offer): ?>
            <div class="job-card" data-type="<?php echo ucfirst($offer['type']); ?>">
                <div class="job-card-top">
                    <div>
                        <div class="job-title"><?php echo htmlspecialchars($offer['title']); ?></div>
                        <div class="job-company"><?php echo htmlspecialchars($offer['company_name']); ?></div>
                    </div>
                    <?php 
                        // Show AI score if available, else mock score
                        if ($isAIRecommendation && isset($offer['score'])) {
                            $score = $offer['score'];
                        } else {
                            $score = rand(70, 98);
                        }
                        $colorClass = ($score > 85) ? 'match-green' : (($score > 75) ? 'match-blue' : 'match-yellow');
                    ?>
                    <div class="match-badge <?php echo $colorClass; ?>"><?php echo $score; ?>%</div>
                </div>
                
                <?php if ($isAIRecommendation && !empty($offer['reason'])): ?>
                <div class="d-flex gap-2 mb-2 mt-2">
                    <span class="badge bg-primary" style="font-size: 0.75rem;"><i class="bi bi-stars"></i> IA</span>
                </div>
                <p class="text-muted small fst-italic mb-2" style="font-size: 0.85rem; line-height: 1.2;">
                    <i class="bi bi-lightbulb"></i> <?= htmlspecialchars($offer['reason']) ?>
                </p>
                <?php endif; ?>
                <div class="job-meta">
                    <span class="job-type-tag"><?php echo ucfirst($offer['type']); ?></span>
                    <span class="job-time"><?php echo date('M d', strtotime($offer['created_at'])); ?></span>
                </div>
                <div class="job-tags">
                    <?php 
                        $skills = explode(',', $offer['skills']);
                        foreach(array_slice($skills, 0, 3) as $skill): 
                    ?>
                        <span class="skill-tag"><?php echo htmlspecialchars(trim($skill)); ?></span>
                    <?php endforeach; ?>
                </div>
                <button class="btn-apply btn-open-apply-modal" type="button"
                        data-job="<?php echo htmlspecialchars($offer['title']); ?>"
                        data-offer="<?php echo $offer['id']; ?>"
                        data-company="<?php echo htmlspecialchars($offer['company_name']); ?>">Apply Now</button>
            </div>
            <?php endforeach; ?>

            <?php if(empty($recommendedOffers)): ?>
                <div class="empty-state">No recommendations yet. Update your skills!</div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Application Tracker -->
    <section class="section-block" style="margin-top:20px">
        <div class="section-header">
            <div class="section-title">
                <span class="section-icon"><i class="bi bi-clipboard2-fill"></i></span> Application Tracker
            </div>
            <a href="applications.php" class="see-all">View all →</a>
        </div>
        <div class="table-wrap">
            <table class="app-table">
                <thead>
                    <tr>
                        <th>Job</th>
                        <th>Company</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody id="appTableBody">
                    <?php foreach($applications as $app): ?>
                    <tr class="app-row">
                        <td class="app-job"><?php echo htmlspecialchars($app['job_title']); ?></td>
                        <td class="app-company"><?php echo htmlspecialchars($app['company_name']); ?></td>
                        <td><span class="badge-status badge-<?php echo $app['status']; ?>"><?php echo ucfirst($app['status']); ?></span></td>
                        <td class="app-date"><?php echo date('M d, Y', strtotime($app['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>

                    <?php if(empty($applications)): ?>
                        <tr><td colspan="4" style="text-align:center; padding: 40px; color: var(--text-muted)">No applications sent yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Triple row: Reputation · Courses · Notifications -->
    <div class="triple-row">

        <!-- Reputation & XP -->
        <section class="section-block reputation-block">
            <div class="section-header">
                <div class="section-title"><span class="section-icon"><i class="bi bi-lightning-charge-fill"></i></span> Reputation & XP</div>
                <span class="level-badge" id="dashRankBadge" title="Profile Level"><?php echo $levelName; ?></span>
            </div>
            <div class="xp-display">
                <div class="xp-amount">
                    <span class="xp-num" id="dashXpNum"><?php echo $student['xp']; ?></span>
                    <span class="xp-unit">XP</span>
                </div>
                <div class="xp-tooltip-trigger">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                    <div class="xp-tooltip">Earn XP by completing courses, ratings, and activity</div>
                </div>
            </div>
            <div class="xp-progress-container" id="dashXpContainer">
                <div class="xp-progress-meta">
                    <?php 
                        // Determine next milestone for dashboard
                        $xp = $student['xp'];
                        $nextMilestone = 200;
                        if ($xp >= 2500) $nextMilestone = 5000;
                        else if ($xp >= 1500) $nextMilestone = 2500;
                        else if ($xp >= 700) $nextMilestone = 1500;
                        else if ($xp >= 200) $nextMilestone = 700;

                        $progressPct = min(100, ($xp / $nextMilestone) * 100);
                    ?>
                    <span class="xp-progress-text" id="dashXpProgressText"><?php echo $xp; ?> / <?php echo $nextMilestone; ?> XP</span>
                    <span class="xp-next-level" id="dashNextLevelText">Next level: <?php echo $nextMilestone; ?> XP</span>
                </div>
                <div class="course-bar">
                    <div class="course-fill" id="dashXpFill" style="width: <?php echo $progressPct; ?>%"></div>
                </div>
            </div>
            <a href="leaderboard.php" class="btn-continue" style="display:block;text-align:center;text-decoration:none;margin-top:16px">
                <i class="bi bi-trophy-fill"></i> View Leaderboard
            </a>
        </section>

        <!-- Courses -->
        <section class="section-block courses-block">
            <div class="section-header">
                <div class="section-title"><span class="section-icon"><i class="bi bi-books"></i></span> Courses Progress</div>
            </div>
            <?php foreach($enrollments as $enroll): ?>
            <div class="course-row">
                <div class="course-meta">
                    <span class="course-title"><?php echo htmlspecialchars($enroll['course_title']); ?></span>
                    <span class="course-pct"><?php echo $enroll['progress']; ?>%</span>
                </div>
                <div class="course-bar">
                    <div class="course-fill" style="width:<?php echo $enroll['progress']; ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if(empty($enrollments)): ?>
                <p style="color: var(--text-muted); font-size: 13px;">No active courses.</p>
            <?php endif; ?>

            <a href="courses.php" class="btn-continue" style="display:block;text-align:center;text-decoration:none;margin-top:6px">
                ▶ Continue Learning
            </a>
        </section>

        <!-- Notifications -->
        <section class="section-block notif-block">
            <div class="section-header">
                <div class="section-title"><span class="section-icon"><i class="bi bi-bell-fill"></i></span> Notifications</div>
                <span class="notif-count" id="notifCount"><?php echo count($notifications); ?> total</span>
            </div>
            <ul class="notif-list" id="notifList">
                <?php foreach($notifications as $notif): ?>
                <li class="notif-item <?php echo $notif['is_read'] ? '' : 'unread'; ?>" data-id="<?php echo $notif['id']; ?>">
                    <span class="notif-icon"><i class="bi bi-bell-fill"></i></span>
                    <div class="notif-body">
                        <span class="notif-text"><?php echo htmlspecialchars($notif['message']); ?></span>
                        <span class="notif-time"><?php echo date('H:i', strtotime($notif['created_at'])); ?></span>
                    </div>
                    <?php if(!$notif['is_read']): ?><span class="notif-dot"></span><?php endif; ?>
                </li>
                <?php endforeach; ?>

                <?php if(empty($notifications)): ?>
                    <li style="color: var(--text-muted); font-size: 13px; text-align:center; padding: 20px;">No notifications.</li>
                <?php endif; ?>
            </ul>
        </section>
    </div>

    <!-- Bottom row: Smart Insights + Badges -->
    <div class="bottom-row">
        <section class="section-block insights-block">
            <div class="section-title mb-3"><span class="section-icon"><i class="bi bi-lightbulb-fill"></i></span> Smart Insights</div>
            <div class="insight-row">
                <span class="insight-num">1</span>
                <span class="insight-text">Complete your profile to build your reputation (currently <?php echo $profileCompletion; ?>%)</span>
                <button class="insight-action">→</button>
            </div>
            <div class="insight-row">
                <span class="insight-num">2</span>
                <span class="insight-text">Apply to 3 more offers to unlock the "Active Seeker" badge</span>
                <button class="insight-action">→</button>
            </div>
            <div class="insight-row">
                <span class="insight-num">3</span>
                <span class="insight-text">Add more skills to increase your match score by up to 20%</span>
                <button class="insight-action">→</button>
            </div>
        </section>

        <section class="section-block badges-block">
            <div class="section-title mb-3"><span class="section-icon"><i class="bi bi-award-fill"></i></span> Badges &amp; Achievements</div>
            <div class="badges-grid">
                <div class="badge-item earned" title="Top Student">
                    <div class="badge-icon">⭐</div>
                    <div class="badge-name">Top Student</div>
                </div>
                <div class="badge-item earned" title="Course Complete">
                    <div class="badge-icon"><i class="bi bi-check-circle-fill" style="color:#22c55e"></i></div>
                    <div class="badge-name">Course Complete</div>
                </div>
                <div class="badge-item locked" title="Verified Profile">
                    <div class="badge-icon"><i class="bi bi-shield-fill-check"></i></div>
                    <div class="badge-name">Verified Profile</div>
                    <div class="badge-lock"><i class="bi bi-lock-fill"></i></div>
                </div>
                <div class="badge-item locked" title="Rising Star">
                    <div class="badge-icon"><i class="bi bi-fire"></i></div>
                    <div class="badge-name">Rising Star</div>
                    <div class="badge-lock"><i class="bi bi-lock-fill"></i></div>
                </div>
            </div>
        </section>
    </div>

</main>

<!-- ── Apply Modal (standard form, no AJAX) ────────────────────── -->
<div class="apply-modal" id="applyModal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="apply-modal-box">
        <button class="modal-close" id="modalClose" type="button">✕</button>
        <div class="modal-title">Postuler à une offre</div>
        <div class="modal-job-name" id="modalJobName"></div>
        <p class="modal-cost" style="font-size:13px;color:var(--text-muted,#888);margin-bottom:12px;">
            Votre profil sera partagé avec le recruteur.
        </p>
        <form method="POST" action="../../../controller/action.php" id="dashApplyForm">
            <input type="hidden" name="action"   value="apply">
            <input type="hidden" name="offer_id" id="dashOfferId" value="">
            <input type="hidden" name="redirect"  value="dashboard.php">
            <textarea class="modal-proposal" name="proposal" id="modalProposal"
                      placeholder="Rédigez votre lettre de motivation..." rows="4" required maxlength="1000"></textarea>
            <div style="font-size:12px;color:var(--text-muted,#888);text-align:right;margin-top:4px;">
                <span id="dashCharCount">0</span> / 1000 caractères
            </div>
            <div class="modal-actions">
                <button class="btn-modal-cancel" id="modalCancel" type="button">Annuler</button>
                <button class="btn-modal-apply" type="submit">Confirmer la candidature</button>
            </div>
        </form>
    </div>
</div>
<div class="modal-overlay" id="modalOverlay"></div>
<div class="toast-wrap" id="toastWrap"></div>

<!-- Flash message -->
<?php require_once __DIR__ . '/../../../config/flash.php'; ?>

<style>
.toast-wrap{position:fixed;bottom:24px;right:24px;z-index:9999;display:flex;flex-direction:column;gap:10px;}
.toast{display:flex;align-items:center;gap:10px;padding:14px 20px;background:#1a1a2e;color:#fff;border-radius:16px;font-size:14px;font-weight:600;min-width:220px;box-shadow:0 8px 30px rgba(0,0,0,.25);animation:toastIn .35s ease both;}
.toast.success{background:linear-gradient(135deg,#10b981,#059669);}
.toast.error{background:linear-gradient(135deg,#ef4444,#dc2626);}
.toast.warning{background:linear-gradient(135deg,#f59e0b,#d97706);}
@keyframes toastIn{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}
@keyframes toastOut{from{opacity:1;transform:translateY(0)}to{opacity:0;transform:translateY(20px)}}
</style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/student-core.js"></script>
<script src="js/components.js"></script>
<script src="js/modern-navbar.js"></script>
<script src="js/dashboard.js"></script>
<script>
/* ── Dashboard Apply Modal: form-based (no fetch) ─────────── */
(function(){
    const modal    = document.getElementById('applyModal');
    const overlay  = document.getElementById('modalOverlay');
    const closeBtn = document.getElementById('modalClose');
    const cancelBtn= document.getElementById('modalCancel');
    const proposal = document.getElementById('modalProposal');
    const charCount= document.getElementById('dashCharCount');
    const offerId  = document.getElementById('dashOfferId');
    if (!modal) return;
    function openModal(btn) {
        offerId.value = btn.dataset.offer || '';
        document.getElementById('modalJobName').textContent = btn.dataset.job || '';
        proposal.value = '';
        charCount.textContent = '0';
        modal.classList.add('visible');
        modal.setAttribute('aria-hidden','false');
        overlay.classList.add('visible');
        document.body.style.overflow = 'hidden';
        proposal.focus();
    }
    function closeModal() {
        modal.classList.remove('visible');
        modal.setAttribute('aria-hidden','true');
        overlay.classList.remove('visible');
        document.body.style.overflow = '';
    }
    document.addEventListener('click', function(e){
        const btn = e.target.closest('.btn-open-apply-modal');
        if (btn) openModal(btn);
    });
    if (proposal) proposal.addEventListener('input', function(){ charCount.textContent = proposal.value.length; });
    if (closeBtn)  closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    if (overlay)   overlay.addEventListener('click',  closeModal);
    document.addEventListener('keydown', function(e){ if(e.key==='Escape') closeModal(); });
})();
</script>
    <script src="../shared/magic.js"></script>
</body>
</html>
