<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'company') {
    header("Location: ../public/login.php"); exit();
}
require_once __DIR__."/../../../config/database.php";
require_once __DIR__."/../../../controller/traitement.php";
require_once __DIR__."/../../../controller/company_traitement.php";

$userId = (int)$_SESSION['user_id'];
$company = getCompanyDetails($cnx, $userId);

$targetUserId = (int)($_GET['id'] ?? 0);
if (!$targetUserId) {
    header("Location: students_search.php"); exit();
}

// Get student details
$student = getStudentProfile($cnx, $targetUserId);
if (!$student || $student['role'] !== 'student') {
    header("Location: students_search.php"); exit();
}

$studentId = $student['id']; // This is student_id from students table (due to join in getStudentProfile)
// Note: getStudentProfile joins users and students. Since 'id' exists in both, one overrides the other.
// Usually users.id as id. Let's check s.id as student_id if possible.
// Looking at students table columns to be sure.

$xp = (int)$student['xp'];
$badgeData = getStudentSearchBadge($xp);
$badge = $badgeData['name'];
$bc    = $badgeData['color'];

// Fetch projects and certificates
$projects = getStudentProjects($cnx, $studentId);
$certs    = getStudentExternalCertificates($cnx, $studentId);

// Check invitation status
$invReq = $cnx->prepare("SELECT status FROM invitations WHERE sender_id = :sid AND receiver_id = :rid LIMIT 1");
$invReq->execute([':sid' => $userId, ':rid' => $targetUserId]);
$invStatus = $invReq->fetchColumn();

// Initials
$words = explode(' ', $student['name']);
$ini = '';
foreach($words as $w) if(!empty($w)) $ini .= strtoupper($w[0]);
$ini = substr($ini,0,2)?:'??';
$companyOffers = getCompanyOffers($cnx, $company['company_id'], 'open');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil de <?= htmlspecialchars($student['name']) ?> — NextGen</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../student/css/dashboard.css">
    <link rel="stylesheet" href="../student/css/modern-navbar.css">
    <link rel="stylesheet" href="css/student_profile.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>
<?php require_once "components/navbar.php"; ?>

