<?php
require_once __DIR__ . "/../../../config/database.php";
require_once __DIR__ . "/../../../controller/traitement.php";
require_once __DIR__ . "/../../../controller/company_traitement.php";

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'company') {
    header("Location: ../public/login.php"); exit();
}

$userId = (int)$_SESSION['user_id'];
$company = getCompanyDetails($cnx, $userId);

$filter = $_GET['filter'] ?? 'all';
$notifications = getNotifications($cnx, $userId, $filter);

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NextGen — Notifications Entreprise</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../student/css/dashboard.css">
    <link rel="stylesheet" href="../student/css/notifications.css">
    <link rel="stylesheet" href="../student/css/modern-navbar.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/notifications.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>
<?php require_once "components/navbar.php"; ?>

<main class="main-content">
    <div class="container" style="max-width: 900px;">

        <!-- Header -->
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem;">
            <div>
                <h1 style="font-weight:800; font-size:1.8rem; margin:0;">Notifications</h1>
                <p style="color:var(--text-muted); margin:0.25rem 0 0;">Suivez l'activité de votre entreprise et les retours étudiants</p>
            </div>
            <?php if (!empty($notifications)): ?>
            <form method="POST" action="../../../controller/action.php">
                <input type="hidden" name="action" value="mark_all_read">
                <input type="hidden" name="redirect" value="../view/pages/company/notifications.php">
                <button type="submit" class="btn-mark-all">
                    <i class="bi bi-check-all"></i> Tout marquer comme lu
                </button>
            </form>
            <?php endif; ?>
        </div>

        <!-- Filters -->
        <div style="display:flex; gap:0.75rem; margin-bottom:1.5rem; flex-wrap:wrap;">
            <a href="?filter=all" class="filter-chip <?= $filter==='all'?'active':'' ?>">Toutes</a>
            <a href="?filter=unread" class="filter-chip <?= $filter==='unread'?'active':'' ?>">Non lues</a>
            <a href="?filter=application" class="filter-chip <?= $filter==='application'?'active':'' ?>">Candidatures</a>
            <a href="?filter=invitation" class="filter-chip <?= $filter==='invitation'?'active':'' ?>">Invitations</a>
            <a href="?filter=message" class="filter-chip <?= $filter==='message'?'active':'' ?>">Messages</a>
        </div>

        <!-- List -->
        <div style="display:flex; flex-direction:column; gap:1rem;">
            <?php if (empty($notifications)): ?>
                <div style="text-align:center; padding:4rem; background:var(--surface); border:1px dashed var(--border); border-radius:var(--r-lg);">
                    <div style="width:64px; height:64px; background:var(--surface2); border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 1rem;">
                        <i class="bi bi-bell-slash" style="font-size:1.5rem; color:var(--text-muted);"></i>
                    </div>
                    <h3 style="font-weight:700; color:var(--text);">Aucune notification</h3>
                    <p style="color:var(--text-muted);">Vous êtes à jour ! Rien à signaler pour le moment.</p>
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $notif): 
                    $typeData = getNotifIcon($notif['type']);
                    $isUnread = $notif['is_read'] == 0;
                ?>
                <div class="notif-card <?= $isUnread?'unread':'' ?>" style="background:var(--surface); border:1px solid var(--border); border-radius:var(--r-md); padding:1.25rem; display:flex; gap:1.25rem; position:relative;">
                    <?php if ($isUnread): ?>
                        <div style="position:absolute; left:0; top:0; bottom:0; width:4px; background:var(--accent); border-radius:4px 0 0 4px;"></div>
                    <?php endif; ?>

                    <div class="notif-icon-wrap <?= $typeData['class'] ?>" style="width:48px; height:48px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:1.25rem; flex-shrink:0;">
                        <?= $typeData['icon'] ?>
                    </div>

                    <div style="flex:1;">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:0.4rem;">
                            <h4 style="font-weight:700; font-size:1rem; margin:0; color:var(--text);"><?= htmlspecialchars($notif['title']) ?></h4>
                            <span style="font-size:0.75rem; color:var(--text-muted); font-weight:500;"><?= formatNotifDate($notif['created_at']) ?></span>
                        </div>
                        <p style="font-size:0.9rem; color:var(--text-2); line-height:1.5; margin-bottom:0.75rem;"><?= htmlspecialchars($notif['message']) ?></p>

                        <div style="display:flex; gap:1rem; align-items:center;">
                            <?php if (!empty($notif['link'])): ?>
                                <a href="<?= htmlspecialchars($notif['link']) ?>" style="font-size:0.8rem; font-weight:700; color:var(--accent); text-decoration:none;">Voir les détails <i class="bi bi-chevron-right"></i></a>
                            <?php endif; ?>

                            <form method="POST" action="../../../controller/action.php" style="margin:0;">
                                <input type="hidden" name="action" value="delete_notif">
                                <input type="hidden" name="id" value="<?= $notif['id'] ?>">
                                <input type="hidden" name="redirect" value="../view/pages/company/notifications.php">
                                <button type="submit" style="background:none; border:none; color:var(--text-muted); font-size:0.8rem; cursor:pointer; padding:0; display:flex; align-items:center; gap:0.25rem;" onmouseover="this.style.color='var(--red)'" onmouseout="this.style.color='var(--text-muted)'">
                                    <i class="bi bi-trash"></i> Supprimer
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../student/js/modern-navbar.js"></script>
<script src="js/company-core.js"></script>
    <script src="../shared/magic.js"></script>
</body>
</html>
