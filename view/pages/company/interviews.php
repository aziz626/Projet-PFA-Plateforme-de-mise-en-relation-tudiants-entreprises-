<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'company') {
    header("Location: ../public/login.php"); exit();
}
require_once __DIR__ . "/../../../config/database.php";
require_once __DIR__ . "/../../../controller/traitement.php";
require_once __DIR__ . "/../../../controller/company_traitement.php";

$userId     = (int)$_SESSION['user_id'];
$company    = getCompanyDetails($cnx, $userId);
$companyId  = (int)$company['company_id'];
$interviews = getCompanyInterviews($cnx, $companyId);

$now=$upcoming=$past=$cancelled=[];
$now = new DateTime();
foreach ($interviews as $iv) {
    if ($iv['status']==='cancelled') $cancelled[]=$iv;
    elseif ($iv['status']==='done'||new DateTime($iv['scheduled_at'])<$now) $past[]=$iv;
    else $upcoming[]=$iv;
}
$typeColors=['online'=>'var(--blue)','onsite'=>'var(--green)','phone'=>'var(--amber)'];
$typeLabels=['online'=>'🌐 En ligne','onsite'=>'🏢 Sur site','phone'=>'📞 Téléphonique'];
?>
<!DOCTYPE html>
<html lang="fr" data-theme="original">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Entretiens — NextGen Entreprise</title>
<script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="../student/css/dashboard.css">
<link rel="stylesheet" href="../student/css/modern-navbar.css">
<style>
  .page-content { padding-top:80px; }
  .page-title { font-size:1.4rem; font-weight:700; margin-bottom:1.5rem; }
  .nav-tabs .nav-link { color:var(--text-2); border:none; border-bottom:2px solid transparent; padding:.6rem 1.2rem; font-size:.88rem; font-weight:500; background:none; }
  .nav-tabs .nav-link.active { color:var(--accent); border-bottom-color:var(--accent); }
  .nav-tabs { border-bottom:1px solid var(--border); margin-bottom:1.5rem; }
  .interview-card { background:var(--surface); border:1px solid var(--border); border-radius:var(--r-lg); padding:1.25rem 1.5rem; margin-bottom:1rem; box-shadow:var(--shadow-md); }
  .student-name { font-weight:700; font-size:1rem; }
  .date-time { font-family:'Space Mono',monospace; font-size:.88rem; font-weight:700; color:var(--text-2); }
  .type-badge { padding:.25em .65em; border-radius:6px; font-size:.72rem; font-weight:600; border:1px solid; }
  .notes-block { background:var(--surface2); border-radius:var(--r-md); padding:.75rem 1rem; font-size:.83rem; color:var(--text-2); margin:.5rem 0; }
  .action-row { display:flex; gap:.5rem; flex-wrap:wrap; margin-top:.75rem; }
  .action-btn { padding:.35rem .85rem; font-size:.78rem; border-radius:8px; border:1px solid var(--border); background:transparent; color:var(--text); cursor:pointer; }
  .action-btn.green { border-color:var(--green); color:var(--green); } .action-btn.green:hover { background:rgba(16,185,129,.1); }
  .action-btn.red   { border-color:var(--red);   color:var(--red);   } .action-btn.red:hover   { background:rgba(239,68,68,.1);  }
  .join-btn { display:inline-flex; align-items:center; gap:.4rem; padding:.35rem .85rem; font-size:.78rem; border-radius:8px; background:rgba(59,130,246,.1); border:1px solid var(--blue); color:var(--blue); text-decoration:none; font-weight:600; }
  .empty-state { text-align:center; padding:3rem; color:var(--text-muted); }
