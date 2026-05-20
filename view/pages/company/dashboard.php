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

$userId     = (int)$_SESSION['user_id'];
$company    = getCompanyDetails($cnx, $userId);
$companyId  = (int)$company['company_id'];
handleCompanyDailyXP($cnx, $companyId, $userId);

$stats      = getCompanyStats($cnx, $companyId);
$allOffers  = getCompanyOffers($cnx, $companyId);
$recentOffers = array_slice($allOffers, 0, 5);
$allApps    = getCompanyApplications($cnx, $companyId);
$recentApps = array_slice($allApps, 0, 5);
?>
<!DOCTYPE html>
<html lang="fr" data-theme="original">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Entreprise — NextGen</title>
<meta name="description" content="Tableau de bord entreprise NextGen.">
<script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="../student/css/dashboard.css">
<link rel="stylesheet" href="../student/css/modern-navbar.css">
<link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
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

  <?php if (!$company['is_verified']): ?>
  <div class="verification-banner">
    <div class="vb-icon"><i class="bi bi-hourglass-split"></i></div>
    <div class="vb-text">
      <strong>Compte en attente de vérification</strong>
      <p>Votre entreprise n'est pas encore vérifiée par l'administrateur. Vos offres ne seront pas visibles aux étudiants tant que votre compte n'est pas vérifié.</p>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($company['is_verified']): ?>
  <div class="verification-banner verified">
    <div class="vb-icon"><i class="bi bi-check-circle-fill" style="color:#22c55e"></i></div>
    <div class="vb-text">
      <strong>Compte vérifié</strong>
      <p>Votre entreprise est vérifiée. Vos offres sont visibles et votre badge ✓ apparaît aux étudiants.</p>
    </div>
  </div>
  <?php endif; ?>

  <div class="page-header">
    <div>
      <h1 class="page-title">Bonjour, <?= htmlspecialchars($company['company_name'] ?? 'Entreprise') ?> <i class="bi bi-hand-wave"></i></h1>
      <p class="page-subtitle"><?= htmlspecialchars($company['sector'] ?? '') ?></p>
    </div>
    <a href="offer_create.php" class="btn btn-primary" style="background:var(--accent);border-color:var(--accent);color:#0f1117;font-weight:600;border-radius:var(--r-md);"><i class="bi bi-plus-lg me-1"></i>Nouvelle Offre</a>
  </div>

  <!-- Stat cards -->
  <div class="row g-3 mb-4">
    <?php
    $cards = [
      ['<i class="bi bi-clipboard"></i>','Total Offres',$stats['total_offers']],
      ['<i class="bi bi-circle-fill" style="color:#22c55e;font-size:10px"></i>','Offres Ouvertes',$stats['open_offers']],
      ['<i class="bi bi-inbox"></i>','Candidatures',$stats['total_applications']],
      ['<i class="bi bi-hourglass-split"></i>','En Attente',$stats['pending_applications']],
      ['<i class="bi bi-bullseye"></i>','Score Moyen',$stats['avg_match_score'].'%'],
    ];
    foreach ($cards as [$icon,$label,$value]): ?>
    <div class="col-6 col-md-4 col-lg-2">
      <div class="stat-card">
        <div class="stat-icon"><?= $icon ?></div>
        <div class="stat-value"><?= htmlspecialchars((string)$value) ?></div>
        <div class="stat-label"><?= $label ?></div>
      </div>
    </div>
    <?php endforeach; ?>
    
    <div class="col-6 col-md-4 col-lg-2">
      <div class="stat-card">
        <div class="stat-icon" style="background: rgba(139,92,246,0.1); color: #8b5cf6;">
            <i class="bi bi-star-fill"></i>
        </div>
        <div class="stat-body">
            <div class="stat-value"><?= $company['xp'] ?? 0 ?></div>
            <div class="stat-label">Points XP</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Recent Offers -->
  <div class="section-card">
    <div class="section-title">
      <i class="bi bi-clipboard"></i> Mes Offres Récentes
      <a href="offers.php" class="ms-auto" style="font-size:.82rem;color:var(--accent);text-decoration:none;">Voir toutes <i class="bi bi-arrow-right"></i></a>
    </div>
    <?php if ($recentOffers): ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Titre</th><th>Type</th><th>Deadline</th><th>Candidatures</th><th>Statut</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($recentOffers as $offer): ?>
          <tr>
            <td><strong><?= htmlspecialchars($offer['title']) ?></strong></td>
            <td><span class="badge-type badge-<?= htmlspecialchars($offer['type']) ?>"><?= ucfirst(htmlspecialchars($offer['type'])) ?></span></td>
            <td><?= $offer['deadline'] ? date('d/m/Y',strtotime($offer['deadline'])) : '—' ?></td>
            <td style="font-family:'Space Mono',monospace;font-weight:600;"><?= (int)$offer['application_count'] ?></td>
            <td><?= $offer['status']==='open'?'<span class="badge-open">Ouvert</span>':'<span class="badge-closed">Fermé</span>' ?></td>
            <td>
              <a href="applications.php?offer_id=<?= (int)$offer['id'] ?>" class="action-btn"><i class="bi bi-eye"></i> Voir</a>
              <a href="offer_create.php?id=<?= (int)$offer['id'] ?>" class="action-btn"><i class="bi bi-pencil"></i></a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
    <div class="text-center py-4 text-muted">Aucune offre. <a href="offer_create.php">Créez votre première offre <i class="bi bi-arrow-right"></i></a></div>
    <?php endif; ?>
  </div>

  <!-- Recent Applications -->
  <div class="section-card">
    <div class="section-title">
      <i class="bi bi-inbox"></i> Candidatures Récentes
      <a href="applications.php" class="ms-auto" style="font-size:.82rem;color:var(--accent);text-decoration:none;">Voir toutes <i class="bi bi-arrow-right"></i></a>
    </div>
    <?php if ($recentApps):
      $statusLabels=['pending'=>'En attente','accepted'=>'Accepté','rejected'=>'Rejeté','shortlisted'=>'Shortlisté'];
      foreach ($recentApps as $app):
        $score=$app['match_score']??0;
        $fillClass=$score>=70?'match-green':($score>=40?'match-amber':'match-red');
    ?>
    <div class="app-card">
      <div class="d-flex align-items-center gap-3 mb-2 flex-wrap">
        <div style="width:40px;height:40px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-weight:700;color:#0f1117;font-size:.85rem;flex-shrink:0;">
          <?= strtoupper(substr($app['student_name'],0,2)) ?>
        </div>
        <div class="flex-grow-1">
          <strong><?= htmlspecialchars($app['student_name']) ?></strong>
          <span class="text-muted ms-2" style="font-size:.82rem;"><?= htmlspecialchars($app['student_email']) ?></span>
        </div>
        <span class="badge-status-<?= htmlspecialchars($app['status']) ?>"><?= $statusLabels[$app['status']]??$app['status'] ?></span>
      </div>
      <div style="font-size:.82rem;color:var(--text-2);margin-bottom:.4rem;"><i class="bi bi-building"></i> <?= htmlspecialchars($app['job_title']) ?></div>
      <div style="font-size:.78rem;color:var(--text-muted);">Match: <strong><?= (int)$score ?>%</strong></div>
      <div class="match-bar"><div class="match-fill <?= $fillClass ?>" style="width:<?= (int)$score ?>%;"></div></div>
      <div class="d-flex gap-2 mt-2 flex-wrap">
        <?php if ($app['status']!=='accepted'): ?>
        <form method="POST" action="../../../controller/action.php">
          <input type="hidden" name="action" value="update_application_status">
          <input type="hidden" name="application_id" value="<?= (int)$app['id'] ?>">
          <input type="hidden" name="status" value="accepted">
          <input type="hidden" name="redirect" value="../view/pages/company/dashboard.php">
          <button type="submit" class="action-btn" style="color:var(--green);border-color:var(--green);"><i class="bi bi-check-lg me-1"></i>Accepter</button>
        </form>
        <?php endif; ?>
        <?php if ($app['status']!=='rejected'): ?>
        <form method="POST" action="../../../controller/action.php">
          <input type="hidden" name="action" value="update_application_status">
          <input type="hidden" name="application_id" value="<?= (int)$app['id'] ?>">
          <input type="hidden" name="status" value="rejected">
          <input type="hidden" name="redirect" value="../view/pages/company/dashboard.php">
          <button type="submit" class="action-btn" style="color:var(--red);border-color:var(--red);"><i class="bi bi-x-lg me-1"></i>Rejeter</button>
        </form>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; else: ?>
    <div class="text-center py-4 text-muted"><i class="bi bi-envelope-slash"></i> Aucune candidature reçue.</div>
    <?php endif; ?>
  </div>

</div><!-- /.container -->
</div><!-- /.page-content -->

<button class="fab-btn" title="Nouvelle Offre" onclick="location.href='offer_create.php'"><i class="bi bi-plus-lg"></i></button>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../student/js/modern-navbar.js"></script>
<script src="js/company-core.js"></script>
    <script src="../shared/magic.js"></script>
</body>
</html>


