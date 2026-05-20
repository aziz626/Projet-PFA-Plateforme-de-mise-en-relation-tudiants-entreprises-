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

// Fetch notifications
$filter = $_GET['filter'] ?? 'all';
$notifications = getNotifications($cnx, $userId, $filter);

// Helper for relative time or formatted date
if (!function_exists('formatNotifDate')) {
    function formatNotifDate($dateStr) {
        if (!$dateStr) return "";
        $date = new DateTime($dateStr);
        $now = new DateTime();
        $diff = $now->diff($date);
        
        if ($diff->days == 0) {
            if ($diff->h == 0) {
                if ($diff->i == 0) return "Just now";
                return $diff->i . " min ago";
            }
            return $diff->h . " hours ago";
        } elseif ($diff->days == 1) {
            return "Yesterday at " . $date->format('H:i');
        } else {
            return $date->format('M d, Y at H:i');
        }
    }
}

// Function to get type-specific icon/emoji
if (!function_exists('getNotifIcon')) {
    function getNotifIcon($type) {
        $type = $type ?? 'system';
        return match($type) {
            'application' => ['icon' => '📄', 'class' => 'app',        'label' => 'Candidature'],
            'message'     => ['icon' => '💬', 'class' => 'msg',        'label' => 'Message'],
            'course'      => ['icon' => '🎓', 'class' => 'course',     'label' => 'Formation'],
            'invitation'  => ['icon' => '✉️',  'class' => 'invitation', 'label' => 'Invitation'],
            'interview'   => ['icon' => '📅', 'class' => 'interview',  'label' => 'Entretien'],
            'system'      => ['icon' => '✨', 'class' => 'sys',        'label' => 'Système'],
            default       => ['icon' => '🔔', 'class' => 'sys',        'label' => 'Notification'],
        };
    }
}

/**
 * Rend le HTML des notifications sûr :
 * - Autorise UNIQUEMENT <i>, <span>, <b>, <strong> avec class et style
 * - Bloque tout attribut JavaScript (onclick, onerror, etc.)
 * - Bloque les URLs javascript:
 */
