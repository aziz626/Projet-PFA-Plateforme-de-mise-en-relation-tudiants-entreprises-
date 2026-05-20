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

$offers = getAllOffers($cnx);
$appliedIds = getAppliedOfferIds($cnx, $studentId);
$favoriteIds = getFavoriteOfferIds($cnx, $userId);

// Helper to check if in array (handling different formats)
function isIn($val, $arr) {
    foreach($arr as $a) {
        if (is_array($a) && current($a) == $val) return true;
        if ($a == $val) return true;
    }
    return false;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NextGen — Offres d'emploi</title>
    <meta name="description" content="Browse all active job and internship offers on NextGen.">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/offers.css">
    <link rel="stylesheet" href="css/premium-effects.css">
    <link rel="stylesheet" href="css/modern-navbar.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>

<?php require_once "components/navbar.php"; ?>

<main class="main-content">

    <div class="offers-page-header">
        <div>
            <h1 class="offers-title">Offres disponibles <span class="offers-badge" id="offersCount"><?php echo count($offers); ?></span></h1>
            <p class="offers-sub">Trouvez l'opportunité qui correspond à votre profil</p>
        </div>
        <div class="offers-header-actions">
            <div class="offers-tabs" id="offersTabs">
                <button class="otab active" id="tabAll">
                    <i class="fa fa-th-large"></i> Toutes
                    <span class="otab-badge"><?php echo count($offers); ?></span>
                </button>
                <button class="otab" id="tabFav">
                    <i class="fa fa-heart"></i> Favoris
                    <span class="otab-badge" id="favCount"><?php echo count($favoriteIds); ?></span>
                </button>
                <button class="otab" id="tabApplied">
                    <i class="fa fa-check-circle"></i> Postulées
                    <span class="otab-badge"><?php echo count($appliedIds); ?></span>
                </button>
            </div>
        </div>
    </div>

    <!-- Filters bar -->
    <div class="filters-bar" id="filtersBar">

        <!-- 🔍 Recherche texte — NOUVEAU -->
        <div class="filter-group filter-search-group">
            <label class="filter-label">Rechercher</label>
            <div class="filter-search-wrapper">
                <svg class="filter-search-icon" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2.5" width="15" height="15">
                    <circle cx="11" cy="11" r="8"/>
                    <path d="M21 21l-4.35-4.35"/>
                </svg>
                <input
                    type="text"
                    id="offerSearchInput"
                    class="filter-search-input"
                    placeholder="Titre, compétence, entreprise…"
                    autocomplete="off"
                >
                <!-- Bouton clear -->
                <button
                    type="button"
                    class="filter-search-clear"
                    id="clearSearch"
                    style="display:none;"
                    onclick="document.getElementById('offerSearchInput').value='';
                             document.getElementById('offerSearchInput').dispatchEvent(new Event('input'));
                             this.style.display='none';"
                >✕</button>
            </div>
        </div>

        <div class="filter-group">
            <label class="filter-label">Type</label>
            <div class="filter-chips" id="typeFilters">
                <button class="chip active" data-type="all">Tous</button>
                <button class="chip" data-type="Internship">Stage</button>
                <button class="chip" data-type="Job">Emploi</button>
                <button class="chip" data-type="Freelance">Freelance</button>
                <button class="chip" data-type="Alternance">Alternance</button>
            </div>
        </div>
        <div class="filter-group">
            <label class="filter-label">Ville</label>
            <select class="filter-select" id="cityFilter">
                <option value="all">Toutes les villes</option>
            </select>
        </div>
        <button class="filter-reset" id="resetFilters">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 .49-4.95"/></svg>
            Reset
        </button>
    </div>

    <!-- Offers grid -->
    <div class="offers-grid" id="offersGrid">
        <?php foreach($offers as $o): 
            $isApplied = isIn($o['id'], $appliedIds);
            $isFav = isIn($o['id'], $favoriteIds);
            $matchScore = rand(70, 98); // Mock match logic
        ?>
        <article class="offer-card <?php echo $isApplied ? 'is-applied' : ''; ?> <?php echo $isFav ? 'is-favorited' : ''; ?>" 
                 data-id="<?php echo $o['id']; ?>" 
                 data-type="<?php echo $o['type']; ?>" 
                 data-city="<?php echo $o['location']; ?>" 
                 data-match="<?php echo $matchScore; ?>">
            
            <div class="offer-card-header">
                <div class="offer-company-info">
                    <div class="offer-company-logo"><?php echo substr($o['company_name'], 0, 2); ?></div>
                    <div>
                        <div class="offer-company-name"><?php echo htmlspecialchars($o['company_name']); ?> <?php if($o['is_verified']) echo '<span class="verified-badge">✓</span>'; ?></div>
                        <div class="offer-meta-line">
                            <span class="offer-city"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="11" height="11"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg> <?php echo htmlspecialchars($o['location']); ?></span>
                            <span class="offer-ago"><?php echo date('d M', strtotime($o['created_at'])); ?></span>
                        </div>
                    </div>
                </div>
            <form method="POST" action="../../../controller/action.php" style="display:inline;margin:0">
                <input type="hidden" name="action"   value="toggle_favorite">
                <input type="hidden" name="offer_id" value="<?php echo $o['id']; ?>">
                <input type="hidden" name="redirect"  value="offers.php">
                <button type="submit" class="fav-btn <?php echo $isFav ? 'is-fav' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="<?php echo $isFav ? '#ef4444' : 'none'; ?>" stroke="<?php echo $isFav ? '#ef4444' : 'currentColor'; ?>" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                </button>
            </form>
            </div>
            
            <div class="offer-title-row">
                <h2 class="offer-title"><?php echo htmlspecialchars($o['title']); ?></h2>
                <span class="offer-type-badge badge-<?php echo strtolower($o['type']); ?>"><?php echo ucfirst($o['type']); ?></span>
            </div>
            
            <div class="offer-skills">
                <?php foreach(explode(',', $o['skills']) as $skill): ?>
                    <span class="skill-tag"><?php echo htmlspecialchars(trim($skill)); ?></span>
                <?php endforeach; ?>
            </div>
            
            <div class="offer-card-footer">
                <div class="match-info">
                    <div class="match-ring">
                        <svg viewBox="0 0 36 36" class="match-svg">
                            <circle cx="18" cy="18" r="15.9" fill="none" stroke="#e5e7eb" stroke-width="3"/>
                            <circle cx="18" cy="18" r="15.9" fill="none" stroke="#10b981" stroke-width="3" stroke-dasharray="<?php echo $matchScore; ?> 100" stroke-dashoffset="25" stroke-linecap="round" style="transform:rotate(-90deg);transform-origin:center"/>
                        </svg>
                        <span class="match-pct"><?php echo $matchScore; ?>%</span>
                    </div>
                </div>
                <div class="offer-actions">
                    <a href="offer_detail.php?id=<?php echo $o['id']; ?>" class="btn-detail">Voir</a>
                    <?php if($isApplied): ?>
                        <button class="btn-applied" disabled>✓ Postulé</button>
                    <?php else: ?>
                        <button class="btn-apply-offer btn-open-apply-modal"
                                data-offer="<?php echo $o['id']; ?>"
                                data-job="<?php echo htmlspecialchars($o['title']); ?>"
                                data-company="<?php echo htmlspecialchars($o['company_name']); ?>"
                                type="button">Postuler</button>
                    <?php endif; ?>
                </div>
            </div>
        </article>
        <?php endforeach; ?>
    </div>

</main>

<!-- Apply Modal — standard HTML form, no AJAX -->
<div class="apply-modal" id="applyModal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="apply-modal-box">
        <button class="modal-close" id="modalClose" type="button">✕</button>
        <div class="modal-header-info">
            <div class="modal-company-logo" id="modalCompanyLogo">TC</div>
            <div>
                <div class="modal-title" id="modalJobName">Titre du poste</div>
                <div class="modal-company-name" id="modalCompanyName">Entreprise</div>
            </div>
        </div>
        <!-- Real form — POSTs directly to action.php -->
        <form method="POST" action="../../../controller/action.php" id="applyForm">
            <input type="hidden" name="action"   value="apply">
            <input type="hidden" name="offer_id" id="applyOfferId" value="">
            <input type="hidden" name="redirect"  value="offers.php">
            <textarea class="modal-proposal" name="proposal" id="modalProposal"
                      placeholder="Rédigez votre lettre de motivation..." rows="5" required
                      maxlength="1000"></textarea>
            <div style="font-size:12px; color:var(--text-muted,#888); text-align:right; margin-top:4px;">
                <span id="charCount">0</span> / 1000 caractères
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
<style>
.toast-wrap{position:fixed;bottom:24px;right:24px;z-index:9999;display:flex;flex-direction:column;gap:10px;}
.toast{display:flex;align-items:center;gap:10px;padding:14px 20px;background:#1a1a2e;color:#fff;border-radius:16px;font-size:14px;font-weight:600;min-width:220px;box-shadow:0 8px 30px rgba(0,0,0,.25);animation:toastIn .35s ease both;}
.toast.success{background:linear-gradient(135deg,#10b981,#059669);}
.toast.error{background:linear-gradient(135deg,#ef4444,#dc2626);}
.toast.warning{background:linear-gradient(135deg,#f59e0b,#d97706);}
@keyframes toastIn{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}
@keyframes toastOut{from{opacity:1;transform:translateY(0)}to{opacity:0;transform:translateY(20px)}}
</style>

<!-- Flash message -->
<?php require_once __DIR__ . '/../../../config/flash.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/student-core.js"></script>
<script src="js/components.js"></script>
<script src="js/modern-navbar.js"></script>
<script src="js/offers.js"></script>
<script>
/* ── Apply Modal: pure HTML form (no fetch) ───────────────── */
(function(){
    const modal    = document.getElementById('applyModal');
    const overlay  = document.getElementById('modalOverlay');
    const closeBtn = document.getElementById('modalClose');
    const cancelBtn= document.getElementById('modalCancel');
    const proposal = document.getElementById('modalProposal');
    const charCount= document.getElementById('charCount');
    const offerId  = document.getElementById('applyOfferId');
    if (!modal) return;

    function openModal(btn) {
        offerId.value = btn.dataset.offer || '';
        document.getElementById('modalJobName').textContent    = btn.dataset.job     || '';
        document.getElementById('modalCompanyName').textContent= btn.dataset.company || '';
        document.getElementById('modalCompanyLogo').textContent= (btn.dataset.company||'XX').substring(0,2).toUpperCase();
        proposal.value = '';
        charCount.textContent = '0';
        modal.classList.add('visible');
        modal.setAttribute('aria-hidden','false');
        overlay.classList.add('visible');
        document.body.style.overflow='hidden';
        proposal.focus();
    }
    function closeModal() {
        modal.classList.remove('visible');
        modal.setAttribute('aria-hidden','true');
        overlay.classList.remove('visible');
        document.body.style.overflow='';
    }
    document.addEventListener('click', function(e){
        const btn = e.target.closest('.btn-open-apply-modal');
        if (btn) openModal(btn);
    });
    if (proposal) proposal.addEventListener('input', function(){
        charCount.textContent = proposal.value.length;
    });
    if (closeBtn)  closeBtn.addEventListener('click',  closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    if (overlay)   overlay.addEventListener('click',   closeModal);
    document.addEventListener('keydown', function(e){ if(e.key==='Escape') closeModal(); });
})();
</script>
<script src="../shared/search-client.js"></script>
<script>
// ── Python Search Engine — Offers page ───────────────────────────────────
// Connects #offerSearchInput to the Python TF-IDF engine on port 5000.
// Falls back silently to the existing filter logic when the server is off.
(function () {
    const inp = document.getElementById('offerSearchInput');
    const clr = document.getElementById('clearSearch');

    // Show / hide the ✕ clear button
    if (inp && clr) {
        inp.addEventListener('input', function () {
            clr.style.display = this.value ? 'flex' : 'none';
        });
    }

    // Wire to Python engine
    SearchClient.connect('offerSearchInput', null, {
        type:    'offer',
        debounce: 280,
        onResults: function (results, total, query) {
            if (!query) {
                // Empty query → show all cards
                document.querySelectorAll('.offer-card').forEach(c => c.style.display = '');
                const badge = document.getElementById('offersCount');
                if (badge) badge.textContent = document.querySelectorAll('.offer-card').length;
                return;
            }
            // Map returned doc_ids to DOM cards
            const hitIds = new Set(results.map(r => String(r.doc_id)));
            document.querySelectorAll('.offer-card').forEach(card => {
                card.style.display = hitIds.has(card.dataset.id) ? '' : 'none';
            });
            // Update visible count badge
            const badge = document.getElementById('offersCount');
            if (badge) badge.textContent = hitIds.size;
        },
        onError: function () {
            // API unavailable — existing JS filter keeps working normally
        },
    });
})();
</script>
    <script src="../shared/magic.js"></script>
</body>
</html>