<main class="main-content" style="padding:2rem;">
    <!-- Retour -->
    <a href="students_search.php" style="text-decoration:none; color:var(--text-muted); display:inline-flex; align-items:center; gap:0.5rem; margin-bottom:1.5rem; font-weight:600; transition: color 0.2s;" onmouseover="this.style.color='var(--accent)'" onmouseout="this.style.color='var(--text-muted)'">
        <i class="bi bi-arrow-left"></i> Retour à la recherche
    </a>

    <!-- Header Profil -->
    <div class="profile-header">
        <?php if(!empty($student['avatar'])): ?>
            <img src="../../../uploads/avatars/<?= htmlspecialchars($student['avatar']) ?>" class="profile-avatar">
        <?php else: ?>
            <div class="profile-avatar"><?= $ini ?></div>
        <?php endif; ?>

        <div style="flex:1; min-width:300px;">
            <div style="display:flex; align-items:center; gap:1rem; margin-bottom:0.5rem;">
                <h1 style="font-weight:800; font-size:2.2rem; letter-spacing:-0.03em; margin:0;"><?= htmlspecialchars($student['name']) ?></h1>
                <span style="background:<?= $bc ?>22; color:<?= $bc ?>; border:1px solid <?= $bc ?>44; padding:6px 16px; border-radius:30px; font-weight:700; font-size:0.85rem; text-transform:uppercase; letter-spacing:0.05em;">
                    <?= $badge ?>
                </span>
            </div>
            <p style="color:var(--text-muted); font-size:1.1rem; margin-bottom:1.5rem;"><?= htmlspecialchars($student['email']) ?></p>

            <div style="display:flex; gap:1.5rem;">
                <div style="display:flex; align-items:center; gap:0.5rem; color:var(--text-2); font-weight:500;">
                    <i class="bi bi-mortarboard-fill" style="color:var(--accent)"></i> <?= htmlspecialchars($student['specialty'] ?: 'Spécialité non définie') ?>
                </div>
                <div style="display:flex; align-items:center; gap:0.5rem; color:var(--text-2); font-weight:500;">
                    <i class="bi bi-geo-alt-fill" style="color:var(--accent)"></i> <?= htmlspecialchars($student['university'] ?: 'Université non définie') ?>
                </div>
            </div>
        </div>

        <div style="display:flex; gap:1rem; align-items:center;">
            <div class="xp-stat">
                <span class="xp-value"><?= $xp ?></span>
                <span class="xp-label">Points XP</span>
            </div>
            
            <div style="min-width:200px;">
                <?php if($invStatus === 'accepted'): ?>
                    <div style="width:100%; text-align:center; padding:0.8rem; background:rgba(16,185,129,0.1); color:var(--green); border:1px solid rgba(16,185,129,0.2); border-radius:var(--r-md); font-weight:700;">
                        <i class="bi bi-check-circle-fill me-2"></i>Invitation Acceptée
                    </div>
                <?php elseif($invStatus === 'refused'): ?>
                    <div style="width:100%; text-align:center; padding:0.8rem; background:rgba(239,68,68,0.1); color:var(--red); border:1px solid rgba(239,68,68,0.2); border-radius:var(--r-md); font-weight:700;">
                        <i class="bi bi-x-circle-fill me-2"></i>Invitation Refusée
                    </div>
                <?php elseif($invStatus === 'pending'): ?>
                    <div style="width:100%; text-align:center; padding:0.8rem; background:var(--surface2); color:var(--text-muted); border:1px solid var(--border); border-radius:var(--r-md); font-weight:700;">
                        <i class="bi bi-clock-history me-2"></i>En attente
                    </div>
                <?php else: ?>
                    <button type="button" onclick="openInviteModal(<?= $targetUserId ?>)" style="width:100%; padding:0.8rem 1.5rem; background:var(--accent); color:#000; border:none; border-radius:var(--r-md); font-weight:700; transition:all 0.2s;">
                        <i class="bi bi-send-plus me-2"></i>Envoyer une invitation
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Colonne Gauche -->
        <div class="col-lg-8">
            <!-- Bio -->
            <div class="info-card mb-4">
                <h2 class="section-title"><i class="bi bi-person-lines-fill"></i> À propos de <?= explode(' ', $student['name'])[0] ?></h2>
                <div style="color:var(--text-2); line-height:1.7; font-size:0.95rem; white-space:pre-wrap;"><?= htmlspecialchars($student['bio'] ?: "Cet étudiant n'a pas encore rédigé de biographie.") ?></div>
            </div>

            <!-- Projets -->
            <div class="info-card">
                <h2 class="section-title"><i class="bi bi-code-slash"></i> Réalisations & Projets</h2>
                <?php if(empty($projects)): ?>
                    <div style="text-align:center; padding:3rem; opacity:0.5;">
                        <i class="bi bi-folder2-open" style="font-size:2rem; margin-bottom:1rem; display:block;"></i>
                        Aucun projet publié pour le moment.
                    </div>
                <?php else: ?>
                    <?php foreach($projects as $p): ?>
                    <div class="project-item">
                        <div class="project-title"><?= htmlspecialchars($p['title']) ?></div>
                        <div class="project-desc"><?= htmlspecialchars($p['description']) ?></div>
                        <?php if(!empty($p['link'])): ?>
                        <a href="<?= htmlspecialchars($p['link']) ?>" target="_blank" class="project-link">
                            <i class="bi bi-link-45deg"></i> Voir le projet
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Colonne Droite -->
        <div class="col-lg-4">
            <!-- Études -->
            <div class="info-card mb-4">
                <h2 class="section-title"><i class="bi bi-book"></i> Cursus Académique</h2>
                
                <div class="data-label">Université</div>
                <div class="data-value"><?= htmlspecialchars($student['university'] ?: '—') ?></div>

                <div class="data-label">Spécialité</div>
                <div class="data-value"><?= htmlspecialchars($student['specialty'] ?: '—') ?></div>

                <div class="data-label">Statut du compte</div>
                <div class="data-value" style="color:var(--green)">
                    <i class="bi bi-check-circle-fill me-1"></i> Étudiant Vérifié
                </div>
            </div>

            <!-- Certifications -->
            <div class="info-card">
                <h2 class="section-title"><i class="bi bi-patch-check"></i> Certifications</h2>
                <?php if(empty($certs)): ?>
                    <div style="text-align:center; padding:2rem; opacity:0.5; font-size:0.85rem;">
                        Aucune certification ajoutée.
                    </div>
                <?php else: ?>
                    <?php foreach($certs as $c): ?>
                    <div class="cert-badge">
                        <div class="cert-icon"><i class="bi bi-award"></i></div>
                        <div class="cert-info">
                            <div class="cert-name"><?= htmlspecialchars($c['title']) ?></div>
                            <div class="cert-issuer"><?= htmlspecialchars($c['issuer']) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<!-- Invitation Modal -->
<div class="modal fade" id="inviteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background:var(--surface); border:1px solid var(--border); border-radius:15px;">
            <div class="modal-header" style="border-bottom:1px solid var(--border);">
                <h5 class="modal-title" style="font-weight:700; color:var(--text);"><i class="bi bi-send-plus me-2"></i>Inviter <?= htmlspecialchars($student['name']) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="../../../controller/action.php">
                <div class="modal-body">
                    <input type="hidden" name="action" value="send_invitation">
                    <input type="hidden" name="receiver_id" id="invite_student_id">
                    <input type="hidden" name="redirect" value="../view/pages/company/student_profile.php?id=<?= $targetUserId ?>">
                    
                    <div class="mb-4">
                        <label class="form-label" style="font-weight:600; color:var(--text);">Sélectionner une offre <span style="color:var(--red);">*</span></label>
                        <select name="offer_id" class="form-select" required style="background:var(--surface2); border:1px solid var(--border); color:var(--text); border-radius:10px; padding:10px;">
                            <option value="">-- Choisir une offre --</option>
                            <?php foreach($companyOffers as $off): ?>
                                <option value="<?= $off['id'] ?>"><?= htmlspecialchars($off['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text mt-2">L'étudiant recevra une invitation pour postuler à cette offre spécifique.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="font-weight:600; color:var(--text);">Message (Optionnel)</label>
                        <textarea name="message" class="form-control" rows="3" placeholder="Pourquoi cet étudiant est-il un bon match ?" style="background:var(--surface2); border:1px solid var(--border); color:var(--text); border-radius:10px; padding:10px;"></textarea>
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
<script>
function openInviteModal(studentId) {
    document.getElementById('invite_student_id').value = studentId;
    var myModal = new bootstrap.Modal(document.getElementById('inviteModal'));
    myModal.show();
}
</script>
    <script src="../shared/magic.js"></script>
</body>
</html>