function safeNotifHtml($raw) {
    $raw = $raw ?? '';
    // 1. Autoriser seulement les balises inoffensives
    $safe = strip_tags($raw, '<i><span><b><strong><em>');

    // 2. Bloquer les event handlers inline
    $safe = preg_replace('/\s+on\w+\s*=\s*["\'][^"\']*["\']*/i', '', $safe);

    // 3. Bloquer les URLs javascript:
    $safe = preg_replace('/javascript\s*:/i', '#blocked:', $safe);

    return $safe;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NextGen — Notifications</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700;800&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/notifications.css">
    <link rel="stylesheet" href="css/premium-effects.css">
    <link rel="stylesheet" href="css/modern-navbar.css">
</head>
<body>
<?php require_once "components/navbar.php"; ?>

<main class="main-content">
    <div class="content-wrapper">

        <!-- Header & Filters -->
        <div class="notif-header section-block">
            <div>
                <h1 class="page-title">Notifications</h1>
                <p class="page-subtitle">Stay updated on your applications and messages</p>
            </div>
            <?php if (count($notifications) > 0): ?>
            <form method="POST" action="../../../controller/action.php" style="display:inline">
                <input type="hidden" name="action"   value="mark_all_read">
                <input type="hidden" name="redirect"  value="notifications.php?filter=<?php echo $filter; ?>">
                <button type="submit" class="btn-mark-all">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><polyline points="20 6 9 17 4 12"/></svg>
                    Mark all as read
                </button>
            </form>
            <?php endif; ?>
        </div>

        <div class="notif-filters section-block">
            <a href="notifications.php?filter=all"        class="filter-chip <?php echo $filter==='all'         ? 'active' : ''; ?>">All</a>
            <a href="notifications.php?filter=unread"     class="filter-chip <?php echo $filter==='unread'      ? 'active' : ''; ?>">Unread</a>
            <a href="notifications.php?filter=application" class="filter-chip <?php echo $filter==='application' ? 'active' : ''; ?>">Applications</a>
            <a href="notifications.php?filter=message"    class="filter-chip <?php echo $filter==='message'     ? 'active' : ''; ?>">Messages</a>
            <a href="notifications.php?filter=system"     class="filter-chip <?php echo $filter==='system'      ? 'active' : ''; ?>">System</a>
        </div>

        <!-- Notification List -->
        <div class="notif-list section-block" id="notifList">

            <?php if (empty($notifications)): ?>
                <div class="notif-empty" id="notifEmpty" style="padding:40px 0;">
                    <div class="notif-empty-icon"><i class="bi bi-bell-fill"></i></div>
                    <h3>No notifications</h3>
                    <p>You're all caught up! No notifications for your current filter.</p>
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $notif): 
                    $typeData = getNotifIcon($notif['type']);
                    $unreadClass = $notif['is_read'] == 0 ? 'unread' : '';
                ?>
                <div class="notif-card <?php echo $unreadClass; ?>" data-id="<?php echo $notif['id']; ?>" data-type="<?php echo $notif['type']; ?>">
                    <?php if ($notif['is_read'] == 0): ?>
                        <div class="notif-dot"></div>
                    <?php endif; ?>
                    <div class="notif-icon-wrap <?php echo $typeData['class']; ?>"><?php echo $typeData['icon']; ?></div>
                    <div class="notif-content">
                        <div class="notif-card-header">
                            <h4 class="notif-title"><?php echo safeNotifHtml($notif['title']); ?></h4>
                            <span class="notif-time"><?php echo formatNotifDate($notif['created_at']); ?></span>
                        </div>
                        <p class="notif-body"><?php echo safeNotifHtml($notif['message']); ?></p>
                        
                        <?php if($notif['type'] === 'invitation'): ?>
                            <?php
                            $invSimple = $cnx->prepare("SELECT i.id, i.status, u.name, c.company_name, i.sender_id
                                                        FROM invitations i
                                                        JOIN users u ON i.sender_id = u.id
                                                        LEFT JOIN companies c ON u.id = c.user_id
                                                        WHERE i.receiver_id = :rid AND i.status = 'pending'
                                                        ORDER BY i.created_at DESC LIMIT 1");
                            $invSimple->execute([':rid' => $userId]);
                            $invitation = $invSimple->fetch();
                            ?>
                            <?php if($invitation && $invitation['status'] === 'pending'): ?>
                            <div style="display:flex;gap:0.5rem;margin-top:0.5rem;margin-bottom:0.5rem;">
                                <form method="POST" action="../../../controller/action.php" style="margin:0">
                                    <input type="hidden" name="action" value="respond_invitation">
                                    <input type="hidden" name="invitation_id" value="<?= $invitation['id'] ?>">
                                    <input type="hidden" name="response" value="accepted">
                                    <input type="hidden" name="redirect" value="../view/pages/student/notifications.php">
                                    <button type="submit" style="padding:0.4rem 1rem;background:var(--green);color:#fff;border:none;border-radius:var(--r-md);font-weight:600;cursor:pointer;font-size:0.85rem;">
                                        <i class="bi bi-check-lg me-1"></i>Accepter
                                    </button>
                                </form>
                                <form method="POST" action="../../../controller/action.php" style="margin:0">
                                    <input type="hidden" name="action" value="respond_invitation">
                                    <input type="hidden" name="invitation_id" value="<?= $invitation['id'] ?>">
                                    <input type="hidden" name="response" value="refused">
                                    <input type="hidden" name="redirect" value="../view/pages/student/notifications.php">
                                    <button type="submit" style="padding:0.4rem 1rem;background:var(--red);color:#fff;border:none;border-radius:var(--r-md);font-weight:600;cursor:pointer;font-size:0.85rem;">
                                        <i class="bi bi-x-lg me-1"></i>Refuser
                                    </button>
                                </form>
                            </div>
                            <?php elseif($invitation): ?>
                            <div style="margin-top:0.5rem;margin-bottom:0.5rem;font-size:0.85rem;color:var(--text-muted);">
                                Réponse : <strong style="color:<?= $invitation['status']==='accepted'?'var(--green)':'var(--red)' ?>"><?= $invitation['status']==='accepted'?'Acceptée':'Refusée' ?></strong>
                            </div>
                            <?php endif; ?>
                        <?php endif; ?>
                        <div class="notif-actions">
                            <?php if (!empty($notif['link'])): ?>
                                <a href="<?php echo $notif['link']; ?>" class="notif-action-link">View details</a>
                            <?php endif; ?>
                            <!-- Delete form (no AJAX) -->
                            <form method="POST" action="../../../controller/action.php" style="display:inline;margin:0">
                                <input type="hidden" name="action"   value="delete_notif">
                                <input type="hidden" name="id"       value="<?php echo $notif['id']; ?>">
                                <input type="hidden" name="redirect"  value="notifications.php?filter=<?php echo $filter; ?>">
                                <button type="submit" class="btn-delete-notif" title="Delete">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- Empty state shown when filters hide everything -->
            <div class="notif-empty" id="filterEmpty" style="display:none; padding:40px 0;">
                <div class="notif-empty-icon"><i class="bi bi-search"></i></div>
                <h3>No matching notifications</h3>
                <p>Try a different filter to see more notifications.</p>
            </div>

        </div>

    </div>
</main>

<div class="toast-wrap" id="toastWrap"></div>

<!-- Flash message -->
<?php require_once __DIR__ . '/../../../config/flash.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<div id="footer-placeholder"></div>
<script src="js/student-core.js"></script>
<script src="js/components.js"></script>
<script src="js/modern-navbar.js"></script>
    <script src="../shared/magic.js"></script>
</body>
</html>

