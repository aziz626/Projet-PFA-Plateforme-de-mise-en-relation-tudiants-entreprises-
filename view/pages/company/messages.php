<?php
require_once __DIR__ . "/../../../config/database.php";
require_once __DIR__ . "/../../../controller/traitement.php";
require_once __DIR__ . "/../../../controller/company_traitement.php";

session_start();
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'company') {
    header("Location: ../public/login.php");
    exit();
}

$userId  = (int)$_SESSION['user_id'];
$company = getCompanyDetails($cnx, $userId);

// ── Active conversation contact ───────────────────────────────────────────────
$withId    = isset($_GET['with']) ? (int)$_GET['with'] : 0;
$messages  = [];
$contact   = null;

if ($withId) {
    markMessagesRead($cnx, $userId, $withId);
    $messages = getMessagesBetween($cnx, $userId, $withId);

    // Get contact info
    $cReq = $cnx->prepare("SELECT u.id, u.name, u.role, comp.company_name
                           FROM users u
                           LEFT JOIN companies comp ON u.id = comp.user_id AND u.role='company'
                           WHERE u.id = :id");
    $cReq->execute([':id' => $withId]);
    $contact = $cReq->fetch(PDO::FETCH_ASSOC);
    if ($contact) {
        $contact['display_name'] = ($contact['role'] === 'company' && $contact['company_name'])
            ? $contact['company_name'] : $contact['name'];
    }
}

// ── Search for users to add as contact ────────────────────────────────────────
$searchQuery   = trim($_GET['search'] ?? '');
$searchResults = [];
if ($searchQuery !== '') {
    $searchResults = searchUsersForMessaging($cnx, $userId, $searchQuery);
}

// ── Add contact via GET action ─────────────────────────────────────────────────
if (isset($_GET['add_contact'])) {
    $cid = (int)$_GET['add_contact'];
    addUserContact($cnx, $userId, $cid);
    header("Location: messages.php?with=$cid");
    exit();
}

// ── All contacts list ─────────────────────────────────────────────────────────
$contacts    = getUserContacts($cnx, $userId);
$unreadTotal = getUnreadMessageCount($cnx, $userId);
?>
<!DOCTYPE html>
<html lang="fr" data-theme="original">
<head>
    <meta charset="UTF-8">
    <script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NextGen — Messages</title>
    <meta name="description" content="Messagerie instantanée NextGen — sans AJAX.">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../student/css/dashboard.css">
    <link rel="stylesheet" href="../student/css/modern-navbar.css">
    <link rel="stylesheet" href="css/messages.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>
<?php require_once "components/navbar.php"; ?>

<main class="main-content msg-layout">
<div class="msg-container">

    <!-- ══ LEFT: Contacts ══════════════════════════════════════════════════════ -->
    <aside class="contacts-panel">
        <div class="contacts-header">
            <h1 class="contacts-title">
                Messages
                <?php if($unreadTotal > 0): ?>
                    <span class="msg-total-badge"><?= $unreadTotal ?></span>
                <?php endif; ?>
            </h1>
        </div>

        <!-- Search form -->
        <form method="GET" action="messages.php" class="search-form">
            <?php if($withId): ?>
                <input type="hidden" name="with" value="<?= $withId ?>">
            <?php endif; ?>
            <input type="text" name="search" id="searchInput"
                   placeholder="Rechercher…" value="<?= htmlspecialchars($searchQuery) ?>" autocomplete="off">
            <button type="submit"><i class="bi bi-search"></i> Chercher</button>
        </form>

        <!-- Search results -->
        <?php if($searchQuery !== '' && !empty($searchResults)): ?>
        <div class="search-results">
            <?php foreach($searchResults as $u): ?>
            <div class="search-result-item">
                <div class="contact-avatar"><?= strtoupper(substr($u['display_name'],0,2)) ?></div>
                <div class="contact-info">
                    <div class="contact-name"><?= htmlspecialchars($u['display_name']) ?></div>
                    <div class="contact-preview"><?= ucfirst($u['role']) ?></div>
                </div>
                <a href="messages.php?add_contact=<?= $u['id'] ?>">+ Ajouter</a>
            </div>
            <?php endforeach; ?>
        </div>
        <?php elseif($searchQuery !== ''): ?>
        <div class="search-results" style="font-size:13px;color:var(--text-muted,#888);padding:8px 12px;">
            Aucun résultat pour "<?= htmlspecialchars($searchQuery) ?>".
        </div>
        <?php endif; ?>

        <!-- Contacts list -->
        <div class="contacts-list">
            <?php if(empty($contacts)): ?>
                <div style="padding:30px;text-align:center;color:var(--text-muted,#aaa);font-size:13px;">
                    <i class="bi bi-chat-dots"></i> Aucun contact.<br>Utilisez la recherche pour commencer.
                </div>
            <?php else: ?>
                <?php foreach($contacts as $c): ?>
                <?php $isActive = ($withId === (int)$c['id']); ?>
                <a href="messages.php?with=<?= $c['id'] ?>" class="contact-item <?= $isActive ? 'active' : '' ?>">
                    <div class="contact-avatar"><?= strtoupper(substr($c['display_name'],0,2)) ?></div>
                    <div class="contact-info">
                        <div class="contact-name"><?= htmlspecialchars($c['display_name']) ?></div>
                        <div class="contact-preview"><?= htmlspecialchars($c['last_message'] ?? 'Démarrer la conversation') ?></div>
                    </div>
                    <?php if((int)($c['unread'] ?? 0) > 0): ?>
                        <span class="contact-unread"><?= $c['unread'] ?></span>
                    <?php endif; ?>
                </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </aside>

    <!-- ══ RIGHT: Chat ═════════════════════════════════════════════════════════ -->
    <section class="chat-panel">

        <?php if($withId && $contact): ?>

        <!-- Active conversation -->
        <div class="chat-header">
            <a href="messages.php" style="font-size:20px;text-decoration:none;color:var(--text-muted,#888)">‹</a>
            <div class="chat-hdr-avatar"><?= strtoupper(substr($contact['display_name'],0,2)) ?></div>
            <div>
                <div class="chat-hdr-name"><?= htmlspecialchars($contact['display_name']) ?></div>
                <div class="chat-hdr-role"><?= ucfirst($contact['role']) ?></div>
            </div>
        </div>

        <!-- Messages -->
        <div class="chat-messages" id="chatMessages">
            <?php
            $lastDate = '';
            foreach($messages as $msg):
                $isMe    = ((int)$msg['sender_id'] === $userId);
                $dateKey = $msg['date_key'] ?? date('Y-m-d', strtotime($msg['created_at']));
                if($dateKey !== $lastDate):
                    $lastDate = $dateKey;
            ?>
            <div class="msg-date-sep"><?= date('d M Y', strtotime($dateKey)) ?></div>
            <?php endif; ?>
            <div class="msg-bubble <?= $isMe ? 'me' : 'them' ?>">
                <?= htmlspecialchars($msg['content']) ?>
                <span class="msg-time"><?= $msg['time_fmt'] ?? '' ?></span>
            </div>
            <?php endforeach; ?>

            <?php if(empty($messages)): ?>
            <div class="msg-date-sep">Commencez la conversation !</div>
            <?php endif; ?>
        </div>

        <!-- Send message form (no AJAX) -->
        <div class="send-form-wrap">
            <form method="POST" action="../../../controller/action.php"
                  style="display:flex;gap:10px;align-items:flex-end;flex:1">
                <input type="hidden" name="action"   value="send_message">
                <input type="hidden" name="to"       value="<?= $withId ?>">
                <input type="hidden" name="redirect"  value="messages.php?with=<?= $withId ?>">
                <textarea name="content" placeholder="Écrire un message…" rows="1"
                          required maxlength="2000"
                          onkeydown="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();this.form.submit();}"></textarea>
                <button type="submit">Envoyer <i class="bi bi-send-fill"></i></button>
            </form>
        </div>

        <?php else: ?>
        <!-- No conversation selected -->
        <div class="chat-empty-wrap">
            <div class="chat-empty-icon"><i class="bi bi-chat-dots"></i></div>
            <div class="chat-empty-title">Bienvenue, <?= htmlspecialchars($company['company_name'] ?: $company['name']) ?> !</div>
            <p style="font-size:14px;">Sélectionnez un contact pour démarrer une conversation.</p>
        </div>
        <?php endif; ?>

    </section>
</div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../student/js/modern-navbar.js"></script>
<script src="js/company-core.js"></script>
<script src="js/messages.js"></script>
    <script src="../shared/magic.js"></script>
</body>
</html>
