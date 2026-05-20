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

// Fetch leaderboard data
$leaderboard = getLeaderboard($cnx);
$xpLevels = getXpLevels($cnx);
$myRank = getStudentRank($cnx, $studentId);
$totalStudents = getTotalStudentCount($cnx);
$totalXP = getTotalDistributedXP($cnx);
$myRankInfo = getRankInfo($student['xp'], $xpLevels);

// Find the highest XP (top student)
$topXP = !empty($leaderboard) ? $leaderboard[0]['xp'] : 0;

// XP needed to beat the person above
$xpToNextRank = 0;
if ($myRank > 1) {
    $aboveStudent = $leaderboard[$myRank - 2]; // -2 because rank is 1-indexed and array is 0-indexed
    $xpToNextRank = ($aboveStudent['xp'] - $student['xp']) + 1;
}

// Prepare top 3 for podium
$top3 = array_slice($leaderboard, 0, 3);

// Helper function for initials
function getInitials($name) {
    $words = explode(' ', $name);
    $initials = '';
    foreach ($words as $w) if(!empty($w)) $initials .= strtoupper($w[0]);
    return substr($initials, 0, 3) ?: 'UK';
}

// Helper for rank badge colors + emojis (hardcoded because DB emojis are corrupted)
function getRankBadgeInfo($xp, $levels) {
    $badgeMap = [
        'Bronze'   => ['badge' => '<i class="bi bi-trophy-fill" style="color:#CD7F32"></i>', 'color' => '#cd7f32'],
        'Silver'   => ['badge' => '<i class="bi bi-trophy-fill" style="color:#C0C0C0"></i>', 'color' => '#c0c0c0'],
        'Gold'     => ['badge' => '<i class="bi bi-trophy-fill" style="color:#FFD700"></i>', 'color' => '#ffd700'],
        'Platinum' => ['badge' => '<i class="bi bi-gem"></i>', 'color' => '#e5e4e2'],
        'Diamond'  => ['badge' => '<i class="bi bi-stars"></i>', 'color' => '#b9f2ff'],
    ];
    $info = ['name' => 'Bronze', 'badge' => '<i class="bi bi-trophy-fill" style="color:#CD7F32"></i>', 'color' => '#cd7f32'];
    foreach ($levels as $l) {
        if ($xp >= $l['min_xp']) {
            $info['name'] = $l['name'];
            if (isset($badgeMap[$l['name']])) {
                $info['badge'] = $badgeMap[$l['name']]['badge'];
                $info['color'] = $badgeMap[$l['name']]['color'];
            }
        }
    }
    return $info;
}

// Convert DB badge (possibly corrupted) to clean emoji based on rank name
function cleanBadge($rankName) {
    $map = ['Bronze' => '<i class="bi bi-trophy-fill" style="color:#CD7F32"></i>', 'Silver' => '<i class="bi bi-trophy-fill" style="color:#C0C0C0"></i>', 'Gold' => '<i class="bi bi-trophy-fill" style="color:#FFD700"></i>', 'Platinum' => '<i class="bi bi-gem"></i>', 'Diamond' => '<i class="bi bi-stars"></i>'];
    return $map[$rankName] ?? '<i class="bi bi-trophy-fill" style="color:#CD7F32"></i>';
}

