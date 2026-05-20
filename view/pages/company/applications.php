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
$offerId      = isset($_GET['offer_id']) ? (int)$_GET['offer_id'] : null;
$statusFilter = $_GET['status'] ?? 'all';
$offers       = getCompanyOffers($cnx, $companyId);
$applications = getCompanyApplications($cnx, $companyId, $offerId);

if ($statusFilter !== 'all') {
    $applications = array_values(array_filter($applications, fn($a) => $a['status'] === $statusFilter));
}
$statusLabels = ['pending'=>'En attente','shortlisted'=>'Shortlisté','accepted'=>'Accepté','rejected'=>'Rejeté'];
$tabs = ['all'=>'Tous','pending'=>'En attente','shortlisted'=>'Shortlisté','accepted'=>'Accepté','rejected'=>'Rejeté'];
?>
<!DOCTYPE html>
<html lang="fr" data-theme="original">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Candidatures — NextGen Entreprise</title>
<script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="../student/css/dashboard.css">
<link rel="stylesheet" href="../student/css/modern-navbar.css">
<link rel="stylesheet" href="css/applications.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>

<?php require_once "components/navbar.php"; ?>

<div class="page-content">
<div class="container py-4" style="max-width:900px;">

  <?php if (isset($_SESSION['flash'])): $f=$_SESSION['flash']; unset($_SESSION['flash']); ?>
  <div class="alert alert-<?= $f['type']==='success'?'success':($f['type']==='error'?'danger':'warning') ?> alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($f['msg']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php endif; ?>

  <div class="page-header">
    <h1 class="page-title">Candidatures <span style="font-size:1rem;color:var(--text-muted);">(<?= count($applications) ?>)</span></h1>
    <select class="filter-select" onchange="location.href='applications.php?offer_id='+this.value+'&status=<?= htmlspecialchars($statusFilter) ?>'">
      <option value="">Toutes les offres</option>
      <?php foreach ($offers as $o): ?>
        <option value="<?= (int)$o['id'] ?>" <?= $offerId===(int)$o['id']?'selected':'' ?>><?= htmlspecialchars($o['title']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-3">
    <div class="filter-tabs m-0">
      <?php foreach ($tabs as $val => $lbl):
        $href='applications.php?'.($offerId?"offer_id=$offerId&":'')."status=$val"; ?>
      <a href="<?= $href ?>" class="filter-tab <?= $statusFilter===$val?'active':'' ?>"><?= $lbl ?></a>
      <?php endforeach; ?>
    </div>
    <div class="search-box" style="width: 250px;">
      <div class="input-group">
        <span class="input-group-text" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-right: none; color: var(--text-muted);"><i class="bi bi-search"></i></span>
        <input type="text" id="appSearchInput" class="form-control" placeholder="Rechercher un candidat..." style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-left: none; color: var(--text); box-shadow: none;">
      </div>
    </div>
  </div>

  <?php if ($applications):
    foreach ($applications as $app):
      $score=$app['match_score']??0;
      $fillClass=$score>=70?'match-green':($score>=40?'match-amber':'match-red');
      $initials=strtoupper(substr($app['student_name'],0,2));
      $cover=htmlspecialchars($app['cover_letter']??'');
      $coverShort=mb_strlen($cover)>200?mb_substr($cover,0,200).'...':$cover;
      $hasMore=mb_strlen($app['cover_letter']??'')>200;
      $redirectVal=($offerId?"applications.php?offer_id=$offerId&":"applications.php?")."status=$statusFilter";
  ?>
  <div class="app-card" data-student="<?= htmlspecialchars(strtolower($app['student_name'])) ?>" data-job="<?= htmlspecialchars(strtolower($app['job_title'])) ?>">
    <div class="d-flex align-items-center gap-3 mb-2 flex-wrap">
      <div class="avatar-initials"><?= $initials ?></div>
      <div class="flex-grow-1">
        <strong><?= htmlspecialchars($app['student_name']) ?></strong>
        <span class="text-muted ms-2" style="font-size:.8rem;"><?= htmlspecialchars($app['student_email']) ?></span>
      </div>
      <span class="badge-status-<?= htmlspecialchars($app['status']) ?>"><?= $statusLabels[$app['status']]??$app['status'] ?></span>
      <small class="text-muted"><?= date('d/m/Y',strtotime($app['created_at'])) ?></small>
    </div>
    <div style="font-size:.82rem;color:var(--text-2);margin-bottom:.5rem;">
      <i class="bi bi-building"></i> <?= htmlspecialchars($app['job_title']) ?>
      <?php if($app['university']): ?> · <i class="bi bi-mortarboard-fill"></i> <?= htmlspecialchars($app['university']) ?><?php endif; ?>
      <?php if($app['specialty']): ?> · <i class="bi bi-books"></i> <?= htmlspecialchars($app['specialty']) ?><?php endif; ?>
    </div>
    <div style="font-size:.78rem;color:var(--text-muted);">Match: <strong style="color:var(--text);"><?= (int)$score ?>%</strong></div>
    <div class="match-bar"><div class="match-fill <?= $fillClass ?>" style="width:<?= (int)$score ?>%;"></div></div>
    <?php if ($cover): ?>
    <div class="cover-text mt-2">
      <span id="cs-<?= (int)$app['id'] ?>"><?= $coverShort ?></span>
      <?php if ($hasMore): ?>
        <span id="cf-<?= (int)$app['id'] ?>" style="display:none;"><?= $cover ?></span>
        <button class="action-btn ms-1" style="padding:.2rem .5rem;font-size:.74rem;" onclick="toggleCover(<?= (int)$app['id'] ?>)">Lire tout</button>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Company Review Block -->
    <div class="company-review-block mt-3 p-3 rounded" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.1);">
      <form method="POST" action="../../../controller/action.php" class="d-flex flex-column gap-2">
        <input type="hidden" name="action" value="update_application_review">
        <input type="hidden" name="application_id" value="<?= (int)$app['id'] ?>">
        <input type="hidden" name="redirect" value="../view/pages/company/<?= $redirectVal ?>">
        
        <div class="d-flex align-items-center justify-content-between mb-1">
          <label class="form-label mb-0" style="font-size: 0.85rem; font-weight: 600; color: var(--text-2);">
            <i class="bi bi-pencil-square"></i> Évaluation interne (privé)
          </label>
          <div class="star-rating">
            <?php $st = (int)($app['company_stars'] ?? 0); ?>
            <select name="company_stars" class="form-select form-select-sm" style="background: rgba(0,0,0,0.2); border: 1px solid rgba(255,255,255,0.1); color: var(--text); font-size: 0.8rem; width: auto; padding: 0.1rem 1.5rem 0.1rem 0.5rem; display: inline-block;">
                <option value="0" <?= $st==0?'selected':'' ?>>-- Note --</option>
                <option value="5" <?= $st==5?'selected':'' ?>>⭐⭐⭐⭐⭐ (Excellente)</option>
                <option value="4" <?= $st==4?'selected':'' ?>>⭐⭐⭐⭐ (Très bonne)</option>
                <option value="3" <?= $st==3?'selected':'' ?>>⭐⭐⭐ (Correcte)</option>
                <option value="2" <?= $st==2?'selected':'' ?>>⭐⭐ (Médiocre)</option>
                <option value="1" <?= $st==1?'selected':'' ?>>⭐ (Mauvaise)</option>
            </select>
          </div>
        </div>
        <textarea name="company_review" class="form-control" rows="2" placeholder="Ajoutez vos notes sur le candidat..." style="font-size: 0.85rem; resize: none; background: rgba(0,0,0,0.2); border: 1px solid rgba(255,255,255,0.1); color: var(--text);"><?= htmlspecialchars($app['company_review'] ?? '') ?></textarea>
        <div class="d-flex justify-content-end">
          <button type="submit" class="btn btn-sm btn-primary" style="font-size: 0.8rem; border-radius: 6px; padding: 0.3rem 0.8rem;">Enregistrer</button>
        </div>
      </form>
    </div>

    <div class="action-row mt-3">
      <?php if ($app['status']!=='accepted'): ?>
      <form method="POST" action="../../../controller/action.php">
        <input type="hidden" name="action" value="update_application_status">
        <input type="hidden" name="application_id" value="<?= (int)$app['id'] ?>">
        <input type="hidden" name="status" value="accepted">
        <input type="hidden" name="redirect" value="../view/pages/company/<?= $redirectVal ?>">
        <button type="submit" class="action-btn green"><i class="bi bi-check-lg me-1"></i>Accepter</button>
      </form>
      <?php endif; ?>
      <?php if ($app['status']!=='shortlisted'): ?>
      <form method="POST" action="../../../controller/action.php">
        <input type="hidden" name="action" value="update_application_status">
        <input type="hidden" name="application_id" value="<?= (int)$app['id'] ?>">
        <input type="hidden" name="status" value="shortlisted">
        <input type="hidden" name="redirect" value="../view/pages/company/<?= $redirectVal ?>">
        <button type="submit" class="action-btn amber"><i class="bi bi-star me-1"></i>Shortlist</button>
      </form>
      <?php endif; ?>
      <?php if ($app['status']!=='rejected'): ?>
      <form method="POST" action="../../../controller/action.php">
        <input type="hidden" name="action" value="update_application_status">
        <input type="hidden" name="application_id" value="<?= (int)$app['id'] ?>">
        <input type="hidden" name="status" value="rejected">
        <input type="hidden" name="redirect" value="../view/pages/company/<?= $redirectVal ?>">
        <button type="submit" class="action-btn red"><i class="bi bi-x-lg me-1"></i>Rejeter</button>
      </form>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; else: ?>
    <div class="text-center py-5"><div style="font-size:3rem;"><i class="bi bi-envelope-slash"></i></div>
    <h3 style="font-size:1.1rem;font-weight:600;">Aucune candidature</h3>
    <p class="text-muted">Aucune candidature ne correspond à vos filtres.</p></div>
  <?php endif; ?>

</div>
</div>



<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../student/js/modern-navbar.js"></script>
<script src="js/company-core.js"></script>
<script src="js/applications.js"></script>
    <script src="../shared/magic.js"></script>
</body>
</html>
    <script src="../shared/magic.js"></script>
</body>
</html>


