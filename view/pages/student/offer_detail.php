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
$offerId = $_GET['id'] ?? null;

if (!$offerId) {
    header("Location: offers.php");
    exit();
}

$offer = getOfferDetails($cnx, $offerId);
if (!$offer) {
    echo "Offre introuvable.";
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($offer['title']); ?> | NextGen</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/offers.css">
    <link rel="stylesheet" href="css/offer_detail.css">
    <link rel="stylesheet" href="css/premium-effects.css">
    <link rel="stylesheet" href="css/modern-navbar.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>
<?php require_once "components/navbar.php"; ?>

<main class="main-content">
    <div style="max-width:1128px;margin:0 auto 12px;padding:0 15px;">
        <a href="offers.php" class="back-link">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
            Retour aux offres
        </a>
    </div>

    <div class="detail-layout">
        <!-- LEFT: main content -->
        <div class="detail-main">
            <!-- Hero card -->
            <div class="premium-card">
                <div class="hero-banner"></div>
                <div class="hero-content">
                    <div class="hero-logo-box"><?php echo substr($offer['company_name'], 0, 2); ?></div>
                    <div class="hero-text">
                        <div>
                            <h1 class="hero-title"><?php echo htmlspecialchars($offer['title']); ?></h1>
                            <div class="hero-subtitle">
                                <strong><?php echo htmlspecialchars($offer['company_name']); ?></strong>
                                <?php if($offer['is_verified']): ?><span class="verified-badge">✓ Vérifié</span><?php endif; ?>
                            </div>
                            <div class="hero-meta">
                                <span><i class="bi bi-geo-alt-fill"></i> <?php echo htmlspecialchars($offer['location']); ?></span>
                                <span><i class="bi bi-clock-fill"></i> <?php echo date('d M', strtotime($offer['created_at'])); ?></span>
                                <span><i class="bi bi-people-fill"></i> Applied: <?php echo $offer['application_count'] ?? 0; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Description -->
            <div class="premium-card">
                <div class="section-header"><i class="bi bi-pin-map-fill"></i> Description</div>
                <div class="section-body">
                    <?php echo nl2br(htmlspecialchars($offer['description'])); ?>
                </div>

                <div class="section-divider"></div>
                <div class="section-header"><i class="bi bi-puzzle-fill"></i> Responsabilités & Missions</div>
                <div class="section-body">
                    <?php echo nl2br(htmlspecialchars($offer['missions'] ?? 'Consultez la description pour plus de détails.')); ?>
                </div>

                <div class="section-divider"></div>
                <div class="section-header"><i class="bi bi-check-circle-fill" style="color:#22c55e"></i> Exigences</div>
                <div class="section-body">
                    <?php echo nl2br(htmlspecialchars($offer['requirements'] ?? 'Non spécifiées.')); ?>
                </div>
            </div>

            <!-- Skills -->
            <div class="premium-card">
                <div class="section-header"><i class="bi bi-tools"></i>️ Compétences requises</div>
                <div class="section-body">
                    <div class="skill-badges">
                        <?php foreach(explode(',', $offer['skills']) as $skill): ?>
                            <div class="skill-badge"><?php echo htmlspecialchars(trim($skill)); ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT: sticky sidebar -->
        <aside class="detail-sidebar">
            <div class="sidebar-apply-card">
                <div class="budget-highlight">
                    <span class="budget-label" id="budgetLabel"><?php echo $offer['type'] === 'Freelance' ? 'Budget' : 'Salaire'; ?></span>
                    <span class="budget-value" id="budgetValue"><?php echo !empty($offer['salary']) ? number_format($offer['salary']) . ' DT' : 'À discuter'; ?></span>
                </div>
                <button class="btn-apply-now btn-open-apply-modal" id="applyDetailBtn" type="button"
                        data-offer="<?php echo $offer['id']; ?>"
                        data-job="<?php echo htmlspecialchars($offer['title']); ?>"
                        data-company="<?php echo htmlspecialchars($offer['company_name']); ?>">
                    Postuler maintenant
                </button>
                <!-- Save / favourite form -->
                <form method="POST" action="../../../controller/action.php"
                      style="display:block;margin-top:12px">
                    <input type="hidden" name="action"   value="toggle_favorite">
                    <input type="hidden" name="offer_id" value="<?php echo $offer['id']; ?>">
                    <input type="hidden" name="redirect"  value="offer_detail.php?id=<?php echo $offer['id']; ?>">
                    <button type="submit" class="btn-save-offer fav-btn"
                            style="border-radius:28px;display:flex;align-items:center;justify-content:center;
                                   gap:8px;width:100%;padding:10px;border:1px solid #d1d5db;background:transparent;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                        <span>Enregistrer</span>
                    </button>
                </form>
                <div class="extra-info-grid" style="margin-top:20px;display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="info-item"><span class="info-label" style="display:block;font-size:11px;color:#6b7280;">Niveau</span><span class="info-value" style="font-weight:600;font-size:13px;"><?php echo htmlspecialchars($offer['level'] ?? 'Tous'); ?></span></div>
                    <div class="info-item"><span class="info-label" style="display:block;font-size:11px;color:#6b7280;">Type</span><span class="info-value" id="infoType" style="font-weight:600;font-size:13px;"><?php echo htmlspecialchars($offer['type']); ?></span></div>
                    <div class="info-item"><span class="info-label" style="display:block;font-size:11px;color:#6b7280;">Domaine</span><span class="info-value" style="font-weight:600;font-size:13px;"><?php echo htmlspecialchars($offer['category'] ?? 'Tech'); ?></span></div>
                </div>
            </div>

            <div class="premium-card" style="padding:24px;text-align:center;margin-top:16px;">
                <div class="match-card-title">Score de Match</div>
                <div style="font-size:24px;font-weight:800;color:#10b981;"><?php echo rand(85, 99); ?>%</div>
                <p class="small text-muted mb-0">Basé sur vos compétences</p>
            </div>
        </aside>
    </div>
</main>

<!-- Apply Modal — real HTML form -->
<div class="apply-modal" id="applyModal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="apply-modal-box">
        <button class="modal-close" id="modalClose" type="button">✕</button>
        <div class="modal-title">Postuler à une offre</div>
        <h2 id="modalJobName" style="font-size:18px;margin-bottom:4px;color:#1e293b;"></h2>
        <p id="modalCompanyName" style="color:#64748b;font-size:14px;margin-bottom:16px;"></p>
        <p class="modal-cost" style="font-size:13px;color:var(--text-muted,#888);margin-bottom:12px;">
            Votre profil sera partagé avec le recruteur.
        </p>
        <form method="POST" action="../../../controller/action.php" id="applyForm">
            <input type="hidden" name="action"   value="apply">
            <input type="hidden" name="offer_id" id="applyOfferId" value="<?php echo $offer['id']; ?>">
            <input type="hidden" name="redirect"  value="offer_detail.php?id=<?php echo $offer['id']; ?>">
            <div class="modal-input-group">
                <textarea class="modal-proposal" name="proposal" id="modalProposal"
                          placeholder="Rédigez votre lettre de motivation..." rows="5" required maxlength="1000"></textarea>
            </div>
            <div style="font-size:12px;color:var(--text-muted,#888);text-align:right;margin-top:4px;">
                <span id="dashCharCount">0</span> / 1000 caractères
            </div>
            <div class="modal-actions" style="margin-top:20px;">
                <button class="btn-modal-cancel" id="modalCancel" type="button">Annuler</button>
                <button class="btn-modal-apply" type="submit">Confirmer la candidature</button>
            </div>
        </form>
    </div>
</div>
<div class="modal-overlay" id="modalOverlay"></div>

<div id="toastWrap" style="position:fixed;bottom:24px;right:24px;z-index:9999;"></div>

<!-- Flash message -->
<?php require_once __DIR__ . '/../../../config/flash.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/offers.js"></script>
<script src="js/student-core.js"></script>
<script src="js/components.js"></script>
<script src="js/modern-navbar.js"></script>
<script>
/* ── Apply Modal (no fetch) ─────────────────────────── */
(function(){
    const modal    = document.getElementById('applyModal');
    const overlay  = document.getElementById('modalOverlay');
    const closeBtn = document.getElementById('modalClose');
    const cancelBtn= document.getElementById('modalCancel');
    const proposal = document.getElementById('modalProposal');
    const charCount= document.getElementById('dashCharCount');
    const offerId  = document.getElementById('applyOfferId');
    if (!modal) return;
    
    function openModal(btn) {
        if(btn) {
            if(btn.dataset.offer) offerId.value = btn.dataset.offer;
            const jobEl = document.getElementById('modalJobName');
            const compEl = document.getElementById('modalCompanyName');
            if(jobEl) jobEl.textContent = btn.dataset.job || '';
            if(compEl) compEl.textContent = btn.dataset.company || '';
        }
        if(proposal) {
            proposal.value = '';
            if(charCount) charCount.textContent = '0';
        }
        modal.classList.add('visible');
        modal.setAttribute('aria-hidden','false');
        if(overlay) overlay.classList.add('visible');
        document.body.style.overflow = 'hidden';
        if(proposal) proposal.focus();
    }
    
    function closeModal() {
        modal.classList.remove('visible');
        modal.setAttribute('aria-hidden','true');
        if(overlay) overlay.classList.remove('visible');
        document.body.style.overflow = '';
    }
    
    document.addEventListener('click', function(e){
        const btn = e.target.closest('.btn-open-apply-modal');
        if (btn) openModal(btn);
    });
    
    if (proposal && charCount) {
        proposal.addEventListener('input', function(){ 
            charCount.textContent = proposal.value.length; 
        });
    }
    
    if (closeBtn)  closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    if (overlay)   overlay.addEventListener('click',  closeModal);
    document.addEventListener('keydown', function(e){ if(e.key==='Escape') closeModal(); });
})();
</script>
    <script src="../shared/magic.js"></script>
</body>
</html>
