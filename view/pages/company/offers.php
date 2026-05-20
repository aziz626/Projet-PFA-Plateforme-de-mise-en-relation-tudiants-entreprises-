<?php
session_start();
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'company') {
    header("Location: ../public/login.php"); exit();
}
require_once __DIR__ . "/../../../config/database.php";
require_once __DIR__ . "/../../../controller/traitement.php";
require_once __DIR__ . "/../../../controller/company_traitement.php";

$userId       = (int)$_SESSION['user_id'];
$company      = getCompanyDetails($cnx, $userId);
$companyId    = (int)$company['company_id'];
$statusFilter = $_GET['status'] ?? 'all';
$offers       = getCompanyOffers($cnx, $companyId, $statusFilter);

$typeColors = ['internship'=>'badge-internship','job'=>'badge-job','freelance'=>'badge-freelance','alternance'=>'badge-alternance'];
$typeLabels = ['internship'=>'Stage','job'=>'CDI/CDD','freelance'=>'Freelance','alternance'=>'Alternance'];
?>
<!DOCTYPE html>
<html lang="fr" data-theme="original">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mes Offres — NextGen Entreprise</title>
<script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="../student/css/dashboard.css">
<link rel="stylesheet" href="../student/css/modern-navbar.css">
<link rel="stylesheet" href="css/offers.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>

<?php require_once "components/navbar.php"; ?>

<div class="page-content">
<div class="container py-4" style="max-width:1200px;">

  <?php if (isset($_SESSION['flash'])): $f=$_SESSION['flash']; unset($_SESSION['flash']); ?>
  <div class="alert alert-<?= $f['type']==='success'?'success':($f['type']==='error'?'danger':'warning') ?> alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($f['msg']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php endif; ?>

  <div class="page-header">
    <h1 class="page-title">Mes Offres <span class="badge-count"><?= count($offers) ?></span></h1>
    <a href="offer_create.php" class="btn btn-primary" style="background:var(--accent);border-color:var(--accent);color:#0f1117;font-weight:600;border-radius:var(--r-md);"><i class="bi bi-plus-lg me-1"></i>Créer une offre</a>
  </div>

  <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-3">
    <div class="filter-tabs m-0">
      <a href="offers.php?status=all"    class="filter-tab <?= $statusFilter==='all'?'active':'' ?>">Toutes</a>
      <a href="offers.php?status=open"   class="filter-tab <?= $statusFilter==='open'?'active':'' ?>">Ouvertes</a>
      <a href="offers.php?status=closed" class="filter-tab <?= $statusFilter==='closed'?'active':'' ?>">Fermées</a>
    </div>
    <div class="search-box" style="width: 250px;">
      <div class="input-group">
        <span class="input-group-text" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-right: none; color: var(--text-muted);"><i class="bi bi-search"></i></span>
        <input type="text" id="offerSearch" class="form-control" placeholder="Rechercher une offre..." style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-left: none; color: var(--text); box-shadow: none;">
      </div>
    </div>
  </div>

  <div class="section-card">
    <?php if ($offers): ?>
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>#</th><th>Titre</th><th>Type</th><th>Lieu</th><th>Remote</th><th>Deadline</th><th>Candidatures</th><th>Statut</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($offers as $i => $offer):
          $isPast = $offer['deadline'] && strtotime($offer['deadline']) < time(); ?>
          <tr class="offer-row" data-title="<?= htmlspecialchars(strtolower($offer['title'])) ?>">
            <td class="text-muted" style="font-family:'Space Mono',monospace;"><?= $i+1 ?></td>
            <td><strong><?= htmlspecialchars($offer['title']) ?></strong></td>
            <td><span class="badge-type <?= $typeColors[$offer['type']]??'' ?>"><?= $typeLabels[$offer['type']]??htmlspecialchars($offer['type']) ?></span></td>
            <td><?= htmlspecialchars($offer['location']??'—') ?></td>
            <td><?= $offer['remote']?'<i class="bi bi-check-circle-fill" style="color:var(--green)"></i>':'<i class="bi bi-x-circle-fill" style="color:var(--red)"></i>' ?></td>
            <td class="<?= $isPast?'deadline-past':'' ?>"><?= $offer['deadline']?date('d/m/Y',strtotime($offer['deadline'])):'—' ?></td>
            <td style="font-family:'Space Mono',monospace;font-weight:600;"><?= (int)$offer['application_count'] ?></td>
            <td><?= $offer['status']==='open'?'<span class="badge-open">Ouvert</span>':'<span class="badge-closed">Fermé</span>' ?></td>
            <td>
              <div class="d-flex gap-1">
                <a href="offer_create.php?id=<?= (int)$offer['id'] ?>" class="action-icon-btn" title="Modifier"><i class="bi bi-pencil"></i></a>
                <?php if ($offer['status']==='open'): ?>
                <form method="POST" action="../../../controller/action.php" style="display:inline;">
                  <input type="hidden" name="action" value="close_offer">
                  <input type="hidden" name="offer_id" value="<?= (int)$offer['id'] ?>">
                  <input type="hidden" name="redirect" value="../view/pages/company/offers.php">
                  <button type="submit" class="action-icon-btn" title="Fermer"><i class="bi bi-lock"></i></button>
                </form>
                <?php endif; ?>
                <form method="POST" action="../../../controller/action.php" style="display:inline;"
                      onsubmit="return confirm('Supprimer cette offre et toutes ses candidatures ?')">
                  <input type="hidden" name="action" value="delete_offer">
                  <input type="hidden" name="offer_id" value="<?= (int)$offer['id'] ?>">
                  <input type="hidden" name="redirect" value="../view/pages/company/offers.php">
                  <button type="submit" class="action-icon-btn del" title="Supprimer"><i class="bi bi-trash"></i></button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
    <div class="empty-state">
      <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="opacity:.3;margin-bottom:1rem;">
        <rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>
      </svg>
      <h3 style="font-size:1.1rem;font-weight:600;margin-bottom:.5rem;">Aucune offre</h3>
      <p class="text-muted mb-3">Publiez votre première offre pour recevoir des candidatures.</p>
      <a href="offer_create.php" class="btn btn-primary" style="background:var(--accent);border-color:var(--accent);color:#0f1117;font-weight:600;border-radius:var(--r-md);"><i class="bi bi-plus-lg me-1"></i>Créer une offre</a>
    </div>
    <?php endif; ?>
  </div>

