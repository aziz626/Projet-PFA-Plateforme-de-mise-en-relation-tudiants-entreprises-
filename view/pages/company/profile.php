<?php
session_start();
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'company') {
  header("Location: ../public/login.php");
  exit();
}
require_once __DIR__ . "/../../../config/database.php";
require_once __DIR__ . "/../../../controller/traitement.php";
require_once __DIR__ . "/../../../controller/company_traitement.php";

$userId = (int) $_SESSION['user_id'];
$company = getCompanyDetails($cnx, $userId);
$companyId = (int) $company['company_id'];
$ratingsData = getCompanyRatings($cnx, $userId);
$ratings = $ratingsData['list'];
$avgRating = $ratingsData['avg_rating'];
$ratingCount = $ratingsData['count'];


?>
<!DOCTYPE html>
<html lang="fr" data-theme="original">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profil Entreprise — NextGen</title>
  <script>(function () { var t = localStorage.getItem('nextgen_theme') || 'original'; document.documentElement.setAttribute('data-theme', t); })();</script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link
    href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="../student/css/dashboard.css">
  <link rel="stylesheet" href="../student/css/modern-navbar.css">
  <link rel="stylesheet" href="css/profile.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>

<body>

  <?php require_once "components/navbar.php"; ?>

  <div class="page-content">
    <div class="container py-4" style="max-width:1100px;">

      <?php if (isset($_SESSION['flash'])):
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']); ?>
        <div
          class="alert alert-<?= $f['type'] === 'success' ? 'success' : ($f['type'] === 'error' ? 'danger' : 'warning') ?> alert-dismissible fade show"
          role="alert">
          <?= htmlspecialchars($f['msg']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <div class="row g-4">

        <!-- Left: Profile card -->
        <div class="col-lg-4">
          <div class="profile-card">
            <?php $logo = $company['logo'] ?? '';
            $logoPath = __DIR__ . '/../../../../uploads/logos/' . $logo; ?>
            <?php if ($logo && file_exists($logoPath)): ?>
              <img src="../../../../uploads/logos/<?= htmlspecialchars($logo) ?>" alt="Logo" class="company-logo">
            <?php else: ?>
              <div class="logo-initials"><?= htmlspecialchars($company['initials'] ?? 'CO') ?></div>
            <?php endif; ?>
            <div class="company-name"><?= htmlspecialchars($company['company_name'] ?? '—') ?></div>
            <div style="font-size:.85rem;color:var(--text-muted);">
              <?= htmlspecialchars($company['sector'] ?? '') ?>
              <?php if ($company['location']): ?> · <?= htmlspecialchars($company['location']) ?><?php endif; ?>
            </div>
            <div class="mt-2">
              <?= !empty($company['is_verified'])
                ? '<span class="badge-verified"><i class="bi bi-check-circle-fill" style="color:var(--green)"></i> Vérifié</span>'
                : '<span class="badge-unverified">⏳ Non vérifié</span>' ?>
            </div>
            <div class="rating-row">
              <?= renderStars((float) $avgRating) ?>
              <span class="avg-num"><?= number_format((float) $avgRating, 1) ?></span>
              <span style="font-size:.78rem;color:var(--text-muted);">(<?= $ratingCount ?> avis)</span>
            </div>
            <hr class="divider">
            <?php if (!empty($company['website'])): ?><a href="<?= htmlspecialchars($company['website']) ?>"
                class="info-link" target="_blank"><i class="bi bi-globe"></i>
                <?= htmlspecialchars($company['website']) ?></a><?php endif; ?>
            <?php if (!empty($company['linkedin'])): ?><a href="<?= htmlspecialchars($company['linkedin']) ?>"
                class="info-link" target="_blank"><i class="bi bi-briefcase"></i> LinkedIn</a><?php endif; ?>
            <?php if (!empty($company['phone'])): ?><a href="tel:<?= htmlspecialchars($company['phone']) ?>"
                class="info-link"><i class="bi bi-telephone"></i>
                <?= htmlspecialchars($company['phone']) ?></a><?php endif; ?>
            <?php if ($ratings): ?>
              <hr class="divider">
              <div style="font-size:.85rem;font-weight:600;margin-bottom:.75rem;">Avis récents</div>
              <?php foreach (array_slice($ratings, 0, 3) as $r): ?>
                <div class="review-card">
                  <div class="d-flex align-items-center justify-content-between">
                    <span style="font-weight:600;font-size:.88rem;"><?= htmlspecialchars($r['student_name']) ?></span>
                    <span><?= renderStars((float) $r['stars']) ?></span>
                  </div>
                  <?php if ($r['comment']): ?>
                    <div style="font-size:.82rem;color:var(--text-2);margin-top:.3rem;"><?= htmlspecialchars($r['comment']) ?>
                    </div><?php endif; ?>
                  <div style="font-size:.72rem;color:var(--text-muted);"><?= date('d/m/Y', strtotime($r['created_at'])) ?>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

        <!-- Right: Edit form -->
        <div class="col-lg-8">
          <div class="form-card">
            <div class="form-section-title"><i class="bi bi-pencil"></i> Modifier le profil</div>
            <form method="POST" action="../../../controller/action.php" enctype="multipart/form-data">
              <input type="hidden" name="action" value="update_company_profile">
              <input type="hidden" name="redirect" value="profile.php">
              <div class="row g-3">
                <div class="col-md-6">
                  <div class="form-group">
                    <label class="form-label">Nom de l'entreprise <span style="color:var(--red)">*</span></label>
                    <input type="text" name="company_name" class="form-control" required
                      value="<?= htmlspecialchars($company['company_name'] ?? '') ?>">
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label class="form-label">Secteur</label>
                    <input type="text" name="sector" class="form-control"
                      value="<?= htmlspecialchars($company['sector'] ?? '') ?>">
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label class="form-label">Localisation</label>
                    <input type="text" name="location" class="form-control"
                      value="<?= htmlspecialchars($company['location'] ?? '') ?>">
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label class="form-label">Téléphone</label>
                    <input type="text" name="phone" class="form-control"
                      value="<?= htmlspecialchars($company['phone'] ?? '') ?>">
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label class="form-label">Site web</label>
                    <input type="url" name="website" class="form-control" placeholder="https://..."
                      value="<?= htmlspecialchars($company['website'] ?? '') ?>">
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label class="form-label">LinkedIn</label>
                    <input type="url" name="linkedin" class="form-control"
                      placeholder="https://linkedin.com/company/..."
                      value="<?= htmlspecialchars($company['linkedin'] ?? '') ?>">
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label class="form-label">Taille</label>
                    <select name="size" class="form-select">
                      <option value="">— Sélectionner —</option>
                      <?php foreach (['1-10', '11-50', '51-200', '201-500', '500+'] as $sz): ?>
                        <option value="<?= $sz ?>" <?= ($company['size'] ?? '') === $sz ? 'selected' : '' ?>><?= $sz ?> employés
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label class="form-label">Année de fondation</label>
                    <input type="number" name="founded_year" class="form-control" min="1900" max="2030"
                      value="<?= htmlspecialchars((string) ($company['founded_year'] ?? '')) ?>">
                  </div>
                </div>
                <div class="col-12">
                  <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="4"
                      placeholder="Présentez votre entreprise..."><?= htmlspecialchars($company['description'] ?? '') ?></textarea>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label class="form-label">Logo (JPG, PNG, WebP)</label>
                    <div class="d-flex align-items-center gap-2">
                      <img id="logoPreview" src="#" class="logo-preview-img" alt="Aperçu">
                      <input type="file" name="logo" class="form-control" accept="image/*"
                        onchange="previewImg(this,'logoPreview')">
                    </div>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label class="form-label">Image de couverture</label>
                    <div class="d-flex align-items-center gap-2">
                      <img id="coverPreview" src="#" class="logo-preview-img" alt="Aperçu">
                      <input type="file" name="cover_image" class="form-control" accept="image/*"
                        onchange="previewImg(this,'coverPreview')">
                    </div>
                  </div>
                </div>
              </div>
              <div class="mt-3"><button type="submit" class="btn-save"><i
                    class="bi bi-floppy me-1"></i>Enregistrer</button></div>
            </form>
          </div>
        </div>

      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../student/js/modern-navbar.js"></script>
  <script src="js/company-core.js"></script>
  <script src="js/profile.js"></script>
    <script src="../shared/magic.js"></script>
</body>

</html>
    <script src="../shared/magic.js"></script>
</body>

</html>