// Fix myRankInfo badges since they come from the DB
$myRankInfo['current']['badge'] = cleanBadge($myRankInfo['current']['name']);
if ($myRankInfo['next']) {
    $myRankInfo['next']['badge'] = cleanBadge($myRankInfo['next']['name']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NextGen — Reputation Leaderboard</title>
    <meta name="description" content="See where you stand in the NextGen community. Top students by reputation and level.">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700;800&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/applications.css">
    <link rel="stylesheet" href="css/leaderboard.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="css/modern-navbar.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>
<?php require_once "components/navbar.php"; ?>
<div class="bg-blobs">
    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>
</div>
<main class="main-content">

    <!-- ── Elite Header ──────────────────────────────────────── -->
    <div class="page-hero">
        <div class="page-hero-left">
            <h1 class="page-title">
                <span class="page-title-icon"><i class="bi bi-trophy-fill"></i></span>
                Classement Élite
            </h1>
            <p class="page-subtitle">Dépassez vos limites et hissez-vous au sommet de la plateforme.</p>
        </div>
    </div>

    <!-- ── Your Rank Card ────────────────────────────────────── -->
    <div class="my-rank-card">
        <div class="my-rank-left">
            <div class="my-rank-avatar"><?php echo getInitials($student['name']); ?></div>
            <div class="my-rank-info">
                <div class="my-rank-name"><?php echo htmlspecialchars($student['name']); ?> <span class="badge-you">Vous</span></div>
                <div class="my-rank-subtitle"><?php echo htmlspecialchars($student['university'] ?: 'NextGen Student'); ?></div>
            </div>
        </div>
        <div class="my-rank-center">
            <div class="my-rank-position-wrap">
                <div class="my-rank-position-label">Votre Rang</div>
                <div class="my-rank-position">#<?php echo $myRank; ?></div>
                <div class="my-rank-of">sur <?php echo $totalStudents; ?> étudiants</div>
            </div>
        </div>
        <div class="my-rank-right">
            <div class="my-rank-level-wrap">
                <div class="my-rank-level-badge" title="<?php echo $myRankInfo['current']['name']; ?>">
                    <?php echo $myRankInfo['current']['badge']; ?>
                </div>
                <div class="my-rank-level-info">
                    <div class="my-rank-level-name"><?php echo $myRankInfo['current']['name']; ?></div>
                    <div class="my-rank-xp"><?php echo number_format($student['xp']); ?> XP</div>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Progression to next rank ──────────────────────────── -->
    <div class="progression-card">
        <div class="progression-header">
            <span class="progression-title"><i class="bi bi-graph-up-arrow"></i> Votre Progression</span>
            <?php if ($myRankInfo['next']): ?>
                <span class="progression-target">Prochain rang : <strong><?php echo $myRankInfo['next']['name']; ?></strong> <?php echo $myRankInfo['next']['badge']; ?></span>
            <?php else: ?>
                <span class="progression-target"><i class="bi bi-balloon-fill"></i> Rang maximum atteint !</span>
            <?php endif; ?>
        </div>
        <div class="progression-bar-wrap">
            <div class="progression-bar">
                <div class="progression-fill" style="width: <?php echo round($myRankInfo['progress']); ?>%"></div>
            </div>
            <div class="progression-labels">
                <span><?php echo $myRankInfo['current']['name']; ?> (<?php echo number_format($myRankInfo['current']['min_xp']); ?> XP)</span>
                <?php if ($myRankInfo['next']): ?>
                    <span><?php echo $myRankInfo['next']['name']; ?> (<?php echo number_format($myRankInfo['next']['min_xp']); ?> XP)</span>
                <?php else: ?>
                    <span>Max <i class="bi bi-stars"></i></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="progression-stats">
            <?php if ($myRankInfo['next']): ?>
                <div class="prog-stat">
                    <span class="prog-stat-num"><?php echo number_format($myRankInfo['xp_to_next']); ?></span>
                    <span class="prog-stat-label">XP restants</span>
                </div>
            <?php endif; ?>
            <div class="prog-stat">
                <span class="prog-stat-num"><?php echo round($myRankInfo['progress']); ?>%</span>
                <span class="prog-stat-label">Complété</span>
            </div>
            <?php if ($xpToNextRank > 0): ?>
                <div class="prog-stat">
                    <span class="prog-stat-num">+<?php echo number_format($xpToNextRank); ?></span>
                    <span class="prog-stat-label">XP pour monter d'un rang</span>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ── Global Stats ──────────────────────────────────────── -->
    <div class="leaderboard-stats">
        <div class="stat-card">
            <span class="label">Total Étudiants</span>
            <span class="value"><?php echo number_format($totalStudents); ?></span>
        </div>
        <div class="stat-card">
            <span class="label">Votre Rang</span>
            <span class="value">#<?php echo $myRank; ?></span>
        </div>
        <div class="stat-card">
            <span class="label">Votre Niveau</span>
            <span class="value"><?php echo $myRankInfo['current']['badge']; ?> <?php echo $myRankInfo['current']['name']; ?></span>
        </div>
        <div class="stat-card">
            <span class="label">XP Distribués</span>
            <span class="value"><?php echo number_format($totalXP); ?></span>
        </div>
    </div>

    <!-- ── The Podium (Top 3) ────────────────────────────────── -->
    <?php if (count($top3) >= 3): ?>
    <div class="podium-container">
        <!-- 2nd place -->
        <div class="podium-item rank-2">
            <div class="podium-avatar" style="background:#4b5563"><?php echo getInitials($top3[1]['name']); ?></div>
            <div class="podium-rank-icon"><i class="bi bi-trophy-fill" style="color:#C0C0C0"></i></div>
            <div class="podium-name"><?php echo htmlspecialchars($top3[1]['name']); ?> <?php if((int)$top3[1]['user_id'] === (int)$userId) echo '<span class="badge-you">Vous</span>'; ?></div>
            <div class="podium-xp"><?php echo number_format($top3[1]['xp']); ?> XP</div>
            <div class="podium-rank-tier"><?php $ri = getRankBadgeInfo($top3[1]['xp'], $xpLevels); echo $ri['badge'] . ' ' . $ri['name']; ?></div>
        </div>

        <!-- 1st place -->
        <div class="podium-item rank-1">
            <div class="podium-avatar" style="background:var(--accent)"><?php echo getInitials($top3[0]['name']); ?></div>
            <div class="podium-rank-icon"><i class="bi bi-trophy-fill" style="color:#FFD700"></i></div>
            <div class="podium-name"><?php echo htmlspecialchars($top3[0]['name']); ?> <?php if((int)$top3[0]['user_id'] === (int)$userId) echo '<span class="badge-you">Vous</span>'; ?></div>
            <div class="podium-xp"><?php echo number_format($top3[0]['xp']); ?> XP</div>
            <div class="podium-rank-tier"><?php $ri = getRankBadgeInfo($top3[0]['xp'], $xpLevels); echo $ri['badge'] . ' ' . $ri['name']; ?></div>
        </div>

        <!-- 3rd place -->
        <div class="podium-item rank-3">
            <div class="podium-avatar" style="background:#92400e"><?php echo getInitials($top3[2]['name']); ?></div>
            <div class="podium-rank-icon"><i class="bi bi-trophy-fill" style="color:#CD7F32"></i></div>
            <div class="podium-name"><?php echo htmlspecialchars($top3[2]['name']); ?> <?php if((int)$top3[2]['user_id'] === (int)$userId) echo '<span class="badge-you">Vous</span>'; ?></div>
            <div class="podium-xp"><?php echo number_format($top3[2]['xp']); ?> XP</div>
            <div class="podium-rank-tier"><?php $ri = getRankBadgeInfo($top3[2]['xp'], $xpLevels); echo $ri['badge'] . ' ' . $ri['name']; ?></div>
        </div>
    </div>
    <?php elseif (count($top3) > 0): ?>
    <div class="podium-container">
        <?php foreach($top3 as $i => $t): $medals = ['<i class="bi bi-trophy-fill" style="color:#FFD700"></i>','<i class="bi bi-trophy-fill" style="color:#C0C0C0"></i>','<i class="bi bi-trophy-fill" style="color:#CD7F32"></i>']; ?>
        <div class="podium-item rank-<?php echo $i+1; ?>">
            <div class="podium-avatar" style="background:var(--accent)"><?php echo getInitials($t['name']); ?></div>
            <div class="podium-rank-icon"><?php echo $medals[$i]; ?></div>
            <div class="podium-name"><?php echo htmlspecialchars($t['name']); ?> <?php if((int)$t['user_id'] === (int)$userId) echo '<span class="badge-you">Vous</span>'; ?></div>
            <div class="podium-xp"><?php echo number_format($t['xp']); ?> XP</div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- ── Toolbar: Search & Filter ──────────────────────────── -->
    <div class="apps-toolbar">
        <div class="search-box-wrap">
            <div class="search-input-group">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                <input type="text" id="leaderboardSearch" placeholder="Rechercher un étudiant...">
            </div>
        </div>
        <div class="apps-toolbar-right">
            <select class="filter-select-sm" id="rankFilter">
                <option value="all">Tous les rangs</option>
                <?php foreach($xpLevels as $level): ?>
                    <option value="<?php echo strtolower($level['name']); ?>"><?php echo $level['badge']; ?> <?php echo $level['name']; ?></option>
                <?php endforeach; ?>
            </select>
            <select class="filter-select-sm" id="xpFilter">
                <option value="desc">Plus haut XP</option>
                <option value="asc">Plus bas XP</option>
            </select>
        </div>
    </div>

    <!-- ── Leaderboard Table ─────────────────────────────────── -->
    <div class="leaderboard-table-wrap">
        <table class="leaderboard-table" id="leaderboardTable">
            <thead>
                <tr>
                    <th style="width:100px">Rang</th>
                    <th>Étudiant</th>
                    <th>Réputation</th>
                    <th>Niveau</th>
                    <th>Activité</th>
                </tr>
            </thead>
            <tbody id="leaderboardBody">
                <?php foreach($leaderboard as $i => $s): 
                    $rank = $i + 1;
                    $isMe = ((int)$s['user_id'] === (int)$userId);
                    $ri = getRankBadgeInfo($s['xp'], $xpLevels);
                    $activity = getActivityLevel($s['total_apps'], $s['courses_completed']);
                    $avatarColors = ['#3b82f6','#10b981','#f59e0b','#8b5cf6','#ec4899','#06b6d4'];
                    $hash = 0;
                    for ($c = 0; $c < strlen($s['name']); $c++) $hash = ord($s['name'][$c]) + (($hash << 5) - $hash);
                    $avatarColor = $avatarColors[abs($hash) % count($avatarColors)];
                ?>
                <tr class="leader-row<?php echo $isMe ? ' me-row' : ''; ?>" 
                    data-rank="<?php echo strtolower($ri['name']); ?>"
                    data-name="<?php echo strtolower(htmlspecialchars($s['name'])); ?>"
                    data-xp="<?php echo $s['xp']; ?>">
                    <td>
                        <?php if($rank === 1): ?><i class="bi bi-trophy-fill" style="color:#FFD700"></i>
                        <?php elseif($rank === 2): ?><i class="bi bi-trophy-fill" style="color:#C0C0C0"></i>
                        <?php elseif($rank === 3): ?><i class="bi bi-trophy-fill" style="color:#CD7F32"></i>
                        <?php else: ?><span class="rank-num">#<?php echo $rank; ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="student-pill">
                            <div class="student-avatar" style="background:<?php echo $avatarColor; ?>"><?php echo getInitials($s['name']); ?></div>
                            <div class="student-info">
                                <span class="student-name"><?php echo htmlspecialchars($s['name']); ?> <?php if($isMe): ?><span class="badge-you">Vous</span><?php endif; ?></span>
                                <?php if($s['university']): ?>
                                    <span class="student-uni"><?php echo htmlspecialchars($s['university']); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td><span class="xp-badge"><i class="bi bi-lightning-charge-fill"></i> <?php echo number_format($s['xp']); ?> XP</span></td>
                    <td><span class="level-pill" style="background: <?php echo $ri['color']; ?>20; color: <?php echo $ri['color']; ?>; border: 1px solid <?php echo $ri['color']; ?>40; font-size: 16px;"><?php echo $ri['badge']; ?> <?php echo $ri['name']; ?></span></td>
                    <td><span class="activity-dot <?php echo strtolower(str_replace(' ', '-', $activity)); ?>"></span> <?php echo $activity; ?></td>
                </tr>
                <?php endforeach; ?>

                <?php if(empty($leaderboard)): ?>
                    <tr><td colspan="5" style="text-align:center; padding:40px; color:var(--text-muted)">Aucun étudiant trouvé.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Empty State -->
        <div class="empty-state-leaderboard" id="leaderboardEmpty" style="display:none">
            <div class="empty-icon"><i class="bi bi-search"></i></div>
            <h3>Aucun étudiant trouvé</h3>
            <p>Ajustez vos filtres pour voir plus de profils.</p>
        </div>
    </div>

    <!-- ── Floating Position Card ────────────────────────────── -->
    <div class="user-pos-card" id="userPosFloat">
        <div class="user-pos-info d-flex align-items-center gap-4">
            <div class="user-pos-rank"><?php echo $myRank; ?></div>
            <div class="user-pos-details">
                <div class="user-pos-name"><?php echo htmlspecialchars($student['name']); ?> <span class="badge-you">Vous</span></div>
                <div class="user-pos-xp text-muted small"><?php echo number_format($student['xp']); ?> XP • <?php echo $myRankInfo['current']['badge']; ?> <?php echo $myRankInfo['current']['name']; ?></div>
            </div>
        </div>
        <div class="xp-diff">
            <?php if ($xpToNextRank > 0): ?>
                +<?php echo number_format($xpToNextRank); ?> XP pour le prochain rang
            <?php else: ?>
                <i class="bi bi-trophy-fill"></i> Vous êtes #1 !
            <?php endif; ?>
        </div>
    </div>
</main>

<div id="footer-placeholder"></div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('leaderboardSearch');
    const rankFilter  = document.getElementById('rankFilter');
    const xpFilter    = document.getElementById('xpFilter');
    const tbody       = document.getElementById('leaderboardBody');
    const rows        = Array.from(document.querySelectorAll('.leader-row'));
    const emptyState  = document.getElementById('leaderboardEmpty');

    // Ids of rows currently matching the Python engine query
    let engineHitNames = null; // null = "show all"

    function applyFiltersAndSort() {
        if (!tbody) return;
        const rank = rankFilter ? rankFilter.value : 'all';
        const sort = xpFilter  ? xpFilter.value  : 'desc';

        let visible = 0;
        const filtered = rows.filter(row => {
            const rowName = row.getAttribute('data-name') || '';
            const rowRank = row.getAttribute('data-rank') || '';
            // Text filter: use Python engine results when available
            const matchQuery = engineHitNames === null || engineHitNames.has(rowName);
            const matchRank  = rank === 'all' || rowRank === rank;
            const show = matchQuery && matchRank;
            row.style.display = show ? '' : 'none';
            if (show) visible++;
            return show;
        });

        // Sort visible rows
        filtered.sort((a, b) => {
            const xpA = parseInt(a.getAttribute('data-xp'), 10) || 0;
            const xpB = parseInt(b.getAttribute('data-xp'), 10) || 0;
            return sort === 'asc' ? xpA - xpB : xpB - xpA;
        });
        filtered.forEach(row => tbody.appendChild(row));
        if (emptyState) emptyState.style.display = visible === 0 ? 'flex' : 'none';
    }

    // ── Python Search Engine — Leaderboard search ──────────────────────
    // Delegates the name/bio/specialty text search to the Python engine.
    // The rank dropdown and XP sort still work client-side on top of results.
    SearchClient.connect('leaderboardSearch', null, {
        type:     'student',
        debounce: 280,
        enableSuggest: true,
        onResults: function (results, total, query) {
            if (!query) {
                engineHitNames = null; // show all
            } else {
                // Build a Set of normalised names returned by the engine
                engineHitNames = new Set(
                    results.map(r => (r.name || '').toLowerCase())
                );
            }
            applyFiltersAndSort();
        },
        onError: function () {
            // API unavailable — fall back to client-side name match
            if (!searchInput) return;
            const q = searchInput.value.toLowerCase().trim();
            engineHitNames = q ? null : null; // treat as "show all" so rank filter still applies
            applyFiltersAndSort();
        },
    });

    // Rank dropdown and XP sort still trigger the combined filter
    if (rankFilter) rankFilter.addEventListener('change', applyFiltersAndSort);
    if (xpFilter)   xpFilter.addEventListener('change',  applyFiltersAndSort);
});
</script>

<script src="../shared/search-client.js"></script>
<script src="js/student-core.js"></script>
<script src="js/components.js"></script>
<script src="js/modern-navbar.js"></script>

    <script src="../shared/magic.js"></script>
</body>
</html>