</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../student/js/modern-navbar.js"></script>
<script src="js/company-core.js"></script>
<script src="../shared/search-client.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // ── Python Search Engine — Company Offers page ───────────────────────
    // Connects #offerSearch to the Python TF-IDF engine.
    // Searches title, description AND skills (richer than the previous title-only match).
    SearchClient.connect('offerSearch', null, {
        type:     'offer',
        debounce: 250,
        onResults: function (results, total, query) {
            const rows = document.querySelectorAll('.offer-row');
            if (!query) {
                rows.forEach(r => r.style.display = '');
                return;
            }
            // Primary: use Python engine hit IDs
            const hitIds = new Set(results.map(r => String(r.doc_id)));
            const q = query.toLowerCase();
            rows.forEach(row => {
                const titleAttr = row.getAttribute('data-title') || '';
                // Fallback to client-side title match if engine returned 0 hits
                const show = hitIds.size > 0
                    ? hitIds.has(String(row.dataset.offerId || ''))
                    : titleAttr.includes(q);
                row.style.display = show ? '' : 'none';
            });
        },
        onError: function () {
            // API unavailable — simple title-based fallback
            const searchInput = document.getElementById('offerSearch');
            if (!searchInput) return;
            const q = searchInput.value.toLowerCase().trim();
            document.querySelectorAll('.offer-row').forEach(row => {
                const title = row.getAttribute('data-title') || '';
                row.style.display = title.includes(q) ? '' : 'none';
            });
        },
    });
});
</script>
    <script src="../shared/magic.js"></script>
</body>
</html>


