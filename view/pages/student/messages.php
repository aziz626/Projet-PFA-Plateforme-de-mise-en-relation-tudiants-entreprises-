<?php
require_once __DIR__ . "/../../../config/database.php";
require_once __DIR__ . "/../../../controller/traitement.php";

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header("Location: ../public/login.php");
    exit();
}

$userId  = (int)$_SESSION['user_id'];
$student = getStudentDetails($cnx, $userId);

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
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NextGen — Messages</title>
    <meta name="description" content="Messagerie instantanée NextGen — sans AJAX.">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/messages.css">
    <link rel="stylesheet" href="css/premium-effects.css">
    <link rel="stylesheet" href="css/modern-navbar.css">
    <style>
        /* ── Messaging overrides for server-side layout ────────────── */
        .msg-layout   { display:flex; flex-direction:column; height:calc(100vh - 70px); padding:0; }
        .msg-container{ display:flex; flex:1; overflow:hidden; gap:0; max-width:100%; }

        /* contacts */
        .contacts-panel { width:300px; min-width:260px; border-right:1px solid var(--border,#e5e7eb);
                          display:flex; flex-direction:column; overflow:hidden; }
        .contacts-header{ padding:16px 18px 10px; display:flex; align-items:center; justify-content:space-between; }
        .contacts-title { font-size:17px; font-weight:800; margin:0; }
        .msg-total-badge{ display:inline-flex; align-items:center; justify-content:center;
                          background:#ef4444; color:#fff; border-radius:50%; width:20px; height:20px;
                          font-size:11px; font-weight:700; margin-left:6px; }

        /* search */
        .search-form    { padding:0 12px 10px; display:flex; gap:8px; }
        .search-form input{ flex:1; padding:8px 12px; border-radius:20px;
                            border:1px solid var(--border,#e5e7eb); font-size:13px;
                            background:var(--bg,#f8fafc); color:var(--text,#111); }
        .search-form button{ padding:8px 14px; border-radius:20px; border:none;
                             background:var(--accent,#00d2ff); color:#fff; font-size:12px;
                             font-weight:700; cursor:pointer; white-space:nowrap; }

        /* contact cards */
        .contacts-list  { flex:1; overflow-y:auto; }
        .contact-item   { display:flex; align-items:center; gap:12px; padding:12px 16px;
                          cursor:pointer; text-decoration:none; color:inherit;
                          border-bottom:1px solid var(--border,#f0f0f0); transition:background .15s; }
        .contact-item:hover,
        .contact-item.active{ background:var(--surface2,rgba(0,210,255,.08)); }
        .contact-avatar { width:42px; height:42px; border-radius:50%;
                          background:linear-gradient(135deg,#667eea,#764ba2);
                          display:flex; align-items:center; justify-content:center;
                          color:#fff; font-weight:700; font-size:14px; flex-shrink:0; }
        .contact-info   { flex:1; min-width:0; }
        .contact-name   { font-weight:700; font-size:14px; white-space:nowrap;
                          overflow:hidden; text-overflow:ellipsis; }
        .contact-preview{ font-size:12px; color:var(--text-muted,#888); white-space:nowrap;
                          overflow:hidden; text-overflow:ellipsis; margin-top:2px; }
        .contact-unread { background:#ef4444; color:#fff; border-radius:50%;
                          min-width:18px; height:18px; font-size:10px; font-weight:700;
                          display:flex; align-items:center; justify-content:center; padding:0 4px; }

        /* search results */
        .search-results { padding:0 12px 10px; }
        .search-result-item{ display:flex; align-items:center; gap:10px; padding:8px 10px;
                             border-radius:10px; margin-bottom:4px;
                             background:var(--surface,#fff); border:1px solid var(--border,#e5e7eb); }
        .search-result-item a{ margin-left:auto; font-size:12px; font-weight:700;
                               background:var(--accent,#00d2ff); color:#fff;
                               padding:4px 12px; border-radius:20px; text-decoration:none; }

        /* chat panel */
        .chat-panel     { flex:1; display:flex; flex-direction:column; overflow:hidden; min-width:0; }

        /* chat header */
        .chat-header    { padding:14px 20px; border-bottom:1px solid var(--border,#e5e7eb);
                          display:flex; align-items:center; gap:12px; }
        .chat-hdr-avatar{ width:40px; height:40px; border-radius:50%;
                          background:linear-gradient(135deg,#667eea,#764ba2);
                          display:flex; align-items:center; justify-content:center;
                          color:#fff; font-weight:700; font-size:14px; }
        .chat-hdr-name  { font-weight:800; font-size:15px; }
        .chat-hdr-role  { font-size:12px; color:var(--text-muted,#888); text-transform:capitalize; }

        /* messages area */
        .chat-messages  { flex:1; overflow-y:auto; padding:20px 16px; display:flex;
                          flex-direction:column; gap:10px; }
        .msg-bubble     { max-width:68%; padding:10px 16px; border-radius:18px;
                          font-size:14px; line-height:1.5; }
        .msg-bubble.me  { align-self:flex-end;
                          background:linear-gradient(135deg,#667eea,#764ba2); color:#fff;
                          border-bottom-right-radius:4px; }
        .msg-bubble.them{ align-self:flex-start;
                          background:var(--surface,#f3f4f6); color:var(--text,#111);
                          border-bottom-left-radius:4px; }
        .msg-time       { font-size:10px; opacity:.65; display:block; margin-top:3px; text-align:right; }
        .msg-date-sep   { text-align:center; font-size:11px; color:var(--text-muted,#aaa);
                          margin:10px 0; font-weight:600; }

        /* send form */
        .send-form-wrap { padding:12px 16px; border-top:1px solid var(--border,#e5e7eb);
                          display:flex; gap:10px; align-items:flex-end; }
        .send-form-wrap textarea{ flex:1; padding:10px 14px; border-radius:20px;
                                  border:1px solid var(--border,#e5e7eb); resize:none;
                                  font-family:inherit; font-size:14px;
                                  background:var(--bg,#f8fafc); color:var(--text,#111);
                                  max-height:120px; }
        .send-form-wrap button{ padding:10px 20px; border-radius:20px; border:none;
                                background:linear-gradient(135deg,#667eea,#764ba2);
                                color:#fff; font-weight:700; font-size:13px; cursor:pointer;
                                white-space:nowrap; transition:opacity .2s; }
        .send-form-wrap button:hover{ opacity:.85; }

        /* empty state */
        .chat-empty-wrap{ flex:1; display:flex; flex-direction:column; align-items:center;
                          justify-content:center; gap:12px; color:var(--text-muted,#888); }
        .chat-empty-icon{ font-size:48px; }
        .chat-empty-title{ font-size:20px; font-weight:800; color:var(--text,#222); }

        @media(max-width:768px){
            .contacts-panel { width:100%; border-right:none; border-bottom:1px solid var(--border,#e5e7eb); }
            .msg-container  { flex-direction:column; }
        }
    </style>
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
                    <i class="bi bi-chat-dots-fill"></i> Aucun contact.<br>Utilisez la recherche pour commencer.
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
            <div class="chat-empty-icon"><i class="bi bi-chat-dots-fill"></i></div>
            <div class="chat-empty-title">Bienvenue, <?= htmlspecialchars($student['name']) ?> !</div>
            <p style="font-size:14px;">Sélectionnez un contact pour démarrer une conversation.</p>
        </div>
        <?php endif; ?>

    </section>
</div>
</main>

<!-- Flash message -->
<?php require_once __DIR__ . '/../../../config/flash.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<div id="footer-placeholder"></div>
<script src="js/student-core.js"></script>
<script src="js/components.js"></script>
<script src="js/modern-navbar.js"></script>
<script>
// Auto-scroll to bottom of chat
(function(){
    var msgs = document.getElementById('chatMessages');
    if(msgs) msgs.scrollTop = msgs.scrollHeight;
})();
</script>
    <script src="../shared/magic.js"></script>
</body>
</html>

