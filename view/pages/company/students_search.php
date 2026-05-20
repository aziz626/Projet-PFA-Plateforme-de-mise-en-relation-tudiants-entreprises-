<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'company') {
    header("Location: ../public/login.php"); exit();
}
require_once __DIR__."/../../../config/database.php";
require_once __DIR__."/../../../controller/traitement.php";
require_once __DIR__."/../../../controller/company_traitement.php";
$userId   = (int)$_SESSION['user_id'];
$company  = getCompanyDetails($cnx, $userId);
$companyId = $company['company_id'];

$search     = trim($_GET['search']     ?? '');
$specialty  = trim($_GET['specialty']  ?? '');
$university = trim($_GET['university'] ?? '');
$level      = trim($_GET['level']      ?? '');

$sql = "SELECT u.id as user_id, u.name, u.email,
               s.id as student_id, s.xp, s.bio, s.university, s.specialty, u.avatar,
               (SELECT status FROM invitations
                WHERE sender_id = :uid AND receiver_id = u.id
                LIMIT 1) as invitation_status
        FROM users u
        JOIN students s ON u.id = s.user_id
        WHERE u.role = 'student' AND u.status = 'active'";

$params = [':uid' => $userId];

if ($search !== '') {
    $sql .= " AND (u.name LIKE :s OR s.specialty LIKE :s OR s.bio LIKE :s)";
    $params[':s'] = "%$search%";
}
if ($specialty !== '') {
    $sql .= " AND s.specialty = :sp";
    $params[':sp'] = $specialty;
}
if ($university !== '') {
    $sql .= " AND s.university = :uni";
    $params[':uni'] = $university;
}
if ($level !== '') {
    switch($level) {
        case 'Bronze':   $sql .= " AND s.xp < 200"; break;
        case 'Silver':   $sql .= " AND s.xp >= 200 AND s.xp < 700"; break;
        case 'Gold':     $sql .= " AND s.xp >= 700 AND s.xp < 1500"; break;
        case 'Platinum': $sql .= " AND s.xp >= 1500 AND s.xp < 2500"; break;
        case 'Diamond':  $sql .= " AND s.xp >= 2500"; break;
    }
}
$sql .= " ORDER BY s.xp DESC LIMIT 50";
$req = $cnx->prepare($sql);
$req->execute($params);
$students = $req->fetchAll(PDO::FETCH_ASSOC);

$specialties  = $cnx->query("SELECT DISTINCT specialty FROM students WHERE specialty IS NOT NULL AND specialty != '' ORDER BY specialty")->fetchAll(PDO::FETCH_COLUMN);
$universities = $cnx->query("SELECT DISTINCT university FROM students WHERE university IS NOT NULL AND university != '' ORDER BY university")->fetchAll(PDO::FETCH_COLUMN);
$companyOffers = getCompanyOffers($cnx, $companyId, 'open');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NextGen — Rechercher des Étudiants</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../student/css/dashboard.css">
    <link rel="stylesheet" href="../student/css/modern-navbar.css">
    <link rel="stylesheet" href="css/students_search.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>
<?php require_once "components/navbar.php"; ?>

