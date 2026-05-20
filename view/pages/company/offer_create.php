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

$userId    = (int)$_SESSION['user_id'];
$company   = getCompanyDetails($cnx, $userId);
$companyId = (int)$company['company_id'];
$editMode  = false;
$offer     = [];
if (isset($_GET['id'])) {
    $offer    = getOfferDetails($cnx, (int)$_GET['id']);
    $editMode = $offer && (int)$offer['company_id'] === $companyId;
    if (!$editMode) $offer = [];
}
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="fr" data-theme="original">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $editMode ? "Modifier l'offre" : 'Créer une offre' ?> — NextGen</title>
<script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="../student/css/dashboard.css">
<link rel="stylesheet" href="../student/css/modern-navbar.css">
<link rel="stylesheet" href="css/offer_create.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>

<?php require_once "components/navbar.php"; ?>

<div class="page-content">
<div class="form-wrapper">

  <?php if (isset($_SESSION['flash'])): $f=$_SESSION['flash']; unset($_SESSION['flash']); ?>
  <div class="alert alert-<?= $f['type']==='success'?'success':($f['type']==='error'?'danger':'warning') ?> alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($f['msg']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php endif; ?>

  <a href="offers.php" class="back-link"><i class="bi bi-arrow-left"></i> Retour aux offres</a>

  <div class="form-card">
    <h1 class="form-title"><?= $editMode ? '<i class="bi bi-pencil"></i> Modifier l\'offre' : '<i class="bi bi-rocket"></i> Créer une offre' ?></h1>
    <form method="POST" action="../../../controller/action.php" enctype="multipart/form-data">
      <input type="hidden" name="action" value="<?= $editMode?'update_offer':'create_offer' ?>">
      <?php if ($editMode): ?><input type="hidden" name="offer_id" value="<?= (int)$offer['id'] ?>"><?php endif; ?>
      <input type="hidden" name="redirect" value="../view/pages/company/offers.php">

      <div class="form-group">
        <label class="form-label">Titre du poste <span style="color:var(--red)">*</span></label>
        <input type="text" name="title" class="form-control" required placeholder="Ex: Développeur Full Stack" value="<?= htmlspecialchars($offer['title']??'') ?>">
      </div>
      <div class="row-2">
        <div class="form-group">
          <label class="form-label">Type <span style="color:var(--red)">*</span></label>
          <select name="type" class="form-select" required>
            <?php foreach(['internship'=>'Stage','job'=>'CDI / CDD','freelance'=>'Freelance','alternance'=>'Alternance'] as $v=>$l): ?>
            <option value="<?= $v ?>" <?= ($offer['type']??'')===$v?'selected':'' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Niveau requis</label>
          <select name="required_level" class="form-select">
            <?php foreach(['Junior','Mid-Level','Senior','Expert'] as $lvl): ?>
            <option value="<?= $lvl ?>" <?= ($offer['required_level']??'')===$lvl?'selected':'' ?>><?= $lvl ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Description <span style="color:var(--red)">*</span></label>
        <textarea name="description" class="form-control" rows="5" required placeholder="Décrivez le poste..."><?= htmlspecialchars($offer['description']??'') ?></textarea>
      </div>
      <div class="row-2">
        <div class="form-group">
          <label class="form-label">Lieu <span style="color:var(--red)">*</span></label>
          <input type="text" name="location" class="form-control" required placeholder="Ex: Tunis, Paris..." value="<?= htmlspecialchars($offer['location']??'') ?>">
        </div>
        <div class="form-group" style="display:flex;align-items:center;gap:.5rem;padding-top:1.8rem;">
          <input type="checkbox" id="offerRemote" name="remote" style="width:1.1em;height:1.1em;" <?= !empty($offer['remote'])?'checked':'' ?>>
          <label for="offerRemote" style="font-size:.88rem;">Poste 100% remote</label>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Compétences requises</label>
        <input type="text" name="skills" class="form-control" placeholder="PHP, MySQL, React... séparés par virgule" value="<?= htmlspecialchars($offer['skills']??'') ?>">
      </div>
      <div class="row-2">
        <div class="form-group">
          <label class="form-label">Budget / Salaire (TND)</label>
          <input type="number" name="budget" class="form-control" min="0" placeholder="Ex: 1200" value="<?= htmlspecialchars((string)($offer['budget']??'')) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Nombre de postes</label>
          <input type="number" name="slots" class="form-control" min="1" max="50" value="<?= htmlspecialchars((string)($offer['slots']??'1')) ?>">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Date limite</label>
        <input type="date" name="deadline" class="form-control" min="<?= $today ?>" value="<?= htmlspecialchars($offer['deadline']??'') ?>">
      </div>
      <div class="d-flex align-items-center justify-content-between gap-2 mt-2">
        <a href="offers.php" class="back-link" style="margin:0;"><i class="bi bi-arrow-left"></i> Annuler</a>
        <button type="submit" class="btn-submit"><?= $editMode?'<i class="bi bi-floppy me-1"></i>Enregistrer les modifications':'<i class="bi bi-rocket"></i> Publier l\'offre' ?></button>
      </div>
    </form>
  </div>

</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../student/js/modern-navbar.js"></script>
<script src="js/company-core.js"></script>
    <script src="../shared/magic.js"></script>
</body>
</html>


