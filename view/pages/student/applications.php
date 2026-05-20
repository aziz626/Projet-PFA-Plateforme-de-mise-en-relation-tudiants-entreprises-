<?php
require_once __DIR__ . "/../../../config/database.php";
require_once __DIR__ . "/../../../controller/traitement.php";

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header("Location: ../public/login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$student = getStudentDetails($cnx, $userId);
$studentId = $student['student_id'];

$applications = getStudentApplications($cnx, $studentId, 50);

$stats = [
    'total'       => count($applications),
    'pending'     => 0,
    'shortlisted' => 0,
    'accepted'    => 0,
    'rejected'    => 0
];

foreach ($applications as $app) {
    if (isset($stats[$app['status']])) {
        $stats[$app['status']]++;
    } else {
        $stats['pending']++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NextGen — My Applications</title>
    <meta name="description" content="Track and manage all your submitted candidatures on NextGen.">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/applications.css">
    <link rel="stylesheet" href="css/premium-effects.css">
    <link rel="stylesheet" href="css/modern-navbar.css">
    <style>
        /* ── Rating Stars ────────────────────────────────── */
        .star-rating-wrap { display:flex; gap:4px; align-items:center; margin-top:10px; }
        .star-rating-wrap .star-display { font-size:18px; color:#f59e0b; letter-spacing:2px; }
        .btn-rate {
            display:inline-flex; align-items:center; gap:6px;
            padding:7px 16px; border-radius:12px; font-size:13px; font-weight:700;
            background: linear-gradient(135deg, #f59e0b, #ef4444);
            color:#fff; border:none; cursor:pointer; margin-top:10px;
            transition: all 0.2s; box-shadow:0 4px 14px rgba(245,158,11,.35);
        }
        .btn-rate:hover { transform:translateY(-1px); box-shadow:0 6px 20px rgba(245,158,11,.5); }
        .btn-rated {
            display:inline-flex; align-items:center; gap:6px;
            padding:7px 16px; border-radius:12px; font-size:13px; font-weight:700;
            background:rgba(16,185,129,.12); color:#10b981; border:1px solid rgba(16,185,129,.3);
            cursor:default; margin-top:10px;
        }

        /* ── Rating Modal ───────────────────────────────── */
        .rating-modal-overlay {
            display:none; position:fixed; inset:0; z-index:4000;
            background:rgba(10,15,30,.7); backdrop-filter:blur(8px);
        }
        .rating-modal-overlay.open { display:flex; align-items:center; justify-content:center; }
        .rating-modal-box {
            background:var(--surface, #fff);
            border:1px solid var(--border, #e5e7eb);
            border-radius:28px; padding:40px 36px; width:95%; max-width:480px;
            box-shadow:0 30px 80px rgba(0,0,0,.25);
            animation:ratingSlideIn .35s cubic-bezier(.34,1.56,.64,1) both;
            position:relative;
        }
        @keyframes ratingSlideIn {
            from { opacity:0; transform:scale(.9) translateY(20px); }
            to   { opacity:1; transform:scale(1) translateY(0);     }
        }
        .rating-modal-close {
            position:absolute; top:16px; right:20px; width:34px; height:34px;
            border-radius:50%; border:1px solid var(--border, #e5e7eb);
            background:transparent; color:var(--text-muted, #888);
            display:flex; align-items:center; justify-content:center;
            font-size:17px; cursor:pointer; transition:all .2s;
        }
        .rating-modal-close:hover { background:var(--accent,#00d2ff); color:#fff; border-color:var(--accent,#00d2ff); }
        .rating-modal-company { font-size:20px; font-weight:800; margin-bottom:4px; color:var(--text, #1a1a2e); }
        .rating-modal-job     { font-size:13.5px; color:var(--text-muted, #888); margin-bottom:24px; }
        .rating-modal-label   { font-size:13px; font-weight:700; color:var(--text-muted,#666); margin-bottom:10px; text-transform:uppercase; letter-spacing:.05em; }

        /* Interactive star picker */
        .star-picker { display:flex; gap:6px; margin-bottom:24px; }
        .star-picker .sp-star {
            font-size:36px; cursor:pointer;
            filter:grayscale(1) opacity(.4);
            transition:filter .15s, transform .15s;
            user-select:none;
        }
        .star-picker .sp-star.hovered,
        .star-picker .sp-star.selected { filter:grayscale(0) opacity(1); transform:scale(1.15); }

        .rating-comment {
            width:100%; padding:12px 16px; border-radius:14px;
            border:1.5px solid var(--border, #e5e7eb); background:var(--bg, #f8fafc);
            font-size:14px; color:var(--text, #1a1a2e); resize:vertical;
            font-family:inherit; transition:border-color .2s; min-height:90px;
            margin-bottom:22px;
        }
        .rating-comment:focus { outline:none; border-color:var(--accent,#00d2ff); }

        .rating-modal-actions { display:flex; gap:12px; justify-content:flex-end; }
        .btn-rating-cancel {
            padding:11px 22px; border-radius:14px; border:1px solid var(--border,#e5e7eb);
            background:transparent; color:var(--text-muted,#888); cursor:pointer;
            font-weight:700; font-size:14px; transition:all .2s;
        }
        .btn-rating-cancel:hover { background:var(--bg,#f0f0f0); }
        .btn-rating-submit {
            padding:11px 28px; border-radius:14px; border:none;
            background:linear-gradient(135deg,#f59e0b,#ef4444);
            color:#fff; cursor:pointer; font-weight:800; font-size:14px;
            box-shadow:0 6px 20px rgba(245,158,11,.4); transition:all .2s;
        }
        .btn-rating-submit:hover:not(:disabled) { transform:translateY(-1px); box-shadow:0 10px 28px rgba(245,158,11,.5); }
        .btn-rating-submit:disabled { opacity:.6; cursor:not-allowed; }

        .toast-wrap { position:fixed; bottom:24px; right:24px; z-index:9999; display:flex; flex-direction:column; gap:10px; }
        .toast {
            display:flex; align-items:center; gap:10px; padding:14px 20px;
            background:#1a1a2e; color:#fff; border-radius:16px;
            font-size:14px; font-weight:600; min-width:220px;
            box-shadow:0 8px 30px rgba(0,0,0,.25);
            animation:toastIn .35s ease both;
        }
        .toast.success { background:linear-gradient(135deg,#10b981,#059669); }
        .toast.error   { background:linear-gradient(135deg,#ef4444,#dc2626); }
        .toast.warning { background:linear-gradient(135deg,#f59e0b,#d97706); }
        @keyframes toastIn  { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:translateY(0)} }
        @keyframes toastOut { from{opacity:1;transform:translateY(0)} to{opacity:0;transform:translateY(20px)} }
    </style>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>
<?php require_once "components/navbar.php"; ?>

<main class="main-content">

    <div class="page-hero">
        <div class="page-hero-left">
            <h1 class="page-title">
                <span class="page-title-icon"><i class="bi bi-clipboard2-fill"></i></span>
                My Applications
                <span class="apps-count-badge" id="appsTotalBadge"><?php echo $stats['total']; ?></span>
            </h1>
            <p class="page-subtitle">Track and manage all your submitted candidatures</p>
        </div>
        <a href="offers.php" class="btn-browse-more">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            Browse More Offers
        </a>
    </div>

    <!-- Stats Row -->
    <div class="app-stats-row">
        <div class="app-stat-card app-stat-all"><div class="app-stat-num"><?php echo $stats['total']; ?></div><div class="app-stat-label">Total</div></div>
        <div class="app-stat-card app-stat-pending"><div class="app-stat-num"><?php echo $stats['pending']; ?></div><div class="app-stat-label">Pending</div></div>
        <div class="app-stat-card app-stat-shortlisted"><div class="app-stat-num"><?php echo $stats['shortlisted']; ?></div><div class="app-stat-label">Shortlisted</div></div>
        <div class="app-stat-card app-stat-accepted"><div class="app-stat-num"><?php echo $stats['accepted']; ?></div><div class="app-stat-label">Accepted</div></div>
        <div class="app-stat-card app-stat-rejected"><div class="app-stat-num"><?php echo $stats['rejected']; ?></div><div class="app-stat-label">Rejected</div></div>
    </div>

    <!-- Toolbar -->
    <div class="apps-toolbar">
        <div class="status-filter-chips" id="statusFilters">
            <button class="chip active" data-status="all">All</button>
            <button class="chip chip-pending" data-status="pending">Pending</button>
            <button class="chip chip-shortlisted" data-status="shortlisted">Shortlisted</button>
            <button class="chip chip-accepted" data-status="accepted">Accepted</button>
            <button class="chip chip-rejected" data-status="rejected">Rejected</button>
        </div>

        <!-- 🔍 Text Search -->
        <div class="filter-search-group" style="flex:1; max-width:300px;">
            <div class="filter-search-wrapper" style="position:relative; display:flex; align-items:center;">
                <svg class="filter-search-icon" viewBox="0 0 24 24" fill="none" 
                     stroke="currentColor" stroke-width="2.5" width="15" height="15"
                     style="position:absolute; left:12px; color:var(--text-muted); pointer-events:none;">
                    <circle cx="11" cy="11" r="8"/>
                    <path d="M21 21l-4.35-4.35"/>
                </svg>
                <input 
                    type="text" 
                    id="appSearchInput" 
                    class="filter-search-input" 
                    placeholder="Search company, job..."
                    autocomplete="off"
                    style="width:100%; padding:8px 12px 8px 36px; border-radius:10px; border:1px solid var(--border); background:var(--surface2); font-size:13px; outline:none;"
                >
            </div>
        </div>
        <div class="apps-toolbar-right">
            <div class="view-toggle-btns">
                <button class="view-toggle-btn active" id="viewCards">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                </button>
                <button class="view-toggle-btn" id="viewTable">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Card View -->
    <div id="cardView">
        <div class="apps-cards-grid" id="appsGrid">
            <?php foreach($applications as $index => $app): ?>
            <?php
                $isAccepted = $app['status'] === 'accepted';
                $alreadyRated = !empty($app['my_rating']);
                $ratingStars = (int)($app['my_rating'] ?? 0);
            ?>
            <article class="app-card status-<?php echo $app['status']; ?>"
                     data-id="<?php echo $app['id']; ?>"
                     data-status="<?php echo $app['status']; ?>">

                <div class="app-card-header">
                    <div class="app-company-logo"><?php echo substr($app['company_name'], 0, 2); ?></div>
                    <div class="app-header-info">
                        <div class="app-company-name"><?php echo htmlspecialchars($app['company_name']); ?></div>
                        <div class="app-meta-line">
                            <span class="app-date-chip"><?php echo date('M d, Y', strtotime($app['created_at'])); ?></span>
                        </div>
                    </div>
                    <div class="app-status-wrap"><span class="badge-status badge-<?php echo $app['status']; ?>"><?php echo ucfirst($app['status']); ?></span></div>
                </div>

                <div class="app-title-row">
                    <h2 class="app-job-title"><?php echo htmlspecialchars($app['job_title']); ?></h2>
                </div>

                <div class="app-card-mid">
                    <div class="app-proposal-preview">
                        <div class="proposal-label">Your proposal</div>
                        <p class="proposal-text"><?php echo htmlspecialchars($app['cover_letter'] ?? 'No proposal provided.'); ?></p>
                    </div>
                </div>

                <div class="app-card-footer" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
                    <a href="offer_detail.php?id=<?php echo $app['offer_id']; ?>" class="btn-view-offer">View Offer</a>

                    <?php if ($isAccepted): ?>
                        <?php if ($alreadyRated): ?>
                            <div class="btn-rated">
                                <span><?php echo str_repeat('⭐', $ratingStars); ?></span>
                                <span>Noté</span>
                            </div>
                        <?php else: ?>
                            <button class="btn-rate"
                                    data-offer="<?php echo $app['offer_id']; ?>"
                                    data-company-user="<?php echo $app['company_user_id']; ?>"
                                    data-company="<?php echo htmlspecialchars($app['company_name']); ?>"
                                    data-job="<?php echo htmlspecialchars($app['job_title']); ?>">
                                ⭐ Donner un avis
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </article>
            <?php endforeach; ?>

            <?php if(empty($applications)): ?>
                <div class="empty-state-wrap">
                    <div class="empty-state-icon"><i class="bi bi-search"></i></div>
                    <div class="empty-state-title">No applications yet</div>
                    <a href="offers.php" class="btn-go-offers">Find Offers</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Table View -->
    <div id="tableView" style="display:none">
        <div class="section-block">
            <div class="table-wrap">
                <table class="app-table">
                    <thead>
                        <tr><th>Job Title</th><th>Company</th><th>Status</th><th>Applied</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($applications as $app): ?>
                        <?php
                            $isAccepted   = $app['status'] === 'accepted';
                            $alreadyRated = !empty($app['my_rating']);
                        ?>
                        <tr class="app-row" data-status="<?php echo $app['status']; ?>">
                            <td class="app-job"><?php echo htmlspecialchars($app['job_title']); ?></td>
                            <td class="app-company"><?php echo htmlspecialchars($app['company_name']); ?></td>
                            <td><span class="badge-status badge-<?php echo $app['status']; ?>"><?php echo ucfirst($app['status']); ?></span></td>
                            <td class="app-date"><?php echo date('d M, Y', strtotime($app['created_at'])); ?></td>
                            <td class="tbl-actions" style="display:flex;gap:8px;align-items:center;">
                                <a href="offer_detail.php?id=<?php echo $app['offer_id']; ?>" class="tbl-btn tbl-btn-view">View</a>
                                <?php if ($isAccepted && !$alreadyRated): ?>
                                    <button class="btn-rate" style="padding:5px 12px; font-size:12px; margin:0;"
                                            data-offer="<?php echo $app['offer_id']; ?>"
                                            data-company-user="<?php echo $app['company_user_id']; ?>"
                                            data-company="<?php echo htmlspecialchars($app['company_name']); ?>"
                                            data-job="<?php echo htmlspecialchars($app['job_title']); ?>">
                                        ⭐ Avis
                                    </button>
                                <?php elseif ($isAccepted && $alreadyRated): ?>
                                    <span style="color:#f59e0b; font-size:13px;"><?php echo str_repeat('⭐', (int)$app['my_rating']); ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</main>

<!-- ── Rating Modal (standard form, no AJAX) ──────────────────── -->
<div class="rating-modal-overlay" id="ratingModalOverlay">
    <div class="rating-modal-box">
        <button class="rating-modal-close" id="ratingModalClose" type="button">✕</button>
        <div class="rating-modal-company" id="rmCompanyName">Company Name</div>
        <div class="rating-modal-job" id="rmJobTitle">Job Title</div>

        <form method="POST" action="../../../controller/action.php" id="ratingForm">
            <input type="hidden" name="action"          value="rate_company">
            <input type="hidden" name="redirect"         value="applications.php">
            <input type="hidden" name="offer_id"         id="rmOfferId"        value="">
            <input type="hidden" name="company_user_id"  id="rmCompanyUserId"  value="">
            <input type="hidden" name="stars"            id="rmStarsInput"     value="0">

            <div class="rating-modal-label">Votre note</div>
            <div class="star-picker" id="starPicker">
                <span class="sp-star" data-val="1">⭐</span>
                <span class="sp-star" data-val="2">⭐</span>
                <span class="sp-star" data-val="3">⭐</span>
                <span class="sp-star" data-val="4">⭐</span>
                <span class="sp-star" data-val="5">⭐</span>
            </div>

            <div class="rating-modal-label">Commentaire (optionnel)</div>
            <textarea class="rating-comment" name="comment" rows="3"
                      placeholder="Décrivez votre expérience avec cette entreprise…"></textarea>

            <div class="rating-modal-actions">
                <button type="button" class="btn-rating-cancel" id="ratingModalCancel">Annuler</button>
                <button type="submit" class="btn-rating-submit" id="ratingModalSubmit" disabled>Envoyer l'avis</button>
            </div>
        </form>
    </div>
</div>

<div class="toast-wrap" id="toastWrap"></div>

<!-- Flash message -->
<?php require_once __DIR__ . '/../../../config/flash.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/applications.js"></script>
<script src="js/student-core.js"></script>
<script src="js/components.js"></script>
<script src="js/modern-navbar.js"></script>

<script>
/* ── Rating Modal: HTML form, no fetch ─────────────────────── */
(function () {
    const overlay   = document.getElementById('ratingModalOverlay');
    const closeBtn  = document.getElementById('ratingModalClose');
    const cancelBtn = document.getElementById('ratingModalCancel');
    const submitBtn = document.getElementById('ratingModalSubmit');
    const stars     = document.querySelectorAll('#starPicker .sp-star');
    const starsInput= document.getElementById('rmStarsInput');

    function openModal(btn) {
        document.getElementById('rmOfferId').value       = btn.dataset.offer       || '';
        document.getElementById('rmCompanyUserId').value = btn.dataset.companyUser  || '';
        document.getElementById('rmCompanyName').textContent = btn.dataset.company || '—';
        document.getElementById('rmJobTitle').textContent    = btn.dataset.job     || '—';
        starsInput.value = '0';
        submitBtn.disabled = true;
        stars.forEach(s => s.classList.remove('selected', 'hovered'));
        overlay.classList.add('open');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        overlay.classList.remove('open');
        document.body.style.overflow = '';
    }

    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-rate');
        if (btn) openModal(btn);
    });

    closeBtn.addEventListener('click',  closeModal);
    cancelBtn.addEventListener('click', closeModal);
    overlay.addEventListener('click', function(e) { if (e.target === overlay) closeModal(); });

    stars.forEach(function(star) {
        star.addEventListener('mouseenter', function() {
            const val = +star.dataset.val;
            stars.forEach(s => { if (+s.dataset.val <= val) s.classList.add('hovered'); else s.classList.remove('hovered'); });
        });
        star.addEventListener('mouseleave', function() { stars.forEach(s => s.classList.remove('hovered')); });
        star.addEventListener('click', function() {
            const val = +star.dataset.val;
            starsInput.value = val;
            stars.forEach(s => { if (+s.dataset.val <= val) s.classList.add('selected'); else s.classList.remove('selected'); });
            submitBtn.disabled = false;
        });
    });
})();
</script>
    <script src="../shared/magic.js"></script>
</body>
</html>