<!-- Flash -->
<?php if(isset($_SESSION['flash'])): $f=$_SESSION['flash']; unset($_SESSION['flash']); ?>
<div class="alert alert-<?= $f['type']==='success'?'success':'danger' ?> alert-dismissible fade show m-3" style="border-radius:var(--r-md); border:none; background:<?= $f['type']==='success'?'rgba(16,185,129,0.15)':'rgba(239,68,68,0.15)' ?>; color:<?= $f['type']==='success'?'var(--green)':'var(--red)' ?>;">
    <i class="bi <?= $f['type']==='success'?'bi-check-circle-fill':'bi-exclamation-triangle-fill' ?> me-2"></i>
    <?= htmlspecialchars($f['msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<main class="main-content" style="padding:2rem;">

    <!-- Header -->
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem;">
        <div>
            <h1 style="font-size:1.8rem;font-weight:800;color:var(--text);letter-spacing:-0.02em;margin-bottom:0.25rem;">
                <i class="bi bi-people-fill me-2" style="color:var(--accent)"></i>Talents NextGen
            </h1>
            <p style="color:var(--text-muted);margin:0;font-size:0.95rem;">Découvrez et collaborez avec les meilleurs étudiants de la plateforme.</p>
        </div>
        <div style="background:var(--surface2); padding:0.5rem 1.25rem; border-radius:30px; border:1px solid var(--border); font-weight:600; color:var(--text-2); font-size:0.9rem;">
            <i class="bi bi-funnel me-2"></i><?= count($students) ?> Profils trouvés
        </div>
    </div>

    <!-- Formulaire recherche -->
    <div class="search-bar-container">
        <form method="GET" action="students_search.php">
            <div style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end;">

                <div style="flex:2;min-width:250px;">
                    <label style="font-size:0.75rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.05em; margin-bottom:8px; display:block;">Recherche globale</label>
                    <div style="position:relative;">
                        <i class="bi bi-search" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--text-muted);"></i>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                               placeholder="Nom, spécialité ou mots-clés..."
                               style="width:100%;padding:0.75rem 1rem 0.75rem 2.5rem;border:1px solid var(--border);border-radius:var(--r-md);background:var(--surface2);color:var(--text);font-family:var(--font);outline:none;transition:border-color 0.2s;">
                    </div>
                </div>

                <div style="flex:1;min-width:160px;">
                    <label style="font-size:0.75rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.05em; margin-bottom:8px; display:block;">Spécialité</label>
                    <select name="specialty" style="width:100%;padding:0.75rem;border:1px solid var(--border);border-radius:var(--r-md);background:var(--surface2);color:var(--text);font-family:var(--font);outline:none;">
                        <option value="">Toutes les spécialités</option>
                        <?php foreach($specialties as $sp): ?>
                        <option value="<?= htmlspecialchars($sp) ?>" <?= $specialty===$sp?'selected':'' ?>><?= htmlspecialchars($sp) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="flex:1;min-width:160px;">
                    <label style="font-size:0.75rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.05em; margin-bottom:8px; display:block;">Université</label>
                    <select name="university" style="width:100%;padding:0.75rem;border:1px solid var(--border);border-radius:var(--r-md);background:var(--surface2);color:var(--text);font-family:var(--font);outline:none;">
                        <option value="">Toutes les universités</option>
                        <?php foreach($universities as $uni): ?>
                        <option value="<?= htmlspecialchars($uni) ?>" <?= $university===$uni?'selected':'' ?>><?= htmlspecialchars($uni) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="flex:1;min-width:140px;">
                    <label style="font-size:0.75rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.05em; margin-bottom:8px; display:block;">Niveau XP</label>
                    <select name="level" style="width:100%;padding:0.75rem;border:1px solid var(--border);border-radius:var(--r-md);background:var(--surface2);color:var(--text);font-family:var(--font);outline:none;">
                        <option value="">Tous niveaux</option>
                        <option value="Bronze"   <?= $level==='Bronze'?'selected':'' ?>><i class="bi bi-trophy-fill" style="color:#CD7F32"></i> Bronze</option>
                        <option value="Silver"   <?= $level==='Silver'?'selected':'' ?>><i class="bi bi-trophy-fill" style="color:#C0C0C0"></i> Silver</option>
                        <option value="Gold"     <?= $level==='Gold'?'selected':'' ?>><i class="bi bi-trophy-fill" style="color:#FFD700"></i> Gold</option>
                        <option value="Platinum" <?= $level==='Platinum'?'selected':'' ?>><i class="bi bi-gem"></i> Platinum</option>
                        <option value="Diamond"  <?= $level==='Diamond'?'selected':'' ?>><i class="bi bi-stars"></i> Diamond</option>
                    </select>
                </div>

                <div style="display:flex; gap:0.5rem;">
                    <button type="submit" style="padding:0.75rem 1.5rem;background:var(--accent);color:#000;border:none;border-radius:var(--r-md);font-weight:700;cursor:pointer;font-family:var(--font);transition:all 0.2s;">
                        <i class="bi bi-search me-1"></i>Filtrer
                    </button>
                    <?php if($search||$specialty||$university||$level): ?>
                    <a href="students_search.php" style="padding:0.75rem 1rem;background:var(--surface2);color:var(--text-muted);border:1px solid var(--border);border-radius:var(--r-md);text-decoration:none;display:inline-block;transition:all 0.2s;">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <!-- Grille étudiants -->
    <?php if(empty($students)): ?>
        <div style="text-align:center;padding:5rem 2rem;background:var(--surface); border:1px dashed var(--border); border-radius:var(--r-lg);">
            <div style="width:80px; height:80px; background:var(--surface2); border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 1.5rem;">
                <i class="bi bi-person-slash" style="font-size:2.5rem; color:var(--text-muted);"></i>
            </div>
            <h3 style="font-weight:700; color:var(--text);">Aucun résultat</h3>
            <p style="color:var(--text-muted); max-width:400px; margin:0.5rem auto 1.5rem;">Nous n'avons trouvé aucun étudiant correspondant à vos critères de recherche.</p>
            <a href="students_search.php" class="btn btn-primary" style="background:var(--accent); border:none; color:#000; font-weight:700; border-radius:var(--r-md); padding:0.6rem 1.5rem;">Voir tous les talents</a>
        </div>
    <?php else: ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:1.5rem;">
        <?php foreach($students as $st):
            $words = explode(' ', $st['name']);
            $ini = '';
            foreach($words as $w) if(!empty($w)) $ini .= strtoupper($w[0]);
            $ini = substr($ini,0,2)?:'??';
            $xp = (int)$st['xp'];
            $badgeData = getStudentSearchBadge($xp);
            $badge = $badgeData['name'];
            $bc    = $badgeData['color'];
            $invStatus = $st['invitation_status']; 
        ?>
        <div class="student-card">
            <!-- Header Card -->
            <div style="display:flex;align-items:flex-start;gap:1rem;margin-bottom:1.25rem;">
                <div class="avatar-container">
                    <?php if(!empty($st['avatar'])): ?>
                        <img src="../../../uploads/avatars/<?= htmlspecialchars($st['avatar']) ?>" class="avatar-img">
                    <?php else: ?>
                        <?= $ini ?>
                    <?php endif; ?>
                </div>
                <div style="flex:1; min-width:0;">
                    <div style="font-weight:700; color:var(--text); font-size:1.05rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="<?= htmlspecialchars($st['name']) ?>">
                        <?= htmlspecialchars($st['name']) ?>
                    </div>
                    <div style="font-size:0.8rem; color:var(--text-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-bottom:0.4rem;">
                        <?= htmlspecialchars($st['email']) ?>
                    </div>
                    <span class="badge-rank" style="background:<?= $bc ?>22; color:<?= $bc ?>; border:1px solid <?= $bc ?>44;">
                        <?= $badge ?>
                    </span>
                </div>
            </div>

            <!-- Content Card -->
            <div style="margin-bottom:1.25rem;">
                <?php if(!empty($st['specialty'])): ?>
                <div class="student-info-item">
                    <i class="bi bi-mortarboard"></i>
                    <span style="font-weight:600;"><?= htmlspecialchars($st['specialty']) ?></span>
                </div>
                <?php endif; ?>
                <?php if(!empty($st['university'])): ?>
                <div class="student-info-item">
                    <i class="bi bi-building"></i>
                    <span><?= htmlspecialchars($st['university']) ?></span>
                </div>
                <?php endif; ?>
                <div class="student-info-item">
                    <i class="bi bi-lightning-charge"></i>
                    <span style="color:var(--amber); font-weight:700;"><?= $xp ?> XP</span>
                </div>
            </div>

            <?php if(!empty($st['bio'])): ?>
            <p class="student-bio">
                <?= htmlspecialchars($st['bio']) ?>
            </p>
            <?php else: ?>
            <p class="student-bio" style="font-style:italic; opacity:0.5;">Aucune biographie renseignée.</p>
            <?php endif; ?>

            <!-- Action Card -->
            <div class="card-actions">
                <a href="student_profile.php?id=<?= $st['user_id'] ?>" class="btn-view-profile">
                    <i class="bi bi-person-bounding-box"></i>Profil
                </a>

                <?php if($invStatus === 'accepted'): ?>
                    <div class="status-pill status-accepted">
                        <i class="bi bi-check-circle-fill"></i>Acceptée
                    </div>
                <?php elseif($invStatus === 'refused'): ?>
                    <div class="status-pill status-refused">
                        <i class="bi bi-x-circle-fill"></i>Refusée
                    </div>
                <?php elseif($invStatus === 'pending'): ?>
                    <div class="status-pill status-pending">
                        <i class="bi bi-clock-history"></i>En attente
                    </div>
                <?php else: ?>
                    <button type="button" class="btn-invite" onclick="openInviteModal(<?= $st['user_id'] ?>)">
                        <i class="bi bi-send-plus"></i>Inviter
                    </button>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</main>

<!-- Invitation Modal -->
<div class="modal fade" id="inviteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background:var(--surface); border:1px solid var(--border); border-radius:15px;">
            <div class="modal-header" style="border-bottom:1px solid var(--border);">
                <h5 class="modal-title" style="font-weight:700;"><i class="bi bi-send-plus me-2"></i>Inviter l'étudiant</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="../../../controller/action.php">
                <div class="modal-body">
                    <input type="hidden" name="action" value="send_invitation">
                    <input type="hidden" name="receiver_id" id="invite_student_id">
                    <input type="hidden" name="redirect" value="../view/pages/company/students_search.php">
                    
                    <div class="mb-4">
                        <label class="form-label" style="font-weight:600;">Sélectionner une offre <span style="color:var(--red);">*</span></label>
                        <select name="offer_id" class="form-select" required style="background:var(--bg); border:1px solid var(--border); color:var(--text); border-radius:10px; padding:10px;">
                            <option value="">-- Choisir une offre --</option>
                            <?php foreach($companyOffers as $off): ?>
                                <option value="<?= $off['id'] ?>"><?= htmlspecialchars($off['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text mt-2">L'étudiant recevra une invitation pour postuler à cette offre spécifique.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="font-weight:600;">Message (Optionnel)</label>
                        <textarea name="message" class="form-control" rows="3" placeholder="Pourquoi cet étudiant est-il un bon match ?" style="background:var(--bg); border:1px solid var(--border); color:var(--text); border-radius:10px; padding:10px;"></textarea>
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid var(--border);">
                    <button type="button" class="btn" data-bs-dismiss="modal" style="color:var(--text-muted);">Annuler</button>
                    <button type="submit" class="btn" style="background:var(--accent); color:#000; font-weight:700; border-radius:10px; padding:8px 20px;">
                        <i class="bi bi-send me-1"></i>Envoyer l'invitation
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../student/js/modern-navbar.js"></script>
<script src="js/company-core.js"></script>
<script src="../shared/search-client.js"></script>
<script>
function openInviteModal(studentId) {
    document.getElementById('invite_student_id').value = studentId;
    var myModal = new bootstrap.Modal(document.getElementById('inviteModal'));
    myModal.show();
}

// ── Python Search Engine — Company Student Search (live layer) ──────────
// On top of the existing PHP GET form search, wire the text input to the
// Python engine for instant card-level filtering as the user types.
// The PHP form submit still applies specialty / university / level filters.
(function () {
    const inp = document.querySelector('input[name="search"]');
    if (!inp) return;

    // Give the native input an id so SearchClient can find it
    inp.id = 'companyStudentSearch';

    SearchClient.connect('companyStudentSearch', null, {
        type:     'student',
        debounce: 280,
        enableSuggest: true,
        onResults: function (results, total, query) {
            const cards = document.querySelectorAll('.student-card');
            if (!query) {
                cards.forEach(c => c.parentElement && (c.parentElement.style.display = ''));
                return;
            }
            // Engine returns student doc_ids; match against data-student-id or
            // fall back to name text match if the card has no data-id.
            const hitIds  = new Set(results.map(r => String(r.doc_id)));
            const hitNames = new Set(results.map(r => (r.name || '').toLowerCase()));
            const q = query.toLowerCase();

            cards.forEach(card => {
                // Try to extract a name from the card's first bold element
                const nameEl = card.querySelector('[style*="font-weight:700"], strong, .student-name');
                const name   = (nameEl ? nameEl.textContent : '').toLowerCase().trim();

                // Show if engine matched by name OR id attr
                const show = hitNames.has(name) || hitIds.has(card.dataset.studentId || '');
                // Hide/show the wrapping grid cell
                const wrapper = card.parentElement || card;
                wrapper.style.display = show ? '' : 'none';
            });

            // Update profile count
            const countEl = document.querySelector('[style*="border-radius:30px"]');
            if (countEl) {
                const visible = [...cards].filter(c => (c.parentElement||c).style.display !== 'none').length;
                countEl.innerHTML = `<i class="bi bi-funnel me-2"></i>${visible} Profils trouvés`;
            }
        },
        onError: function () {
            // API unavailable — PHP GET form handles search normally
        },
    });
})();
</script>
    <script src="../shared/magic.js"></script></body>
</html>
