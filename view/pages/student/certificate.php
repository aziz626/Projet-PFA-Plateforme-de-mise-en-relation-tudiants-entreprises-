<?php
require_once __DIR__ . "/../../../config/database.php";
require_once __DIR__ . "/../../../controller/traitement.php";

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$student = getStudentDetails($cnx, $userId);

// Mock data for the specific cert if not provided in URL
$courseName = $_GET['course'] ?? "UI/UX Foundations";
$certId = $_GET['cert_id'] ?? "NEXT-" . date('Y') . "-" . substr(md5($userId . $courseName), 0, 8);
$issueDate = $_GET['date'] ?? date('F d, Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate — <?php echo htmlspecialchars($student['name']); ?> — NextGen</title>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700;800&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/modern-navbar.css">
    <style>
    *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
    :root {
        --accent: #7c3aed; --accent-soft: #ede9fe; --gold: #d97706; --gold-soft: #fef3c7;
        --green: #059669; --text: #111827; --text-muted: #6b7280; --border: #e5e7eb; --bg: #f5f4f0;
    }
    body { font-family:'Sora',sans-serif; background:var(--bg); min-height:100vh; display:flex; flex-direction:column; align-items:center; padding:32px 16px 60px; }
    .top-bar { width:100%; max-width:860px; display:flex; align-items:center; justify-content:space-between; margin-bottom:28px; margin-top: 80px; }
    .top-brand { font-size:18px; font-weight:800; color:var(--accent); text-decoration:none; letter-spacing:-.5px; }
    .btn-verify { display:inline-flex; align-items:center; gap:6px; padding:8px 16px; border-radius:8px; border:1px solid var(--border); background:#fff; color:var(--text-muted); font-size:12px; font-weight:600; cursor:default; }
    .cert-card { width:100%; max-width:860px; background:#fff; border-radius:20px; box-shadow:0 4px 60px rgba(0,0,0,.08); overflow:hidden; position:relative; }
    .cert-top-stripe { height:8px; background:linear-gradient(90deg,var(--accent) 0%,#a855f7 50%,var(--gold) 100%); }
    .cert-watermark { position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); font-size:140px; font-weight:800; color:rgba(124,58,237,.04); white-space:nowrap; pointer-events:none; user-select:none; letter-spacing:-4px; }
    .cert-corner { position:absolute; width:60px; height:60px; opacity:.12; }
    .cert-corner.tl { top:20px; left:20px; border-top:3px solid var(--accent); border-left:3px solid var(--accent); border-radius:4px 0 0 0; }
    .cert-corner.tr { top:20px; right:20px; border-top:3px solid var(--accent); border-right:3px solid var(--accent); border-radius:0 4px 0 0; }
    .cert-corner.bl { bottom:20px; left:20px; border-bottom:3px solid var(--accent); border-left:3px solid var(--accent); border-radius:0 0 0 4px; }
    .cert-corner.br { bottom:20px; right:20px; border-bottom:3px solid var(--accent); border-right:3px solid var(--accent); border-radius:0 0 4px 0; }
    .cert-body { padding:48px 60px 52px; position:relative; text-align:center; }
    .cert-trophy { font-size:52px; margin-bottom:20px; display:block; }
    .cert-org { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.14em; color:var(--text-muted); margin-bottom:6px; }
    .cert-headline { font-size:13px; color:var(--text-muted); margin-bottom:18px; }
    .cert-divider { width:60px; height:2px; background:linear-gradient(90deg,var(--accent),#a855f7); border-radius:99px; margin:0 auto 24px; }
    .cert-student { font-size:38px; font-weight:800; color:var(--text); line-height:1.15; margin-bottom:6px; letter-spacing:-.5px; }
    .cert-completed-text { font-size:14px; color:var(--text-muted); margin-bottom:10px; }
    .cert-course { font-size:22px; font-weight:700; color:var(--accent); margin-bottom:28px; line-height:1.3; }
    .cert-meta { display:flex; justify-content:center; gap:32px; flex-wrap:wrap; margin-bottom:32px; }
    .cert-meta-item { text-align:center; }
    .cmi-label { font-size:10px; color:var(--text-muted); font-weight:600; text-transform:uppercase; letter-spacing:.08em; margin-bottom:4px; }
    .cmi-val { font-size:14px; font-weight:700; color:var(--text); }
    .cert-seal { width:80px; height:80px; border-radius:50%; background:var(--accent-soft); border:3px solid #c4b5fd; display:flex; align-items:center; justify-content:center; margin:0 auto 24px; font-size:32px; position:relative; }
    .cert-seal::after { content:''; position:absolute; inset:-6px; border-radius:50%; border:1px dashed #c4b5fd; }
    .cert-token-row { display:flex; align-items:center; justify-content:center; gap:8px; padding:10px 20px; background:var(--bg); border-radius:8px; margin-bottom:8px; }
    .cert-token-label { font-size:11px; color:var(--text-muted); font-weight:600; }
    .cert-token-val { font-size:12px; font-family:'Space Mono',monospace; color:var(--text); letter-spacing:.04em; }
    .cert-valid-icon { font-size:13px; color:var(--green); }
    .cert-actions { width:100%; max-width:860px; display:flex; gap:12px; flex-wrap:wrap; margin-top:20px; }
    .btn-action { display:inline-flex; align-items:center; gap:8px; padding:12px 22px; border-radius:10px; font-size:13px; font-weight:700; cursor:pointer; text-decoration:none; border:none; transition:opacity .15s,transform .1s; }
    .btn-action:active { transform:scale(.97); }
    .btn-primary { background:var(--accent); color:#fff; }
    .btn-secondary { background:#fff; color:var(--text); border:1px solid var(--border); }
    .btn-share { background:var(--gold-soft); color:var(--gold); border:1px solid #fcd34d; }
    .btn-action:hover { opacity:.85; }
    .share-bar { width:100%; max-width:860px; display:flex; align-items:center; gap:8px; margin-top:16px; padding:12px 16px; background:#fff; border:1px solid var(--border); border-radius:10px; }
    .share-bar-label { font-size:12px; color:var(--text-muted); font-weight:600; white-space:nowrap; }
    .share-bar-url { flex:1; font-size:12px; font-family:'Space Mono',monospace; color:var(--text-muted); word-break:break-all; }
    .share-bar-copy { padding:6px 14px; border-radius:6px; background:var(--accent); color:#fff; border:none; font-size:12px; font-weight:700; cursor:pointer; white-space:nowrap; }
    .share-bar-copy:hover { opacity:.85; }
    @media print { body { background:#fff; padding:0; } .top-bar,.cert-actions,.share-bar { display:none; } .cert-card { box-shadow:none; border-radius:0; max-width:100%; } }
    @media (max-width:600px) { .cert-body { padding:32px 24px 36px; } .cert-student { font-size:26px; } .cert-course { font-size:17px; } .cert-meta { gap:20px; } }
    </style>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>
<?php require_once "components/navbar.php"; ?>

<!-- Top bar -->
<div class="top-bar">
    <a href="dashboard.php" class="top-brand">NextGen</a>
    <div class="btn-verify">✓ Verified Certificate</div>
</div>

<!-- Certificate card -->
<div class="cert-card" id="certCard">
    <div class="cert-top-stripe"></div>
    <div class="cert-corner tl"></div>
    <div class="cert-corner tr"></div>
    <div class="cert-corner bl"></div>
    <div class="cert-corner br"></div>
    <div class="cert-watermark">NextGen</div>

    <div class="cert-body">
        <span class="cert-trophy"><i class="bi bi-trophy-fill"></i></span>
        <div class="cert-org">NextGen Learning Platform</div>
        <div class="cert-headline">This is to certify that</div>
        <div class="cert-divider"></div>

        <div class="cert-student"><?php echo htmlspecialchars($student['name']); ?></div>
        <div class="cert-completed-text">has successfully completed the course</div>
        <div class="cert-course"><?php echo htmlspecialchars($courseName); ?></div>

        <div class="cert-meta">
            <div class="cert-meta-item">
                <div class="cmi-label">Issued</div>
                <div class="cmi-val"><?php echo htmlspecialchars($issueDate); ?></div>
            </div>
            <div class="cert-meta-item">
                <div class="cmi-label">Status</div>
                <div class="cmi-val">Verified</div>
            </div>
            <div class="cert-meta-item">
                <div class="cmi-label">Organization</div>
                <div class="cmi-val">NextGen Platform</div>
            </div>
        </div>

        <div class="cert-seal"><i class="bi bi-mortarboard-fill"></i></div>

        <div class="cert-token-row">
            <span class="cert-valid-icon">✓</span>
            <span class="cert-token-label">Certificate ID:</span>
            <span class="cert-token-val"><?php echo htmlspecialchars($certId); ?></span>
        </div>
    </div>
</div>

<!-- Actions -->
<div class="cert-actions">
    <button class="btn-action btn-primary" onclick="window.print()">🖨 Print Certificate</button>
    <button class="btn-action btn-secondary" onclick="downloadPNG()">⬇ Download Image</button>
    <button class="btn-action btn-share" onclick="copyLink()"><i class="bi bi-link-45deg"></i> Copy Share Link</button>
</div>

<!-- Share bar -->
<div class="share-bar">
    <span class="share-bar-label">Share:</span>
    <span class="share-bar-url" id="shareUrl"><?php echo "http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?></span>
    <button class="share-bar-copy" id="copyBtn" onclick="copyLink()">Copy</button>
</div>

<script>
function copyLink() {
    const url = document.getElementById('shareUrl').textContent;
    navigator.clipboard.writeText(url).then(() => {
        const btn = document.getElementById('copyBtn');
        btn.textContent = 'Copied!';
        setTimeout(() => btn.textContent = 'Copy', 2000);
    }).catch(() => { prompt('Copy this link:', url); });
}
async function downloadPNG() {
    if (!window.html2canvas) { window.print(); return; }
    const canvas = await html2canvas(document.getElementById('certCard'), { scale:2 });
    const a = document.createElement('a');
    a.download = 'certificate-<?php echo strtolower(str_replace(' ', '-', $student['name'])); ?>.png';
    a.href = canvas.toDataURL('image/png');
    a.click();
}
</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js" defer></script>
<script src="js/student-core.js"></script>
<script src="js/components.js"></script>
<script src="js/modern-navbar.js"></script>

    <script src="../shared/magic.js"></script>
</body>
</html>