</style>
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

  <h1 class="page-title">📅 Entretiens planifiés</h1>

  <ul class="nav nav-tabs" id="interviewTabs" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#pane-upcoming" type="button">
      À venir <span style="background:var(--accent);color:#0f1117;border-radius:10px;padding:.1em .5em;font-size:.72rem;margin-left:.3rem;"><?= count($upcoming) ?></span>
    </button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#pane-past" type="button">
      Passés <span style="background:var(--surface2);border:1px solid var(--border);border-radius:10px;padding:.1em .5em;font-size:.72rem;margin-left:.3rem;"><?= count($past) ?></span>
    </button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#pane-cancelled" type="button">
      Annulés <span style="background:var(--surface2);border:1px solid var(--border);border-radius:10px;padding:.1em .5em;font-size:.72rem;margin-left:.3rem;"><?= count($cancelled) ?></span>
    </button></li>
  </ul>

  <div class="tab-content">

    <div class="tab-pane fade show active" id="pane-upcoming">
      <?php if ($upcoming): foreach ($upcoming as $iv): $dt=new DateTime($iv['scheduled_at']); $tc=$typeColors[$iv['type']]??'var(--text-muted)'; ?>
      <div class="interview-card">
        <div class="d-flex align-items-start justify-content-between flex-wrap gap-2 mb-2">
          <div><div class="student-name"><?= htmlspecialchars($iv['student_name']) ?></div>
               <div style="font-size:.82rem;color:var(--text-muted);">🏢 <?= htmlspecialchars($iv['job_title']) ?></div></div>
          <div class="text-end">
            <div class="date-time">📅 <?= $dt->format('d/m/Y H:i') ?></div>
            <span class="type-badge" style="color:<?= $tc ?>;border-color:<?= $tc ?>;"><?= $typeLabels[$iv['type']]??$iv['type'] ?></span>
          </div>
        </div>
        <?php if ($iv['type']==='online'&&!empty($iv['link'])): ?>
        <a href="<?= htmlspecialchars($iv['link']) ?>" target="_blank" rel="noopener" class="join-btn">🔗 Rejoindre</a>
        <?php endif; ?>
        <?php if (!empty($iv['notes'])): ?><div class="notes-block">📝 <?= htmlspecialchars($iv['notes']) ?></div><?php endif; ?>
        <div class="action-row">
          <form method="POST" action="../../../controller/action.php">
            <input type="hidden" name="action" value="update_interview_status">
            <input type="hidden" name="interview_id" value="<?= (int)$iv['id'] ?>">
            <input type="hidden" name="status" value="done">
            <input type="hidden" name="redirect" value="../view/pages/company/interviews.php">
            <button type="submit" class="action-btn green">✅ Marquer terminé</button>
          </form>
          <form method="POST" action="../../../controller/action.php">
            <input type="hidden" name="action" value="update_interview_status">
            <input type="hidden" name="interview_id" value="<?= (int)$iv['id'] ?>">
            <input type="hidden" name="status" value="cancelled">
            <input type="hidden" name="redirect" value="../view/pages/company/interviews.php">
            <button type="submit" class="action-btn red">❌ Annuler</button>
          </form>
        </div>
      </div>
      <?php endforeach; else: ?>
        <div class="empty-state">📭 Aucun entretien à venir. <a href="applications.php">Planifiez →</a></div>
      <?php endif; ?>
    </div>

    <div class="tab-pane fade" id="pane-past">
      <?php if ($past): foreach ($past as $iv): $dt=new DateTime($iv['scheduled_at']); $tc=$typeColors[$iv['type']]??'var(--text-muted)'; ?>
      <div class="interview-card" style="opacity:.8;">
        <div class="d-flex align-items-start justify-content-between flex-wrap gap-2">
          <div><div class="student-name"><?= htmlspecialchars($iv['student_name']) ?></div>
               <div style="font-size:.82rem;color:var(--text-muted);">🏢 <?= htmlspecialchars($iv['job_title']) ?></div></div>
          <div class="text-end">
            <div class="date-time">📅 <?= $dt->format('d/m/Y H:i') ?></div>
            <span class="type-badge" style="color:<?= $tc ?>;border-color:<?= $tc ?>;"><?= $typeLabels[$iv['type']]??$iv['type'] ?></span>
            <div style="font-size:.72rem;color:var(--green);font-weight:600;margin-top:.25rem;">✅ Terminé</div>
          </div>
        </div>
        <?php if (!empty($iv['notes'])): ?><div class="notes-block mt-2">📝 <?= htmlspecialchars($iv['notes']) ?></div><?php endif; ?>
      </div>
      <?php endforeach; else: ?>
        <div class="empty-state">Aucun entretien passé.</div>
      <?php endif; ?>
    </div>

    <div class="tab-pane fade" id="pane-cancelled">
      <?php if ($cancelled): foreach ($cancelled as $iv): $dt=new DateTime($iv['scheduled_at']); ?>
      <div class="interview-card" style="opacity:.6;">
        <div class="d-flex align-items-start justify-content-between flex-wrap gap-2">
          <div><div class="student-name"><?= htmlspecialchars($iv['student_name']) ?></div>
               <div style="font-size:.82rem;color:var(--text-muted);">🏢 <?= htmlspecialchars($iv['job_title']) ?></div></div>
          <div class="text-end">
            <div class="date-time">📅 <?= $dt->format('d/m/Y H:i') ?></div>
            <div style="font-size:.72rem;color:var(--red);font-weight:600;">❌ Annulé</div>
          </div>
        </div>
      </div>
      <?php endforeach; else: ?>
        <div class="empty-state">Aucun entretien annulé.</div>
      <?php endif; ?>
    </div>

  </div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../student/js/modern-navbar.js"></script>
<script>
const themeBtn = document.getElementById('themeToggleBtn');
if (themeBtn) {
    themeBtn.addEventListener('click', function(){
        const themes = ['original','dark','matrix'];
        const current = document.documentElement.getAttribute('data-theme') || 'original';
        const next = themes[(themes.indexOf(current)+1) % themes.length];
        document.documentElement.setAttribute('data-theme', next);
        localStorage.setItem('nextgen_theme', next);
    });
}
const mobileToggle = document.getElementById('mobileMenuToggle');
const navbarNav = document.querySelector('.navbar-nav');
if (mobileToggle && navbarNav) mobileToggle.addEventListener('click', () => navbarNav.classList.toggle('open'));
</script>
</body>
</html>
